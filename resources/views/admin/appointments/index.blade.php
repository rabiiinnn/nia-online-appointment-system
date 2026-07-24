{{-- resources/views/admin/appointments/index.blade.php --}}
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800">Appointments</h2>
            @can('create appointments')
            <a href="{{ route('admin.appointments.walkin') }}"
               class="px-4 py-2 border border-green-200 bg-green-50 text-green-700 text-sm font-medium rounded-lg hover:bg-green-100">
                Reception Walk-in
            </a>
            @endcan
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Filters --}}
            <form method="GET" class="bg-white rounded-xl border border-gray-100 shadow-sm p-4 mb-6">
                <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Code, name or phone…"
                           class="col-span-2 md:col-span-1 px-3 py-2 text-sm rounded-lg border border-gray-200 focus:outline-none focus:ring-2 focus:ring-blue-500">

                    <select name="status" class="px-3 py-2 text-sm rounded-lg border border-gray-200 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">All Statuses</option>
                        @foreach(['pending','confirmed','completed','cancelled','rescheduled','no_show'] as $s)
                        <option value="{{ $s }}" {{ request('status') == $s ? 'selected' : '' }}>{{ ucfirst(str_replace('_', '-', $s)) }}</option>
                        @endforeach
                    </select>

                    <select name="department_id" class="px-3 py-2 text-sm rounded-lg border border-gray-200 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">All Departments</option>
                        @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" {{ request('department_id') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                        @endforeach
                    </select>

                    <input type="date" name="date" value="{{ request('date') }}"
                           class="px-3 py-2 text-sm rounded-lg border border-gray-200 focus:outline-none focus:ring-2 focus:ring-blue-500">

                    <div class="flex gap-2">
                        <button type="submit" class="flex-1 px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700">Filter</button>
                        <a href="{{ route('admin.appointments.index') }}" class="px-3 py-2 border border-gray-200 text-gray-600 text-sm rounded-lg hover:bg-gray-50">Clear</a>
                    </div>
                </div>
            </form>

            {{-- Table --}}
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 border-b border-gray-100">
                        <tr>
                            <th class="text-left px-6 py-3 text-xs font-medium text-gray-500 uppercase tracking-wide">Code</th>
                            <th class="text-left px-4 py-3 text-xs font-medium text-gray-500 uppercase tracking-wide">Visitor</th>
                            <th class="text-left px-4 py-3 text-xs font-medium text-gray-500 uppercase tracking-wide">Department</th>
                            <th class="text-left px-4 py-3 text-xs font-medium text-gray-500 uppercase tracking-wide">Assigned Employee</th>
                            <th class="text-left px-4 py-3 text-xs font-medium text-gray-500 uppercase tracking-wide">Date & Time</th>
                            <th class="text-left px-4 py-3 text-xs font-medium text-gray-500 uppercase tracking-wide">Status</th>
                            <th class="text-left px-4 py-3 text-xs font-medium text-gray-500 uppercase tracking-wide">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($appointments as $apt)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-gray-600">{{ $apt->appointment_code }}</td>
                            <td class="px-4 py-3">
                                <p class="font-medium text-gray-800">{{ $apt->visitor->full_name }}</p>
                                <p class="text-gray-400 text-xs">{{ $apt->visitor->phone }}</p>
                            </td>
                            <td class="px-4 py-3 text-gray-600">{{ $apt->department->name }}</td>

                                <td class="px-4 py-3 text-gray-600">
                                    {{ $apt->staff?->name ?? 'Not Assigned' }}
                                </td>

                                <td class="px-4 py-3">
                                    <p class="text-gray-800">{{ $apt->appointment_date->format('d M Y') }}</p>
                                    <p class="text-gray-400 text-xs">
                                        {{ \Carbon\Carbon::parse($apt->appointment_time)->format('h:i A') }}
                                    </p>
                                </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $apt->getStatusBadgeClass() }}">
                                    {{ ucfirst(str_replace('_', '-', $apt->status)) }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('admin.appointments.show', $apt) }}" class="text-blue-600 hover:underline text-xs">View</a>

                                    @if(in_array($apt->status, ['pending', 'confirmed', 'rescheduled']) && $apt->user_id && (auth()->user()->can('edit appointments') || (auth()->user()->isStaff() && $apt->user_id === auth()->id())))
                                        <a href="{{ route('admin.appointments.forward', $apt) }}" class="text-indigo-600 hover:underline text-xs">Forward</a>
                                    @endif

                                    @if(in_array($apt->status, ['pending', 'confirmed', 'rescheduled']) && (auth()->user()->can('edit appointments') || (auth()->user()->isStaff() && $apt->user_id === auth()->id())))
                                        <a href="{{ route('admin.appointments.reschedule', $apt) }}" class="text-amber-600 hover:underline text-xs">Reschedule</a>
                                    @endif

                                    @if(in_array($apt->status, ['pending', 'rescheduled']))
                                        @can('edit appointments')
                                            <a href="{{ route('admin.appointments.assign', $apt) }}" class="text-purple-600 hover:underline text-xs">Assign</a>
                                        @endcan

                                        @can('confirm appointments')
                                            <form action="{{ route('admin.appointments.confirm', $apt) }}" method="POST" class="inline">
                                                @csrf
                                                <button class="text-green-600 hover:underline text-xs">
                                                    Confirm
                                                </button>
                                            </form>
                                        @endcan

                                        @can('cancel appointments')
                                            <form action="{{ route('admin.appointments.cancel', $apt) }}"
                                                method="POST"
                                                class="inline"
                                                onsubmit="return confirm('Reject this appointment?')">
                                                @csrf
                                                <input type="hidden" name="reason" value="Rejected by administrator">
                                                <button class="text-red-600 hover:underline text-xs">
                                                    Reject
                                                </button>
                                            </form>
                                        @endcan
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-12 text-gray-400">No appointments found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="px-6 py-4 border-t border-gray-50">
                    {{ $appointments->links() }}
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
