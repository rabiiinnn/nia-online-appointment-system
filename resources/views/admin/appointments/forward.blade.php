<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800">Forward Appointment</h2>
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
                    <p><strong>Current Officer:</strong> {{ $appointment->staff?->name ?? 'Not assigned' }}</p>
                </div>

                <form method="POST" action="{{ route('admin.appointments.forward.store', $appointment) }}">
                    @csrf

                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Forward To
                    </label>

                    <select
                        name="user_id"
                        class="w-full border rounded-lg px-3 py-2 mb-4"
                        required
                        @disabled($users->isEmpty())
                    >
                        <option value="">
                            {{ $users->isEmpty() ? 'No other active staff found for this department' : 'Select officer, secretary, or staff' }}
                        </option>

                        @foreach($users as $user)
                            <option value="{{ $user->id }}" @selected(old('user_id') == $user->id)>
                                {{ $user->name }}
                                @if($user->designation)
                                    ({{ $user->designation }})
                                @endif
                            </option>
                        @endforeach
                    </select>
                    @error('user_id') <p class="text-sm text-red-600 mb-4">{{ $message }}</p> @enderror

                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Forward Remarks
                    </label>

                    <textarea
                        name="remarks"
                        rows="5"
                        class="w-full border rounded-lg px-3 py-2 mb-4"
                        placeholder="Example: Please review this request because it relates to licensing policy."
                        required
                    >{{ old('remarks') }}</textarea>
                    @error('remarks') <p class="text-sm text-red-600 mb-4">{{ $message }}</p> @enderror

                    @if($users->isEmpty())
                        <div class="mb-4 rounded-lg border border-yellow-200 bg-yellow-50 px-4 py-3 text-sm text-yellow-800">
                            Create another active staff/secretary user in {{ $appointment->department->name }} before forwarding this appointment.
                        </div>
                    @endif

                    <div class="flex items-center gap-3">
                        <button
                            type="submit"
                            class="bg-blue-600 text-white px-4 py-2 rounded-lg"
                            @disabled($users->isEmpty())
                        >
                            Forward Appointment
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
