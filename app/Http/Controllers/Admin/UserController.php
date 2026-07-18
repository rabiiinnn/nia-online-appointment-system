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
        $this->middleware('permission:view users')->only('index');
        $this->middleware('permission:create users')->only(['create', 'store']);
        $this->middleware('permission:edit users')->only(['edit', 'update']);
        $this->middleware('permission:delete users')->only('destroy');
    }

    public function index()
    {
        $users = User::with(['department', 'roles'])
            ->latest()
            ->paginate(20);

        $departments = Department::active()->get();

        return view(
            'admin.users.index',
            compact('users', 'departments')
        );
    }

    public function create()
    {
        $departments = Department::where('status', 1)->get();

        return view(
            'admin.users.create',
            compact('departments')
        );
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:8',
            'role' => ['required', Rule::in(['admin', 'receptionist', 'staff'])],
            'department_id' => [
                Rule::requiredIf(fn () => in_array($request->role, ['receptionist', 'staff'], true)),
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
            ->with('success', 'Official user created successfully.');
    }

    public function edit(User $user)
    {
        $departments = Department::where('status', 1)->get();
        $user->load('roles');

        return view('admin.users.edit', compact('user', 'departments'));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'nullable|min:8',
            'role' => ['required', Rule::in(['admin', 'receptionist', 'staff'])],
            'department_id' => [
                Rule::requiredIf(fn () => in_array($request->role, ['receptionist', 'staff'], true)),
                'nullable',
                'exists:departments,id',
            ],
            'designation' => 'required|string|max:255',
            'phone' => ['nullable', 'string', 'regex:/^9[678]\d{8}$/'],
            'is_active' => 'nullable|boolean',
        ]);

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
            ->with('success', 'Official user updated successfully.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($request->user()->is($user)) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if ($user->appointments()->exists()) {
            $user->update(['is_active' => false]);

            return back()->with('warning', 'User has appointment history, so the account was deactivated instead of deleted.');
        }

        $user->delete();

        return back()->with('success', 'Official user deleted successfully.');
    }
}
