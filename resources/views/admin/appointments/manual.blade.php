<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-gray-800">Register Pre-approved Appointment</h2>
            <p class="text-sm text-gray-500">For a visitor who was already invited by a director, officer, or authorized employee.</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="mb-6 rounded-xl border border-blue-200 bg-blue-50 p-5 text-sm text-blue-900">
                <p class="font-semibold">Secretary workflow</p>
                <p class="mt-1">Record who authorized the visit, select a real generated slot, choose the host when known, and add separate private remarks and visitor-facing instructions.</p>
            </div>

            <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
                @if($errors->any())
                    <div class="m-6 mb-0 rounded-lg border border-red-200 bg-red-50 p-4 text-red-700">
                        <ul class="list-disc list-inside text-sm">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.appointments.manual.store') }}" class="p-6 space-y-8" id="pre-approved-form">
                    @csrf

                    <section>
                        <div class="border-b border-gray-100 pb-3">
                            <h3 class="font-semibold text-gray-900">Visitor Information</h3>
                            <p class="text-sm text-gray-500">Use the phone number the visitor will use to track the appointment.</p>
                        </div>

                        <div class="mt-5 grid gap-4 md:grid-cols-2">
                            <div>
                                <label for="full_name" class="block text-sm font-medium text-gray-700 mb-1">Full Name *</label>
                                <input id="full_name" type="text" name="full_name" value="{{ old('full_name') }}" required maxlength="100"
                                       class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                            </div>
                            <div>
                                <label for="phone" class="block text-sm font-medium text-gray-700 mb-1">Phone *</label>
                                <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" required placeholder="98XXXXXXXX"
                                       class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                            </div>
                            <div>
                                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                                <input id="email" type="email" name="email" value="{{ old('email') }}" maxlength="100"
                                       class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                                <p class="mt-1 text-xs text-gray-500">If provided, confirmation and later visitor instructions are emailed.</p>
                            </div>
                            <div>
                                <label for="citizenship_no" class="block text-sm font-medium text-gray-700 mb-1">Citizenship No.</label>
                                <input id="citizenship_no" type="text" name="citizenship_no" value="{{ old('citizenship_no') }}" maxlength="50"
                                       class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                            </div>
                            <div>
                                <label for="company_name" class="block text-sm font-medium text-gray-700 mb-1">Company / Organization</label>
                                <input id="company_name" type="text" name="company_name" value="{{ old('company_name') }}" maxlength="100"
                                       class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                            </div>
                            <div>
                                <label for="address" class="block text-sm font-medium text-gray-700 mb-1">District / Province</label>
                                <input id="address" type="text" name="address" value="{{ old('address') }}" maxlength="200"
                                       class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                            </div>
                        </div>
                    </section>

                    <section>
                        <div class="border-b border-gray-100 pb-3">
                            <h3 class="font-semibold text-gray-900">Authorization and Host</h3>
                            <p class="text-sm text-gray-500">This creates the audit record explaining why public booking was not required.</p>
                        </div>

                        <div class="mt-5 grid gap-4 md:grid-cols-2">
                            <div>
                                <label for="department_id" class="block text-sm font-medium text-gray-700 mb-1">Department / Executive Office *</label>
                                <select id="department_id" name="department_id" required
                                        class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                                    <option value="">Select department</option>
                                    @foreach($departments as $department)
                                        <option value="{{ $department->id }}" @selected((string) old('department_id') === (string) $department->id)>
                                            {{ $department->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="host_user_id" class="block text-sm font-medium text-gray-700 mb-1">Meeting Host</label>
                                <select id="host_user_id" name="host_user_id"
                                        class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                                    <option value="">Department queue — assign later</option>
                                    @foreach($hosts as $host)
                                        <option value="{{ $host->id }}" data-department-id="{{ $host->department_id }}" @selected((string) old('host_user_id') === (string) $host->id)>
                                            {{ $host->name }}{{ $host->designation ? ' — '.$host->designation : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-xs text-gray-500">Select the director/CEO or officer who will receive the visitor.</p>
                            </div>
                            <div class="md:col-span-2">
                                <label for="authorized_by" class="block text-sm font-medium text-gray-700 mb-1">Authorized / Invited By *</label>
                                <input id="authorized_by" type="text" name="authorized_by" value="{{ old('authorized_by') }}" required maxlength="255"
                                       placeholder="Example: Executive Director — verbal approval on phone"
                                       class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                            </div>
                        </div>
                    </section>

                    <section>
                        <div class="border-b border-gray-100 pb-3">
                            <h3 class="font-semibold text-gray-900">Schedule</h3>
                            <p class="text-sm text-gray-500">Only generated, currently available department slots can be reserved.</p>
                        </div>

                        <div class="mt-5 grid gap-5 md:grid-cols-2">
                            <div>
                                <label for="appointment_date" class="block text-sm font-medium text-gray-700 mb-1">Appointment Date *</label>
                                <input id="appointment_date" type="date" name="appointment_date" value="{{ old('appointment_date') }}"
                                       min="{{ today()->toDateString() }}" required
                                       class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">
                            </div>
                            <div>
                                <div class="flex items-center justify-between gap-3">
                                    <label class="block text-sm font-medium text-gray-700">Available Time Slot *</label>
                                    <span class="text-xs text-gray-500">Generated by department schedule</span>
                                </div>
                                <input type="hidden" id="appointment_time" name="appointment_time" value="{{ old('appointment_time') }}">
                                <div id="slot-status" class="mt-2 rounded-lg border border-gray-200 bg-gray-50 px-3 py-3 text-sm text-gray-600">
                                    Select a department and date to load available times.
                                </div>
                                <div id="slot-list" class="mt-3 grid grid-cols-2 gap-2" hidden></div>
                            </div>
                        </div>
                    </section>

                    <section>
                        <div class="border-b border-gray-100 pb-3">
                            <h3 class="font-semibold text-gray-900">Meeting Details and Remarks</h3>
                            <p class="text-sm text-gray-500">Internal remarks are never shown to the visitor.</p>
                        </div>

                        <div class="mt-5 space-y-4">
                            <div>
                                <label for="purpose" class="block text-sm font-medium text-gray-700 mb-1">Purpose *</label>
                                <textarea id="purpose" name="purpose" rows="3" required maxlength="500"
                                          class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">{{ old('purpose') }}</textarea>
                            </div>
                            <div>
                                <label for="agenda" class="block text-sm font-medium text-gray-700 mb-1">Agenda</label>
                                <textarea id="agenda" name="agenda" rows="3" maxlength="1000"
                                          class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">{{ old('agenda') }}</textarea>
                            </div>
                            <div class="grid gap-4 md:grid-cols-2">
                                <div>
                                    <label for="internal_remarks" class="block text-sm font-medium text-gray-700 mb-1">Internal Remarks</label>
                                    <textarea id="internal_remarks" name="internal_remarks" rows="4" maxlength="2000"
                                              placeholder="Private context for the director, secretary, and authorized staff."
                                              class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">{{ old('internal_remarks') }}</textarea>
                                </div>
                                <div>
                                    <label for="visitor_instructions" class="block text-sm font-medium text-gray-700 mb-1">Visitor Instructions</label>
                                    <textarea id="visitor_instructions" name="visitor_instructions" rows="4" maxlength="1500"
                                              placeholder="Example: Bring the original letter and report to reception."
                                              class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500">{{ old('visitor_instructions') }}</textarea>
                                </div>
                            </div>
                        </div>
                    </section>

                    <div class="flex flex-col-reverse gap-3 border-t border-gray-100 pt-6 sm:flex-row sm:items-center sm:justify-between">
                        <a href="{{ route('admin.appointments.index') }}" class="text-center text-sm font-medium text-gray-600 hover:text-gray-900">Cancel</a>
                        <button type="submit" class="rounded-lg bg-blue-600 px-6 py-3 text-sm font-semibold text-white hover:bg-blue-700">
                            Create Confirmed Appointment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const department = document.getElementById('department_id');
            const host = document.getElementById('host_user_id');
            const date = document.getElementById('appointment_date');
            const time = document.getElementById('appointment_time');
            const status = document.getElementById('slot-status');
            const list = document.getElementById('slot-list');
            const form = document.getElementById('pre-approved-form');
            const slotsUrl = {{ \Illuminate\Support\Js::from(route('admin.appointments.manual.slots')) }};
            let requestNumber = 0;
            let firstLoad = true;

            const showStatus = (message, error = false) => {
                status.hidden = false;
                status.textContent = message;
                status.className = `mt-2 rounded-lg border px-3 py-3 text-sm ${error
                    ? 'border-red-200 bg-red-50 text-red-700'
                    : 'border-gray-200 bg-gray-50 text-gray-600'}`;
            };

            const filterHosts = () => {
                const departmentId = department.value;
                let selectedStillValid = host.value === '';

                Array.from(host.options).forEach((option) => {
                    if (!option.value) return;
                    const visible = option.dataset.departmentId === departmentId;
                    option.hidden = !visible;
                    option.disabled = !visible;
                    if (visible && option.selected) selectedStillValid = true;
                });

                if (!selectedStillValid) host.value = '';
            };

            const chooseSlot = (button, slotTime) => {
                time.value = slotTime;
                list.querySelectorAll('button[data-time]').forEach((item) => {
                    const selected = item === button;
                    item.classList.toggle('border-blue-600', selected);
                    item.classList.toggle('bg-blue-600', selected);
                    item.classList.toggle('text-white', selected);
                    item.classList.toggle('border-gray-300', !selected);
                    item.classList.toggle('bg-white', !selected);
                    item.classList.toggle('text-gray-800', !selected);
                });
            };

            const renderSlots = (slots, preferredTime) => {
                list.innerHTML = '';
                const selectable = slots.filter((slot) => slot.available);

                if (!selectable.length) {
                    list.hidden = true;
                    showStatus('No available appointment slots remain for this date.', true);
                    return;
                }

                status.hidden = true;
                list.hidden = false;

                slots.forEach((slot) => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.dataset.time = slot.time;
                    button.disabled = !slot.available;
                    button.className = slot.available
                        ? 'rounded-lg border border-gray-300 bg-white px-3 py-3 text-left text-sm text-gray-800 transition hover:border-blue-500 hover:bg-blue-50'
                        : 'rounded-lg border border-gray-200 bg-gray-100 px-3 py-3 text-left text-sm text-gray-400 cursor-not-allowed';
                    const unavailableLabel = slot.past ? 'Time passed' : (slot.staff_unavailable ? 'Officer unavailable' : 'Booked');
                    button.innerHTML = `<span class="block font-semibold">${slot.label}</span><span class="mt-1 block text-xs opacity-80">${slot.available ? 'Available' : unavailableLabel}</span>`;

                    if (slot.available) {
                        button.addEventListener('click', () => chooseSlot(button, slot.time));
                    }

                    list.appendChild(button);

                    if (slot.available && preferredTime === slot.time) {
                        chooseSlot(button, slot.time);
                    }
                });
            };

            const loadSlots = async () => {
                const departmentId = department.value;
                const appointmentDate = date.value;
                const preferredTime = firstLoad ? time.value : '';
                const currentRequest = ++requestNumber;
                firstLoad = false;
                time.value = '';
                list.hidden = true;

                if (!departmentId || !appointmentDate) {
                    showStatus('Select a department and date to load available times.');
                    return;
                }

                showStatus('Loading generated appointment slots…');

                try {
                    const url = new URL(slotsUrl, window.location.origin);
                    url.searchParams.set('department_id', departmentId);
                    url.searchParams.set('date', appointmentDate);
                    if (host.value) url.searchParams.set('host_user_id', host.value);
                    const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    const payload = await response.json();

                    if (currentRequest !== requestNumber) return;
                    if (!response.ok) {
                        const firstError = payload.errors ? Object.values(payload.errors).flat()[0] : null;
                        throw new Error(firstError || payload.message || 'Unable to load appointment slots.');
                    }
                    if (payload.message && (!payload.slots || !payload.slots.length)) {
                        showStatus(payload.message, true);
                        return;
                    }

                    renderSlots(payload.slots || [], preferredTime);
                } catch (error) {
                    if (currentRequest !== requestNumber) return;
                    showStatus(error.message || 'Unable to load appointment slots.', true);
                }
            };

            department.addEventListener('change', () => {
                filterHosts();
                loadSlots();
            });
            date.addEventListener('change', loadSlots);
            host.addEventListener('change', loadSlots);
            form.addEventListener('submit', (event) => {
                if (time.value) return;
                event.preventDefault();
                showStatus('Choose an available generated slot before saving.', true);
                status.scrollIntoView({ behavior: 'smooth', block: 'center' });
            });

            filterHosts();
            if (department.value && date.value) loadSlots();
        });
    </script>
</x-app-layout>
