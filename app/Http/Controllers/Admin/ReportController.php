<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Department;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless($request->user()?->isAdmin() || $request->user()?->isDepartmentAdmin(), 403);

            return $next($request);
        });
    }

    public function __invoke(Request $request)
    {
        abort_unless($request->user()->can('view reports'), 403);

        $query = Appointment::with(['visitor', 'department', 'staff'])
            ->latest('appointment_date');

        if ($request->user()->isDepartmentAdmin()) {
            $query->where('department_id', $request->user()->department_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('department_id') && $request->user()->isAdmin()) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('appointment_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('appointment_date', '<=', $request->date_to);
        }

        $summaryQuery = clone $query;
        $summary = [
            'total' => (clone $summaryQuery)->count(),
            'pending' => (clone $summaryQuery)->where('status', 'pending')->count(),
            'confirmed' => (clone $summaryQuery)->where('status', 'confirmed')->count(),
            'completed' => (clone $summaryQuery)->where('status', 'completed')->count(),
            'cancelled' => (clone $summaryQuery)->where('status', 'cancelled')->count(),
            'no_show' => (clone $summaryQuery)->where('status', 'no_show')->count(),
        ];

        $appointments = $query->paginate(25)->withQueryString();
        $departments = Department::active()
            ->when($request->user()->isDepartmentAdmin(), fn ($query) => $query->where('id', $request->user()->department_id))
            ->orderBy('name')
            ->get();

        return view('admin.reports.index', compact('appointments', 'departments', 'summary'));
    }
}
