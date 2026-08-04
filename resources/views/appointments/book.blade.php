<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Book Appointment — Nepal Insurance Authority</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Inter', sans-serif; background: #f0f4f8; }
        .nia-header { background: #ffffff;border-bottom: 1px solid #e5e7eb; }
        .step-active { background: #2563eb; color: white; }
        .step-done   { background: #16a34a; color: white; }
        .step-todo   { background: #e5e7eb; color: #6b7280; }
    </style>
    @if($recaptchaSiteKey)
        <script>
            window.renderAppointmentRecaptcha = function () {
                const container = document.getElementById('appointment-recaptcha');

                if (!container || container.dataset.rendered === 'true') return;

                window.grecaptcha.render(container, {
                    sitekey: container.dataset.sitekey,
                    theme: 'light',
                    size: window.matchMedia('(max-width: 420px)').matches ? 'compact' : 'normal',
                });
                container.dataset.rendered = 'true';
            };
        </script>
        <script src="https://www.google.com/recaptcha/api.js?onload=renderAppointmentRecaptcha&render=explicit" async defer></script>
    @endif
</head>
<body class="min-h-screen">

    <header class="nia-header py-4 px-6 shadow-sm">
        <div class="max-w-4xl mx-auto flex items-center gap-4">
            <img
                src="{{ asset('images/NEA_logo.png') }}"
                alt="Nepal Insurance Authority"
                class="h-12 w-auto"
            >

            <div class="ml-auto text-right text-sm">
                <div class="text-gray-500">Already booked?</div>
                <a href="{{ route('appointments.track') }}" class="underline text-blue-700 font-medium">Track your appointment</a>
            </div>
        </div>
    </header>

<div class="max-w-3xl mx-auto py-8 px-4">

    {{-- Progress Steps --}}
    <div class="flex items-center justify-center gap-0 mb-8">
        <div class="flex items-center">
            <div class="step-active w-8 h-8 rounded-full flex items-center justify-center text-sm font-bold">1</div>
            <span class="ml-2 text-sm font-medium text-gray-700">Your Details</span>
        </div>
        <div class="flex-1 max-w-16 h-0.5 bg-gray-200 mx-3"></div>
        <div class="flex items-center">
            <div class="step-todo w-8 h-8 rounded-full flex items-center justify-center text-sm font-bold" id="step2-icon">2</div>
            <span class="ml-2 text-sm text-gray-500" id="step2-label">Select Slot</span>
        </div>
        <div class="flex-1 max-w-16 h-0.5 bg-gray-200 mx-3"></div>
        <div class="flex items-center">
            <div class="step-todo w-8 h-8 rounded-full flex items-center justify-center text-sm font-bold" id="step3-icon">3</div>
            <span class="ml-2 text-sm text-gray-500" id="step3-label">Confirm</span>
        </div>
    </div>

    {{-- Form Card --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">

        <div class="bg-blue-50 border-b border-blue-100 px-6 py-4">
            <h1 class="text-xl font-semibold text-gray-800">Book an Appointment</h1>
            <p class="text-gray-500 text-sm mt-0.5">Fill in your details below. Fields marked * are required.</p>
        </div>

        @if($errors->any())
        <div class="mx-6 mt-4 p-4 bg-red-50 rounded-lg border border-red-200">
            <ul class="text-red-700 text-sm space-y-1">
                @foreach($errors->all() as $error)
                    <li>• {{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <form action="{{ route('appointments.store') }}" method="POST" class="p-6 space-y-6" id="booking-form">
            @csrf

            {{-- Section 1: Visitor Info --}}
            <div>
                <h2 class="text-sm font-semibold text-gray-500 uppercase tracking-wide mb-4">Personal Information</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Full Name *</label>
                        <input type="text" name="full_name" value="{{ old('full_name') }}" required
                               placeholder="As in citizenship card"
                               class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:outline-none focus:ring-2 focus:ring-blue-500 @error('full_name') border-red-400 @enderror">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Phone Number *</label>
                        <input type="tel" name="phone" value="{{ old('phone') }}" required
                               placeholder="98XXXXXXXX"
                               class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:outline-none focus:ring-2 focus:ring-blue-500 @error('phone') border-red-400 @enderror">
                        <p class="text-xs text-gray-400 mt-1">Nepal mobile number (starts with 98/97/96)</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Email Address*</label>
                        <input type="email" name="email" value="{{ old('email') }}" required
                               placeholder="your@email.com"
                               class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:outline-none focus:ring-2 focus:ring-blue-500 @error('email') border-red-400 @enderror">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Citizenship No.</label>
                        <input type="text" name="citizenship_no" value="{{ old('citizenship_no') }}"
                               placeholder="Optional"
                               class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Company / Organization</label>
                        <input type="text" name="company_name" value="{{ old('company_name') }}"
                               placeholder="If applicable"
                               class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">District / Province</label>
                        <input type="text" name="address" value="{{ old('address') }}"
                               placeholder="e.g. Kathmandu, Bagmati Province"
                               class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                </div>

            </div>

            <hr class="border-gray-100">

            {{-- Section 2: Appointment Details --}}
            <div>
                <h2 class="text-sm font-semibold text-gray-500 uppercase tracking-wide mb-4">Appointment Details</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Department *</label>
                        <select name="department_id" id="department_id" required
                                class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:outline-none focus:ring-2 focus:ring-blue-500 @error('department_id') border-red-400 @enderror">
                            <option value="">Select a department…</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ old('department_id') == $dept->id ? 'selected' : '' }}>
                                    {{ $dept->name }}
                                    @if($dept->working_start)
                                        ({{ \Carbon\Carbon::parse($dept->working_start)->format('h:i A') }} – {{ \Carbon\Carbon::parse($dept->working_end)->format('h:i A') }})
                                    @endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Preferred Date *</label>
                        <input type="date" name="appointment_date" id="appointment_date"
                               value="{{ old('appointment_date') }}"
                               min="{{ today()->addDay()->toDateString() }}"
                               max="{{ today()->addDays(30)->toDateString() }}"
                               required
                               class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:outline-none focus:ring-2 focus:ring-blue-500 @error('appointment_date') border-red-400 @enderror">
                        <p class="text-xs text-gray-400 mt-1">Appointments available Sun–Fri (NIA is closed Saturdays)</p>
                    </div>

                </div>

                <div class="mt-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1" for="host_user_id">Preferred Officer / Meeting Host</label>
                    <select name="host_user_id" id="host_user_id"
                            class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:outline-none focus:ring-2 focus:ring-blue-500 @error('host_user_id') border-red-400 @enderror">
                        <option value="">Department team / I am not sure</option>
                        @foreach($hosts as $host)
                            <option value="{{ $host->id }}"
                                    data-department-id="{{ $host->department_id }}"
                                    @selected(old('host_user_id') == $host->id)>
                                {{ $host->name }} — {{ $host->designation ?: 'Officer' }}
                            </option>
                        @endforeach
                    </select>
                    <p class="text-xs text-gray-400 mt-1">Choose a specific officer for an executive meeting. Their assigned secretary will coordinate the request. Leave this blank for general department service.</p>
                    @error('host_user_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                {{-- Time Slot Picker --}}
                <div class="mt-4" id="slot-section" style="display:none">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Select Time Slot *</label>
                    <div id="slot-loading" class="hidden text-sm text-gray-400 py-2">Loading available slots…</div>
                    <div id="slot-grid" class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-5 gap-2"></div>
                    <div id="slot-error" class="hidden text-sm text-red-600 mt-2"></div>
                    <input type="hidden" name="appointment_time" id="appointment_time" value="{{ old('appointment_time') }}">
               @error('appointment_time')
        <div class="mt-2 text-sm text-red-600 font-medium">
        {{ $message }}
        </div>
    @enderror
                </div>
            </div>

            <hr class="border-gray-100">

            {{-- Purpose --}}
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Purpose of Visit *</label>
                <textarea name="purpose" rows="3" required
                          placeholder="Briefly describe the reason for your appointment (max 500 characters)"
                          maxlength="500"
                          class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:outline-none focus:ring-2 focus:ring-blue-500 @error('purpose') border-red-400 @enderror">{{ old('purpose') }}</textarea>
            </div>
    {{-- Metting agenda--}}
        <div class="mt-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Agenda *</label>

            <textarea
                name="agenda"
                rows="4"
                required
                class="w-full border rounded-lg p-3"
                placeholder="Describe meeting agenda, discussion topics, documents to be reviewed, etc.">{{ old('agenda') }}</textarea>

        @error('agenda')
        <div class="text-red-600 text-sm mt-1">
            {{ $message }}
        </div>
        @enderror
            </div>

            @if($recaptchaSiteKey)
                {{-- Google reCAPTCHA v2 --}}
                <section aria-labelledby="security-check-title" class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                    <div class="flex items-start gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-100 text-blue-700" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3 5.5 5.7v5.2c0 4.2 2.6 8 6.5 10.1 3.9-2.1 6.5-5.9 6.5-10.1V5.7L12 3Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="m9.2 12 1.8 1.8 3.9-4.1" />
                            </svg>
                        </div>

                        <div class="min-w-0 flex-1">
                            <h2 id="security-check-title" class="text-sm font-semibold text-gray-900">Security verification</h2>
                            <p class="mt-1 text-xs leading-5 text-gray-500">
                                Confirm that you are not a robot before submitting this appointment.
                            </p>
                        </div>
                    </div>

                    <div class="mt-4 flex justify-center sm:justify-start">
                        <div
                            id="appointment-recaptcha"
                            class="g-recaptcha"
                            data-sitekey="{{ $recaptchaSiteKey }}"
                        ></div>
                    </div>

                    @error('g-recaptcha-response')
                        <p class="mt-3 text-sm font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </section>
            @elseif($captcha)
                {{-- Human verification --}}
                <section aria-labelledby="security-check-title" class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                    <div class="flex items-start gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3 5.5 5.7v5.2c0 4.2 2.6 8 6.5 10.1 3.9-2.1 6.5-5.9 6.5-10.1V5.7L12 3Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="m9.2 12 1.8 1.8 3.9-4.1" />
                            </svg>
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h2 id="security-check-title" class="text-sm font-semibold text-gray-900">Security check</h2>
                                <span class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700">
                                    One-time verification
                                </span>
                            </div>

                            <p class="mt-1 text-xs leading-5 text-gray-500">
                                Solve this quick question before submitting your appointment.
                            </p>

                            <div class="mt-3 overflow-hidden rounded-lg border bg-white shadow-sm @error('captcha_answer') border-red-400 @else border-gray-300 @enderror sm:flex sm:items-stretch">
                                <div class="flex items-center justify-between gap-4 border-b border-gray-200 bg-gray-50 px-4 py-2.5 sm:w-1/2 sm:border-b-0 sm:border-r">
                                    <span class="text-xs font-medium uppercase tracking-wide text-gray-500">Question</span>
                                    <span class="text-base font-semibold tabular-nums text-gray-900">{{ $captcha['question'] }} = ?</span>
                                </div>

                                <div class="flex min-w-0 flex-1 items-center">
                                    <label for="captcha_answer" class="sr-only">Answer to {{ $captcha['question'] }}</label>
                                    <input type="hidden" name="captcha_token" value="{{ $captcha['token'] }}">
                                    <input
                                        type="number"
                                        name="captcha_answer"
                                        id="captcha_answer"
                                        required
                                        min="0"
                                        max="99"
                                        inputmode="numeric"
                                        autocomplete="off"
                                        placeholder="Enter answer"
                                        aria-describedby="captcha-help"
                                        class="min-w-0 w-full border-0 bg-white px-4 py-2.5 text-sm text-gray-900 outline-none placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-blue-500"
                                    >
                                </div>
                            </div>

                            <p id="captcha-help" class="mt-2 flex items-center gap-1.5 text-xs text-gray-500">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-3.5 w-3.5 shrink-0" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2" />
                                    <circle cx="12" cy="12" r="9" />
                                </svg>
                                Expires in {{ $captcha['ttl_minutes'] }} minutes and cannot be reused.
                            </p>

                            @error('captcha_answer')
                                <p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </section>
            @endif

            <div class="rounded-xl border border-blue-200 bg-blue-50 p-4">
                <label class="flex items-start gap-3 text-sm text-blue-950">
                    <input type="checkbox" name="privacy_acknowledged" value="1" required @checked(old('privacy_acknowledged')) class="mt-1 rounded border-blue-300 text-blue-700 focus:ring-blue-600">
                    <span>
                        I have read the <a href="{{ route('privacy') }}" target="_blank" rel="noopener" class="font-semibold underline">appointment privacy notice</a> and understand that NIA will use these details to coordinate and maintain an official record of this visit.
                    </span>
                </label>
                @error('privacy_acknowledged')
                    <p class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Notice Box --}}
            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 text-sm text-yellow-800">
                <strong>Please note:</strong> Appointments are confirmed within 24 working hours.
                Please arrive <strong>10 minutes before</strong> your scheduled time with an official photo ID and any documents requested by the relevant department.
                Available hours are shown through the generated appointment slots.
            </div>

            <button type="submit" id="submit-btn"
                    class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 rounded-lg transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                Submit Appointment Request
            </button>

        </form>
    </div>

    <p class="text-center text-xs text-gray-400 mt-6">
        Nepal Insurance Authority (NIA) &bull; Beema Samiti Marg, Kathmandu &bull;
        <a href="tel:+97714229928" class="underline">01-4229928</a>
    </p>
</div>

<script>
const deptSelect  = document.getElementById('department_id');
const dateInput   = document.getElementById('appointment_date');
const hostSelect  = document.getElementById('host_user_id');
const slotSection = document.getElementById('slot-section');
const slotGrid    = document.getElementById('slot-grid');
const slotLoading = document.getElementById('slot-loading');
const slotError   = document.getElementById('slot-error');
const timeInput   = document.getElementById('appointment_time');
const bookingForm = document.getElementById('booking-form');
const submitButton = document.getElementById('submit-btn');
const shouldRestoreOldTime = @json(! $errors->has('appointment_time'));
let latestSlotRequestId = 0;

function filterHosts() {
    const selectedDepartment = deptSelect.value;
    let selectedHostIsValid = !hostSelect.value;

    Array.from(hostSelect.options).forEach((option, index) => {
        if (index === 0) return;
        const matches = option.dataset.departmentId === selectedDepartment;
        option.hidden = !matches;
        option.disabled = !matches;
        if (option.selected && matches) selectedHostIsValid = true;
    });

    if (!selectedHostIsValid) hostSelect.value = '';
}

function loadSlots() {
    const dept = deptSelect.value;
    const date = dateInput.value;
    if (!dept || !date) return;

    const requestId = ++latestSlotRequestId;
    slotSection.style.display = 'block';
    slotLoading.classList.remove('hidden');
    slotGrid.innerHTML = '';
    slotError.classList.add('hidden');
    timeInput.value = '';

    const host = hostSelect.value;
    const slotUrl = new URL({{ \Illuminate\Support\Js::from(route('appointments.slots')) }}, window.location.origin);
    slotUrl.searchParams.set('department_id', dept);
    slotUrl.searchParams.set('date', date);
    if (host) slotUrl.searchParams.set('host_user_id', host);

    fetch(slotUrl, {
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }
    })
    .then(r => r.json())
    .then(data => {
        if (requestId !== latestSlotRequestId) return;

        slotLoading.classList.add('hidden');
        slotGrid.innerHTML = '';

        if (data.message) {
            slotError.textContent = data.message;
            slotError.classList.remove('hidden');
            return;
        }

        if (!data.slots || data.slots.length === 0) {
            slotError.textContent = 'No slots available for this date.';
            slotError.classList.remove('hidden');
            return;
        }

        data.slots.forEach(slot => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.textContent = slot.label;
            btn.dataset.time = slot.time;

            if (!slot.available) {
                btn.disabled = true;
                btn.title = slot.staff_unavailable ? 'Selected officer is unavailable' : 'This time is unavailable';
                btn.className = 'py-2 px-3 text-xs rounded-lg bg-gray-100 text-gray-400 cursor-not-allowed line-through';
            } else {
                btn.className = 'py-2 px-3 text-xs rounded-lg border border-blue-200 text-blue-700 hover:bg-blue-600 hover:text-white transition-colors font-medium';
                btn.addEventListener('click', () => selectSlot(btn, slot.time));
            }
            slotGrid.appendChild(btn);
        });

        // Re-select old value if any
        const oldTime = '{{ old("appointment_time") }}';
        if (shouldRestoreOldTime && oldTime) {
            const oldBtn = slotGrid.querySelector(`[data-time="${oldTime}"]`);
            if (oldBtn && !oldBtn.disabled) selectSlot(oldBtn, oldTime);
        }
    })
    .catch(() => {
        if (requestId !== latestSlotRequestId) return;

        slotLoading.classList.add('hidden');
        slotError.textContent = 'Failed to load slots. Please try again.';
        slotError.classList.remove('hidden');
    });
}

function selectSlot(btn, time) {
    slotGrid.querySelectorAll('button:not(:disabled)').forEach(b => {
        b.className = 'py-2 px-3 text-xs rounded-lg border border-blue-200 text-blue-700 hover:bg-blue-600 hover:text-white transition-colors font-medium';
    });
    btn.className = 'py-2 px-3 text-xs rounded-lg bg-blue-600 text-white font-medium ring-2 ring-blue-300';
    timeInput.value = time;
    document.getElementById('step2-icon').className = 'step-done w-8 h-8 rounded-full flex items-center justify-center text-sm font-bold';
}

deptSelect.addEventListener('change', () => {
    filterHosts();
    loadSlots();
});
dateInput.addEventListener('change', loadSlots);
hostSelect.addEventListener('change', loadSlots);

bookingForm.addEventListener('submit', () => {
    submitButton.disabled = true;
    submitButton.textContent = 'Submitting Appointment…';
});

// Trigger if old values exist
filterHosts();
if (deptSelect.value && dateInput.value) loadSlots();
</script>

</body>
</html>
