# ThesisHub

[![Tests](https://github.com/kurunami31/ThesisHub/actions/workflows/tests.yml/badge.svg)](https://github.com/kurunami31/ThesisHub/actions/workflows/tests.yml)

Capstone title vetting and adviser load balancing for the College of Computer
Studies. Students submit proposals, the system screens them for duplicate or
near-duplicate titles, the Chair decides, and adviser capacity is tracked on a
live load board.

Built for **ITPE 130 / WST2 / ADS**.

## Roles

| Role | What they do |
| --- | --- |
| Student | Create a group, draft a proposal, run the duplicate check, submit, revise, upload attachments |
| Adviser | Review assigned groups, comment, recommend a decision |
| Chair | Decide proposals, assign or reassign advisers, manage terms, view analytics |
| Admin | Operate the platform (users, reference data, audit, health, backups); no academic decisions |

## Features

- Proposal lifecycle: `draft → submitted → under_review → approved / rejected / revision`.
- Similarity screening: Jaccard, trigram and weighted keyword overlap; block at
  `0.70`, warn at `0.45` (configurable in `.env`).
- OpenAlex enrichment for related scholarly works, with graceful degradation
  when the external API is unavailable.
- Adviser load board with capacity checks in the service layer, a stored
  procedure and a database trigger.
- Threaded review comments, in-app notifications and versioned attachments
  (10 MB cap, server-side MIME sniffing, SHA-256 checksums).
- Chair analytics: approval funnel, median decision time, similarity
  distribution and adviser workload.
- Admin console: users, academic terms, reference data, faculty, audit export,
  system health and on-demand backups.
- REST API with Sanctum tokens, rate limiting and consistent error responses.

## Stack

- Laravel 13, PHP 8.4
- MySQL 8.0 (three connections: DML, DDL/migrations, reporting)
- Blade templates and vanilla JavaScript (Vite)
- PHPUnit, Laravel Pint

## Requirements

- PHP 8.4 with the usual Laravel extensions (`pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `zip`)
- Composer 2
- Node.js 20+ and npm
- MySQL 8.0

## Run locally

The short version, once the database and `.env` already exist:

```powershell
cd "C:\Users\Christopher\Documents\School\Subjects\Final Project"
composer run dev
```

`composer run dev` starts the PHP server, the queue listener and Vite together.
If you prefer separate terminals:

```powershell
php artisan serve
```

```powershell
npm run dev
```

Then open <http://127.0.0.1:8000>.

### First-time setup

1. Install dependencies and create the environment file:

   ```powershell
   composer install
   copy .env.example .env
   php artisan key:generate
   npm install
   npm run build
   ```

2. Create the database and the three least-privilege users. Replace
   `<password>` with your own values and use the same values in `.env`:

   ```sql
   CREATE DATABASE thesishub CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

   CREATE USER 'thesishub_app'@'localhost' IDENTIFIED BY '<password>';
   GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE ON thesishub.* TO 'thesishub_app'@'localhost';

   CREATE USER 'thesishub_admin'@'localhost' IDENTIFIED BY '<password>';
   GRANT ALL PRIVILEGES ON thesishub.* TO 'thesishub_admin'@'localhost';

   CREATE USER 'thesishub_report'@'localhost' IDENTIFIED BY '<password>';
   -- SELECT is granted on the reporting views after the migrations run.

   FLUSH PRIVILEGES;
   ```

3. Allow non-SUPER users to create stored functions and triggers (needed by the
   migrations, resets when MySQL restarts):

   ```sql
   SET GLOBAL log_bin_trust_function_creators = 1;
   ```

4. Set `DB_PASSWORD`, `DB_ADMIN_PASSWORD` and `DB_REPORT_PASSWORD` in `.env`,
   then build the schema and seed the demo data:

   ```powershell
   php artisan migrate:fresh --seed --database=mysql_admin --force
   ```

   Migrations and database objects run on the `mysql_admin` connection; the
   application itself uses `mysql` (DML only).

   Finally, grant the reporting account SELECT on the reporting views. This
   runs as MySQL root because neither the application nor the migration account
   has `GRANT OPTION`, and it must run after the migrations because the views
   do not exist before then:

   ```powershell
   Get-Content database/sql/05_grants.sql | mysql -u root -p
   ```

   Reports and the CSV/PDF exports read through the `mysql_report`
   connection. If the grant is skipped, the exports return a database error
   instead of silently falling back to the application account.

5. Start the app with `composer run dev`.

## Demo accounts

Password for all seeded accounts: `password`.

| Role | Email |
| --- | --- |
| Admin | `admin@thesishub.test` |
| Admin (second operator) | `admin2@thesishub.test` |
| Chair | `chair@thesishub.test` |
| Adviser | `ramon.villaflor@thesishub.test` |
| Student | `student151@thesishub.test` |

## Tests

```powershell
php artisan test
```

The suite covers authentication, authorization policies, the proposal state
machine, similarity strategies, analytics and adviser capacity (including the
database trigger). `RolePageSmokeTest` additionally renders every role's primary
screens against the demo dataset, so a controller and its Blade view can no
longer drift apart unnoticed.

### Continuous integration

Every push to `main` and every pull request runs the same gates on GitHub
Actions (`tests` job): Composer and npm installs, an asset build, Pint and the
full PHPUnit suite against a MySQL 8.0 service. The workflow sets
`log_bin_trust_function_creators` before the suite, so the stored routines the
migrations create are allowed in CI just as they are locally.

To reproduce CI locally:

```powershell
vendor/bin/pint --test app bootstrap/app.php config database routes tests
php artisan test
```

## Documentation

- `docs/ThesisHub_System_Documentation.pdf` — the current system documentation
  (architecture, data model, workflows); the `.docx` is the editable source
- `docs/API.md` — REST API reference
- `docs/DESIGN_PATTERNS.md` — where each pattern lives and why
- `docs/WST2_Documentation.pdf` — functional specification (older, kept for the course)
- `docs/ADS_Documentation.pdf` — database design, objects, privileges and reporting
- `docs/Final_Presentation.pptx` — defense deck (15 rubric-aligned slides with speaker notes and embedded screenshots)
- `docs/RUBRIC_PRESENTATION_SCRIPT.docx` — rubric-aligned presentation script
- `docs/SYSTEM_GUIDE.docx` — consolidated system walkthrough and cheat sheet
- `docs/Final Project Presentation Rubrics.pdf` — the ITPE 130 grading rubric

The `.docx` sources are generated by `scripts/generate_docs.py`; the defense
deck is generated by `scripts/generate_presentation.py` (`python
scripts/generate_presentation.py`), which embeds the screenshots in
`scripts/presentation_assets/` when present. Utility scripts (schema/ERD
export, screenshots, demo checks) live in `scripts/`.

## Deploying

`.env.production.example` lists the values that must differ from a demo
machine. In short:

- `APP_ENV=production`, `APP_DEBUG=false`, an HTTPS `APP_URL`, and
  `SESSION_SECURE_COOKIE=true`.
- A real mailer, and `QUEUE_CONNECTION=database` with a supervised
  `php artisan queue:work` worker. All four notifications implement
  `ShouldQueue`; without a worker they queue forever.
- `php artisan schedule:work` (or the one-line cron entry) so the nightly
  `db:backup` and failed-job pruning actually run.
- `REGISTRATION_EMAIL_DOMAINS=your.school.domain` so only department addresses
  can self-register. Leave it empty only on a demo machine.
- `BACKUP_DISK=s3` plus S3 credentials, so dumps leave the host. Retention is
  `BACKUP_KEEP` (default 14 dumps).

The demo seeders refuse to run when `APP_ENV=production`; `migrate:fresh
--seed --force` against a live database therefore cannot create the shared
`password` demo accounts.

## Notes

- `.env` and `.env.testing` are intentionally not committed; they contain local
  database credentials.
- Backups run nightly at 02:00 via the scheduler. `php artisan db:backup` runs
  one on demand; restore the newest archive with
  `php artisan db:restore latest --force --connection=mysql_admin`. The admin
  **System health** screen reads the same `backups` disk and shows queued jobs
  as well as failed ones.
