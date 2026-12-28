# Online Appointment System--simulation

A Laravel appointment and meeting-coordination system for the Nepal Insurance Authority. It supports public bookings, reception operations, officer decisions, executive-secretary coordination, internal requests, rescheduling, visitor notifications, and appointment tracking.

## System Workflow

![NIA appointment system workflow](docs/images/nia-online-appointment-system-workflow.png)

### Public appointment

1. A visitor opens `/appointment/book`.
2. The visitor chooses a department, date, generated time slot, and optionally a specific meeting host.
3. CAPTCHA and rate limits protect the public form.
4. The system creates a pending request and gives the visitor a tracking code.
5. Reception or department management handles general department requests.
6. A request for a specific officer appears for that officer and the officer's assigned secretary.
7. The officer confirms, declines, reschedules, or delegates the meeting.
8. The visitor receives status and instruction updates by email when an email address is available.

### Executive or pre-approved meeting

![Executive meeting workflow](docs/images/executive-meeting-appointment-workflow.png)

If an officer already invited a visitor verbally or outside the system, the secretary or reception desk uses **Appointments → Pre-approved Appointment**. They select the officer, reserve one of the generated slots, record who authorized the visit, add coordination notes, and provide visitor instructions. The visitor does not need to make a duplicate online booking.

## User Roles

| Role | Main responsibility | Appointment access |
| --- | --- | --- |
| Super Admin | Departments, employees, access, all appointments, reports | All departments |
| Department Admin | Department queue, assignment, decisions, reporting | Own department |
| Reception Desk | General booking desk, walk-ins, check-in, visitor assistance | Own department |
| Executive Secretary | Schedules, briefings, visitor instructions, follow-up | Only appointments of explicitly assigned officers |
| Officer / Employee | Meeting decisions, private preparation, outcomes, delegation | Only meetings assigned to that officer |

An administrator must explicitly link each secretary to one or more officers. Primary and backup secretaries are supported. Department membership alone does not give a secretary access to every officer's meetings.

## Meeting Notes

The meeting workspace separates notes by purpose and visibility:

| Note type | Who can use or see it |
| --- | --- |
| Coordination note | Authorized appointment team |
| Secretary briefing | Assigned secretary and meeting officer |
| Private preparation | Meeting officer only |
| Visitor instruction | Authorized staff and the visitor through tracking/email |
| Meeting outcome | Officer, secretary, and authorized management |
| Follow-up action | Assigned employee, with a due date and completion status |

Follow-up notes do not change appointment ownership. Forwarding/delegating a meeting is a separate action.

## Main Features

- Public appointment booking and tracking
- Optional preferred officer/meeting-host selection
- Google reCAPTCHA v2 support with local one-time fallback CAPTCHA
- IP and phone-number booking rate limits
- Generated department time slots
- Officer availability, blocked-time, and leave-aware slots
- Secure officer approval links
- Dashboard and email rescheduling using generated available slots
- Department and employee access isolation
- Explicit officer-to-secretary assignments
- Primary and backup secretary coverage
- Walk-in and pre-approved appointment registration
- Meeting briefings, private preparation, outcomes, and follow-up tasks
- Visitor-facing instructions and email updates
- Role-targeted in-app notifications with an unread bell and history
- Optional short sound, vibration, browser alerts, and temporary mute controls
- Appointment activity timeline
- Internal meeting requests
- Reports and QR/code verification

## Technology

- PHP 8.2+
- Laravel 12
- MySQL or MariaDB
- Blade, Tailwind CSS, Alpine.js, and Vite
- Spatie Laravel Permission
- Pest/PHPUnit

## Local Setup

1. Install backend dependencies.

```bash
composer install
```

2. Install frontend dependencies.

```bash
npm install
```

3. Create the environment file and application key.

```bash
cp .env.example .env
php artisan key:generate
```

4. Configure the database and mail settings in `.env`.

5. Run migrations and seed the local roles, permissions, departments, and demo accounts.

```bash
php artisan migrate --seed
```

6. Start the frontend and Laravel development servers in separate terminals.

```bash
npm run dev
php artisan serve
```

Open `http://127.0.0.1:8000`.

## Google reCAPTCHA

Register a reCAPTCHA v2 checkbox key and add the local and production hostnames in the Google console. Use hostnames only, without `http://`, ports, or paths.

```env
APPOINTMENT_CAPTCHA_ENABLED=true
APPOINTMENT_CAPTCHA_DRIVER=recaptcha
RECAPTCHA_SITE_KEY=your-site-key
RECAPTCHA_SECRET_KEY=your-secret-key
```

For local development, add `localhost` and use `http://localhost:8000`. Add the real domain before production deployment. Never commit `.env` or publish secret keys.

Production booking fails closed with HTTP 503 when reCAPTCHA is enabled but either key is missing. The local one-time question is a development fallback, not the production security control.

## Email

Configure SMTP variables in `.env`. Email is used for visitor confirmations, reschedules, cancellations, instructions, and officer-review links. The appointment is still saved if mail delivery fails, and the failure is recorded in the activity timeline.

In production, keep `QUEUE_CONNECTION=database` and run a supervised queue worker so email delivery does not delay appointment requests:

```bash
php artisan queue:work --sleep=3 --tries=3 --timeout=90
```

The worker must be managed by Supervisor, systemd, or the hosting platform and restarted during deployment with `php artisan queue:restart`. Monitor `failed_jobs` and configure an operational alert when jobs fail.

## Staff Notifications

Authenticated employees receive database-backed notifications according to their role and appointment access. Assigned officers and their active secretaries receive appointment updates; unassigned requests go to the relevant department queue. Notifications never include private preparation notes or detailed visitor information in browser alerts.

The navigation bell refreshes every 20 seconds by default:

```env
APPOINTMENT_NOTIFICATION_POLL_SECONDS=20
```

Sound, vibration, and browser alerts are opt-in from the bell panel. Enabling sound plays a short preview so the browser records the employee's permission. Browser alerts require HTTPS in production, and vibration depends on device/browser support. Email remains the fallback when an employee is not signed in.

## Useful Commands

```bash
php artisan migrate
php artisan db:seed
php artisan test
npm run build
php artisan route:list
php artisan optimize:clear
```

## Production Checklist

- Set `APP_ENV=production`, `APP_DEBUG=false`, and the correct HTTPS `APP_URL`.
- Use a production MySQL/MariaDB database with scheduled backups.
- Configure official SMTP credentials and verify delivery.
- Run a supervised queue worker and monitor failed jobs.
- Configure SPF, DKIM, and DMARC for the official sending domain.
- Verify notification recipient rules, polling, sound/mute controls, and unread history.
- Register the production hostname for Google reCAPTCHA.
- Run `composer install --no-dev --optimize-autoloader`.
- Run `npm ci && npm run build`.
- Run `php artisan migrate --force`.
- Cache configuration, routes, and views.
- Create named employee accounts; do not share accounts.
- Require multi-factor authentication for administrators and other privileged accounts before Internet-facing launch.
- Assign each secretary to the correct officer(s).
- Disable or change all demo credentials.
- Test booking, tracking, email, rescheduling, secretary access, officer privacy, and backups in staging.
- Define data-retention, audit-log, and incident-response policies before official use.
- Test encrypted backups and perform a documented restore exercise.
- Add uptime, application-error, queue, database-capacity, and mail-delivery monitoring.
- Complete an independent vulnerability assessment and penetration test before public launch.

The current data model is department-based and represents one office calendar. A nationwide rollout across NIA province offices requires an explicit office/location entity, office-specific employees, holidays, hours, appointment codes, reports, and access boundaries before those locations share one installation.

## Tests

The feature suite covers booking protection, generated slots, rescheduling, signed officer actions, department boundaries, secretary-to-officer boundaries, private notes, follow-up ownership, notification recipients, unread state, and alert preferences.

```bash
php artisan test
```

## Important Operational Rules

- An appointment belongs to its selected or assigned meeting officer.
- A secretary coordinates only the officers assigned by an administrator.
- Reception handles the general department queue; it is not the executive-secretary role.
- Officer-private preparation must never be copied into visitor instructions or general activity descriptions.
- A follow-up task does not transfer the appointment.
- Cross-department transfer is restricted to the super administrator.
