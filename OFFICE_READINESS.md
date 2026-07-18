# Office Readiness Notes

This system is prepared as a professional internship demo and office-ready foundation for the Nepal Insurance Authority appointment workflow.

## Demo-Ready Capabilities

- Public appointment booking with department, date, and time slot selection.
- Appointment tracking using appointment code and visitor phone number.
- Admin dashboard with operational counts and unassigned appointment visibility.
- Department management with working hours, slot duration, and daily capacity.
- Official user creation for administrators, receptionists, and officers.
- Officer assignment for pending appointments.
- Email-based officer review link for approve/reject workflow.
- Appointment status handling: pending, confirmed, completed, cancelled, and no-show.
- Activity timeline for each appointment to support accountability.
- Basic production hardening, including role-based access, throttling, and security headers.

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
