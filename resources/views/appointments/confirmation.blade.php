{{--
FILE: resources/views/appointments/confirmation.blade.php
--}}

@php
$bsDate = \RohanAdhikari\NepaliDate\NepaliDate::fromAd(
new \DateTime($appointment->appointment_date->format('Y-m-d'))
)->toDateString();
@endphp

<!DOCTYPE html>

<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Appointment Confirmed — NIA</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

@vite(['resources/css/app.css', 'resources/js/app.js'])

<style>
    body {
        font-family: 'Inter', sans-serif;
        background: #f0f4f8;
    }
</style>

</head>

<body class="min-h-screen flex items-center justify-center py-12 px-4">

<div class="max-w-lg w-full">

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">

    <div class="bg-green-50 border-b border-green-100 p-8 text-center">
        <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
            <svg class="w-8 h-8 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M5 13l4 4L19 7"/>
            </svg>
        </div>

        <h1 class="text-2xl font-bold text-gray-800">
            Appointment Submitted!
        </h1>

        <p class="text-gray-500 mt-1 text-sm">
            Your request is pending confirmation from NIA.
        </p>
    </div>

    <div class="p-6 space-y-4">

        @if(session('success'))
            <div class="rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-700">
                {{ session('success') }}
            </div>
        @endif

        @if(session('warning'))
            <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
                {{ session('warning') }}
            </div>
        @endif

        <div class="bg-blue-50 rounded-xl p-4 text-center">
            <p class="text-xs text-blue-600 font-medium uppercase tracking-wide mb-1">
                Your Appointment Code
            </p>

            <p class="text-3xl font-bold text-blue-800 tracking-wider">
                {{ $appointment->appointment_code }}
            </p>

            <p class="text-xs text-blue-500 mt-1">
                Save this code to track your appointment status
            </p>
        </div>

        <div class="rounded-xl border border-gray-100 p-4 flex flex-col sm:flex-row items-center gap-4">
            <img
                src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data={{ urlencode(route('appointments.track', ['code' => $appointment->appointment_code])) }}"
                alt="QR code to track appointment {{ $appointment->appointment_code }}"
                class="w-32 h-32 rounded-lg border border-gray-100"
            >

            <div class="text-center sm:text-left">
                <p class="font-semibold text-gray-800">
                    Scan to Track
                </p>

                <p class="text-sm text-gray-500 mt-1">
                    Scan this QR code to open the tracking page with your appointment code filled in. Enter your phone number to verify the status.
                </p>
            </div>
        </div>

        <table class="w-full text-sm">

            <tr class="border-b border-gray-50">
                <td class="py-2 text-gray-500 w-1/3">Name</td>
                <td class="py-2 font-medium text-gray-800">
                    {{ $appointment->visitor->full_name }}
                </td>
            </tr>

            <tr class="border-b border-gray-50">
                <td class="py-2 text-gray-500">Department</td>
                <td class="py-2 font-medium text-gray-800">
                    {{ $appointment->department->name }}
                </td>
            </tr>

            <tr class="border-b border-gray-50">
                <td class="py-2 text-gray-500">Date</td>
                <td class="py-2 font-medium text-gray-800">
                    <div>{{ $bsDate }} BS</div>

                    <div class="text-xs text-gray-500">
                        {{ $appointment->appointment_date->format('l, d F Y') }} AD
                    </div>
                </td>
            </tr>

            <tr class="border-b border-gray-50">
                <td class="py-2 text-gray-500">Time</td>
                <td class="py-2 font-medium text-gray-800">
                    {{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}
                </td>
            </tr>

            <tr>
                <td class="py-2 text-gray-500">Status</td>
                <td class="py-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                        Pending Confirmation
                    </span>
                </td>
            </tr>

        </table>

        <div class="bg-amber-50 border border-amber-200 rounded-lg p-4 text-sm text-amber-800">
            <strong>Next step:</strong>
            NIA staff will review your appointment and confirm within 1 working day.

            Please carry your original
            <strong>citizenship card</strong>
            on the day of your appointment.
        </div>

    </div>

    <div class="border-t border-gray-100 p-6 flex gap-3">

        <a href="{{ route('appointments.track') }}?code={{ $appointment->appointment_code }}&phone={{ $appointment->visitor->phone }}"
           class="flex-1 text-center bg-blue-600 text-white font-medium py-2.5 rounded-lg hover:bg-blue-700 transition-colors text-sm">
            Track Status
        </a>

        <a href="{{ route('appointments.book') }}"
           class="flex-1 text-center border border-gray-200 text-gray-700 font-medium py-2.5 rounded-lg hover:bg-gray-50 transition-colors text-sm">
            Book Another
        </a>

    </div>

</div>

<p class="text-center text-xs text-gray-400 mt-4">
    Nepal Insurance Authority • Kathmandu, Nepal
</p>

</div>

</body>
</html>
