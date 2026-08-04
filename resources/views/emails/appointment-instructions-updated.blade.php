<!DOCTYPE html>
<html lang="en">
<body style="font-family: Arial, sans-serif; color: #111827; line-height: 1.6; margin: 0; padding: 0;">
    <div style="background: #1d4ed8; color: #ffffff; padding: 18px 22px;">
        <h1 style="font-size: 20px; margin: 0;">Appointment Instructions Updated</h1>
        <p style="margin: 4px 0 0;">Nepal Insurance Authority</p>
    </div>

    <div style="padding: 22px;">
        <p>Dear {{ $appointment->visitor->full_name }},</p>

        <p>The instructions for your appointment have been updated.</p>

        <p>
            <strong>Appointment Code:</strong> {{ $appointment->appointment_code }}<br>
            <strong>Department:</strong> {{ $appointment->department->name }}<br>
            <strong>Date:</strong> {{ $appointment->appointment_date->format('d M Y') }}<br>
            <strong>Time:</strong> {{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}
        </p>

        <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 14px; white-space: pre-line;">
            <strong>Instructions:</strong><br>{{ $appointment->visitor_instructions }}
        </div>

        @if(! empty($trackingUrl))
            <p><a href="{{ $trackingUrl }}">Track this appointment</a></p>
        @endif

        <p>Regards,<br><strong>Nepal Insurance Authority</strong></p>
    </div>
</body>
</html>
