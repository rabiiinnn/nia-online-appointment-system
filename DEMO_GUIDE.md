# NIA Appointment System Demo Guide

## Main Demo Roles

- Super Admin: controls departments, employees, reports, and all appointments.
- Department Admin: controls appointments and employees for only one department.
- Employee / Officer / Secretary: sees assigned appointments and internal office requests.
- Reception Desk: verifies appointment codes and handles same-day walk-in appointments.
- Visitor: books an appointment publicly and tracks status by appointment code and phone number.

## Demo Flow

1. Visitor opens `/appointment/book`.
2. Visitor selects department, date, slot, purpose, and agenda.
3. System creates a pending appointment and shows an appointment code with QR.
4. Admin or department admin opens `/admin/appointments`.
5. The department reviews, assigns, forwards, reschedules, confirms, rejects, completes, or marks no-show.
6. Employee logs in and sees only their assigned work on `/dashboard`.
7. Reception or staff opens `/admin/appointments/verify` to verify an appointment code from QR or visitor slip.
8. Internal employees use `/internal-requests` for office-to-office meeting requests.

## Account Setup

For a real demo, create accounts from:

`Employees -> Add Employee`

Recommended demo users:

- One Super Admin
- One Department Admin for each important department
- One Secretary for Executive Director / CEO department
- One Reception Desk user
- Two normal Employee / Officer users

When adding an employee, the email and password created by the super admin are used for that employee's login. The dashboard changes automatically based on the access level.

## Important Deployment Steps

After pulling new code on Railway or local server, run:

```bash
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

If demo credentials are needed locally, set `SEED_DEMO_ACCOUNTS=true` and run:

```bash
php artisan db:seed
```

For production/demo on Railway, prefer `SEED_ADMIN_EMAIL` and `SEED_ADMIN_PASSWORD` instead of public demo credentials.

## Verification Checklist

- Visitor can book an appointment.
- Visitor can track by appointment code and phone.
- Super admin can see all departments and all appointments.
- Department admin can see only their own department.
- Employee can see only assigned appointments.
- Internal request forwarding/reschedule/decision creates a visible timeline.
- Appointment verify page opens the official record from an appointment code.
