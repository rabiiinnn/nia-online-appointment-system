<!DOCTYPE html>
<html>
<head>
    <title>Track Appointment</title>
</head>
<body style="font-family: Arial; padding:40px;">

    <h1>Track Appointment</h1>

    <form method="GET" action="{{ route('appointments.track') }}">
        <input
            type="text"
            name="code"
            placeholder="Enter Appointment Code"
            value="{{ request('code') }}"
            style="padding:10px;width:300px;"
        >

        <button type="submit">
            Track
        </button>
    </form>

    @if($appointment)

        <hr>

        <h2>{{ $appointment->appointment_code }}</h2>

        <p>
            <strong>Name:</strong>
            {{ $appointment->visitor->full_name }}
        </p>

        <p>
            <strong>Department:</strong>
            {{ $appointment->department->name }}
        </p>

        <p>
            <strong>Date:</strong>
            {{ $appointment->appointment_date->format('d M Y') }}
        </p>

        <p>
            <strong>Time:</strong>
            {{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}
        </p>

        <p>
            <strong>Status:</strong>
            {{ ucfirst($appointment->status) }}
        </p>

    @elseif(request('code'))

        <p style="color:red;">
            Appointment not found.
        </p>

    @endif

</body>
</html>