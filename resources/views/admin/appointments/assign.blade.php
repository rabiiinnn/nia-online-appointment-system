<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800">
            Assign Employee
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto px-4">

            <div class="bg-white rounded-xl shadow-sm p-6">

                <h3 class="text-lg font-semibold mb-4">
                    Appointment {{ $appointment->appointment_code }}
                </h3>

                <p class="mb-2">
                    <strong>Visitor:</strong>
                    {{ $appointment->visitor->full_name }}
                </p>

                <p class="mb-6">
                    <strong>Department:</strong>
                    {{ $appointment->department->name }}
                </p>

                <form method="POST"
                      action="{{ route('admin.appointments.assign.store', $appointment) }}">
                    @csrf

                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Assign Employee
                    </label>

                    <select
                        name="user_id"
                        class="w-full border rounded-lg px-3 py-2 mb-4"
                        required
                        @disabled($users->isEmpty())
                    >
                        <option value="">
                            {{ $users->isEmpty() ? 'No active employees found for this department' : 'Select employee' }}
                        </option>

                        @foreach($users as $user)
                     <option value="{{ $user->id }}">
                    {{ $user->name }}
                    @if($user->designation)
                        ({{ $user->designation }})
                    @endif
</option>
                        @endforeach
                    </select>

                    @if($users->isEmpty())
                        <div class="mb-4 rounded-lg border border-yellow-200 bg-yellow-50 px-4 py-3 text-sm text-yellow-800">
                            Create an active employee in the {{ $appointment->department->name }} department before assigning this appointment.
                        </div>
                    @endif

                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Remarks for Employee
                    </label>

                    <textarea
                        name="remarks"
                        rows="4"
                        class="w-full border rounded-lg px-3 py-2 mb-4"
                        placeholder="Example: Please review this request and confirm only if the agenda fits your schedule."
                    >{{ old('remarks') }}</textarea>
                    @error('remarks') <p class="text-sm text-red-600 mb-4">{{ $message }}</p> @enderror

                    <button
                        type="submit"
                        class="bg-blue-600 text-white px-4 py-2 rounded-lg"
                        @disabled($users->isEmpty())
                    >
                        Save Assignment
                    </button>
                </form>

            </div>

        </div>
    </div>
</x-app-layout>
