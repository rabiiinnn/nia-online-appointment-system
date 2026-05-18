<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Department;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $user = auth()->user();

        $stats = [
            'today_total'      => Appointment::today()->count(),
            'today_pending'    => Appointment::today()->where('status', 'pending')->count(),
            'today_confirmed'  => Appointment::today()->where('status', 'confirmed')->count(),
            'today_completed'  => Appointment::today()->where('status', 'completed')->count(),
            'month_total'      => Appointment::whereMonth('appointment_date', now()->month)->count(),
            'total_visitors'   => Visitor::count(),
            'total_departments'=> Department::active()->count(),
        ];

        $todayAppointments = Appointment::today()
            ->with(['visitor', 'department', 'staff'])
            ->orderBy('appointment_time')
            ->get();

        $recentAppointments = Appointment::with(['visitor', 'department'])
            ->latest()
            ->limit(5)
            ->get();

        $departmentStats = Department::active()
            ->withCount(['appointments as today_count' => fn ($q) => $q->today()])
            ->withCount(['appointments as month_count' => fn ($q) => $q->whereMonth('appointment_date', now()->month)])
            ->get();

        return view('dashboard', compact(
            'stats',
            'todayAppointments',
            'recentAppointments',
            'departmentStats',
        ));
    }
}