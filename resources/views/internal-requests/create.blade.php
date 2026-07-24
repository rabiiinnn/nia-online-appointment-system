<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-gray-800">New Internal Request</h2>
            <p class="text-sm text-gray-500">Request a meeting with another department or a specific employee.</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="rounded-xl border bg-white shadow-sm">
                @if($errors->any())
                    <div class="m-6 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                        <ul class="list-disc list-inside">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('internal-requests.store') }}" class="p-6 space-y-5">
                    @csrf

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Target Department *</label>
                            <select name="target_department_id" id="target_department_id" required class="w-full rounded-lg border-gray-300">
                                <option value="">Select department</option>
                                @foreach($departments as $department)
                                    <option value="{{ $department->id }}" @selected(old('target_department_id') == $department->id)>
                                        {{ $department->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Target Employee</label>
                            <select name="target_user_id" id="target_user_id" class="w-full rounded-lg border-gray-300">
                                <option value="">Department desk / secretary</option>
                                @foreach($employees as $employee)
                                    <option value="{{ $employee->id }}" data-department="{{ $employee->department_id }}" @selected(old('target_user_id') == $employee->id)>
                                        {{ $employee->name }}{{ $employee->designation ? ' - '.$employee->designation : '' }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="text-xs text-gray-500 mt-1">Leave blank if the department admin/secretary should decide who handles it.</p>
                        </div>
                    </div>

                    <div class="grid gap-4 md:grid-cols-3">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Preferred Date *</label>
                            <input type="date" name="meeting_date" value="{{ old('meeting_date') }}" min="{{ today()->toDateString() }}" required class="w-full rounded-lg border-gray-300">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Preferred Time</label>
                            <input type="time" name="meeting_time" value="{{ old('meeting_time') }}" class="w-full rounded-lg border-gray-300">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Priority *</label>
                            <select name="priority" required class="w-full rounded-lg border-gray-300">
                                <option value="normal" @selected(old('priority', 'normal') === 'normal')>Normal</option>
                                <option value="high" @selected(old('priority') === 'high')>High</option>
                                <option value="urgent" @selected(old('priority') === 'urgent')>Urgent</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Subject *</label>
                        <input type="text" name="subject" value="{{ old('subject') }}" maxlength="255" required class="w-full rounded-lg border-gray-300">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Agenda / Reason *</label>
                        <textarea name="agenda" rows="5" maxlength="1500" required class="w-full rounded-lg border-gray-300">{{ old('agenda') }}</textarea>
                    </div>

                    <div class="flex items-center justify-between border-t pt-5">
                        <a href="{{ route('internal-requests.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Cancel</a>
                        <button class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                            Send Request
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        const departmentSelect = document.getElementById('target_department_id');
        const employeeSelect = document.getElementById('target_user_id');
        const employeeOptions = Array.from(employeeSelect.options);

        function filterEmployees() {
            const departmentId = departmentSelect.value;
            employeeSelect.innerHTML = '';
            employeeOptions.forEach((option) => {
                if (!option.value || !departmentId || option.dataset.department === departmentId) {
                    employeeSelect.appendChild(option);
                }
            });
        }

        departmentSelect.addEventListener('change', filterEmployees);
        filterEmployees();
    </script>
</x-app-layout>
