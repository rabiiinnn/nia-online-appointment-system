<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:view departments')->only(['index', 'show']);
        $this->middleware('permission:create departments')->only(['create', 'store']);
        $this->middleware('permission:edit departments')->only(['edit', 'update']);
        $this->middleware('permission:delete departments')->only(['destroy']);
    }

    public function index()
    {
        $departments = Department::withCount([
            'appointments',
            'appointments as today_count' => fn ($q) => $q->today(),
            'staff',
        ])->paginate(15);

        return view('admin.departments.index', compact('departments'));
    }

    public function create()
    {
        return view('admin.departments.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'                     => 'required|string|max:100|unique:departments',
            'code'                     => 'nullable|string|max:10|unique:departments',
            'description'              => 'nullable|string|max:500',
            'working_start'            => 'required|date_format:H:i',
            'working_end'              => 'required|date_format:H:i|after:working_start',
            'slot_duration'            => 'required|integer|in:15,20,30,45,60',
            'max_appointments_per_day' => 'required|integer|min:1|max:100',
            'status'                   => 'boolean',
        ]);

        $validated['code']   = strtoupper($validated['code'] ?? '');
        $validated['status'] = $request->boolean('status', true);

        Department::create($validated);

        return redirect()->route('admin.departments.index')
                         ->with('success', 'Department created successfully.');
    }

    public function show(Department $department)
    {
        $department->load(['staff', 'appointments' => fn ($q) => $q->latest()->limit(10)]);
        $slots = $department->getAvailableSlots(today()->toDateString());

        return view('admin.departments.show', compact('department', 'slots'));
    }

    public function edit(Department $department)
    {
        return view('admin.departments.edit', compact('department'));
    }

    public function update(Request $request, Department $department)
    {
        $validated = $request->validate([
            'name'                     => 'required|string|max:100|unique:departments,name,' . $department->id,
            'code'                     => 'nullable|string|max:10|unique:departments,code,' . $department->id,
            'description'              => 'nullable|string|max:500',
            'working_start'            => 'required|date_format:H:i',
            'working_end'              => 'required|date_format:H:i|after:working_start',
            'slot_duration'            => 'required|integer|in:15,20,30,45,60',
            'max_appointments_per_day' => 'required|integer|min:1|max:100',
            'status'                   => 'boolean',
        ]);

        $validated['status'] = $request->boolean('status');

        $department->update($validated);

        return redirect()->route('admin.departments.index')
                         ->with('success', 'Department updated successfully.');
    }

    public function destroy(Department $department)
    {
        if ($department->appointments()->whereIn('status', ['pending', 'confirmed'])->exists()) {
            return back()->with('error', 'Cannot delete department with active appointments.');
        }

        $department->delete();

        return redirect()->route('admin.departments.index')
                         ->with('success', 'Department deleted.');
    }
}