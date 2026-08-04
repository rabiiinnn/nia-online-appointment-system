<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Appointment Rescheduled - Nepal Insurance Authority</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-100 px-4 py-12">
    <main class="mx-auto max-w-xl rounded-xl border border-gray-200 bg-white p-8 text-center shadow-sm">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-amber-100 text-3xl text-amber-700">
            &#8635;
        </div>

        <h1 class="mt-5 text-2xl font-bold text-gray-900">Appointment Rescheduled</h1>
        <p class="mt-2 text-gray-600">
            Appointment {{ $appointment->appointment_code }} has been moved to:
        </p>

        <div class="mt-5 rounded-lg border border-amber-200 bg-amber-50 p-4">
            <p class="font-semibold text-amber-950">
                {{ $appointment->appointment_date->format('d M Y') }}
                at {{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}
            </p>
        </div>

        @if(! $visitorHasEmail)
            <p class="mt-5 text-sm text-amber-700">
                No visitor email is available. Please ask the administration desk to notify the visitor manually.
            </p>
        @elseif($emailSent)
            <p class="mt-5 text-sm text-green-700">The visitor has been notified by email.</p>
        @else
            <p class="mt-5 text-sm text-amber-700">
                The new schedule was saved, but the visitor email could not be sent. Please inform the administration desk.
            </p>
        @endif

        <p class="mt-6 text-xs text-gray-500">
            This secure review link has now been used and cannot be submitted again.
        </p>
    </main>
</body>
</html>
