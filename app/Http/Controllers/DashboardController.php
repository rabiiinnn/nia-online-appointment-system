<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Department;
use App\Models\Visitor;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $user = auth()->user();
        $adminDashboard = $user->isAdmin();
        $receptionistDashboard = $user->isReceptionist() && ! $adminDashboard;
        $employeeDashboard = ! $adminDashboard;
        $appointmentScope = Appointment::query()
            ->when($employeeDashboard, function ($query) use ($user, $receptionistDashboard) {
                $query->where(function ($query) use ($user, $receptionistDashboard) {
                    $query->where('user_id', $user->id);

                    if ($receptionistDashboard && $user->department_id) {
                        $query->orWhere('department_id', $user->department_id);
                    }
                });
            });

        $stats = [
            'assigned_total' => (clone $appointmentScope)->count(),
            'today_total' => (clone $appointmentScope)->today()->count(),
            'today_pending' => (clone $appointmentScope)->today()->where('status', 'pending')->count(),
            'today_confirmed' => (clone $appointmentScope)->today()->where('status', 'confirmed')->count(),
            'today_completed' => (clone $appointmentScope)->today()->where('status', 'completed')->count(),
            'month_total' => (clone $appointmentScope)->whereMonth('appointment_date', now()->month)->count(),
            'pending_total' => (clone $appointmentScope)->where('status', 'pending')->count(),
            'unassigned_total' => (clone $appointmentScope)->whereNull('user_id')->where('status', 'pending')->count(),
            'total_visitors' => $employeeDashboard
                ? (clone $appointmentScope)->distinct('visitor_id')->count('visitor_id')
                : Visitor::count(),
            'total_departments' => Department::active()->count(),
        ];

        $todayAppointments = Appointment::query()
            ->when($employeeDashboard, function ($query) use ($user, $receptionistDashboard) {
                $query->where(function ($query) use ($user, $receptionistDashboard) {
                    $query->where('user_id', $user->id);

                    if ($receptionistDashboard && $user->department_id) {
                        $query->orWhere('department_id', $user->department_id);
                    }
                });
            })
            ->today()
            ->with(['visitor', 'department', 'staff'])
            ->orderBy('appointment_time')
            ->get();

        $recentAppointments = Appointment::query()
            ->when($employeeDashboard, function ($query) use ($user, $receptionistDashboard) {
                $query->where(function ($query) use ($user, $receptionistDashboard) {
                    $query->where('user_id', $user->id);

                    if ($receptionistDashboard && $user->department_id) {
                        $query->orWhere('department_id', $user->department_id);
                    }
                });
            })
            ->with(['visitor', 'department', 'staff'])
            ->latest()
            ->limit(5)
            ->get();

        $departmentStats = Department::active()
            ->withCount(['appointments as today_count' => fn ($q) => $q->today()])
            ->withCount(['appointments as month_count' => fn ($q) => $q->whereMonth('appointment_date', now()->month)])
            ->orderByDesc('month_count')
            ->get();

        return view('dashboard', compact(
            'stats',
            'todayAppointments',
            'recentAppointments',
            'departmentStats',
            'adminDashboard',
            'receptionistDashboard',
            'employeeDashboard',
        ));
    }
}
