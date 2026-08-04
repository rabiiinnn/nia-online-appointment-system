<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\User;
use App\Services\SystemAuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function __construct(private readonly SystemAuditService $audit)
    {
        $this->middleware(function ($request, $next) {
            abort_unless($request->user()?->isAdmin() || $request->user()?->isDepartmentAdmin(), 403);

            return $next($request);
        });

        $this->middleware('permission:view users')->only('index');
        $this->middleware('permission:create users')->only(['create', 'store']);
        $this->middleware('permission:edit users')->only(['edit', 'update']);
        $this->middleware('permission:delete users')->only('destroy');
    }

    public function index()
    {
        $viewer = auth()->user();
        $employeeGroups = User::with(['department', 'roles', 'secretaryOfficers'])
            ->leftJoin('departments', 'users.department_id', '=', 'departments.id')
            ->select('users.*')
            ->when($viewer->isDepartmentAdmin(), fn ($query) => $query->where('users.department_id', $viewer->department_id))
            ->orderByRaw('departments.name is null')
            ->orderBy('departments.name')
            ->orderBy('users.name')
            ->get()
            ->groupBy(fn (User $user) => $user->department?->name ?? 'System Administration');

        return view(
            'admin.users.index',
            compact('employeeGroups')
        );
    }

    public function create()
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $departments = Department::where('status', 1)->get();
        $roles = $this->assignableRoles();
        $officers = $this->officerOptions();

        return view(
            'admin.users.create',
            compact('departments', 'roles', 'officers')
        );
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => ['required', Password::defaults()],
            'role' => ['required', Rule::in(array_keys($this->assignableRoles()))],
            'department_id' => [
                Rule::requiredIf(fn () => $request->role !== 'admin'),
                'nullable',
                'exists:departments,id',
            ],
            'designation' => 'required|string|max:255',
            'phone' => ['nullable', 'string', 'regex:/^9[678]\d{8}$/'],
            'assigned_officer_ids' => [Rule::requiredIf(fn () => $request->role === 'secretary'), 'nullable', 'array', 'min:1'],
            'assigned_officer_ids.*' => ['integer', 'distinct', 'exists:users,id'],
            'assignment_type' => ['nullable', Rule::in(['primary', 'backup'])],
        ]);

        $this->validateSecretaryAssignments($request, $validated);

        DB::transaction(function () use ($validated, &$user) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'phone' => $validated['phone'] ?? null,
                'department_id' => $validated['department_id'] ?? null,
                'designation' => $validated['designation'],
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
            $user->assignRole($validated['role']);
            $this->syncSecretaryAssignments($user, $validated);
        });

        $this->audit->record(
            $request,
            'employee_created',
            "Employee account created for {$user->name}.",
            $user,
            null,
            $this->auditSnapshot($user->fresh())
        );

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Employee created successfully.');
    }

    public function edit(User $user)
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $departments = Department::where('status', 1)->get();
        $user->load(['roles', 'secretaryOfficers']);
        $roles = $this->assignableRoles();
        $officers = $this->officerOptions();

        return view('admin.users.edit', compact('user', 'departments', 'roles', 'officers'));
    }

    public function update(Request $request, User $user)
    {
        abort_unless($request->user()->isAdmin(), 403);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', Password::defaults()],
            'role' => ['required', Rule::in(array_keys($this->assignableRoles()))],
            'department_id' => [
                Rule::requiredIf(fn () => $request->role !== 'admin'),
                'nullable',
                'exists:departments,id',
            ],
            'designation' => 'required|string|max:255',
            'phone' => ['nullable', 'string', 'regex:/^9[678]\d{8}$/'],
            'is_active' => 'nullable|boolean',
            'assigned_officer_ids' => [Rule::requiredIf(fn () => $request->role === 'secretary'), 'nullable', 'array', 'min:1'],
            'assigned_officer_ids.*' => ['integer', 'distinct', 'exists:users,id'],
            'assignment_type' => ['nullable', Rule::in(['primary', 'backup'])],
        ]);
        $before = $this->auditSnapshot($user);

        $this->validateSecretaryAssignments($request, $validated, $user);

        if ($request->user()->is($user) && $validated['role'] !== 'admin') {
            return back()
                ->withInput()
                ->with('error', 'You cannot remove your own super admin access.');
        }

        $willBeActive = $request->boolean('is_active');
        $roleChanged = ! $user->hasRole($validated['role']);
        $departmentChanged = (int) ($user->department_id ?? 0) !== (int) ($validated['department_id'] ?? 0);
        $activeAppointments = $user->appointments()
            ->whereIn('status', ['pending', 'confirmed', 'rescheduled'])
            ->exists();

        if ($activeAppointments && ($departmentChanged || $roleChanged || ! $willBeActive)) {
            throw ValidationException::withMessages([
                'is_active' => 'This employee still owns active appointments. Forward or reassign those appointments before changing the role, department, or account status.',
            ]);
        }

        $this->ensureAnotherActiveAdminRemains($user, $validated['role'], $willBeActive);

        $updates = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'department_id' => $validated['department_id'] ?? null,
            'designation' => $validated['designation'],
            'is_active' => $willBeActive,
        ];

        if (! empty($validated['password'])) {
            $updates['password'] = Hash::make($validated['password']);
        }

        DB::transaction(function () use ($user, $updates, $validated) {
            $user->update($updates);
            $user->syncRoles([$validated['role']]);
            $this->syncSecretaryAssignments($user, $validated);
        });

        $this->audit->record(
            $request,
            'employee_updated',
            "Employee access or profile updated for {$user->name}.",
            $user,
            $before,
            $this->auditSnapshot($user->fresh())
        );

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Employee updated successfully.');
    }

    public function destroy(Request $request, User $user)
    {
        abort_unless($request->user()->isAdmin(), 403);

        if ($request->user()->is($user)) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if ($user->appointments()->whereIn('status', ['pending', 'confirmed', 'rescheduled'])->exists()) {
            return back()->with('error', 'This employee owns active appointments. Forward or reassign them before deactivating the account.');
        }

        $this->ensureAnotherActiveAdminRemains($user, $user->roles->first()?->name ?? 'staff', false);
        $before = $this->auditSnapshot($user);
        $user->update(['is_active' => false]);
        $this->deactivateSecretaryAssignments($user);

        $this->audit->record(
            $request,
            'employee_deactivated',
            "Employee access deactivated for {$user->name}; historical records were retained.",
            $user,
            $before,
            $this->auditSnapshot($user->fresh())
        );

        return back()->with('success', 'Employee access was deactivated. Historical records were preserved.');
    }

    private function assignableRoles(): array
    {
        return [
            'staff' => 'Officer / Employee',
            'secretary' => 'Executive Secretary',
            'receptionist' => 'Reception Desk',
            'department_admin' => 'Department Admin',
            'admin' => 'Super Admin',
        ];
    }

    private function officerOptions()
    {
        return User::with('department')
            ->where('is_active', true)
            ->whereNotNull('department_id')
            ->whereHas('roles', fn ($query) => $query->whereIn('name', ['staff', 'department_admin']))
            ->orderBy('department_id')
            ->orderBy('name')
            ->get();
    }

    private function validateSecretaryAssignments(Request $request, array $validated, ?User $editingUser = null): void
    {
        if (($validated['role'] ?? null) !== 'secretary') {
            return;
        }

        $validCount = User::whereIn('id', $validated['assigned_officer_ids'] ?? [])
            ->where('is_active', true)
            ->where('department_id', $validated['department_id'] ?? 0)
            ->whereHas('roles', fn ($query) => $query->whereIn('name', ['staff', 'department_admin']))
            ->when($editingUser, fn ($query) => $query->whereKeyNot($editingUser->id))
            ->count();

        if ($validCount !== count($validated['assigned_officer_ids'] ?? [])) {
            throw ValidationException::withMessages([
                'assigned_officer_ids' => 'Every assigned officer must be an active officer from the secretary’s department.',
            ]);
        }
    }

    private function syncSecretaryAssignments(User $user, array $validated): void
    {
        if (($validated['role'] ?? null) !== 'secretary') {
            $this->deactivateSecretaryAssignments($user);

            return;
        }

        $selectedOfficerIds = collect($validated['assigned_officer_ids'] ?? [])->map(fn ($id) => (int) $id);

        $user->secretaryOfficers()
            ->wherePivot('is_active', true)
            ->whereNotIn('users.id', $selectedOfficerIds->all() ?: [0])
            ->get()
            ->each(fn (User $officer) => $user->secretaryOfficers()->updateExistingPivot($officer->id, [
                'is_active' => false,
                'valid_until' => today()->toDateString(),
            ]));

        $selectedOfficerIds->each(fn (int $officerId) => $user->secretaryOfficers()->syncWithoutDetaching([
            $officerId => [
                'assignment_type' => $validated['assignment_type'] ?? 'primary',
                'is_active' => true,
                'valid_from' => today()->toDateString(),
                'valid_until' => null,
            ],
        ]));
    }

    private function deactivateSecretaryAssignments(User $user): void
    {
        $user->secretaryOfficers()
            ->wherePivot('is_active', true)
            ->get()
            ->each(fn (User $officer) => $user->secretaryOfficers()->updateExistingPivot($officer->id, [
                'is_active' => false,
                'valid_until' => today()->toDateString(),
            ]));
    }

    private function ensureAnotherActiveAdminRemains(User $user, string $newRole, bool $willBeActive): void
    {
        if (! $user->hasRole('admin') || ($newRole === 'admin' && $willBeActive)) {
            return;
        }

        $anotherAdminExists = User::role('admin')
            ->where('is_active', true)
            ->whereKeyNot($user->id)
            ->exists();

        if (! $anotherAdminExists) {
            throw ValidationException::withMessages([
                'role' => 'At least one active super administrator must remain in the system.',
            ]);
        }
    }

    private function auditSnapshot(User $user): array
    {
        $user->loadMissing(['roles', 'secretaryOfficers']);

        return [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'employee_id' => $user->employee_id,
            'department_id' => $user->department_id,
            'designation' => $user->designation,
            'is_active' => $user->is_active,
            'roles' => $user->roles->pluck('name')->values()->all(),
            'active_officer_ids' => $user->secretaryOfficers
                ->filter(fn (User $officer) => (bool) $officer->pivot->is_active)
                ->pluck('id')
                ->values()
                ->all(),
        ];
    }
}
