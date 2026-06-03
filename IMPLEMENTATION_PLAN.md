# Consent-Based Employment Verification Platform Implementation Plan

## Summary

Build a greenfield Laravel REST API and React/Vite SPA monolithic system without Docker. Use Laravel Sanctum cookie authentication, PostgreSQL, Redis queues, private storage, and local developer services installed directly on the host machine.

The MVP implements real database-backed flows for company approval, employee profiles, employment records, evidence uploads, consent-gated verification reports, disputes, dashboards, notifications, and audit logs.

## Foundation

- `backend/`: Laravel API.
- `frontend/`: React + TypeScript + Vite SPA.
- Authentication: Laravel Sanctum cookie-based SPA auth.
- Database: PostgreSQL with UUID primary keys.
- Queue/cache: Redis.
- Storage: local private filesystem for development, S3-compatible private storage in production.
- Testing: Laravel feature tests plus frontend component/route tests.

## Backend Modules

- Auth: registration, login, logout, email verification hooks, password reset, Sanctum sessions.
- Companies: registration, verification documents, admin approval/rejection/suspension, company users.
- Employees: profiles, encrypted identity data, duplicate-detection hashes, self-service views.
- Employment records: draft, pending approval, approved, disputed, corrected, archived.
- Disciplinary records: factual incident records, evidence requirements, moderation validation, admin approval.
- Evidence: private uploads, MIME/size validation, malware-scan placeholder, signed temporary access URLs.
- Verification: recruiter requests, employee matching, consent request dispatch, request lifecycle.
- Consent: approve, reject, revoke, expiry enforcement, scoped data categories.
- Reports: employment verification PDF/HTML snapshot, checksum, expiry, legal disclaimer.
- Disputes: employee disputes, company response, admin intervention, resolution workflow.
- Audit: centralized audit logger for sensitive actions.
- Notifications: database notifications, queued email, FCM-ready schema/config.
- Retention: configurable policies and scheduled review/expiry jobs.

## Core Business Rules

- No recruiter can access private records without active employee consent.
- Consent must be unexpired and not revoked.
- Only approved companies can submit or approve records.
- Company users can only access their own company tenant data.
- Employees can view and dispute their own records, but cannot delete employer records.
- HR officers can create records but cannot publish negative or disciplinary records without company admin approval.
- Platform admin actions are audited.
- Suspended companies cannot create records, request reports, or access reports except where legally required.
- Anonymous negative reporting is impossible because records require `created_by` and approval metadata.
- The system must not provide automated hiring recommendations, employee risk scores, public employee search, or do-not-hire labels.

## API Surface

All endpoints live under `/api/v1`.

- Auth: register, login, logout, forgot password, reset password, verify email.
- Companies: create, view, submit verification, approve, reject, suspend, invite users, activity log.
- Employees: create profile, view/update own profile, verify identity, view own records, access history, personal report.
- Employment records: create, update, submit, approve, archive, dispute.
- Disciplinary records: create, update, submit, approve, dispute, resolve.
- Verification and consent: create request, send consent, approve consent, reject consent, revoke consent, generate report, view report, download report.
- Disputes: create, list, message, assign, resolve.
- Audit: list, filter, export.

## Frontend

Build role-based routes and dashboards:

- Public: landing, pricing, login, register, privacy, terms.
- Platform Admin: dashboard, company approvals, company details, disputes, flagged records, audit logs, settings.
- Company: dashboard, employee records, add employment record, add disciplinary record, evidence upload, pending approvals, verification requests, company activity.
- Employee: dashboard, my records, consent requests, dispute record, access history, download my report.
- Recruiter: dashboard, new verification request, pending requests, approved reports, report viewer.

## Testing

- Auth registration/login/logout through Sanctum.
- Pending company cannot submit records.
- Approved company can submit employment records.
- HR-submitted records require company admin approval.
- Company tenant isolation blocks cross-company access.
- Recruiter cannot access reports before consent.
- Employee approval enables report access.
- Expired or revoked consent blocks access.
- Employee disputes appear in reports.
- Suspended company cannot create verification requests.
- Sensitive actions create audit logs.
- File uploads reject invalid files and keep private access.

## Local Development

Backend:

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

Queue:

```bash
cd backend
php artisan queue:work
```

Scheduler:

```bash
cd backend
php artisan schedule:work
```

Frontend:

```bash
cd frontend
npm install
npm run dev -- --host 127.0.0.1 --port 5173
```

## Production Readiness

- Legal review for FCRA/CRA obligations, privacy notices, adverse action, retention, and jurisdiction-specific employment law.
- TLS everywhere.
- Private object storage.
- Encrypted backups and restore drills.
- Centralized logging and alerting.
- Queue monitoring.
- Admin activity review.
- Retention jobs enabled.
- Incident response process documented.
