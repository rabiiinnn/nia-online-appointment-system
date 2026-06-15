<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800">
            Assign Officer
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
                        Assign Officer
                    </label>

                    <select
                        name="user_id"
                        class="w-full border rounded-lg px-3 py-2 mb-4"
                        required
                    >
                        <option value="">
                            Select Officer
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

                    <button
                        type="submit"
                        class="bg-blue-600 text-white px-4 py-2 rounded-lg"
                    >
                        Save Assignment
                    </button>
                </form>

            </div>

        </div>
    </div>
</x-app-layout>