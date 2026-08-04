# Internship Project Report

## NIA Online Appointment System

**Submitted by:** Rabin Adhikari  
**Program:** Bachelor Level, 8th Semester  
**College:** [Your College Name]  
**Internship Organization:** [Company / Organization Name]  
**Project Organization:** Nepal Insurance Authority  
**Supervisor:** [Supervisor Name]  
**Submitted to:** [Department / Faculty Name]  
**Date:** [Submission Date]

---

## Declaration

I hereby declare that this internship project report titled **"NIA Online Appointment System"** is my original work completed during my internship period. The project was developed to support appointment booking, appointment tracking, employee assignment, department-level review, internal meeting requests, and administrative reporting for an organization such as Nepal Insurance Authority.

All sources, tools, frameworks, and references used during the development of this project have been acknowledged in this report.

**Signature:** ______________________  
**Name:** Rabin Adhikari  
**Date:** ______________________

---

## Acknowledgement

I would like to express my sincere gratitude to my college, internship supervisor, teachers, and mentors for their guidance and support throughout this project. I am also thankful to the organization and team members who helped me understand practical office appointment workflows, employee responsibilities, department-level review, and system requirements.

This project helped me improve my knowledge of Laravel, database design, role-based access control, email notification systems, deployment, testing, and professional software development practices.

---

## Abstract

The **NIA Online Appointment System** is a web-based appointment management system developed using Laravel. The system is designed for a government or large office environment where public visitors, reception staff, department administrators, officers, secretaries, and super administrators need a controlled appointment workflow.

The system allows public visitors to book appointments by selecting a department, preferred date, and available time slot. After booking, the visitor receives an appointment code and can track the status of the request. Administrators and department administrators can review appointments, assign them to employees, forward them to another department or officer, reschedule the meeting, confirm, reject, complete, or mark the appointment as no-show. Employees can log in to their own dashboard to view assigned appointments and internal office meeting requests.

The project also includes email notifications, QR/code-based appointment verification, role-based access control, activity timelines, reporting, and basic VAPT security improvements. The system was prepared as an internship project and as a professional demo-ready foundation for possible official use after further organizational review, official domain setup, official SMTP configuration, and formal security testing.

---

## Table of Contents

1. Introduction  
2. Problem Statement  
3. Objectives  
4. Scope of the Project  
5. System Users and Roles  
6. Requirement Analysis  
7. System Design  
8. Database Design  
9. Implementation Details  
10. Main System Workflows  
11. Testing and Validation  
12. Security and VAPT Summary  
13. Deployment and Operation  
14. Results and Discussion  
15. Limitations  
16. Future Enhancements  
17. Conclusion  
18. References  
19. Appendix

---

# Chapter 1: Introduction

## 1.1 Background

Many government and large office organizations handle daily visitor appointments manually through phone calls, emails, reception desks, or informal communication. This creates difficulty in tracking visitor requests, managing officer availability, maintaining appointment history, and ensuring that the correct department or employee handles each request.

The Nepal Insurance Authority appointment workflow requires more than a simple booking form. In a practical office, a visitor may request to meet a department, a department head, an executive officer, or a secretary. The request may need to be reviewed, forwarded, rescheduled, confirmed, rejected, or completed by authorized employees. Internal employees may also need to request meetings with other departments or officers.

The NIA Online Appointment System was developed to digitize and organize these workflows in a structured web application.

## 1.2 Project Overview

The project is a Laravel-based web application that provides:

- Public appointment booking.
- Appointment tracking by code and phone number.
- Department-wise appointment slots.
- Admin and department admin dashboards.
- Employee/officer/secretary dashboard.
- Appointment assignment and forwarding.
- Rescheduling with remarks.
- Internal meeting request workflow.
- Email notifications.
- QR/code-based verification.
- Reports and activity timeline.
- Role-based access control.

## 1.3 Technology Stack

| Layer | Technology |
| --- | --- |
| Backend Framework | Laravel 12 |
| Programming Language | PHP 8.2+ |
| Database | MySQL / MariaDB |
| Frontend | Blade Templates, Tailwind CSS, Vite |
| Authentication | Laravel Breeze |
| Authorization | Spatie Laravel Permission |
| Email | Laravel Mail with SMTP |
| Testing | Laravel Feature Tests |
| Deployment Platform | Railway for demo deployment |

---

# Chapter 2: Problem Statement

In a manual appointment system, the organization may face the following problems:

- Visitors cannot easily know available appointment slots.
- The same time slot may be booked by multiple people.
- Reception staff may need to manually record and search appointments.
- Department heads and officers may receive unfiltered visitor requests.
- Secretaries may need to coordinate meetings without a digital workflow.
- Appointment history and remarks may be lost.
- Visitors may not receive proper confirmation or rejection information.
- Admins may not have reports on daily, monthly, department-wise, or employee-wise appointments.
- Internal employees may not have a proper channel to request meetings with other departments.
- Security and access control may be weak if records are handled manually.

The proposed system solves these issues through a centralized digital appointment management platform.

---

# Chapter 3: Objectives

## 3.1 General Objective

To develop a professional web-based appointment management system for Nepal Insurance Authority that supports public appointment booking, department-level review, employee assignment, internal meeting requests, email notifications, and administrative control.

## 3.2 Specific Objectives

- To allow visitors to book appointments online.
- To prevent duplicate booking of the same time slot.
- To allow visitors to track appointment status using appointment code and phone number.
- To provide a super admin dashboard for complete system control.
- To provide department admins with access to only their respective department.
- To provide employees, officers, and secretaries with their own dashboard.
- To support appointment assignment, forwarding, rescheduling, confirmation, rejection, completion, and no-show marking.
- To support internal office meeting requests between employees and departments.
- To send email notifications to visitors and employees.
- To maintain an activity timeline for audit and accountability.
- To support basic reporting and VAPT security readiness.

---

# Chapter 4: Scope of the Project

## 4.1 In Scope

- Public visitor appointment booking.
- Department-wise slot management.
- Visitor appointment tracking.
- Admin, department admin, reception, and employee login.
- Employee management by super admin.
- Appointment assignment and forwarding.
- Appointment rescheduling with remarks.
- Internal meeting request workflow.
- Email notifications.
- QR/code-based appointment verification.
- Dashboard statistics and reports.
- Basic security hardening.
- Demo deployment configuration.

## 4.2 Out of Scope

- SMS gateway integration.
- Government single sign-on integration.
- Online payment.
- Advanced calendar synchronization.
- Full production server monitoring.
- Formal third-party VAPT certification.
- Official NIA domain and official SMTP configuration.

---

# Chapter 5: System Users and Roles

## 5.1 Visitor

A visitor is an external person who wants to meet an officer, employee, secretary, or department. The visitor can:

- Book an appointment.
- Select department, date, and time.
- Provide personal details, purpose, and agenda.
- Receive appointment code.
- Track appointment status.
- Receive email updates.

## 5.2 Super Admin

The super admin controls the complete system. The super admin can:

- View all appointments.
- Manage departments.
- Manage employees.
- Create department admins.
- Assign and forward appointments.
- Reschedule, confirm, reject, complete, or mark no-show.
- View reports.
- Change employee passwords.

## 5.3 Department Admin

A department admin controls only one department. The department admin can:

- View appointments for their department.
- Assign appointments to employees in the department.
- Forward appointments with remarks.
- Reschedule appointments.
- Confirm or reject appointments.
- View department-level appointment records.

## 5.4 Employee / Officer / Secretary

An employee has a personal dashboard. The employee can:

- View assigned appointments.
- Review visitor details and agenda.
- Add remarks.
- Accept or reject appointments where permitted.
- Forward appointment requests.
- Create internal meeting requests.
- View daily schedule.

## 5.5 Reception Desk

Reception users support front-desk operations. They can:

- Register walk-in appointments.
- Verify appointment code or QR.
- Check appointment details when a visitor arrives.

---

# Chapter 6: Requirement Analysis

## 6.1 Functional Requirements

| ID | Requirement |
| --- | --- |
| FR-01 | The system shall allow visitors to book appointments online. |
| FR-02 | The system shall show available time slots department-wise. |
| FR-03 | The system shall prevent duplicate bookings for the same department, date, and time. |
| FR-04 | The system shall generate a unique appointment code. |
| FR-05 | The system shall allow visitors to track appointments using code and phone number. |
| FR-06 | The system shall allow admins to manage departments. |
| FR-07 | The system shall allow admins to manage employees and passwords. |
| FR-08 | The system shall provide separate dashboards based on role. |
| FR-09 | The system shall allow assignment of appointments to employees. |
| FR-10 | The system shall allow forwarding with remarks. |
| FR-11 | The system shall allow rescheduling with reason. |
| FR-12 | The system shall send email notifications where SMTP is configured. |
| FR-13 | The system shall maintain activity timeline for each appointment. |
| FR-14 | The system shall support internal meeting requests. |
| FR-15 | The system shall provide reports and appointment filtering. |

## 6.2 Non-Functional Requirements

| Category | Requirement |
| --- | --- |
| Security | Authenticated pages must be protected by login and permissions. |
| Usability | Forms should be simple, readable, and suitable for office staff. |
| Reliability | Booking should not allow duplicate time slots. |
| Maintainability | Code should follow Laravel MVC structure. |
| Auditability | Appointment actions should be recorded in timelines. |
| Performance | Appointment listing and dashboard queries should be indexed. |
| Scalability | The system should support more departments and employees. |

---

# Chapter 7: System Design

## 7.1 Architecture

The system follows Laravel MVC architecture.

| Component | Responsibility |
| --- | --- |
| Models | Represent database entities such as Appointment, Department, User, Visitor, and InternalMeetingRequest. |
| Views | Blade templates for public booking, admin dashboard, employee dashboard, and email templates. |
| Controllers | Handle business logic for appointments, departments, users, reports, and internal requests. |
| Routes | Define public, authenticated, admin, and officer review URLs. |
| Middleware | Protect routes using authentication, roles, and permissions. |
| Mail Classes | Send visitor and employee email notifications. |

## 7.2 Main Workflow Diagram

```mermaid
flowchart TD
    A["Visitor opens booking page"] --> B["Select department, date, and time slot"]
    B --> C["Submit personal details, purpose, and agenda"]
    C --> D["System creates pending appointment"]
    D --> E["Visitor receives appointment code and email"]
    D --> F["Admin or department admin reviews request"]
    F --> G["Assign to employee or secretary"]
    G --> H["Employee reviews appointment"]
    H --> I{"Decision"}
    I --> J["Confirm appointment"]
    I --> K["Reject appointment"]
    I --> L["Reschedule appointment"]
    I --> M["Forward to another employee or department"]
    J --> N["Visitor receives confirmation email"]
    K --> O["Visitor receives rejection email"]
    L --> P["Visitor receives reschedule email"]
    M --> H
```

## 7.3 Role-Based Dashboard Flow

```mermaid
flowchart TD
    A["User logs in"] --> B{"Access level"}
    B --> C["Super Admin Dashboard"]
    B --> D["Department Admin Dashboard"]
    B --> E["Employee Dashboard"]
    B --> F["Reception Dashboard"]
    C --> G["All departments, employees, reports, and appointments"]
    D --> H["Only own department appointments and employees"]
    E --> I["Assigned appointments, schedule, and internal requests"]
    F --> J["Walk-in registration and appointment verification"]
```

---

# Chapter 8: Database Design

## 8.1 Main Entities

| Entity | Description |
| --- | --- |
| users | Stores official employees, admins, receptionists, and staff. |
| departments | Stores department name, working hours, slot duration, and capacity. |
| visitors | Stores visitor information. |
| appointments | Stores appointment details, date, time, status, assigned employee, and agenda. |
| appointment_activities | Stores audit timeline for appointment actions. |
| internal_meeting_requests | Stores office-to-office meeting requests. |
| internal_meeting_request_activities | Stores timeline for internal meeting request actions. |
| holidays | Stores holidays and office closure dates. |
| staff_availabilities | Stores staff availability information. |
| roles and permissions | Stores role-based access control data. |

## 8.2 Important Relationships

- A department has many appointments.
- A visitor can have many appointments.
- An appointment belongs to a department.
- An appointment may be assigned to an employee.
- An appointment has many activity records.
- A user can belong to a department.
- A user can have a role such as admin, department admin, receptionist, or staff.
- Internal meeting requests are created by employees and assigned or forwarded to other employees/departments.

---

# Chapter 9: Implementation Details

## 9.1 Public Appointment Module

The public appointment module allows visitors to:

- Open the booking page.
- Select department and preferred date.
- View available time slots.
- Fill visitor information.
- Submit purpose and agenda.
- Receive appointment code.
- Track appointment status.

The system validates input data and prevents duplicate appointments for the same department, date, and time.

## 9.2 Admin Appointment Module

The admin appointment module allows authorized users to:

- View appointment list.
- Filter appointments by status, department, date, code, name, or phone.
- Assign appointments to employees.
- Forward requests with remarks.
- Reschedule requests with reason.
- Confirm, reject, complete, cancel, or mark no-show.
- View full appointment details and activity timeline.

## 9.3 Employee Dashboard

Employees do not see the full admin dashboard. They see their own dashboard, including:

- Assigned appointments.
- Today schedule.
- Pending review count.
- Internal meeting requests.
- Forward and remarks workflow.

This makes the system more practical for a large office where each employee should only handle their own work.

## 9.4 Department Admin Workflow

Department admins can manage appointment requests related only to their department. This reduces the workload of the super admin and allows departments to handle their own appointments.

## 9.5 Internal Meeting Request Module

The internal meeting request module supports office-to-office communication. For example, an employee from one department can request a meeting with another department or officer without using the public visitor booking form.

## 9.6 Email Notification Module

The system sends email notifications for:

- Appointment request received.
- Officer review assignment.
- Appointment confirmation.
- Appointment rejection.
- Appointment cancellation.
- Appointment reschedule.

Email sending requires correct SMTP configuration in the environment file.

## 9.7 QR and Code Verification

The appointment confirmation page provides an appointment code and supports verification. Reception can verify visitor appointments using the code or QR-based flow.

---

# Chapter 10: Main System Workflows

## 10.1 Visitor Booking Workflow

1. Visitor opens `/appointment/book`.
2. Visitor selects department.
3. Visitor selects available date and time slot.
4. Visitor enters personal details, purpose, and agenda.
5. System validates the request.
6. System stores visitor and appointment record.
7. System sends appointment request email.
8. Visitor receives appointment code.
9. Visitor tracks status using `/appointment/track`.

## 10.2 Department Review Workflow

1. Appointment appears in admin and department dashboard.
2. Department admin reviews purpose and agenda.
3. Department admin assigns request to a secretary/officer.
4. Employee reviews the assigned request.
5. Employee can confirm, reject, reschedule, or forward with remarks.
6. Visitor receives status update by email.
7. Timeline records every action.

## 10.3 Senior Officer / Secretary Workflow

For senior offices such as Executive Director or CEO:

1. Visitor selects Executive Director / CEO Office department.
2. Request first goes to secretary or department admin.
3. Secretary reviews agenda and schedule.
4. Secretary may forward to the senior officer, another employee, or another department.
5. Secretary may reschedule or reject unsuitable requests.
6. Confirmed appointments appear in the schedule.

## 10.4 Internal Employee Request Workflow

1. Employee logs in.
2. Employee creates an internal meeting request.
3. Request is sent to a department or employee.
4. Receiver reviews the request.
5. Receiver accepts, rejects, forwards, or reschedules.
6. Timeline records the communication.

---

# Chapter 11: Testing and Validation

## 11.1 Testing Approach

The system was tested using:

- Laravel feature tests.
- Manual browser testing.
- Booking workflow testing.
- Admin workflow testing.
- Employee dashboard testing.
- Email testing in local SMTP configuration.
- Deployment testing on Railway.
- VAPT/security review.

## 11.2 Automated Test Result

The latest local test suite result:

| Metric | Result |
| --- | --- |
| Tests | 35 passed |
| Assertions | 88 passed |

## 11.3 Sample Test Cases

| Test Case | Expected Result | Status |
| --- | --- | --- |
| Visitor books appointment | Pending appointment is created | Passed |
| Visitor tracks appointment | Correct appointment status is shown | Passed |
| Duplicate slot booking | System rejects already booked slot | Passed |
| Admin logs in | Admin dashboard opens | Passed |
| Employee logs in | Employee dashboard opens | Passed |
| Department admin logs in | Department-specific appointments are shown | Passed |
| Appointment assigned to employee | Employee sees assigned appointment | Passed |
| Appointment forwarded | Timeline records forwarding remarks | Passed |
| Appointment rescheduled | Visitor receives updated schedule | Passed |
| Email configured locally | Visitor/officer email is sent | Passed |

---

# Chapter 12: Security and VAPT Summary

## 12.1 Security Controls Implemented

- Laravel authentication for internal pages.
- Role-based access control using Spatie Permission.
- CSRF protection on forms.
- Login rate limiting.
- Input validation for appointment and employee forms.
- Signed officer review links.
- One-use approval/rejection tokens.
- Public registration disabled for production.
- Activity timeline for audit.
- Production environment checklist.

## 12.2 Basic VAPT Findings

The project includes a basic VAPT review. Major points reviewed:

- Authentication and authorization.
- Route exposure.
- Input validation.
- CSRF protection.
- Dependency risk.
- Deployment configuration.
- Public registration risk.
- Demo credential risk.
- Security header recommendations.

## 12.3 Security Recommendations Before Official Use

- Use official organization domain with HTTPS.
- Use official SMTP provider.
- Change all demo credentials.
- Enable regular database backups.
- Add server monitoring and alerting.
- Perform formal third-party VAPT.
- Define privacy policy and data retention policy.
- Restrict server/admin access to authorized staff only.

---

# Chapter 13: Deployment and Operation

## 13.1 Local Deployment

Local development can be done using:

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

## 13.2 Railway Demo Deployment

The system has been deployed on Railway for demo purposes. Railway requires:

- MySQL service.
- `APP_KEY`.
- `APP_ENV=production`.
- `APP_DEBUG=false`.
- Correct `APP_URL`.
- Database variables.
- SMTP variables if email is required.

## 13.3 Important Production Variables

```env
APP_NAME="NIA Appointment System"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-official-domain.gov.np

DB_CONNECTION=mysql

MAIL_MAILER=smtp
MAIL_HOST=official-smtp-host
MAIL_PORT=587
MAIL_USERNAME=official-email
MAIL_PASSWORD=official-app-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=official-email
MAIL_FROM_NAME="NIA Appointment System"
```

---

# Chapter 14: Results and Discussion

The completed system demonstrates a practical appointment management workflow suitable for a large office environment. It is not only a public booking form, but also includes department review, employee assignment, forwarding, remarks, rescheduling, internal meeting requests, email notifications, and reporting.

The system improves:

- Visitor convenience.
- Department-level control.
- Employee accountability.
- Appointment tracking.
- Office communication.
- Audit record maintenance.
- Administrative visibility.

The project is ready for internship demonstration and college submission. For official organizational use, the system should be deployed with official infrastructure, official email, backup policy, monitoring, and formal security testing.

---

# Chapter 15: Limitations

- Email depends on SMTP provider availability.
- Railway demo environment may block or limit some SMTP connections.
- SMS notification is not implemented.
- Calendar integration is not implemented.
- Formal production monitoring is not configured.
- Full third-party VAPT is not included.
- Official domain and official email are required before live office use.
- Advanced analytics and mobile app support are future work.

---

# Chapter 16: Future Enhancements

- SMS notification for visitors.
- Google Calendar or Outlook Calendar integration.
- Advanced officer availability calendar.
- Visitor feedback system.
- Export reports to PDF and Excel.
- Multi-branch office support.
- Stronger dashboard analytics.
- Two-factor authentication for admins.
- Formal audit log search.
- Appointment reminder emails.
- Nepali language interface.
- Official payment or document submission integration if needed.

---

# Chapter 17: Conclusion

The NIA Online Appointment System was successfully developed as a professional internship project using Laravel. The system solves practical appointment management problems by allowing visitors to book appointments online, departments to review requests, employees to manage assigned work, and administrators to control the overall process.

The project helped demonstrate important software engineering concepts such as requirement analysis, database design, authentication, authorization, role-based access, workflow design, email communication, testing, deployment, and security review.

Overall, the system is suitable for college submission and internship demonstration. With official infrastructure, official SMTP, backup policy, monitoring, and formal VAPT, it can be further prepared for real organizational use.

---

# References

- Laravel Documentation: https://laravel.com/docs
- Spatie Laravel Permission Documentation: https://spatie.be/docs/laravel-permission
- MySQL Documentation: https://dev.mysql.com/doc
- OWASP Web Security Testing Guide: https://owasp.org/www-project-web-security-testing-guide
- Railway Documentation: https://docs.railway.app

---

# Appendix A: Demo URLs

| Purpose | URL |
| --- | --- |
| Public booking | `/appointment/book` |
| Appointment tracking | `/appointment/track` |
| Login | `/login` |
| Dashboard | `/dashboard` |
| Admin appointments | `/admin/appointments` |
| Departments | `/admin/departments` |
| Employees | `/admin/users` |
| Internal requests | `/internal-requests` |
| Reports | `/admin/reports` |

---

# Appendix B: Demo Accounts

| Role | Email | Password |
| --- | --- | --- |
| Super Admin | `admin@nia.gov.np` | `Admin@123` |
| Receptionist | `reception@nia.gov.np` | `Reception@123` |
| Staff Officer | `staff@nia.gov.np` | `Staff@123` |

Note: Demo passwords should be changed before any official use.

---

# Appendix C: Important Commands

```bash
php artisan migrate --seed
php artisan test
npm run build
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

---

# Appendix D: Suggested Screenshots for Final Submission

Add screenshots of the following pages if your college requires a printed or PDF report:

1. Public appointment booking page.
2. Appointment confirmation page with code/QR.
3. Appointment tracking page.
4. Admin dashboard.
5. Admin appointment list.
6. Appointment detail and activity timeline.
7. Department management page.
8. Employee management page.
9. Employee dashboard.
10. Internal meeting request page.
11. Email notification received by visitor/officer.
12. VAPT/security checklist.
