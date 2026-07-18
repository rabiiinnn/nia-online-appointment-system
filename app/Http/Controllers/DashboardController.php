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
        $staffOnly = $user->isStaff() && ! $user->isAdmin() && ! $user->isReceptionist();
        $appointmentScope = Appointment::query()
            ->when($staffOnly, fn ($query) => $query->where('user_id', $user->id));

        $stats = [
            'assigned_total' => (clone $appointmentScope)->count(),
            'today_total' => (clone $appointmentScope)->today()->count(),
            'today_pending' => (clone $appointmentScope)->today()->where('status', 'pending')->count(),
            'today_confirmed' => (clone $appointmentScope)->today()->where('status', 'confirmed')->count(),
            'today_completed' => (clone $appointmentScope)->today()->where('status', 'completed')->count(),
            'month_total' => (clone $appointmentScope)->whereMonth('appointment_date', now()->month)->count(),
            'pending_total' => (clone $appointmentScope)->where('status', 'pending')->count(),
            'unassigned_total' => (clone $appointmentScope)->whereNull('user_id')->where('status', 'pending')->count(),
            'total_visitors' => $staffOnly
                ? (clone $appointmentScope)->distinct('visitor_id')->count('visitor_id')
                : Visitor::count(),
            'total_departments' => Department::active()->count(),
        ];

        $todayAppointments = Appointment::query()
            ->when($staffOnly, fn ($query) => $query->where('user_id', $user->id))
            ->today()
            ->with(['visitor', 'department', 'staff'])
            ->orderBy('appointment_time')
            ->get();

        $recentAppointments = Appointment::query()
            ->when($staffOnly, fn ($query) => $query->where('user_id', $user->id))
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
            'staffOnly',
        ));
    }
}
