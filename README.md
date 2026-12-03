# DARIS

**Discipline and Reformation Information System** (DARIS) is a Laravel application for managing student and staff complaints, case review, respondent actions, hearings, and reformation workflows.

## What it does

- Provides role-based portals for students, respondents, SDRU staff, discipline and reformation coordinators, the SDRU Head, and system administrators.
- Supports complaint submission and staff-assisted intake, evidence uploads, case assignment and decisions, respondent responses, hearings, messages, and notifications.
- Tracks reformation plans and reports, and provides administrative account management, audit logs, and encrypted backups.
- Preserves selected legacy URLs and workflows for migrated cases.

## Requirements

- PHP 8.2 or later with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `curl`, and `zip` enabled.
- Composer 2 and MySQL or MariaDB.
- Git.

Node.js is not required. The app serves its CSS and JavaScript directly from `public/`.

## Local setup

1. Clone the repository and enter the project directory.
2. Install PHP dependencies:

   ```bash
   composer install
   ```

3. Create your local environment file and application key:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   In PowerShell, use `Copy-Item .env.example .env` for the first command.

4. Create a local MySQL database and user, then set `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env`. Set `APP_URL` to the URL you will use to open the app.
5. Import the approved, sanitized DARIS development database export into the empty database. The export is shared separately by the project owner; it is not stored in this repository. See [TEAM_SETUP.md](TEAM_SETUP.md) for database setup and import instructions.
6. Check and apply any pending migrations, then start the app:

   ```bash
   php artisan migrate:status
   php artisan migrate
   php artisan config:clear
   php artisan serve
   ```

   Open the URL printed by `artisan serve` (usually `http://localhost:8000`). The current database includes application tables that are not all created by Laravel migrations. Do not run `migrate:fresh`, `migrate:refresh`, `migrate:reset`, or `db:wipe`; use a fresh local database plus the approved export when you need to restore your development data.

For local development, keep `MAIL_MAILER=log` so password resets and notifications are written to `storage/logs/laravel.log` instead of sent. Do not use production data or commit `.env`, database exports, backups, uploaded files, or credentials.

## Tests

Run the automated test suite with:

```bash
php artisan test
```

Tests use an in-memory SQLite database as configured in `phpunit.xml`.

## Scheduled tasks

The Laravel scheduler runs hearing reminders and archives completed reformation cases. For local development, run:

```bash
php artisan schedule:work
```

The individual commands can also be run with `php artisan daris:hearing-reminders` and `php artisan daris:archive-completed-reformations`.

## Project guides

- [TEAM_SETUP.md](TEAM_SETUP.md) — detailed local setup, database import, and troubleshooting.
- [SYSTEM_FLOW.md](SYSTEM_FLOW.md) — request flow and pointers to routes, middleware, controllers, models, and views.

## License

This project is licensed under the MIT License. See [LICENSE](LICENSE).
