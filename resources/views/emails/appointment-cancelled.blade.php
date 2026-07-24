<!DOCTYPE html>
<html lang="en">
<body style="font-family: Arial, sans-serif; color: #111827; line-height: 1.6; margin: 0; padding: 0;">
    <div style="background: #991b1b; color: #ffffff; padding: 18px 22px;">
        <h1 style="font-size: 20px; margin: 0;">Appointment Cancelled</h1>
        <p style="margin: 4px 0 0;">Nepal Insurance Authority</p>
    </div>

    <div style="padding: 22px;">
        <p>Dear {{ $appointment->visitor->full_name }},</p>

        <p>Your appointment has been cancelled.</p>

        <p>
            <strong>Appointment Code:</strong> {{ $appointment->appointment_code }}<br>
            <strong>Department:</strong> {{ $appointment->department->name }}
        </p>

        @if(! empty($reason))
            <p><strong>Reason:</strong> {{ $reason }}</p>
        @endif

        <p>You may submit a new appointment request if another meeting is required.</p>

        <p>Regards,<br><strong>Nepal Insurance Authority</strong></p>
    </div>
</body>
</html>
