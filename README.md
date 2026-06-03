# Consent-Based Employment Verification Platform

Greenfield MVP for a privacy-focused employment verification and reference-checking platform. The system is intentionally consent-gated and does not implement public employee lookup, anonymous negative reporting, automated hiring decisions, risk scores, or do-not-hire labels.

## Stack

- Backend: Laravel REST API, Sanctum cookie auth
- Frontend: React, TypeScript, Vite, TanStack Query
- Database: PostgreSQL for local/production use
- Queue/cache: Redis
- Storage: private local filesystem for development, S3-compatible private storage for production

Docker is intentionally not used.

## Backend Setup

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Create a local PostgreSQL database named `employment_verification`, then update `backend/.env` if your local username/password differ:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=employment_verification
DB_USERNAME=postgres
DB_PASSWORD=
```

Run migrations and seed data:

```bash
php artisan migrate:fresh --seed
```

Start the API:

```bash
php artisan serve --host=127.0.0.1 --port=8000
```

Optional workers:

```bash
php artisan queue:work
php artisan schedule:work
```

## Frontend Setup

```bash
cd frontend
npm install
npm run dev -- --host 127.0.0.1 --port 5173
```

The frontend expects the API at:

```env
VITE_API_BASE_URL=http://127.0.0.1:8000/api/v1
```

## Seeded Users

All seeded users use password:

```text
password
```

Accounts:

- `admin@example.com` - platform admin
- `company.admin@example.com` - company admin for Acme Manufacturing Ltd
- `employee@example.com` - employee/applicant with one approved employment record

## Verification Commands

Backend tests:

```bash
cd backend
php artisan test
```

If PostgreSQL is not configured yet, the backend can be structurally verified with SQLite:

```bash
DB_CONNECTION=sqlite DB_DATABASE=database/database.sqlite CACHE_STORE=array QUEUE_CONNECTION=sync php artisan migrate:fresh --seed
```

Frontend build:

```bash
cd frontend
npm run build
```

## Implemented MVP Surface

- Company registration and approval workflow
- Sanctum-protected API routing
- Role and company membership model
- Employee profile and identity verification placeholder
- Employment record creation, submission, approval, archive, and dispute
- Disciplinary record creation, moderation validation, submission, approval, and dispute
- Private evidence upload metadata and storage
- Verification request and employee consent workflow
- Consent-gated report generation, view, and download metadata
- Report access logging
- Dispute messaging and resolution
- Admin/company/employee/recruiter dashboard API
- Audit logging for sensitive actions
- Role-based React dashboard shell

## Legal/Product Guardrails

Every report includes the required disclaimer. Disciplinary records are factual-only, evidence-oriented, and blocked from using unsupported emotional labels such as `lazy`, `dishonest`, `bad person`, `do not hire`, or `blacklist`.

Before production launch, obtain legal review for FCRA/CRA status, adverse-action workflows, retention periods, privacy notices, employee rights, labor law, and jurisdiction-specific requirements.
