<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800">Reschedule Appointment</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto px-4">
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h3 class="text-lg font-semibold mb-4">
                    Appointment {{ $appointment->appointment_code }}
                </h3>

                <div class="mb-6 text-sm text-gray-700 space-y-2">
                    <p><strong>Visitor:</strong> {{ $appointment->visitor->full_name }}</p>
                    <p><strong>Department:</strong> {{ $appointment->department->name }}</p>
                    <p>
                        <strong>Current Schedule:</strong>
                        {{ $appointment->appointment_date->format('d M Y') }},
                        {{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}
                    </p>
                </div>

                <form method="POST" action="{{ route('admin.appointments.reschedule.store', $appointment) }}">
                    @csrf

                    <div class="grid md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">New Date</label>
                            <input
                                type="date"
                                name="appointment_date"
                                value="{{ old('appointment_date', $appointment->appointment_date->toDateString()) }}"
                                class="w-full border rounded-lg px-3 py-2 mb-4"
                                required
                            >
                            @error('appointment_date') <p class="text-sm text-red-600 mb-4">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">New Time</label>
                            <input
                                type="time"
                                name="appointment_time"
                                value="{{ old('appointment_time', \Carbon\Carbon::parse($appointment->appointment_time)->format('H:i')) }}"
                                class="w-full border rounded-lg px-3 py-2 mb-4"
                                required
                            >
                            @error('appointment_time') <p class="text-sm text-red-600 mb-4">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <label class="block text-sm font-medium text-gray-700 mb-2">Reason / Remarks</label>
                    <textarea
                        name="reason"
                        rows="5"
                        class="w-full border rounded-lg px-3 py-2 mb-4"
                        placeholder="Example: Requested time is unavailable for the Executive Director. Please attend at the revised time."
                        required
                    >{{ old('reason') }}</textarea>
                    @error('reason') <p class="text-sm text-red-600 mb-4">{{ $message }}</p> @enderror

                    <div class="flex items-center gap-3">
                        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg">
                            Save Reschedule
                        </button>

                        <a href="{{ route('admin.appointments.show', $appointment) }}" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
