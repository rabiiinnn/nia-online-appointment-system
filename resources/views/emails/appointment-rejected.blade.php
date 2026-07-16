<!DOCTYPE html>
<html lang="en">
<body style="font-family: Arial, sans-serif; color: #111827; line-height: 1.6; margin: 0; padding: 0;">
    <div style="background: #991b1b; color: #ffffff; padding: 18px 22px;">
        <h1 style="font-size: 20px; margin: 0;">Appointment Not Approved</h1>
        <p style="margin: 4px 0 0;">Nepal Insurance Authority</p>
    </div>

    <div style="padding: 22px;">
        <p>Dear {{ $appointment->visitor->full_name }},</p>

        <p>Your appointment request could not be approved at this time.</p>

        <p>
            <strong>Appointment Code:</strong> {{ $appointment->appointment_code }}<br>
            <strong>Department:</strong> {{ $appointment->department->name }}
        </p>

        <p>You may contact the NIA office for further information or submit a new appointment request.</p>

        <p>Regards,<br><strong>Nepal Insurance Authority</strong></p>
    </div>
</body>
</html>
