# Destinyschools — Result Management System

A result portal to compute and print results.

A school/college result management system built with **Laravel 11**. It covers the full
academic result lifecycle: academic setup, student records, score entry, result
computation and ranking, a multi-stage approval/publishing workflow, and downloadable
PDF report cards.

## Tech Stack

- **Laravel 11** (PHP 8.2+; developed on 8.2–8.3)
- **MySQL** (SQLite is used automatically for the automated test suite)
- **Blade + Tailwind CSS + Alpine.js** (Vite), **Laravel Breeze** for authentication
- [`spatie/laravel-permission`](https://spatie.be/docs/laravel-permission) — roles & permissions
- [`spatie/laravel-activitylog`](https://spatie.be/docs/laravel-activitylog) — score-change audit trail
- [`barryvdh/laravel-dompdf`](https://github.com/barryvdh/laravel-dompdf) — report card PDFs
- [`maatwebsite/excel`](https://docs.laravel-excel.com) — CSV/Excel import & export
- **Pest** — test suite

## Roles

| Role | Capabilities |
| --- | --- |
| **Admin** | Manage sessions, terms, classes, subjects, class-subject-teacher assignments, users, grading scales, assessment components and school settings. Publish / approve results and unlock published sheets. |
| **Teacher** | Enter and edit scores for **assigned class-subject pairs only**. Submit result sheets for approval. |
| **Student** | View and download **published** results only. |
| **Parent** | View and download published results for their **wards**. |

## Features

- **Academic setup** — academic sessions, terms, classes/sections, subjects and
  class-subject-teacher assignment.
- **Student management** — CRUD, bulk CSV import, and class promotion.
- **Grading scales** — configurable score ranges → grade / remark / grade point.
- **Score entry** — configurable assessment components (e.g. CA1 20 / CA2 20 / Exam 60),
  maximum-mark validation, bulk grid entry, draft vs. submitted states.
- **Result computation** — totals, averages, grades, class positions (competition ranking
  with ties, e.g. 1, 2, 2, 4), subject positions, and cumulative / annual averages.
- **Publishing workflow** — `Draft → Submitted → Approved → Published`. Published sheets are
  locked; editing requires an admin unlock with a recorded reason and audit log entry.
- **Report cards** — per-student PDF (school header/logo, marks table, teacher & principal
  comments).
- **Dashboards** — admin statistics, teacher pending-entry list, student result history.
- **Notifications** — students are notified when results are published.

## Requirements

- PHP 8.2+ with the usual Laravel extensions
- Composer
- Node.js + npm
- MySQL 8 (or use SQLite for a quick start)

## Installation

```bash
# 1. Install PHP dependencies
composer install

# 2. Install & build front-end assets
npm install
npm run build

# 3. Environment
cp .env.example .env
php artisan key:generate
```

Configure the database in `.env` (MySQL example):

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=result_management
DB_USERNAME=root
DB_PASSWORD=
```

Then migrate and seed:

```bash
php artisan migrate --seed
```

Serve the application (and, in a second terminal, the Vite dev server for hot reload):

```bash
php artisan serve      # http://127.0.0.1:8000
npm run dev            # optional, for asset hot reloading during development
```

> The queue connection defaults to `database`. Run `php artisan queue:work` if you want
> bulk computation / PDF generation jobs to be processed in the background.

### Quick start with SQLite

To run without MySQL, set `DB_CONNECTION=sqlite` in `.env`, create an empty
`database/database.sqlite` file, then run `php artisan migrate --seed`.

## Demo Accounts

All seeded accounts use the password **`password`**.

| Role | Email |
| --- | --- |
| Admin | `admin@example.com` |
| Teacher | `teacher@example.com` |
| Student | `student@example.com` |
| Parent | `parent@example.com` |

The database seeder also creates a demo school: one academic session with three terms,
six classes, a set of subjects, sample students, and scores for the current term.

## The Result Lifecycle

1. **Admin** sets up the session, term, classes, subjects, grading scales and assessment
   components, then assigns teachers to class-subject pairs.
2. **Teacher** enters scores in the bulk grid and submits the sheet (`Draft → Submitted`).
   Submitting computes subject results.
3. **Admin** approves the sheet (`Submitted → Approved`).
4. **Admin** publishes the sheet or the whole term (`Approved → Published`). Publishing
   releases the term results to students/parents and sends notifications.
5. Editing a published sheet requires an **admin unlock** with a reason, which reverts it to
   `Approved` and is written to the activity log.

## Testing

The suite runs against an in-memory SQLite database (configured in `phpunit.xml`) and
covers ranking/tie logic, grading, result computation, score entry, the publishing workflow
and authorization.

```bash
php artisan test
```

## Deployment

The container image is defined by [`Dockerfile`](Dockerfile): a Node stage builds the
Vite assets, then the application runs on Apache + PHP 8.3 with `DocumentRoot` set to
`public/`. [`docker/start.sh`](docker/start.sh) binds Apache to `$PORT`, runs migrations,
seeds the reference data and warms the caches on boot.

### Option A — Render (free, no card)

1. Push the repository to GitHub, then in the Render dashboard choose **New → Blueprint**
   and select the repo. Render reads [`render.yaml`](render.yaml).
2. Create the database — a free, no-card, no-expiry option is
   [TiDB Cloud Starter](https://tidbcloud.com) (MySQL-protocol compatible). In the TiDB
   console, create a database (e.g. `destinyschools`), then open **Connect** to copy the
   **host**, **port** (`4000`), **user** (it carries an instance prefix, e.g.
   `xxxxxx.root`) and **password**, and download the **CA certificate** (`ca.pem`).
3. Fill the `sync: false` secrets when prompted:
   - `APP_URL` — `https://<your-service>.onrender.com`
   - `APP_KEY` — from `php artisan key:generate --show` (paste the `base64:...` value;
     keep it fixed, as changing it invalidates sessions)
   - `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` — from step 2
   - `MYSQL_SSL_CA_PEM` — paste the contents of `ca.pem` (blank if the provider doesn't
     require TLS); the container writes it to a file and points PDO at it
   - `ADMIN_EMAIL` / `ADMIN_PASSWORD` — your admin login
4. Deploy. On first boot the container migrates and runs `ProductionSeeder` (reference
   data + one administrator, no demo data).

> The free instance **sleeps after ~15 minutes** of inactivity (the next request takes a
> few seconds to wake) and has **no background worker**, so `QUEUE_CONNECTION=sync` is set
> in `render.yaml`. The container filesystem is ephemeral; a redeploy rebuilds from the
> image.

### Option B — Laravel Cloud

Production runs on [Laravel Cloud](https://cloud.laravel.com) with an attached
**Laravel MySQL** database, an **object-storage bucket** as the default disk, and a
**worker** running `php artisan queue:work`.

1. Connect the repository/branch on Laravel Cloud.
2. Attach a **Laravel MySQL** database, an **object-storage bucket** (default disk) and a
   **worker** (`php artisan queue:work`). Cloud injects the `DB_*` and S3 credentials.
3. Build command: `composer install --no-dev && npm ci && npm run build`.
4. Deploy command: `php artisan migrate --force`.
5. Seed the reference data and first admin **once** (no demo data):

   ```bash
   php artisan db:seed --class=ProductionSeeder --force
   ```

   Set `ADMIN_EMAIL` / `ADMIN_PASSWORD` to choose the admin credentials; if
   `ADMIN_PASSWORD` is omitted a random password is generated and printed to the log.

**Both options** use the same base variables: `APP_ENV=production`, `APP_DEBUG=false`,
`APP_URL`, `SESSION_DRIVER=database`, `CACHE_STORE=database`. Uploads (the school logo)
are written to the **default** disk — the `public` disk locally and on Render, an
object-storage bucket on Laravel Cloud — and the report card embeds the logo as a data
URI, so PDFs render regardless of the disk.

## Project Structure

```
app/
  Http/Controllers/     Admin, Teacher, Student and Auth controllers
  Http/Requests/        Form request validation
  Models/               Eloquent models & relationships
  Policies/             Authorization policies
  Services/             GradingService, RankingService, ResultComputationService,
                        ScoreEntryService, PublishingService, StudentPromotionService
  Events/ Listeners/    ResultsPublished notification flow
  Jobs/                 Queued bulk computation & PDF generation
database/
  migrations/           Schema (foreign keys, unique constraints, ranking indexes)
  seeders/              Demo data
  factories/            Model factories
resources/views/        Blade UI (role-based layouts and components)
tests/                  Pest feature & unit tests
docs/ERD.md             Entity relationship diagram
Dockerfile              Container image (Apache + PHP 8.3)
docker/                 Apache vhost, php.ini and container start script
render.yaml             Render Blueprint (free-plan deployment)
```

## License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
