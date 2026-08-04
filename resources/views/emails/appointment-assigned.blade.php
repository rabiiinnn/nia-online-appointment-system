
<!DOCTYPE html>
<html lang="en">
<body style="font-family: Arial, sans-serif; color: #111827; line-height: 1.6; margin: 0; padding: 0;">
    <div style="background: #0f4c81; color: #ffffff; padding: 18px 22px;">
        <h1 style="font-size: 20px; margin: 0;">Nepal Insurance Authority</h1>
        <p style="margin: 4px 0 0;">Appointment Management System</p>
    </div>

    <div style="padding: 22px;">
        <p>Dear {{ $officer->name }},</p>

        <p>A new appointment has been assigned to you for review.</p>

        <table style="border-collapse: collapse; width: 100%; max-width: 620px; margin: 18px 0;">
            <tr>
                <td style="padding: 8px; background: #f3f4f6; font-weight: bold;">Appointment Code</td>
                <td style="padding: 8px; border-bottom: 1px solid #e5e7eb;">{{ $appointment->appointment_code }}</td>
            </tr>
            <tr>
                <td style="padding: 8px; background: #f3f4f6; font-weight: bold;">Visitor</td>
                <td style="padding: 8px; border-bottom: 1px solid #e5e7eb;">{{ $appointment->visitor->full_name }}</td>
            </tr>
            <tr>
                <td style="padding: 8px; background: #f3f4f6; font-weight: bold;">Phone</td>
                <td style="padding: 8px; border-bottom: 1px solid #e5e7eb;">{{ $appointment->visitor->phone }}</td>
            </tr>
            <tr>
                <td style="padding: 8px; background: #f3f4f6; font-weight: bold;">Department</td>
                <td style="padding: 8px; border-bottom: 1px solid #e5e7eb;">{{ $appointment->department->name }}</td>
            </tr>
            <tr>
                <td style="padding: 8px; background: #f3f4f6; font-weight: bold;">Date and Time</td>
                <td style="padding: 8px; border-bottom: 1px solid #e5e7eb;">
                    {{ $appointment->appointment_date->format('d M Y') }},
                    {{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}
                </td>
            </tr>
            <tr>
                <td style="padding: 8px; background: #f3f4f6; font-weight: bold;">Purpose</td>
                <td style="padding: 8px; border-bottom: 1px solid #e5e7eb;">{{ $appointment->purpose }}</td>
            </tr>
            <tr>
                <td style="padding: 8px; background: #f3f4f6; font-weight: bold;">Agenda</td>
                <td style="padding: 8px; border-bottom: 1px solid #e5e7eb;">{{ $appointment->agenda ?? 'N/A' }}</td>
            </tr>
            @if(! empty($remarks))
                <tr>
                    <td style="padding: 8px; background: #f3f4f6; font-weight: bold;">Assignment Remarks</td>
                    <td style="padding: 8px; border-bottom: 1px solid #e5e7eb;">{{ $remarks }}</td>
                </tr>
            @endif
        </table>

        <p>
            <a href="{{ $reviewUrl }}" style="display: inline-block; background: #2563eb; color: #ffffff; padding: 12px 18px; border-radius: 6px; text-decoration: none; font-weight: bold;">
                Review Appointment
            </a>
        </p>

        <p style="color: #6b7280; font-size: 13px;">
            This secure review link expires in 48 hours and can be used only before the appointment is reviewed.
        </p>

        <p>Regards,<br><strong>Nepal Insurance Authority</strong></p>
    </div>
</body>
</html>
