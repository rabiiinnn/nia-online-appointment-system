<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function __construct()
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
        $employeeGroups = User::with(['department', 'roles'])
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

        return view(
            'admin.users.create',
            compact('departments', 'roles')
        );
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->isAdmin(), 403);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:8',
            'role' => ['required', Rule::in(array_keys($this->assignableRoles()))],
            'department_id' => [
                Rule::requiredIf(fn () => $request->role !== 'admin'),
                'nullable',
                'exists:departments,id',
            ],
            'designation' => 'required|string|max:255',
            'phone' => ['nullable', 'string', 'regex:/^9[678]\d{8}$/'],
        ]);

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

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Employee created successfully.');
    }

    public function edit(User $user)
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $departments = Department::where('status', 1)->get();
        $user->load('roles');
        $roles = $this->assignableRoles();

        return view('admin.users.edit', compact('user', 'departments', 'roles'));
    }

    public function update(Request $request, User $user)
    {
        abort_unless($request->user()->isAdmin(), 403);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'nullable|min:8',
            'role' => ['required', Rule::in(array_keys($this->assignableRoles()))],
            'department_id' => [
                Rule::requiredIf(fn () => $request->role !== 'admin'),
                'nullable',
                'exists:departments,id',
            ],
            'designation' => 'required|string|max:255',
            'phone' => ['nullable', 'string', 'regex:/^9[678]\d{8}$/'],
            'is_active' => 'nullable|boolean',
        ]);

        if ($request->user()->is($user) && $validated['role'] !== 'admin') {
            return back()
                ->withInput()
                ->with('error', 'You cannot remove your own super admin access.');
        }

        $updates = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'department_id' => $validated['department_id'] ?? null,
            'designation' => $validated['designation'],
            'is_active' => $request->boolean('is_active'),
        ];

        if (! empty($validated['password'])) {
            $updates['password'] = Hash::make($validated['password']);
        }

        $user->update($updates);
        $user->syncRoles([$validated['role']]);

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

        if ($user->appointments()->exists()) {
            $user->update(['is_active' => false]);

            return back()->with('warning', 'Employee has appointment history, so the account was deactivated instead of deleted.');
        }

        $user->delete();

        return back()->with('success', 'Employee deleted successfully.');
    }

    private function assignableRoles(): array
    {
        return [
            'staff' => 'Employee / Officer / Secretary',
            'receptionist' => 'Reception Desk',
            'department_admin' => 'Department Admin',
            'admin' => 'Super Admin',
        ];
    }
}
