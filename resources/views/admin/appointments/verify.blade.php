<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800">Verify Appointment</h2>
                <p class="text-sm text-gray-500">Use this at reception after scanning or entering a visitor appointment code.</p>
            </div>
            <a href="{{ route('admin.appointments.index') }}"
               class="inline-flex items-center justify-center rounded-lg border border-gray-200 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                Back to Appointments
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            <form method="GET" class="rounded-xl border bg-white p-5 shadow-sm">
                <label class="block text-sm font-medium text-gray-700">Appointment Code</label>
                <div class="mt-2 flex flex-col gap-3 sm:flex-row">
                    <input type="text"
                           name="code"
                           value="{{ request('code') }}"
                           placeholder="NIA-2026-A1B2C3D4"
                           class="flex-1 rounded-lg border-gray-300 text-sm uppercase"
                           autofocus>
                    <button class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                        Verify
                    </button>
                </div>
                @error('code')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </form>

            @if(request()->filled('code') && ! $appointment)
                <div class="mt-6 rounded-xl border border-red-200 bg-red-50 p-5 text-sm text-red-700">
                    No appointment found for this code, or this appointment is outside your department access.
                </div>
            @endif

            @if($appointment)
                <section class="mt-6 overflow-hidden rounded-xl border bg-white shadow-sm">
                    <div class="flex flex-col gap-3 border-b px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h3 class="font-semibold text-gray-900">{{ $appointment->appointment_code }}</h3>
                            <p class="text-sm text-gray-500">{{ $appointment->visitor->full_name }}</p>
                        </div>
                        <span class="inline-flex w-fit rounded-full px-3 py-1 text-xs font-medium {{ $appointment->getStatusBadgeClass() }}">
                            {{ ucfirst(str_replace('_', ' ', $appointment->status)) }}
                        </span>
                    </div>

                    <div class="grid gap-5 p-6 text-sm md:grid-cols-2">
                        <div>
                            <p class="text-gray-500">Phone</p>
                            <p class="font-medium text-gray-900">{{ $appointment->visitor->phone }}</p>
                        </div>
                        <div>
                            <p class="text-gray-500">Department</p>
                            <p class="font-medium text-gray-900">{{ $appointment->department->name }}</p>
                        </div>
                        <div>
                            <p class="text-gray-500">Date</p>
                            <p class="font-medium text-gray-900">{{ $appointment->appointment_date->format('d M Y') }}</p>
                        </div>
                        <div>
                            <p class="text-gray-500">Time</p>
                            <p class="font-medium text-gray-900">{{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}</p>
                        </div>
                        <div class="md:col-span-2">
                            <p class="text-gray-500">Purpose</p>
                            <p class="font-medium text-gray-900">{{ $appointment->purpose }}</p>
                        </div>
                    </div>

                    <div class="border-t px-6 py-4">
                        <a href="{{ route('admin.appointments.show', $appointment) }}"
                           class="inline-flex rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                            Open Official Record
                        </a>
                    </div>
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
