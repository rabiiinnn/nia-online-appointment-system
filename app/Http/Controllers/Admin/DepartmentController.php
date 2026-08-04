<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Services\SystemAuditService;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    public function __construct(private readonly SystemAuditService $audit)
    {
        $this->middleware(function ($request, $next) {
            abort_unless($request->user()?->isAdmin(), 403);

            return $next($request);
        });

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
            'name' => 'required|string|max:100|unique:departments',
            'code' => 'nullable|string|max:10|unique:departments',
            'description' => 'nullable|string|max:500',
            'working_start' => 'required|date_format:H:i',
            'working_end' => 'required|date_format:H:i|after:working_start',
            'slot_duration' => 'required|integer|in:15,20,30,45,60',
            'max_appointments_per_day' => 'required|integer|min:1|max:100',
            'status' => 'boolean',
        ]);

        $validated['code'] = strtoupper($validated['code'] ?? '');
        $validated['status'] = $request->boolean('status', true);

        $department = Department::create($validated);

        $this->audit->record(
            $request,
            'department_created',
            "Department {$department->name} was created.",
            $department,
            null,
            $department->only($department->getFillable())
        );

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
            'name' => 'required|string|max:100|unique:departments,name,'.$department->id,
            'code' => 'nullable|string|max:10|unique:departments,code,'.$department->id,
            'description' => 'nullable|string|max:500',
            'working_start' => 'required|date_format:H:i',
            'working_end' => 'required|date_format:H:i|after:working_start',
            'slot_duration' => 'required|integer|in:15,20,30,45,60',
            'max_appointments_per_day' => 'required|integer|min:1|max:100',
            'status' => 'boolean',
        ]);

        $validated['status'] = $request->boolean('status');

        $before = $department->only($department->getFillable());
        $department->update($validated);

        $this->audit->record(
            $request,
            'department_updated',
            "Department {$department->name} configuration was updated.",
            $department,
            $before,
            $department->fresh()->only($department->getFillable())
        );

        return redirect()->route('admin.departments.index')
            ->with('success', 'Department updated successfully.');
    }

    public function destroy(Request $request, Department $department)
    {
        if ($department->appointments()->exists() || $department->staff()->exists()) {
            $before = $department->only($department->getFillable());
            $department->update(['status' => false]);

            $this->audit->record(
                $request,
                'department_deactivated',
                "Department {$department->name} was deactivated; historical records were retained.",
                $department,
                $before,
                $department->fresh()->only($department->getFillable())
            );

            return back()->with('warning', 'Department deactivated instead of deleted because it has employee or appointment history. Existing records were preserved.');
        }

        $before = $department->only($department->getFillable());
        $departmentName = $department->name;
        $departmentId = $department->id;
        $department->delete();

        $this->audit->record(
            $request,
            'department_deleted',
            "Unused department {$departmentName} was deleted.",
            null,
            [...$before, 'id' => $departmentId],
            null
        );

        return redirect()->route('admin.departments.index')
            ->with('success', 'Department deleted.');
    }
}
