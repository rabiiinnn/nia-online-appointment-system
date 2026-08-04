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

        <input
            type="text"
            name="phone"
            placeholder="Enter Phone Number"
            value="{{ request('phone') }}"
            style="padding:10px;width:300px;"
        >

        <button type="submit">
            Track
        </button>
    </form>

    @if(isset($trackingErrors) && $trackingErrors->isNotEmpty())
        <p style="color:red;">
            {{ $trackingErrors->first() }}
        </p>
    @elseif(request('code') && ! request('phone') && ! request()->hasValidSignature())
        <p style="color:#92400e;background:#fffbeb;border:1px solid #fde68a;padding:12px;">
            Please enter your phone number to verify and view this appointment status.
        </p>
    @endif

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
            {{ ucfirst(str_replace('_', ' ', $appointment->status)) }}
        </p>

        @if($appointment->status === 'rescheduled')
            <p style="background:#fff7ed;border:1px solid #fed7aa;padding:12px;color:#9a3412;">
                Your appointment schedule has been updated. Please attend on the latest date and time shown above.
            </p>
        @endif

        @if($appointment->visitor_instructions)
            <div style="background:#eff6ff;border:1px solid #bfdbfe;padding:12px;color:#1e3a8a;white-space:pre-line;">
                <strong>Visitor Instructions:</strong><br>{{ $appointment->visitor_instructions }}
            </div>
        @endif

        @if($appointment->cancellation_reason)
            <p>
                <strong>Reason:</strong>
                {{ $appointment->cancellation_reason }}
            </p>
        @endif

    @elseif(request('code') && request('phone'))

        <p style="color:red;">
            Appointment not found. Please check both appointment code and phone number.
        </p>

    @endif

</body>
</html>
