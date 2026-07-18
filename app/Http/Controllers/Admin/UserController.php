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
}
