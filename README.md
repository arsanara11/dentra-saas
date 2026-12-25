<div align="center">

# DENTRA

**A multi-tenant SaaS for dental clinic operations.**
Patients, conflict-free appointments, live queues, FDI dental records, billing, branches, and staff roles in one calm workspace.

![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-3-06B6D4?logo=tailwindcss&logoColor=white)
![Vite](https://img.shields.io/badge/Vite-7-646CFF?logo=vite&logoColor=white)
![Tests](https://img.shields.io/badge/PHPUnit-33%20passing-2E9E63)
![Status](https://img.shields.io/badge/status-production--ready-2E9E63)

</div>

<!--
  Add a screenshot of the dashboard here once the repo is public:
  ![DENTRA dashboard](docs/screenshots/dashboard.png)
-->

---

## Table of contents

- [About](#about)
- [Features](#features)
- [Tech stack](#tech-stack)
- [Getting started](#getting-started)
- [Demo account](#demo-account)
- [Architecture](#architecture)
- [Queue & clinical workflow](#queue--clinical-workflow)
- [Roles and permissions](#roles-and-permissions)
- [Testing](#testing)
- [Project structure](#project-structure)
- [Useful commands](#useful-commands)
- [Troubleshooting](#troubleshooting)
- [Roadmap](#roadmap)
- [Contributing](#contributing)
- [License](#license)

---

## About

DENTRA helps small and mid-sized dental clinics run their entire daily flow in one place: registering patients, booking overlap-checked appointments, checking patients in, calling them from a priority queue, charting FDI-coded clinical dental records, and issuing itemized invoices with payment tracking.

Every clinic (tenant) runs in its own isolated workspace backed by a Global Tenant Scope, strict server-side RBAC, and transactional row locks. Each module hands clean data forward to the next (`appointment → check-in → queue → dental record → invoice & payment`).

## Features

### Available now

| Module | What it does |
|---|---|
| **Clinic onboarding & switcher** | Self-serve registration (`/register`) provisions a verified owner account, isolated clinic workspace, and default main branch (`MAIN-01`) atomically. Users who belong to multiple clinics can switch active clinics directly from the topbar. |
| **Dashboard** | Live metrics for today: patient visits, new vs. returning patients, active queue list, live queue status counters, upcoming appointments, month calendar with appointment markers, and operational reminders. |
| **Patients** | Patient registry with automatic numbering (`PAT-000001`), allergies, medical notes, eligibility status, search filters, and a throttled JSON search endpoint (`GET /clinic/patients/search`). |
| **Doctors** | Doctor profiles with license/code, specialization, branch assignment, and active/inactive controls. |
| **Services** | Service catalogue with code, category, default duration, and price. Services already referenced in visits deactivate instead of deleting so historical records stay intact. |
| **Appointments & check-in** | Booking with patient, branch, doctor, and service. End times auto-fill from service duration, and row-locked checks prevent overlapping doctor or patient slots. One-click check-in issues a queue ticket and locks the appointment until the ticket closes. |
| **Live queue** | Sequential branch tickets (`A-001`) per clinic day. Supports Call Next (`emergency > priority > normal`, FCFS within tier), Recall, Start Service, Skip, No-Show, Cancel, one active patient per doctor, and an append-only activity timeline (`queue_events`). |
| **Dental records (FDI)** | Starting service on a doctor-assigned ticket automatically opens an `in_progress` dental record pre-filled with the appointment complaint and service item snapshot. Supports structured treatment items with **FDI tooth notation** (`11–48` permanent, `51–85` primary), diagnosis-gated atomic visit completion (Record + Queue + Appointment), non-deletable clinical history (`403`), and an immutable amendment audit log (`dental_record_revisions`). |
| **Billing, invoices & payments** | Generate itemized invoices directly from a dental record or standalone. Daily collision-safe numbering (`INV-YYYYMMDD-0001`), discounts, partial and full payments (`cash`, `transfer`, `qris`, `debit`, `credit`, `insurance`), overpayment guard, void flow for unpaid invoices, and print-ready receipts (`@media print`). |
| **Branches** | Multi-branch management with unique branch codes, operating timezone, atomic main-branch switching, and delete protection for the last or main branch. |
| **Staff & roles** | Add new clinic staff logins or attach existing DENTRA users by email, assign RBAC roles, suspend/reactivate clinic access, and prevent demoting or deleting the clinic's sole active Owner. |
| **Security & UX** | Global `BelongsToTenant` scope, `SecurityHeaders` middleware (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, HSTS on HTTPS), email verification (`MustVerifyEmail`), route throttling, responsive mobile layouts, and smooth Cross-Document View Transitions. |

### Planned

Visual interactive odontogram canvas, inventory and supplier management, patient self-service portal, financial/clinical analytics reports, and SaaS subscription billing / platform admin area. See the [roadmap](#roadmap).

## Tech stack

- **Backend:** Laravel 12, PHP 8.2+
- **Database:** MySQL 8 (MariaDB 10.6+ also supported; SQLite `:memory:` for PHPUnit)
- **Frontend:** Blade, Tailwind CSS 3, Alpine.js 3, Vite 7
- **Auth & Security:** Session-based authentication with `MustVerifyEmail`, RBAC middleware & Blade directives, global tenant scoping, and HTTP security headers
- **Testing:** PHPUnit 11 (`RefreshDatabase`)

## Getting started

### Requirements

- PHP 8.2 or newer with standard Laravel extensions (`mbstring`, `openssl`, `pdo_mysql`, `pdo_sqlite`, `ctype`, `json`, `tokenizer`, `xml`, `fileinfo`)
- Composer 2
- Node.js 20.19+ and npm
- MySQL 8 or MariaDB 10.6+ (XAMPP works locally)

### Local installation

```bash
# 1. Clone the repository
git clone https://github.com/<your-username>/dentra.git
cd dentra

# 2. Install dependencies
composer install
npm install

# 3. Create your environment file and app key
cp .env.example .env          # Windows PowerShell: Copy-Item .env.example .env
php artisan key:generate
```

Create an empty database (for example `dentra`) and configure local values in `.env`:

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=dentra
DB_USERNAME=root
DB_PASSWORD=

SESSION_SECURE_COOKIE=false
MAIL_MAILER=log
```

Run migrations, seed baseline roles/permissions (and optionally the demo clinic), and start the app:

```bash
# 4. Create tables and seed RBAC + demo clinic
php artisan migrate --seed

# 5. Start the app (two terminals)
php artisan serve
npm run dev
```

Open <http://127.0.0.1:8000> to register a new clinic workspace or sign in with the [demo account](#demo-account).

> **Note:** On production servers, run `php artisan migrate --force` and `php artisan db:seed --class=DentraRbacSeeder --force` only (do **not** run `DentraDemoSeeder`).

### Production deployment build

```bash
npm run build
php artisan migrate --force
php artisan db:seed --class=DentraRbacSeeder --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Ensure `.env` in production sets `APP_ENV=production`, `APP_DEBUG=false`, HTTPS `APP_URL`, `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, and real SMTP credentials for verification and password-reset emails.

## Demo account

`DentraDemoSeeder` creates a verified demo clinic (**Smile Dental Clinic**) with a main branch and an owner login:

| Field | Value |
|---|---|
| Email | `admin@dentra.test` |
| Password | `password` |

> These credentials are for local development only. Never seed the demo account on a production server.

## Architecture

### Multi-tenancy & isolation

DENTRA uses a **single database** with a `tenant_id` column on every clinic-owned table.

- Users connect to one or more clinics through `tenant_user` (`tenant_id`, `user_id`, `role_id`, `is_active`).
- The `active.tenant` middleware (`SetActiveTenant`) resolves the active clinic from the session, verifies active membership, and stores it in `TenantContext`.
- Every domain model uses the `BelongsToTenant` trait, which automatically applies a **Global Tenant Scope** to all queries when a tenant context is active and sets `tenant_id` on creation.
- Controllers also explicitly validate tenant ownership and return `404` for cross-tenant IDs.
- Core business rules live in dedicated service classes (`QueueService`, `DentalRecordService`, `BillingService`).

### Access control (RBAC)

- Permissions are slug-based (`appointments.view`, `queues.update`, `dental_records.update`, `billing.manage`, `payments.process`, `branches.manage`, `staff.manage`, etc.) and grouped into roles.
- `User::hasPermission()` caches the user's role and permissions per request.
- Blade templates gate navigation and actions with `@canDent('slug')`; controllers enforce the same permissions server-side with `abort_unless(..., 403)`.

### Data integrity & auditability

- Appointment overlap checks, queue ticket numbering, visit completion, invoice numbering, and payment collection run inside database transactions with `lockForUpdate()` row locks.
- `queue_events` and `dental_record_revisions` are append-only audit tables that refuse updates and deletes at the model layer.
- Dental records cannot be deleted (`403`), used services deactivate instead of deleting, checked-in appointments stay locked to the queue, paid invoices cannot be voided, and a clinic's sole active Owner cannot be demoted, deactivated, or self-deleted.

## Queue & clinical workflow

Each queue ticket follows a strict state machine wired into clinical documentation and appointment status:

```mermaid
stateDiagram-v2
    [*] --> waiting: issue ticket / check-in
    waiting --> called: call / call next
    waiting --> cancelled: cancel
    called --> serving: start service (opens in-progress Dental Record)
    called --> called: recall
    called --> skipped: skip
    called --> no_show: no-show
    called --> cancelled: cancel
    skipped --> called: recall
    skipped --> no_show: no-show
    skipped --> cancelled: cancel
    serving --> completed: complete visit (requires diagnosis)
    completed --> [*]
    no_show --> [*]
    cancelled --> [*]
```

Key operational rules:

- **Ticket numbering:** `A-001`, `A-002`, ... per branch per clinic day (soft-deleted rows still count so numbers are never reused).
- **Call Next priority:** `emergency` → `priority` → `normal`, first come first served inside each tier.
- **One active chair per doctor:** a doctor cannot serve two tickets simultaneously.
- **Clinical handoff:** starting service with an assigned doctor opens an `in_progress` dental record (and redirects clinicians straight to it). Walk-in or unassigned serving tickets display a **Write Record** button.
- **Atomic completion:** completing a visit requires a non-empty `diagnosis` and finalizes the dental record, queue ticket, and linked appointment in one transaction.
- **Billing handoff:** any dental record can generate an itemized invoice pre-filled with its FDI treatment lines.

## Roles and permissions

Roles are provisioned by `DentraRbacSeeder`:

| Role | Scope |
|---|---|
| `super_admin` | Full platform access |
| `owner` | Full clinic access (branches, staff, doctors, services, patients, appointments, queues, dental records, billing) |
| `clinic_admin` | Clinic operations, staff management, billing, and branch visibility |
| `receptionist` | Patients, appointments, check-in, queue operations, invoice viewing, and payment collection |
| `dentist` | Clinical work, assigned queue progression, FDI dental records, and visit completion |
| `assistant` | Read-only access to clinical, patient, appointment, and queue screens |
| `finance` | Billing, invoice creation/voiding, and payment processing |
| `patient` | Reserved for future patient portal |

```bash
php artisan db:seed --class=DentraRbacSeeder
```

## Testing

DENTRA includes automated PHPUnit Feature Tests running against in-memory SQLite (`phpunit.xml`):

- `tests/Feature/TenantIsolationTest.php` — verifies `BelongsToTenant` global scoping and cross-tenant `404` isolation across patients, doctors, services, appointments, queues, dental records, invoices, branches, and JSON patient search.
- `tests/Feature/RbacAndOnboardingTest.php` — verifies clinic onboarding (`/register`), email verification enforcement, security headers, multi-clinic switching, branch management, staff RBAC, and sole-owner protection.
- `tests/Feature/AppointmentAndQueueWorkflowTest.php` — verifies service duration calculation, overlap guards, check-in numbering (`A-001`), emergency Call Next ordering, Start Service auto-opening dental records, diagnosis-required completion guard, and atomic visit finalization.
- `tests/Feature/DentalRecordAndBillingTest.php` — verifies FDI tooth validation, non-deletable dental records (`403`), completed record amendment logs, itemized invoice creation, partial/full payments, overpayment rejection, and void protection.
- `tests/Feature/Auth/*` & `tests/Feature/ProfileTest.php` — authentication, verification, password reset, and profile flows.

Run the full suite:

```bash
php artisan test
```

## Project structure

```text
app/
├── Exceptions/QueueException.php                # domain errors for queue state transitions
├── Http/
│   ├── Controllers/
│   │   ├── Auth/RegisteredUserController.php    # clinic self-onboarding
│   │   └── Clinic/                              # Dashboard, Patient, Doctor, Service, Appointment,
│   │                                            # Queue, DentalRecord, Invoice, Branch, Staff, ClinicSwitch
│   └── Middleware/                              # SetActiveTenant, CheckPermission, SecurityHeaders
├── Models/
│   ├── Concerns/BelongsToTenant.php             # Global Tenant Scope + auto tenant_id assignment
│   └── *.php                                    # Tenant, Branch, User, Role, Permission, Patient, Doctor,
│                                                # Service, Appointment, Queue, QueueEvent, DentalRecord,
│                                                # DentalRecordItem, DentalRecordRevision, Invoice, InvoiceItem, Payment
├── Services/
│   ├── Billing/BillingService.php               # invoice numbering, totals, payments, void
│   ├── DentalRecord/DentalRecordService.php     # FDI validation, queue handoff, items sync, revisions, completion
│   └── Queue/QueueService.php                   # ticket numbering, state machine, audit, check-in
└── Support/TenantContext.php                    # active clinic resolver for current request
database/
├── migrations/                                  # full schema including Phase 4 clinical & Phase 5 billing tables
└── seeders/                                     # DentraRbacSeeder, DentraDemoSeeder
resources/views/
├── auth/                                        # onboarding register, login, verification, password reset
├── components/                                  # status badges, confirm dialog, modals, buttons, inputs
├── layouts/                                     # compact icon-rail sidebar, clinic switcher, view transitions
└── clinic/                                      # dashboard, patients, doctors, services, appointments,
                                                 # queues, dental-records, invoices, branches, staff
routes/web.php
tests/Feature/                                   # tenant isolation, RBAC, workflows, billing & auth test suites
```

## Useful commands

```bash
php artisan test                                 # run all unit & feature tests
php artisan migrate                              # apply pending migrations
php artisan migrate:fresh --seed                 # rebuild local DB with demo data (destroys data!)
php artisan db:seed --class=DentraRbacSeeder     # refresh roles and permissions
php artisan route:list --path=clinic             # list all clinic routes
php artisan optimize:clear                       # clear config, route, view and app cache
npm run build                                    # compile production Tailwind & Alpine bundle
```

## Troubleshooting

**`Base table or view not found` (for example `dentra.invoices` or `dentra.dental_record_items`)**
Run `php artisan migrate`.

**A menu item is missing from the sidebar**
Navigation items are permission-gated. Run `php artisan db:seed --class=DentraRbacSeeder`, then log out and sign in again.

**`403` on a page you expect to open**
Your role in the active clinic does not include that permission. Check Staff & Roles or `DentraRbacSeeder`.

**`npm run dev` shows an unstyled page**
Ensure Vite is running, or run `npm run build` and remove `public/hot` if left behind.

**Changes to views or routes are not showing**
Run `php artisan optimize:clear`.

## Roadmap

- [x] Multi-tenant foundation, Global Tenant Scope, roles and permissions
- [x] Clinic self-onboarding, multi-clinic switcher, Branches & Staff management
- [x] Patients (with async search API) and doctors
- [x] Service catalogue with safe deactivation
- [x] Appointments with doctor/service duration and row-locked conflict detection
- [x] Live queue with priority Call Next, check-in sync, and append-only audit trail
- [x] Live dashboard with calendar and queue overview
- [x] Phase 4 clinical workflow: Start Service → Dental Record, FDI tooth items, prescriptions, atomic completion, and immutable revision logs
- [x] Phase 5 billing: invoices from dental records, partial/full payments, void flow, and printable receipts
- [x] Security hardening (HTTP security headers, `MustVerifyEmail`, rate limiting, sole-owner guard) and automated PHPUnit feature test suite
- [ ] Interactive visual odontogram (tooth chart) UI
- [ ] Inventory and suppliers
- [ ] Patient portal
- [ ] Financial and clinical analytics reports
- [ ] SaaS subscription plans and platform admin area

## Contributing

Contributions are welcome.

1. Fork the repository and create a branch: `git checkout -b feature/short-description`
2. Keep changes focused (one module or fix per pull request).
3. Place business rules in a service class, rely on `BelongsToTenant` + explicit tenant checks, and enforce permissions in every controller.
4. Add or update PHPUnit tests and verify `php artisan test` and `npm run build` pass before opening a pull request.

Do not commit `.env`, `database/*.sqlite`, `public/hot`, `vendor/`, or `node_modules/`.

## License

Choose a license before publishing. Until then all rights are reserved by the author.
If you want an open license, add a `LICENSE` file (for example MIT) and update this section.
