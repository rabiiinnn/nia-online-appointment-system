# Vulnerability Assessment and Penetration Testing Report

## Project

**Project Name:** NIA Online Appointment System  
**Application Type:** Web-based appointment management system  
**Framework:** Laravel 12  
**Deployment Platform:** Railway  
**Database:** MySQL  
**Live URL:** `https://nia-online-appointment-system-production.up.railway.app`  
**Assessment Type:** Basic VAPT / Security Review for internship submission  

## 1. Executive Summary

This report presents a basic Vulnerability Assessment and Penetration Testing review of the NIA Online Appointment System. The purpose of this assessment is to identify common web application security risks before internship/project submission and before possible organizational use.

The assessment focused on authentication, authorization, route exposure, input validation, deployment configuration, dependency risks, and common Laravel security controls.

Overall, the application has a functional security foundation. Admin functionality is protected using authentication and role-based permissions. CSRF protection is enabled on forms, login attempts are rate limited, and officer approval/rejection links use signed URLs and POST requests.

Some improvements are recommended before official production use, mainly disabling public registration, changing demo credentials, adding stronger anti-spam controls for public booking, and adding security headers.

## 2. Scope

The following areas were reviewed:

- Public appointment booking
- Appointment tracking
- Login and registration
- Admin dashboard
- Department management
- User/officer management
- Appointment assignment
- Officer approval/rejection workflow
- Railway deployment configuration
- Laravel routes and middleware
- Dependency audit where available

The following were not included:

- Aggressive live exploitation
- Denial-of-service testing
- Brute force attacks
- Social engineering
- Server-level vulnerability scanning
- Full source-code audit by a third-party security firm

## 3. Methodology

The assessment followed a basic web application security review approach based on common OWASP-style checks:

- Route and access-control review
- Authentication and session review
- Input validation review
- CSRF protection review
- Dependency vulnerability check
- Deployment configuration review
- Manual inspection of sensitive code paths
- Review of public and admin-facing functionality

## 4. Tools and Commands Used

The following checks were performed locally:

```bash
php artisan route:list
```

Purpose: Review all exposed routes.

```bash
npm audit --omit=dev
```

Purpose: Check production JavaScript dependencies for known vulnerabilities.

```bash
php -l <file>
```

Purpose: Check PHP syntax in security-relevant files.

```bash
rg "pattern"
```

Purpose: Search source code for risky patterns such as raw SQL, unsafe shell calls, public routes, and credential usage.

Composer audit was attempted:

```bash
composer audit
```

However, it could not complete in the local environment due to DNS/network restrictions when reaching Packagist.

## 5. Positive Security Controls Found

### 5.1 Authentication Protection

Admin and internal pages are protected behind Laravel authentication middleware.

Examples:

- `/dashboard`
- `/admin/appointments`
- `/admin/departments`
- `/admin/users`
- `/admin/reports`

### 5.2 Role-Based Access Control

The application uses Spatie Laravel Permission for role and permission management.

Roles include:

- `admin`
- `receptionist`
- `staff`

Permissions include:

- `view appointments`
- `create appointments`
- `edit appointments`
- `confirm appointments`
- `cancel appointments`
- `view departments`
- `create users`
- `view reports`

### 5.3 CSRF Protection

Laravel CSRF protection is used on POST forms through `@csrf`.

Examples:

- Login form
- Logout form
- Appointment booking form
- Admin appointment actions
- Department creation/edit forms

### 5.4 Login Rate Limiting

Laravel Breeze login throttling is enabled. Failed login attempts are rate limited using Laravel's `RateLimiter`.

### 5.5 Secure Officer Review Workflow

Officer approval and rejection links use:

- Signed URLs
- Expiring links
- POST requests for state-changing actions
- One-use approval tokens

This is safer than public GET approval links.

### 5.6 Input Validation

Important inputs are validated using Laravel validation rules.

Examples:

- Phone number format
- Email format
- Appointment date
- Appointment time
- Department existence
- Purpose and agenda length

### 5.7 Deployment Improvements

Railway deployment configuration has been added using `nixpacks.toml`.

The application also supports Railway MySQL variables:

- `MYSQLHOST`
- `MYSQLPORT`
- `MYSQLDATABASE`
- `MYSQLUSER`
- `MYSQLPASSWORD`

## 6. Findings

### Finding 1: Public Registration Is Enabled

**Severity:** High  
**Status:** Remediated  

The `/register` route is publicly accessible. A public visitor can create a normal user account. Although the account does not automatically receive admin privileges, public login account creation is unnecessary for this appointment system.

**Risk:**

- Unwanted user accounts may be created.
- Attackers may attempt account abuse.
- It may confuse the difference between public visitors and internal staff users.

**Evidence:**

Routes include:

```text
GET|HEAD register
POST register
```

**Recommendation:**

Disable public registration in production. Staff and officers should be created only by an admin from `/admin/users/create`.

**Suggested Fix:**

Public registration is now disabled by default. It can only be enabled explicitly using:

```env
ENABLE_PUBLIC_REGISTRATION=true
```

---

### Finding 2: Demo Credentials Exist in Seeder

**Severity:** High  
**Status:** Partially Remediated  

The seeder includes demo accounts such as:

```text
admin@nia.gov.np / Admin@123
reception@nia.gov.np / Reception@123
staff@nia.gov.np / Staff@123
```

**Risk:**

If these credentials remain active in production, unauthorized users could log in if they know or guess the default credentials.

**Recommendation:**

Before official handover:

- Change all demo passwords.
- Disable or delete already-created demo accounts in production.
- Demo account seeding is now disabled by default unless `SEED_DEMO_ACCOUNTS=true`.
- Use `SEED_ADMIN_EMAIL` and `SEED_ADMIN_PASSWORD` for the real company admin.

---

### Finding 3: Public Appointment Booking Has No CAPTCHA

**Severity:** Medium  
**Status:** Partially Remediated  

The public appointment booking form does not currently use CAPTCHA. Public route throttling has been added to reduce automated abuse.

**Risk:**

Automated bots could submit fake appointment requests.

**Recommendation:**

For stronger official use, add one or more of the following:

- Google reCAPTCHA
- Cloudflare Turnstile
- IP-based rate limiting

---

### Finding 4: Appointment Tracking Uses Appointment Code Only

**Severity:** Medium  
**Status:** Remediated  

The appointment tracking page allows status lookup by appointment code only.

**Risk:**

If appointment codes are guessed or leaked, someone may view appointment details.

**Recommendation:**

Appointment tracking now requires:

```text
Appointment Code + Phone Number
```

---

### Finding 5: Security Headers Are Not Explicitly Configured

**Severity:** Medium  
**Status:** Remediated  

The application does not currently define a custom security headers middleware.

Recommended headers include:

- `X-Frame-Options`
- `X-Content-Type-Options`
- `Referrer-Policy`
- `Permissions-Policy`
- `Content-Security-Policy`

**Risk:**

Missing headers can increase exposure to clickjacking, MIME sniffing, or content injection risks.

**Recommendation:**

Laravel middleware has been added for the following security headers:

- `X-Frame-Options`
- `X-Content-Type-Options`
- `Referrer-Policy`
- `Permissions-Policy`

---

### Finding 6: Composer Audit Was Not Completed

**Severity:** Low  
**Status:** Not Verified  

`composer audit` could not complete due to DNS/network restrictions in the local test environment.

**Recommendation:**

Run the following command from a machine with internet access:

```bash
composer audit
```

Resolve any reported vulnerabilities before final production handover.

---

### Finding 7: npm Production Dependency Audit Passed

**Severity:** Informational  
**Status:** Passed  

The following command was run:

```bash
npm audit --omit=dev
```

Result:

```text
found 0 vulnerabilities
```

## 7. Risk Summary

| ID | Finding | Severity | Status |
| --- | --- | --- | --- |
| 1 | Public registration enabled | High | Remediated |
| 2 | Demo credentials in seeder | High | Partially remediated |
| 3 | No CAPTCHA/rate limit on booking | Medium | Partially remediated |
| 4 | Appointment tracking uses code only | Medium | Remediated |
| 5 | Missing explicit security headers | Medium | Remediated |
| 6 | Composer audit not completed | Low | Not verified |
| 7 | npm production audit passed | Informational | Passed |

## 8. Recommended Remediation Plan

## 8.1 Remediation Implemented

The following security improvements were implemented after the initial assessment:

- Public registration disabled by default using `ENABLE_PUBLIC_REGISTRATION=false`.
- Public appointment routes protected with Laravel throttling.
- Appointment tracking changed to require both appointment code and phone number.
- Global security headers middleware added.
- Demo account seeding disabled by default using `SEED_DEMO_ACCOUNTS=false`.
- Company admin seeding remains supported through `SEED_ADMIN_EMAIL` and `SEED_ADMIN_PASSWORD`.

### Immediate Fixes Before Company Handover

1. Confirm `ENABLE_PUBLIC_REGISTRATION=false`.
2. Change/delete already-created demo credentials in production.
3. Confirm Railway has:

```env
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:...
DB_CONNECTION=mysql
```

4. Ensure company admin is created using:

```env
SEED_ADMIN_EMAIL
SEED_ADMIN_PASSWORD
```

### Short-Term Improvements

1. Add CAPTCHA to public booking if spam becomes a problem.
2. Run `composer audit` successfully.
3. Add monitoring and database backup procedures.

### Future Improvements

1. Add audit logs for admin actions.
2. Add backup policy for Railway MySQL database.
3. Add two-factor authentication for admin users.
4. Add custom domain and HTTPS monitoring.
5. Add automated security tests in CI/CD.

## 9. Conclusion

The NIA Online Appointment System is suitable for internship demonstration and basic deployed use. The application has important security foundations such as authentication, role-based access control, CSRF protection, login throttling, input validation, and signed officer approval links.

For official production use, the most important remaining actions are changing or deleting already-created demo accounts, running Composer audit from a network-enabled machine, and adding CAPTCHA if spam becomes a problem.

With the recommended improvements, the project can be made more secure and suitable for organizational use.

## 10. Final VAPT Status

**Current Status:** Suitable for internship submission.  
**Production Status:** Acceptable for controlled/demo production use after changing demo credentials and confirming Railway variables.  
