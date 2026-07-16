# Railway Deployment Guide

This project is configured for Railway with `nixpacks.toml`.

## Railway Services

Create two Railway services:

1. The Laravel web service from this GitHub repository.
2. A MySQL database service.

## Required Variables

Set these variables in the Laravel web service:

```env
APP_NAME="NIA Appointment System"
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:PASTE_GENERATED_KEY_HERE
APP_URL=https://your-railway-domain.up.railway.app

DB_CONNECTION=mysql
CACHE_STORE=file
SESSION_DRIVER=database
QUEUE_CONNECTION=sync
LOG_CHANNEL=stderr

SEED_ADMIN_NAME="Company Administrator"
SEED_ADMIN_EMAIL=company-admin@example.com
SEED_ADMIN_PASSWORD=change-this-strong-password
SEED_ADMIN_PHONE=9800000000

MAIL_MAILER=smtp
MAIL_HOST=your-smtp-host
MAIL_PORT=587
MAIL_USERNAME=your-smtp-username
MAIL_PASSWORD=your-smtp-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=appointments@nia.gov.np
MAIL_FROM_NAME="${APP_NAME}"
```

Railway MySQL commonly exposes these variables:

```env
MYSQLHOST
MYSQLPORT
MYSQLDATABASE
MYSQLUSER
MYSQLPASSWORD
```

The app reads those automatically and gives them priority over `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD`. This prevents accidental `DB_HOST=127.0.0.1` crashes on Railway.

## Generate `APP_KEY`

Run this locally:

```bash
php artisan key:generate --show
```

Copy the output into Railway as `APP_KEY`.

## Start Command

Railway will use the `nixpacks.toml` start command:

```bash
php artisan migrate --force && php artisan db:seed --force && php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan serve --host=0.0.0.0 --port=${PORT:-8080}
```

This runs migrations and seeds the default permissions, departments, and demo admin accounts before starting the web server.

## Common Railway Problems

### 500 error after deploy

Check:

- `APP_KEY` is set.
- `APP_DEBUG=false` for production.
- MySQL service is attached to the web service.
- `MYSQLHOST`, `MYSQLDATABASE`, `MYSQLUSER`, and `MYSQLPASSWORD` exist in the web service variables.

### CSS not loading

Check the build logs for:

```bash
npm run build
```

The repository includes Vite build commands in `nixpacks.toml`.

### Database connection error

Make sure the MySQL variables are available in the Laravel web service, not only in the MySQL service.

### Email not sending

Railway does not provide SMTP automatically. Use Gmail SMTP, Mailgun, Brevo, SendGrid, or the company SMTP server.

## After Deployment

Log in with the seeded admin account and immediately change the password:

```text
admin@nia.gov.np / Admin@123
```

For official use, create real staff accounts and disable demo credentials.

Admin login URL:

```text
https://your-railway-domain.up.railway.app/login
```

To create a real company admin, set `SEED_ADMIN_EMAIL` and `SEED_ADMIN_PASSWORD` in Railway variables, redeploy, then log in with those credentials. After handover, remove or rotate any demo credentials.
