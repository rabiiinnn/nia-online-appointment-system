<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentNote;
use App\Models\Department;
use App\Models\Visitor;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $user = auth()->user();
        $adminDashboard = $user->isAdmin();
        $departmentAdminDashboard = $user->isDepartmentAdmin() && ! $adminDashboard;
        $receptionistDashboard = $user->isReceptionist() && ! $adminDashboard && ! $departmentAdminDashboard;
        $departmentScopedDashboard = $departmentAdminDashboard || $receptionistDashboard;
        $secretaryDashboard = $user->isSecretary() && ! $adminDashboard && ! $departmentScopedDashboard;
        $employeeDashboard = $user->isStaff() && ! $adminDashboard && ! $departmentScopedDashboard && ! $secretaryDashboard;
        $appointmentScope = Appointment::query()->accessibleBy($user);

        $stats = [
            'assigned_total' => (clone $appointmentScope)->count(),
            'today_total' => (clone $appointmentScope)->today()->count(),
            'today_pending' => (clone $appointmentScope)->today()->where('status', 'pending')->count(),
            'today_confirmed' => (clone $appointmentScope)->today()->where('status', 'confirmed')->count(),
            'today_completed' => (clone $appointmentScope)->today()->where('status', 'completed')->count(),
            'month_total' => (clone $appointmentScope)->whereMonth('appointment_date', now()->month)->count(),
            'pending_total' => (clone $appointmentScope)->where('status', 'pending')->count(),
            'unassigned_total' => (clone $appointmentScope)->whereNull('user_id')->where('status', 'pending')->count(),
            'total_visitors' => ! $adminDashboard
                ? (clone $appointmentScope)->distinct('visitor_id')->count('visitor_id')
                : Visitor::count(),
            'total_departments' => Department::active()->count(),
            'coordinated_officers' => $secretaryDashboard ? count($user->activeOfficerIds()) : 0,
            'follow_up_pending' => AppointmentNote::where('recipient_id', $user->id)->whereNull('completed_at')->count(),
        ];

        $todayAppointments = Appointment::query()
            ->accessibleBy($user)
            ->today()
            ->with(['visitor', 'department', 'staff'])
            ->orderBy('appointment_time')
            ->get();

        $recentAppointments = Appointment::query()
            ->accessibleBy($user)
            ->with(['visitor', 'department', 'staff'])
            ->latest()
            ->limit(5)
            ->get();

        $departmentStats = Department::active()
            ->when(! $adminDashboard && $user->department_id, fn ($query) => $query->where('id', $user->department_id))
            ->withCount(['appointments as today_count' => fn ($q) => $q->today()])
            ->withCount(['appointments as month_count' => fn ($q) => $q->whereMonth('appointment_date', now()->month)])
            ->orderByDesc('month_count')
            ->get();

        $followUps = AppointmentNote::with(['appointment.visitor', 'appointment.department', 'author'])
            ->where('recipient_id', $user->id)
            ->orderByRaw('completed_at is not null')
            ->orderBy('due_date')
            ->latest('created_at')
            ->limit(8)
            ->get();

        $coordinatedOfficers = $secretaryDashboard
            ? $user->secretaryOfficers()
                ->wherePivot('is_active', true)
                ->withCount(['appointments as upcoming_appointments_count' => fn ($query) => $query->upcoming()->whereIn('status', ['pending', 'confirmed', 'rescheduled'])])
                ->orderBy('name')
                ->get()
            : collect();

        return view('dashboard', compact(
            'stats',
            'todayAppointments',
            'recentAppointments',
            'departmentStats',
            'adminDashboard',
            'departmentAdminDashboard',
            'receptionistDashboard',
            'departmentScopedDashboard',
            'secretaryDashboard',
            'employeeDashboard',
            'followUps',
            'coordinatedOfficers',
        ));
    }
}
