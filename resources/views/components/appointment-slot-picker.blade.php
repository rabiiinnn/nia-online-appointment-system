@props([
    'slotsUrl',
    'requestMethod' => 'GET',
    'selectedDate' => '',
    'selectedTime' => '',
    'dateName' => 'appointment_date',
    'timeName' => 'appointment_time',
    'dateLabel' => 'New appointment date',
    'timeLabel' => 'Available time slots',
])

@php
    $pickerId = 'appointment-slot-picker-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(8));
@endphp

<div
    id="{{ $pickerId }}"
    data-slots-url="{{ $slotsUrl }}"
    data-request-method="{{ strtoupper($requestMethod) }}"
    class="space-y-4"
>
    <div>
        <label for="{{ $pickerId }}-date" class="block text-sm font-medium text-gray-700 mb-2">
            {{ $dateLabel }}
        </label>
        <input
            id="{{ $pickerId }}-date"
            type="date"
            name="{{ $dateName }}"
            value="{{ $selectedDate }}"
            min="{{ now()->toDateString() }}"
            data-slot-date
            class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
            required
        >
        @error($dateName)
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <div class="flex items-center justify-between gap-3">
            <label class="block text-sm font-medium text-gray-700">{{ $timeLabel }}</label>
            <span class="text-xs text-gray-500">Choose one generated slot</span>
        </div>

        <input
            type="hidden"
            name="{{ $timeName }}"
            value="{{ $selectedTime }}"
            data-slot-time
        >

        <div data-slot-status class="mt-2 rounded-lg border border-gray-200 bg-gray-50 px-3 py-3 text-sm text-gray-600">
            Select a date to load available times.
        </div>
        <div data-slot-list class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3" hidden></div>

        @error($timeName)
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const root = document.getElementById({{ \Illuminate\Support\Js::from($pickerId) }});
        if (!root) return;

        const form = root.closest('form');
        const dateInput = root.querySelector('[data-slot-date]');
        const timeInput = root.querySelector('[data-slot-time]');
        const status = root.querySelector('[data-slot-status]');
        const list = root.querySelector('[data-slot-list]');
        let requestNumber = 0;
        let firstLoad = true;

        const showStatus = (message, isError = false) => {
            status.hidden = false;
            status.textContent = message;
            status.className = `mt-2 rounded-lg border px-3 py-3 text-sm ${
                isError
                    ? 'border-red-200 bg-red-50 text-red-700'
                    : 'border-gray-200 bg-gray-50 text-gray-600'
            }`;
        };

        const chooseSlot = (button, time) => {
            timeInput.value = time;
            list.querySelectorAll('button[data-time]').forEach((slotButton) => {
                const selected = slotButton === button;
                slotButton.classList.toggle('border-blue-600', selected);
                slotButton.classList.toggle('bg-blue-600', selected);
                slotButton.classList.toggle('text-white', selected);
                slotButton.classList.toggle('border-gray-300', !selected);
                slotButton.classList.toggle('bg-white', !selected);
                slotButton.classList.toggle('text-gray-800', !selected);
            });
        };

        const renderSlots = (slots, preferredTime = '') => {
            list.innerHTML = '';

            if (!slots.length) {
                list.hidden = true;
                showStatus('No appointment slots are available for this date.', true);
                return;
            }

            status.hidden = true;
            list.hidden = false;

            slots.forEach((slot) => {
                const button = document.createElement('button');
                const unavailable = !slot.available || slot.current;
                const suffix = slot.current
                    ? 'Current schedule'
                    : slot.past
                        ? 'Time passed'
                        : slot.staff_unavailable
                            ? 'Officer unavailable'
                        : slot.available
                            ? 'Available'
                            : 'Booked';

                button.type = 'button';
                button.dataset.time = slot.time;
                button.disabled = unavailable;
                button.className = unavailable
                    ? 'rounded-lg border border-gray-200 bg-gray-100 px-3 py-3 text-left text-sm text-gray-400 cursor-not-allowed'
                    : 'rounded-lg border border-gray-300 bg-white px-3 py-3 text-left text-sm text-gray-800 transition hover:border-blue-500 hover:bg-blue-50';
                button.innerHTML = `<span class="block font-semibold">${slot.label}</span><span class="mt-1 block text-xs opacity-80">${suffix}</span>`;

                if (!unavailable) {
                    button.addEventListener('click', () => chooseSlot(button, slot.time));
                }

                list.appendChild(button);

                if (!unavailable && preferredTime === slot.time) {
                    chooseSlot(button, slot.time);
                }
            });
        };

        const loadSlots = async () => {
            const date = dateInput.value;
            const currentRequest = ++requestNumber;
            const preferredTime = firstLoad ? timeInput.value : '';
            firstLoad = false;
            timeInput.value = '';
            list.hidden = true;

            if (!date) {
                showStatus('Select a date to load available times.');
                return;
            }

            showStatus('Loading available time slots…');

            try {
                const method = root.dataset.requestMethod;
                const url = new URL(root.dataset.slotsUrl, window.location.origin);
                const options = {
                    method,
                    headers: { 'Accept': 'application/json' },
                };

                if (method === 'GET') {
                    url.searchParams.set('date', date);
                } else {
                    const csrfToken = form?.querySelector('input[name="_token"]')?.value;
                    options.headers['Content-Type'] = 'application/x-www-form-urlencoded;charset=UTF-8';
                    if (csrfToken) options.headers['X-CSRF-TOKEN'] = csrfToken;
                    options.body = new URLSearchParams({ date });
                }

                const response = await fetch(url, options);
                const payload = await response.json();

                if (currentRequest !== requestNumber) return;
                if (!response.ok) {
                    const firstError = payload.errors
                        ? Object.values(payload.errors).flat()[0]
                        : null;
                    throw new Error(firstError || payload.message || 'Unable to load time slots.');
                }

                if (payload.message && (!payload.slots || !payload.slots.length)) {
                    showStatus(payload.message, true);
                    list.hidden = true;
                    return;
                }

                renderSlots(payload.slots || [], preferredTime);
            } catch (error) {
                if (currentRequest !== requestNumber) return;
                list.hidden = true;
                showStatus(error.message || 'Unable to load time slots. Please try again.', true);
            }
        };

        dateInput.addEventListener('change', loadSlots);
        form?.addEventListener('submit', (event) => {
            if (timeInput.value) return;
            event.preventDefault();
            showStatus('Choose an available time slot before saving.', true);
            root.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });

        if (dateInput.value) loadSlots();
    });
</script>
