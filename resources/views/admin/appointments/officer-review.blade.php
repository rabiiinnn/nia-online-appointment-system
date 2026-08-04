<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Review Appointment - Nepal Insurance Authority</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 min-h-screen">
    <main class="max-w-3xl mx-auto px-4 py-10">
        <section class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
            <div class="bg-blue-700 text-white px-6 py-5">
                <h1 class="text-2xl font-bold">Appointment Review</h1>
                <p class="text-blue-100 mt-1">Nepal Insurance Authority Appointment Management System</p>
            </div>

            <div class="p-6 space-y-6">
                @if($errors->any())
                    <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-4">
                        {{ $errors->first() }}
                    </div>
                @endif

                <div class="grid md:grid-cols-2 gap-4 text-sm">
                    <div>
                        <p class="text-gray-500">Appointment Code</p>
                        <p class="font-semibold text-gray-900">{{ $appointment->appointment_code }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500">Status</p>
                        <p class="font-semibold text-gray-900">{{ ucfirst($appointment->status) }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500">Visitor</p>
                        <p class="font-semibold text-gray-900">{{ $appointment->visitor->full_name }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500">Phone</p>
                        <p class="font-semibold text-gray-900">{{ $appointment->visitor->phone }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500">Department</p>
                        <p class="font-semibold text-gray-900">{{ $appointment->department->name }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500">Date and Time</p>
                        <p class="font-semibold text-gray-900">
                            {{ $appointment->appointment_date->format('d M Y') }},
                            {{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}
                        </p>
                    </div>
                </div>

                <div>
                    <p class="text-gray-500 text-sm">Purpose</p>
                    <p class="mt-1 text-gray-900">{{ $appointment->purpose }}</p>
                </div>

                <div>
                    <p class="text-gray-500 text-sm">Agenda</p>
                    <p class="mt-1 text-gray-900">{{ $appointment->agenda ?? 'N/A' }}</p>
                </div>

                <div class="grid gap-4 border-t pt-6 md:grid-cols-2">
                    <form method="POST" action="{{ $approveUrl }}" class="rounded-xl border border-green-100 bg-green-50 p-4">
                        @csrf
                        <label for="approve_remarks" class="block text-sm font-medium text-green-900">Approval remarks</label>
                        <textarea id="approve_remarks" name="remarks" rows="3"
                                  class="mt-2 w-full rounded-lg border-green-200 text-sm focus:border-green-500 focus:ring-green-500"
                                  placeholder="Optional note for the official record"></textarea>
                        <button type="submit" class="mt-3 w-full px-5 py-3 rounded-lg bg-green-600 text-white font-semibold hover:bg-green-700">
                            Approve / OK Appointment
                        </button>
                    </form>

                    <form method="POST" action="{{ $rejectUrl }}" class="rounded-xl border border-red-100 bg-red-50 p-4" onsubmit="return confirm('Reject this appointment?')">
                        @csrf
                        <label for="reject_remarks" class="block text-sm font-medium text-red-900">Rejection remarks <span class="text-red-600">*</span></label>
                        <textarea id="reject_remarks" name="remarks" rows="3" required
                                  class="mt-2 w-full rounded-lg border-red-200 text-sm focus:border-red-500 focus:ring-red-500"
                                  placeholder="Reason or instruction for admin/visitor"></textarea>
                        <button type="submit" class="mt-3 w-full px-5 py-3 rounded-lg bg-red-600 text-white font-semibold hover:bg-red-700">
                            Reject / Cancel Appointment
                        </button>
                    </form>
                </div>

                <form method="POST" action="{{ $rescheduleUrl }}" class="rounded-xl border border-amber-200 bg-amber-50 p-5">
                    @csrf

                    <div class="mb-5">
                        <h2 class="text-lg font-semibold text-amber-950">Need a different time?</h2>
                        <p class="mt-1 text-sm text-amber-800">
                            Choose another available department slot. The visitor will receive the revised date, time, and your reason by email.
                        </p>
                    </div>

                    <x-appointment-slot-picker
                        :slots-url="$rescheduleSlotsUrl"
                        request-method="POST"
                        :selected-date="old('appointment_date', $appointment->appointment_date->toDateString())"
                        :selected-time="old('appointment_time', '')"
                    />

                    <label for="reschedule_reason" class="block text-sm font-medium text-amber-950 mt-5">
                        Reschedule reason <span class="text-red-600">*</span>
                    </label>
                    <textarea
                        id="reschedule_reason"
                        name="reason"
                        rows="3"
                        required
                        class="mt-2 w-full rounded-lg border-amber-200 text-sm focus:border-amber-500 focus:ring-amber-500"
                        placeholder="Example: I am unavailable at the requested time. Please attend at the revised schedule."
                    >{{ old('reason') }}</textarea>
                    @error('reason')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror

                    <button
                        type="submit"
                        class="mt-4 w-full rounded-lg bg-amber-600 px-5 py-3 font-semibold text-white hover:bg-amber-700"
                        onclick="return confirm('Reschedule this appointment and notify the visitor?')"
                    >
                        Reschedule Appointment
                    </button>
                </form>
            </div>
        </section>
    </main>
</body>
</html>
