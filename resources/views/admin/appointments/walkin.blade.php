<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-gray-800">Register Walk-in Appointment</h2>
            <p class="text-sm text-gray-500">Create a confirmed same-day appointment from the reception desk.</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100">
                    <h3 class="font-semibold text-gray-900">Visitor and Appointment Details</h3>
                    <p class="text-sm text-gray-500 mt-1">Today: {{ today()->format('d M Y') }}</p>
                </div>

                @if($errors->any())
                    <div class="mx-6 mt-4 bg-red-50 border border-red-200 text-red-700 rounded-lg p-4">
                        <ul class="list-disc list-inside text-sm">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.appointments.walkin.store') }}" class="p-6 space-y-5">
                    @csrf

                    <div class="grid md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Full Name *</label>
                            <input type="text" name="full_name" value="{{ old('full_name') }}" required
                                   class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Phone *</label>
                            <input type="tel" name="phone" value="{{ old('phone') }}" required placeholder="98XXXXXXXX"
                                   class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                            <input type="email" name="email" value="{{ old('email') }}"
                                   class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Department *</label>
                            <select name="department_id" id="department_id" required
                                    class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                                <option value="">Select department</option>
                                @foreach($departments as $department)
                                    <option value="{{ $department->id }}" {{ old('department_id') == $department->id ? 'selected' : '' }}>
                                        {{ $department->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Available Time Slot *</label>
                        <div id="slot-loading" class="hidden text-sm text-gray-500">Loading available slots...</div>
                        <div id="slot-grid" class="grid grid-cols-2 sm:grid-cols-4 gap-2"></div>
                        <div id="slot-error" class="hidden text-sm text-red-600 mt-2"></div>
                        <input type="hidden" name="appointment_time" id="appointment_time" value="{{ old('appointment_time') }}">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Purpose *</label>
                        <textarea name="purpose" rows="3" required maxlength="500"
                                  class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">{{ old('purpose') }}</textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Agenda</label>
                        <textarea name="agenda" rows="3" maxlength="1000"
                                  class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">{{ old('agenda') }}</textarea>
                    </div>

                    <div class="flex items-center justify-between border-t pt-5">
                        <a href="{{ route('admin.appointments.index') }}" class="text-sm text-gray-600 hover:text-gray-900">
                            Cancel
                        </a>
                        <button type="submit" class="px-5 py-2.5 rounded-lg bg-green-600 text-white text-sm font-semibold hover:bg-green-700">
                            Register Walk-in
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        const departmentSelect = document.getElementById('department_id');
        const slotGrid = document.getElementById('slot-grid');
        const slotLoading = document.getElementById('slot-loading');
        const slotError = document.getElementById('slot-error');
        const timeInput = document.getElementById('appointment_time');
        const today = '{{ today()->toDateString() }}';

        function clearSlots() {
            slotGrid.innerHTML = '';
            slotError.classList.add('hidden');
            timeInput.value = '';
        }

        function selectSlot(button, time) {
            slotGrid.querySelectorAll('button:not(:disabled)').forEach((item) => {
                item.className = 'py-2 px-3 text-sm rounded-lg border border-blue-200 text-blue-700 hover:bg-blue-600 hover:text-white transition';
            });
            button.className = 'py-2 px-3 text-sm rounded-lg bg-blue-600 text-white ring-2 ring-blue-300';
            timeInput.value = time;
        }

        function loadSlots() {
            const departmentId = departmentSelect.value;
            clearSlots();

            if (!departmentId) {
                return;
            }

            slotLoading.classList.remove('hidden');

            fetch(`{{ route('appointments.slots') }}?department_id=${departmentId}&date=${today}`)
                .then((response) => response.json())
                .then((data) => {
                    slotLoading.classList.add('hidden');

                    if (data.message) {
                        slotError.textContent = data.message;
                        slotError.classList.remove('hidden');
                        return;
                    }

                    if (!data.slots || data.slots.length === 0) {
                        slotError.textContent = 'No available slots for today.';
                        slotError.classList.remove('hidden');
                        return;
                    }

                    data.slots.forEach((slot) => {
                        const button = document.createElement('button');
                        button.type = 'button';
                        button.textContent = slot.label;
                        button.dataset.time = slot.time;

                        if (!slot.available) {
                            button.disabled = true;
                            button.className = 'py-2 px-3 text-sm rounded-lg bg-gray-100 text-gray-400 cursor-not-allowed line-through';
                        } else {
                            button.className = 'py-2 px-3 text-sm rounded-lg border border-blue-200 text-blue-700 hover:bg-blue-600 hover:text-white transition';
                            button.addEventListener('click', () => selectSlot(button, slot.time));
                        }

                        slotGrid.appendChild(button);
                    });

                    const oldTime = '{{ old("appointment_time") }}';
                    if (oldTime) {
                        const oldButton = slotGrid.querySelector(`[data-time="${oldTime}"]`);
                        if (oldButton && !oldButton.disabled) {
                            selectSlot(oldButton, oldTime);
                        }
                    }
                })
                .catch(() => {
                    slotLoading.classList.add('hidden');
                    slotError.textContent = 'Failed to load slots. Please try again.';
                    slotError.classList.remove('hidden');
                });
        }

        departmentSelect.addEventListener('change', loadSlots);
        if (departmentSelect.value) {
            loadSlots();
        }
    </script>
</x-app-layout>
