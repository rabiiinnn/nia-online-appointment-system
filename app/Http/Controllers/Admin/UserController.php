<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:view users')->only('index');
        $this->middleware('permission:create users')->only(['create', 'store']);
    }

    public function index()
    {
        $users = User::with('department')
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
    $request->validate([
        'name' => 'required|string|max:255',
        'email' => 'required|email|unique:users,email',
        'password' => 'required|min:8',
        'department_id' => 'required|exists:departments,id',
        'designation' => 'required|string|max:255',
    ]);

    $user = User::create([
        'name' => $request->name,
        'email' => $request->email,
        'password' => Hash::make($request->password),
        'department_id' => $request->department_id,
        'designation' => $request->designation,
        'is_active' => true,
    ]);
    $user->assignRole('staff');

    return redirect()
        ->route('admin.users.index')
        ->with('success', 'Officer created successfully.');
}
}
