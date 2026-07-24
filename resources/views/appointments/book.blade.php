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
                        <input type="email" name="email" value="{{ old('email') }}"
                               placeholder="your@email.com"
                               class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:outline-none focus:ring-2 focus:ring-blue-500">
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
            {{-- Notice Box --}}
            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 text-sm text-yellow-800">
                <strong>Please note:</strong> Appointments are confirmed within 24 working hours.
                Please arrive <strong>10 minutes before</strong> your scheduled time with your original citizenship card.
                NIA office hours: Sunday–Friday, 9:00 AM – 5:00 PM.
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
const slotSection = document.getElementById('slot-section');
const slotGrid    = document.getElementById('slot-grid');
const slotLoading = document.getElementById('slot-loading');
const slotError   = document.getElementById('slot-error');
const timeInput   = document.getElementById('appointment_time');
const shouldRestoreOldTime = @json(! $errors->has('appointment_time'));
let latestSlotRequestId = 0;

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

    fetch(`{{ route('appointments.slots') }}?department_id=${dept}&date=${date}`, {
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

deptSelect.addEventListener('change', loadSlots);
dateInput.addEventListener('change', loadSlots);

// Trigger if old values exist
if (deptSelect.value && dateInput.value) loadSlots();
</script>

</body>
</html>
