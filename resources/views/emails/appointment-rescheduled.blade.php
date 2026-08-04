<!DOCTYPE html>
<html lang="en">
<body style="font-family: Arial, sans-serif; color: #111827; line-height: 1.6; margin: 0; padding: 0;">
    <div style="background: #7c3aed; color: #ffffff; padding: 18px 22px;">
        <h1 style="font-size: 20px; margin: 0;">Appointment Rescheduled</h1>
        <p style="margin: 4px 0 0;">Nepal Insurance Authority</p>
    </div>

    <div style="padding: 22px;">
        <p>Dear {{ $appointment->visitor->full_name }},</p>

        <p>Your appointment has been rescheduled by NIA.</p>

        @if(! empty($oldDate) && ! empty($oldTime))
            <p style="color: #6b7280;">
                <strong>Previous Schedule:</strong> {{ $oldDate }} at {{ $oldTime }}
            </p>
        @endif

        <p style="background: #f5f3ff; border: 1px solid #ddd6fe; padding: 14px;">
            <strong>Appointment Code:</strong> {{ $appointment->appointment_code }}<br>
            <strong>Department:</strong> {{ $appointment->department->name }}<br>
            <strong>New Date:</strong> {{ $appointment->appointment_date->format('d M Y') }}<br>
            <strong>New Time:</strong> {{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}
        </p>

        @if(! empty($reason))
            <p><strong>Reason / Remarks:</strong> {{ $reason }}</p>
        @endif

        <p>
            Track your appointment status here:<br>
            <a href="{{ $trackingUrl }}" style="color: #1d4ed8; font-weight: bold;">{{ $trackingUrl }}</a>
        </p>

        <p>Regards,<br><strong>Nepal Insurance Authority</strong></p>
    </div>
</body>
</html>
