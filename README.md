# NIA Online Appointment System

Laravel-based appointment management system for Nepal Insurance Authority (NIA). The system supports public appointment booking, appointment tracking, receptionist walk-in registration, officer review, department management, role-based access, email notifications, and administrative reporting.

## Key Features

- Public appointment booking with department-wise time slots.
- Appointment status tracking by appointment code.
- Holiday and Saturday closure checks.
- Receptionist walk-in registration with real-time slot validation.
- Admin dashboard with daily and monthly appointment statistics.
- Department setup with working hours, slot duration, and daily appointment limits.
- Role and permission management using Spatie Laravel Permission.
- Officer assignment with signed, expiring, one-use review links.
- Email notifications for officer review, approval, and rejection.
- Appointment reports with status, department, and date filters.

## Technology Stack

- PHP 8.2+
- Laravel 12
- MySQL or MariaDB
- Tailwind CSS
- Vite
- Spatie Laravel Permission

## Required Server Extensions

Enable these PHP extensions before installation:

- `pdo_mysql`
- `mbstring`
- `openssl`
- `tokenizer`
- `xml`
- `ctype`
- `json`
- `curl`
- `fileinfo`
- `zip`

For running the default test suite with SQLite, also enable:

- `pdo_sqlite`

## Local Installation

1. Clone the project.

```bash
git clone https://github.com/rabiiinnn/nia-online-appointment-system.git
cd nia-online-appointment-system
```

2. Install backend and frontend dependencies.

```bash
composer install
npm install
```

3. Create the environment file.

```bash
cp .env.example .env
php artisan key:generate
```

4. Create a MySQL database.

```sql
CREATE DATABASE nia_appointment_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

5. Update `.env`.

```env
APP_NAME="NIA Appointment System"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nia_appointment_system
DB_USERNAME=root
DB_PASSWORD=

MAIL_MAILER=smtp
MAIL_HOST=your-smtp-host
MAIL_PORT=587
MAIL_USERNAME=your-smtp-username
MAIL_PASSWORD=your-smtp-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=appointments@nia.gov.np
MAIL_FROM_NAME="${APP_NAME}"
```

6. Run migrations and seed demo data.

```bash
php artisan migrate --seed
```

7. Build frontend assets.

```bash
npm run build
```

8. Start the local server.

```bash
php artisan serve
```

Open `http://localhost:8000`.

## Demo Accounts

These accounts are created by `php artisan migrate --seed`.

| Role | Email | Password |
| --- | --- | --- |
| Admin | `admin@nia.gov.np` | `Admin@123` |
| Receptionist | `reception@nia.gov.np` | `Reception@123` |
| Staff Officer | `staff@nia.gov.np` | `Staff@123` |

For production, change these passwords immediately after deployment.

## Production Deployment Checklist

Before using this system officially:

- Set `APP_ENV=production`.
- Set `APP_DEBUG=false`.
- Set a real `APP_URL` with HTTPS.
- Configure a production MySQL/MariaDB database.
- Configure official SMTP credentials.
- Run `composer install --no-dev --optimize-autoloader`.
- Run `npm ci && npm run build`.
- Run `php artisan migrate --force`.
- Run `php artisan config:cache`.
- Run `php artisan route:cache`.
- Run `php artisan view:cache`.
- Configure daily database backups.
- Configure HTTPS/SSL.
- Restrict server access to authorized administrators.
- Change seeded/demo passwords.
- Test booking, tracking, login, walk-in registration, officer review, and reporting before going live.

## Railway Deployment

This repository includes `nixpacks.toml` and `RAILWAY_DEPLOYMENT.md` for Railway hosting.

Quick Railway requirements:

- Add a MySQL service in Railway.
- Set `APP_KEY`, `APP_ENV=production`, `APP_DEBUG=false`, and `APP_URL`.
- Keep `DB_CONNECTION=mysql`.
- Set SMTP variables if email notifications are required.
- Railway-provided `MYSQLHOST`, `MYSQLPORT`, `MYSQLDATABASE`, `MYSQLUSER`, and `MYSQLPASSWORD` are read automatically.
- Railway startup runs `php artisan db:seed --force`, so default departments, permissions, roles, and demo admin accounts are created automatically.

Admin login path:

```text
/login
```

For company handover, set these Railway variables before redeploying:

```env
SEED_ADMIN_NAME="Company Administrator"
SEED_ADMIN_EMAIL=company-admin@example.com
SEED_ADMIN_PASSWORD=change-this-strong-password
SEED_ADMIN_PHONE=9800000000
```

The seeder will create or update that account and assign the `admin` role.

## Useful Commands

```bash
php artisan migrate:fresh --seed
php artisan test
npm run build
php artisan route:list
php artisan config:clear
php artisan cache:clear
```

## Main Workflows

### Public Visitor

1. Visitor opens `/appointment/book`.
2. Visitor selects department and date.
3. System shows available slots.
4. Visitor submits details, purpose, and agenda.
5. System creates a pending appointment and displays confirmation code.
6. Visitor tracks status using `/appointment/track`.

### Receptionist/Admin

1. User logs in.
2. User views dashboard and appointment list.
3. User registers walk-in appointments or assigns pending appointments to officers.
4. System emails the assigned officer a secure review link.
5. User can confirm, cancel, complete, or mark appointments as no-show based on permissions.

### Officer Review

1. Officer receives a signed email link.
2. Officer opens the secure review page.
3. Officer approves or rejects the appointment.
4. System updates the appointment once and disables the token.
5. Visitor receives an email notification.

## Security Notes

- Approval and rejection links are signed, throttled, expiring, and one-use.
- Admin actions use Laravel authentication and Spatie permissions.
- `.env` must never be committed or shared publicly.
- Production must use HTTPS.
- Demo credentials must be changed before official use.

## Known Operational Requirements

- A working SMTP server is required for officer and visitor email notifications.
- The production server must run scheduled database backups.
- The organization should define who owns admin, receptionist, and staff accounts.
- Staff should test the process for at least one week in a staging environment before real public launch.
