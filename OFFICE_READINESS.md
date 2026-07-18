# Office Readiness Notes

This system is prepared as a professional internship demo and office-ready foundation for the Nepal Insurance Authority appointment workflow.

## Demo-Ready Capabilities

- Public appointment booking with department, date, and time slot selection.
- Appointment tracking using appointment code and visitor phone number.
- Admin dashboard with operational counts and unassigned appointment visibility.
- Department management with working hours, slot duration, and daily capacity.
- Official employee creation for administrators, receptionists, officers, staff, and secretariat employees.
- Official employee edit, deactivate, and safe delete workflow.
- Employee assignment for pending and rescheduled appointments.
- Forward appointment workflow for secretariat, officer, employee, and department handoff.
- Internal forwarding remarks recorded in the appointment timeline.
- Appointment reschedule workflow with reason and timeline record.
- Email-based officer review link for approve/reject workflow.
- Appointment status handling: pending, confirmed, completed, cancelled, and no-show.
- Activity timeline for each appointment to support accountability.
- Basic production hardening, including role-based access, throttling, and security headers.

## Practical Office Workflow Case Study

Large offices usually do not send every visitor directly to a department head. A practical NIA workflow can be:

1. A visitor requests an appointment with a department or senior office, such as Executive Director.
2. The reception/admin desk reviews the visitor details, purpose, agenda, and requested time.
3. The appointment is assigned to the related secretariat user, for example `Executive Director Secretariat`.
4. The secretariat checks the head/officer schedule and decides whether the time is acceptable.
5. If acceptable, the secretariat/officer approves the appointment using the secure review link or admin panel.
6. If another officer, employee, secretary, or department needs to review it, the appointment is forwarded with remarks.
7. If the time is not acceptable, the secretary/admin reschedules the appointment with a reason.
8. If the request is not suitable, the appointment is rejected/cancelled with a reason.
9. All actions are visible in the appointment activity timeline for audit and accountability.

For demo purposes, create a department such as `Executive Director` or `CEO Office`, then create employees named `Executive Director Secretariat` and `Executive Director` with suitable designations. Assign senior-office appointment requests to the secretariat employee first.

## Required Before Full Official Use

- Official NIA domain and SSL-managed production hosting.
- Official SMTP server or approved email provider.
- SMS gateway integration for visitor notifications.
- Database backup policy and restore testing.
- Monitoring and alerting for application errors.
- Formal VAPT by an authorized security tester.
- Privacy policy and data retention rules for phone, email, and citizenship data.
- Separate staging and production environments.

## Deployment Notes

After pulling new code on Railway, run migrations:

```bash
php artisan migrate --force
```

For first deployment or role repair, run:

```bash
php artisan db:seed --force
```

Email will only send when these variables are configured with real provider values:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-real-email@example.com
MAIL_PASSWORD=your-provider-app-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=your-real-email@example.com
MAIL_FROM_NAME=NIA Appointment System
```
