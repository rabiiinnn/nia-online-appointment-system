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
                    <p><strong>Current Employee:</strong> {{ $appointment->staff?->name ?? 'Not assigned' }}</p>
                </div>

                @if($canTransferDepartment)
                <form method="GET" action="{{ route('admin.appointments.forward', $appointment) }}" class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Forward To Department / Section
                    </label>

                    <select
                        name="department_id"
                        class="w-full border rounded-lg px-3 py-2 mb-4"
                        required
                        onchange="this.form.submit()"
                    >
                        <option value="">Select department</option>
                        @foreach($departments as $department)
                            <option value="{{ $department->id }}" @selected((string) $selectedDepartmentId === (string) $department->id)>
                                {{ $department->name }}
                            </option>
                        @endforeach
                    </select>
                    <p class="text-xs text-gray-500 mb-4">
                        Selecting a department refreshes the employee list below.
                    </p>
                </form>
                @else
                    <div class="mb-5 rounded-lg border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-900">
                        <p class="font-medium">Forward within {{ auth()->user()->department?->name ?? 'your department' }}</p>
                        <p class="mt-1 text-xs text-blue-700">Only a system administrator can transfer an appointment to another department.</p>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.appointments.forward.store', $appointment) }}">
                    @csrf
                    <input type="hidden" name="department_id" value="{{ $selectedDepartmentId }}">
                    @error('department_id') <p class="text-sm text-red-600 mb-4">{{ $message }}</p> @enderror

                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Forward To Employee
                    </label>

                    <select
                        name="user_id"
                        class="w-full border rounded-lg px-3 py-2 mb-4"
                        required
                        @disabled($users->isEmpty())
                    >
                        <option value="">
                            {{ $users->isEmpty() ? 'No active employees found for selected department' : 'Select officer, secretary, or employee' }}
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
                            Create an active employee in the selected department before forwarding this appointment.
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
