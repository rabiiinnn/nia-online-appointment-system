<!DOCTYPE html>
<html lang="en">
<body style="font-family: Arial, sans-serif; color: #111827; line-height: 1.6; margin: 0; padding: 0;">
    <div style="background: #1d4ed8; color: #ffffff; padding: 18px 22px;">
        <h1 style="font-size: 20px; margin: 0;">Appointment Request Received</h1>
        <p style="margin: 4px 0 0;">Nepal Insurance Authority</p>
    </div>

    <div style="padding: 22px;">
        <p>Dear {{ $appointment->visitor->full_name }},</p>

        <p>Your appointment request has been received and is pending review by NIA.</p>

        <p>
            <strong>Appointment Code:</strong> {{ $appointment->appointment_code }}<br>
            <strong>Department:</strong> {{ $appointment->department->name }}<br>
            <strong>Requested Date:</strong> {{ $appointment->appointment_date->format('d M Y') }}<br>
            <strong>Requested Time:</strong> {{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}
        </p>

        <p>
            Track your appointment status here:<br>
            <a href="{{ $trackingUrl }}" style="color: #1d4ed8; font-weight: bold;">{{ $trackingUrl }}</a>
        </p>

        <p>Please keep your appointment code safe. You will receive another email after NIA confirms, reschedules, or rejects the request.</p>

        <p>Regards,<br><strong>Nepal Insurance Authority</strong></p>
    </div>
</body>
</html>
