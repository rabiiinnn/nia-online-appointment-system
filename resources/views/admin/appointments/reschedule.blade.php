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

                    <x-appointment-slot-picker
                        :slots-url="route('admin.appointments.reschedule.slots', $appointment)"
                        :selected-date="old('appointment_date', $appointment->appointment_date->toDateString())"
                        :selected-time="old('appointment_time', '')"
                    />

                    <label class="block text-sm font-medium text-gray-700 mb-2 mt-6">Reason / Remarks</label>
                    <textarea
                        name="reason"
                        rows="5"
                        class="w-full border rounded-lg px-3 py-2 mb-4"
                        placeholder="Example: Requested time is unavailable for the Executive Director. Please attend at the revised time."
                        required
                    >{{ old('reason') }}</textarea>
                    @error('reason') <p class="text-sm text-red-600 mb-4">{{ $message }}</p> @enderror

                    <div class="flex items-center gap-3">
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-semibold">
                            Reschedule and Notify Visitor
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
