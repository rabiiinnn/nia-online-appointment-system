
<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between">
            <div>
                <h2 class="text-3xl font-bold bg-gradient-to-r from-blue-600 to-indigo-600 bg-clip-text text-transparent">
                    {{ $adminDashboard ? 'NIA Smart Dashboard' : ($departmentAdminDashboard ? 'Department Admin Dashboard' : ($receptionistDashboard ? 'Reception Dashboard' : ($secretaryDashboard ? 'Executive Secretary Dashboard' : 'Officer Dashboard'))) }}
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    {{ $adminDashboard ? 'Nepal Insurance Authority Appointment Management System' : ($departmentAdminDashboard ? 'Appointments, employees, and decisions for your department' : ($receptionistDashboard ? 'Visitor intake, department queues, check-in, and general scheduling' : ($secretaryDashboard ? 'Coordinate only your assigned officers, prepare briefings, schedules, and follow-up' : 'Review your own meetings, private preparation notes, outcomes, and decisions'))) }}
                </p>
            </div>

            <div class="mt-3 md:mt-0">
                <span class="px-4 py-2 rounded-full bg-blue-50 text-blue-700 text-sm font-medium shadow">
                    {{ auth()->user()->roles->pluck('name')->map(fn($role) => ucfirst($role))->join(', ') ?: 'User' }}
                </span>
            </div>
        </div>
    </x-slot>

    <div class="py-8 bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-50 min-h-screen">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Quick Actions --}}
            <div class="flex flex-wrap gap-3 mb-6">

                @can('view appointments')
                    <a href="{{ route('admin.appointments.index') }}"
                       class="px-5 py-3 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 text-white font-medium shadow-lg hover:scale-105 transition">
                        {{ $adminDashboard ? 'Manage Appointments' : ($departmentAdminDashboard ? 'Department Appointments' : ($receptionistDashboard ? 'Appointment Desk' : ($secretaryDashboard ? 'Meetings I Coordinate' : 'My Meetings'))) }}
                    </a>
                @endcan

                <a href="{{ route('internal-requests.create') }}"
                   class="px-5 py-3 rounded-xl bg-gradient-to-r from-green-500 to-emerald-600 text-white font-medium shadow-lg hover:scale-105 transition">
                    New Internal Request
                </a>

                @can('manage own availability')
                    <a href="{{ route('availability.index') }}"
                       class="px-5 py-3 rounded-xl bg-white text-indigo-700 font-medium shadow-lg ring-1 ring-indigo-100 hover:bg-indigo-50 transition">
                        My Availability
                    </a>
                @endcan

                @can('view appointments')
                    <a href="{{ route('admin.appointments.verify') }}"
                       class="px-5 py-3 rounded-xl bg-white text-blue-700 font-medium shadow-lg ring-1 ring-blue-100 hover:bg-blue-50 transition">
                        Verify QR / Code
                    </a>
                @endcan

                @if($adminDashboard)
                    <a href="{{ route('admin.departments.index') }}"
                       class="px-5 py-3 rounded-xl bg-gradient-to-r from-purple-500 to-pink-600 text-white font-medium shadow-lg hover:scale-105 transition">
                        Departments
                    </a>
                @endif

                @if($departmentAdminDashboard)
                    <a href="{{ route('admin.users.index') }}"
                       class="px-5 py-3 rounded-xl bg-gradient-to-r from-purple-500 to-pink-600 text-white font-medium shadow-lg hover:scale-105 transition">
                        Department Employees
                    </a>
                @endif

            </div>

            @if(! $adminDashboard && $stats['pending_total'] > 0)
                <div class="mb-6 rounded-xl border border-yellow-200 bg-yellow-50 px-5 py-4 text-yellow-900 shadow-sm">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="font-semibold">Pending appointment review</p>
                            <p class="text-sm">
                                {{ $stats['pending_total'] }} appointment{{ $stats['pending_total'] === 1 ? '' : 's' }} need your review. Open the appointment, add remarks, then confirm, reject, forward, or reschedule.
                            </p>
                        </div>
                        <a href="{{ route('admin.appointments.index', ['status' => 'pending']) }}"
                           class="inline-flex items-center justify-center rounded-lg bg-yellow-600 px-4 py-2 text-sm font-medium text-white hover:bg-yellow-700">
                            Review Now
                        </a>
                    </div>
                </div>
            @endif

            {{-- KPI Cards --}}
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">

                <div class="bg-white/80 backdrop-blur-md shadow-xl rounded-2xl p-6 hover:-translate-y-1 hover:shadow-2xl transition-all duration-300">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Today's Appointments</p>
                            <h3 class="text-4xl font-bold text-blue-600 mt-2">
                                {{ $stats['today_total'] }}
                            </h3>
                        </div>
                        <div class="text-sm font-semibold text-blue-600">TODAY</div>
                    </div>
                </div>

                <div class="bg-white/80 backdrop-blur-md shadow-xl rounded-2xl p-6 hover:-translate-y-1 hover:shadow-2xl transition-all duration-300">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Pending</p>
                            <h3 class="text-4xl font-bold text-yellow-500 mt-2">
                                {{ $stats['today_pending'] }}
                            </h3>
                        </div>
                        <div class="text-sm font-semibold text-yellow-600">PENDING</div>
                    </div>
                </div>

                <div class="bg-white/80 backdrop-blur-md shadow-xl rounded-2xl p-6 hover:-translate-y-1 hover:shadow-2xl transition-all duration-300">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Confirmed</p>
                            <h3 class="text-4xl font-bold text-green-600 mt-2">
                                {{ $stats['today_confirmed'] }}
                            </h3>
                        </div>
                        <div class="text-sm font-semibold text-green-600">CONFIRMED</div>
                    </div>
                </div>

                <div class="bg-white/80 backdrop-blur-md shadow-xl rounded-2xl p-6 hover:-translate-y-1 hover:shadow-2xl transition-all duration-300">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Completed</p>
                            <h3 class="text-4xl font-bold text-purple-600 mt-2">
                                {{ $stats['today_completed'] }}
                            </h3>
                        </div>
                        <div class="text-sm font-semibold text-purple-600">DONE</div>
                    </div>
                </div>

            </div>

            {{-- Secondary Stats --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">

                <div class="bg-white/80 backdrop-blur-md shadow-xl rounded-2xl p-6">
                    <p class="text-sm text-gray-500">{{ $adminDashboard ? 'This Month' : ($employeeDashboard ? 'My Meetings' : ($secretaryDashboard ? 'Meetings I Coordinate' : 'Department Appointments')) }}</p>
                    <h3 class="text-4xl font-bold mt-2 text-indigo-600">
                        {{ ! $adminDashboard ? $stats['assigned_total'] : $stats['month_total'] }}
                    </h3>
                </div>

                <div class="bg-white/80 backdrop-blur-md shadow-xl rounded-2xl p-6">
                    <p class="text-sm text-gray-500">{{ $adminDashboard ? 'Total Visitors' : ($employeeDashboard ? 'My Visitors' : ($secretaryDashboard ? 'Coordinated Visitors' : 'Department Visitors')) }}</p>
                    <h3 class="text-4xl font-bold mt-2 text-emerald-600">
                        {{ $stats['total_visitors'] }}
                    </h3>
                </div>

                <div class="bg-white/80 backdrop-blur-md shadow-xl rounded-2xl p-6">
                    <p class="text-sm text-gray-500">{{ ! $adminDashboard ? ($secretaryDashboard ? 'Assigned Officers' : 'Pending Review') : 'Departments' }}</p>
                    <h3 class="text-4xl font-bold mt-2 text-pink-600">
                        {{ ! $adminDashboard ? ($secretaryDashboard ? $stats['coordinated_officers'] : $stats['pending_total']) : $stats['total_departments'] }}
                    </h3>
                </div>

            </div>

            {{-- Operational Insights --}}
            <div class="bg-gradient-to-r from-indigo-600 to-blue-700 text-white rounded-3xl shadow-2xl p-6 mb-6">
                <div class="flex items-center justify-between">
                    <h3 class="text-xl font-bold">
                        {{ $adminDashboard ? 'Operational Insights' : ($departmentAdminDashboard ? 'Department Work Summary' : ($secretaryDashboard ? 'Coordination Summary' : 'My Work Summary')) }}
                    </h3>

                    <span class="bg-white/20 px-3 py-1 rounded-full text-xs">
                        Live Summary
                    </span>
                </div>

                <div class="grid md:grid-cols-3 gap-4 mt-5">

                    <div class="bg-white/10 rounded-xl p-4 backdrop-blur">
                        <p class="text-sm opacity-80">{{ $adminDashboard ? 'Most Active Department' : 'My Department' }}</p>
                        <h4 class="text-lg font-bold">
                            {{ $adminDashboard ? ($departmentStats->first()?->name ?? 'N/A') : (auth()->user()->department?->name ?? 'N/A') }}
                        </h4>
                    </div>

                    <div class="bg-white/10 rounded-xl p-4 backdrop-blur">
                        <p class="text-sm opacity-80">{{ $adminDashboard ? 'Monthly Demand' : ($departmentAdminDashboard ? 'Department Monthly Appointments' : ($secretaryDashboard ? 'Monthly Coordinated Meetings' : 'My Monthly Meetings')) }}</p>
                        <h4 class="text-lg font-bold">
                            {{ $stats['month_total'] }} Appointments
                        </h4>
                    </div>

                    <div class="bg-white/10 rounded-xl p-4 backdrop-blur">
                        <p class="text-sm opacity-80">Pending Requests</p>
                        <h4 class="text-lg font-bold">
                            {{ $stats['pending_total'] }}
                        </h4>
                    </div>

                </div>

                @if($adminDashboard || $departmentAdminDashboard || $receptionistDashboard)
                    <div class="mt-4 rounded-xl bg-white/10 p-4 text-sm">
                        <span class="font-semibold">{{ $stats['unassigned_total'] }}</span>
                        pending appointment{{ $stats['unassigned_total'] === 1 ? '' : 's' }} still need officer assignment.
                    </div>
                @endif
            </div>

            @if($secretaryDashboard)
                <section class="mb-6 overflow-hidden rounded-3xl bg-white/90 shadow-xl ring-1 ring-indigo-100">
                    <div class="flex items-center justify-between bg-indigo-700 px-6 py-4 text-white">
                        <div>
                            <h3 class="text-lg font-bold">My Assigned Officers</h3>
                            <p class="text-sm text-indigo-100">Your access is limited to these officers’ meetings.</p>
                        </div>
                        <span class="rounded-full bg-white/15 px-3 py-1 text-xs">{{ $coordinatedOfficers->count() }} active</span>
                    </div>
                    <div class="grid gap-4 p-6 md:grid-cols-2 lg:grid-cols-3">
                        @forelse($coordinatedOfficers as $officer)
                            <div class="rounded-2xl border border-gray-100 p-4">
                                <p class="font-semibold text-gray-900">{{ $officer->name }}</p>
                                <p class="text-sm text-gray-500">{{ $officer->designation ?: 'Officer' }}</p>
                                <p class="mt-3 text-sm font-medium text-indigo-700">{{ $officer->upcoming_appointments_count }} upcoming meeting{{ $officer->upcoming_appointments_count === 1 ? '' : 's' }}</p>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500 md:col-span-3">No officer assignment is active. Ask the administrator to link this secretary account to an officer.</p>
                        @endforelse
                    </div>
                </section>
            @endif

            @if($followUps->isNotEmpty())
                <section class="mb-6 overflow-hidden rounded-3xl bg-white/90 shadow-xl ring-1 ring-emerald-100">
                    <div class="bg-emerald-700 px-6 py-4 text-white">
                        <h3 class="text-lg font-bold">My Follow-up Actions</h3>
                        <p class="text-sm text-emerald-100">Tasks are separate from appointment ownership.</p>
                    </div>
                    <div class="divide-y divide-gray-100">
                        @foreach($followUps as $followUp)
                            <div class="flex flex-col gap-3 px-6 py-4 md:flex-row md:items-center md:justify-between {{ $followUp->completed_at ? 'bg-gray-50 opacity-70' : '' }}">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="font-medium text-gray-900">{{ $followUp->appointment?->appointment_code }} · {{ $followUp->appointment?->visitor?->full_name }}</p>
                                        @if($followUp->completed_at)
                                            <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs text-green-700">Completed</span>
                                        @elseif($followUp->due_date)
                                            <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-800">Due {{ $followUp->due_date->format('d M Y') }}</span>
                                        @endif
                                    </div>
                                    <p class="mt-1 text-sm text-gray-700">{{ $followUp->body }}</p>
                                    <p class="mt-1 text-xs text-gray-500">Assigned by {{ $followUp->author?->name ?? 'System' }}</p>
                                </div>
                                @unless($followUp->completed_at)
                                    <form method="POST" action="{{ route('admin.appointments.notes.complete', $followUp) }}">
                                        @csrf
                                        <button class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700">Mark complete</button>
                                    </form>
                                @endunless
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- Recent Appointments --}}
            <div class="bg-white/80 backdrop-blur-md shadow-2xl rounded-3xl overflow-hidden mb-6">

                <div class="bg-gradient-to-r from-blue-600 to-indigo-600 p-5">
                    <h3 class="font-bold text-xl text-white">
                        {{ $adminDashboard ? 'Recent Appointments' : ($employeeDashboard ? 'My Meetings' : ($secretaryDashboard ? 'Meetings I Coordinate' : 'Department Appointments')) }}
                    </h3>
                </div>

                <div class="overflow-x-auto">

                    <table class="w-full">

                        <thead class="bg-gray-100">
                            <tr>
                                <th class="p-4 text-left">Code</th>
                                <th class="p-4 text-left">Visitor</th>
                                <th class="p-4 text-left">Department</th>
                                <th class="p-4 text-left">Assigned Employee</th>
                                <th class="p-4 text-left">Status</th>
                                <th class="p-4 text-left">Action</th>
                            </tr>
                        </thead>

                        <tbody>

                        @forelse($recentAppointments as $appointment)

                            <tr class="border-t hover:bg-blue-50 transition">

                                <td class="p-4 font-medium">
                                    {{ $appointment->appointment_code }}
                                </td>

                                <td class="p-4">
                                    {{ $appointment->visitor->full_name ?? '-' }}
                                </td>

                                <td class="p-4">
                                    {{ $appointment->department->name ?? '-' }}
                                </td>

                                <td class="p-4">
                                    {{ $appointment->staff?->name ?? 'Not assigned' }}
                                </td>

                                <td class="p-4">

                                    @if($appointment->status == 'pending')
                                        <span class="px-3 py-1 rounded-full text-xs bg-yellow-100 text-yellow-700">
                                            Pending
                                        </span>
                                    @elseif($appointment->status == 'confirmed')
                                        <span class="px-3 py-1 rounded-full text-xs bg-green-100 text-green-700">
                                            Confirmed
                                        </span>
                                    @elseif($appointment->status == 'completed')
                                        <span class="px-3 py-1 rounded-full text-xs bg-blue-100 text-blue-700">
                                            Completed
                                        </span>
                                    @else
                                        <span class="px-3 py-1 rounded-full text-xs bg-gray-100 text-gray-700">
                                            {{ ucfirst($appointment->status) }}
                                        </span>
                                    @endif

                                </td>

                                <td class="p-4">
                                    <a href="{{ route('admin.appointments.show', $appointment) }}" class="text-sm text-blue-600 hover:underline">
                                        {{ ! $adminDashboard && in_array($appointment->status, ['pending', 'rescheduled']) ? 'Review' : 'View' }}
                                    </a>
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="6" class="p-6 text-center text-gray-500">
                                    No appointments found.
                                </td>
                            </tr>

                        @endforelse

                        </tbody>

                    </table>

                </div>
            </div>

            @if($adminDashboard)
                {{-- Department Statistics --}}
                <div class="bg-white/80 backdrop-blur-md shadow-2xl rounded-3xl overflow-hidden">

                    <div class="bg-gradient-to-r from-purple-600 to-pink-600 p-5">
                        <h3 class="font-bold text-xl text-white">
                            Department Statistics
                        </h3>
                    </div>

                    <div class="overflow-x-auto">

                        <table class="w-full">

                            <thead class="bg-gray-100">
                                <tr>
                                    <th class="p-4 text-left">Department</th>
                                    <th class="p-4 text-left">Today</th>
                                    <th class="p-4 text-left">This Month</th>
                                </tr>
                            </thead>

                            <tbody>

                            @forelse($departmentStats as $department)

                                <tr class="border-t hover:bg-purple-50 transition">

                                    <td class="p-4 font-medium">
                                        {{ $department->name }}
                                    </td>

                                    <td class="p-4">
                                        {{ $department->today_count }}
                                    </td>

                                    <td class="p-4">
                                        {{ $department->month_count }}
                                    </td>

                                </tr>

                            @empty

                                <tr>
                                    <td colspan="3" class="p-6 text-center text-gray-500">
                                        No department data available.
                                    </td>
                                </tr>

                            @endforelse

                            </tbody>

                        </table>

                    </div>

                </div>
            @else
                {{-- Employee Schedule --}}
                <div class="bg-white/80 backdrop-blur-md shadow-2xl rounded-3xl overflow-hidden">

                    <div class="bg-gradient-to-r from-purple-600 to-pink-600 p-5">
                        <h3 class="font-bold text-xl text-white">
                            Today's Schedule
                        </h3>
                    </div>

                    <div class="overflow-x-auto">

                        <table class="w-full">

                            <thead class="bg-gray-100">
                                <tr>
                                    <th class="p-4 text-left">Time</th>
                                    <th class="p-4 text-left">Visitor</th>
                                    <th class="p-4 text-left">Department</th>
                                    <th class="p-4 text-left">Status</th>
                                    <th class="p-4 text-left">Action</th>
                                </tr>
                            </thead>

                            <tbody>

                            @forelse($todayAppointments as $appointment)

                                <tr class="border-t hover:bg-purple-50 transition">

                                    <td class="p-4 font-medium">
                                        {{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}
                                    </td>

                                    <td class="p-4">
                                        {{ $appointment->visitor->full_name ?? '-' }}
                                    </td>

                                    <td class="p-4">
                                        {{ $appointment->department->name ?? '-' }}
                                    </td>

                                    <td class="p-4">
                                        <span class="px-3 py-1 rounded-full text-xs {{ $appointment->getStatusBadgeClass() }}">
                                            {{ ucfirst(str_replace('_', '-', $appointment->status)) }}
                                        </span>
                                    </td>

                                    <td class="p-4">
                                        <a href="{{ route('admin.appointments.show', $appointment) }}" class="text-sm text-blue-600 hover:underline">
                                            {{ in_array($appointment->status, ['pending', 'rescheduled']) ? 'Review' : 'View' }}
                                        </a>
                                    </td>

                                </tr>

                            @empty

                                <tr>
                                    <td colspan="5" class="p-6 text-center text-gray-500">
                                        No appointments scheduled for today.
                                    </td>
                                </tr>

                            @endforelse

                            </tbody>

                        </table>

                    </div>

                </div>
            @endif

        </div>
    </div>
</x-app-layout>
