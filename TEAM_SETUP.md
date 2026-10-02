# DARIS Laravel — Team Development Setup

This guide gets a working local copy of DARIS (Laravel 12) with the shared **test** database.
Everything here is for local development only: fictitious data, emails written to a log file, nothing sent.

**Each groupmate sets up their own local environment.** Nobody shares a `.env`, database user or database server:
you create your own `.env` (step 4) and your own MySQL database and user (step 5), then import the **sanitized test
database export** that the project owner shares with you privately (step 6). That export, and the shared test-account
password, are deliberately **not** in this repository.

> **Never commit** your `.env`, database exports (`*.sql`), uploaded files, backups or passwords.
> The repository's `.gitignore` already blocks them; do not force-add them.

## 0. Prerequisites
- **PHP 8.2+** with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `curl`, `zip` (XAMPP 8.2 includes these). `gd` is optional.
- **Composer 2**, **Git**, and **MySQL / MariaDB** (XAMPP's MySQL is fine).
- Node.js is **not** needed (no Vite build; CSS/JS are plain files in `public/`).
- From the project owner (shared privately, **not** in GitHub): the test database export `daris_dev_team.sql`
  and the shared test-account password.

## 1. Clone the repository
```bash
git clone https://github.com/kyn06/daris-laravel.git
cd daris-laravel
```

## 2. Switch to the development branch
The migrated system lives on **`kassy`**:
```bash
git checkout kassy
git pull
```
Create your own branch for your work (e.g. `git checkout -b feature/<short-name>`) and open a pull request into `kassy`.
Do not push directly to `main`.

## 3. Install Laravel dependencies
```bash
composer install
```

## 4. Create your local `.env`
```bash
cp .env.example .env          # Windows PowerShell: Copy-Item .env.example .env
php artisan key:generate
```
Then edit `.env`:
- `APP_URL` = the address you will open, e.g. `http://localhost:8000` (with `php artisan serve`)
  or `http://localhost/daris-laravel/public` (XAMPP Apache).
- Database settings: see step 5.
- Leave the `GOOGLE_*` values empty unless the owner gives you the team's Google test credentials.

## 5. Configure MySQL
Create a **separate development database and user** (in phpMyAdmin → SQL, or the `mysql` client as root).
Choose your own local password:
```sql
CREATE DATABASE daris_dev CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
CREATE USER 'daris_dev'@'localhost' IDENTIFIED BY 'choose-a-local-password';
CREATE USER 'daris_dev'@'127.0.0.1' IDENTIFIED BY 'choose-a-local-password';
GRANT ALL PRIVILEGES ON daris_dev.* TO 'daris_dev'@'localhost';
GRANT ALL PRIVILEGES ON daris_dev.* TO 'daris_dev'@'127.0.0.1';
```
Put the same values in `.env`:
```
DB_HOST=127.0.0.1
DB_PORT=3306          # check XAMPP → MySQL → Config → my.ini "port" (some installs use 3307)
DB_DATABASE=daris_dev
DB_USERNAME=daris_dev
DB_PASSWORD=choose-a-local-password
```
The `daris_dev` user can only reach `daris_dev`, so your development app cannot change any other database.

## 6. Import the approved test database
Import `daris_dev_team.sql` into the **empty** `daris_dev` database:
- phpMyAdmin: select `daris_dev` → **Import** → choose the file → **Import**; or
- command line (XAMPP on Windows):
  ```powershell
  cmd /c "C:\xampp\mysql\bin\mysql.exe -u root -p daris_dev < C:\path\to\daris_dev_team.sql"
  ```
Check it:
```bash
php artisan migrate:status     # both 2026_10_02_* migrations must show "Ran"
php artisan migrate            # must say "Nothing to migrate"
```
Never run `migrate:fresh`, `migrate:refresh`, `migrate:reset` or `db:wipe`: DARIS tables are not created by
Laravel migrations, so those commands would leave you with an empty, broken database.
To start over, drop and re-create `daris_dev`, then import the file again.

## 7. Email: keep `MAIL_MAILER=log`
`.env` must contain:
```
MAIL_MAILER=log
```
Every email (respondent invitations, password resets, hearing notices) is then written to
`storage/logs/laravel.log` instead of being sent. Open that file to copy activation or reset links while testing.
Do not put real SMTP credentials in a development `.env`.

## 8. Storage and running Laravel
```bash
php artisan config:clear
php artisan serve              # http://localhost:8000  (APP_URL must match)
```
- `storage/` and `bootstrap/cache/` must be writable. Upload folders under `storage/app/` (evidence, profile pictures,
  message attachments) are created automatically on first upload. `php artisan storage:link` is **not** needed: files are
  served through DARIS controllers with access checks.
- XAMPP Apache instead of `artisan serve`: place the project in `htdocs`, open `http://localhost/daris-laravel/public`,
  and set `APP_URL` to that address.
- Optional: hearing reminders run with `php artisan daris:hearing-reminders` (or keep `php artisan schedule:work` running).
- Optional: login-location labels need MaxMind's free `GeoLite2-City.mmdb` in `storage/app/` (licensed, so download
  it yourself). Without it, the IP address is shown instead.

## 9. Test accounts (six roles)
All accounts below are fictitious and share **one test-only password**, which the owner gives you together with the
database file (it is intentionally not written in this repository).

| Role | Email | Useful for |
|---|---|---|
| Head of SDRU | `ricardo.santos@sicms.local` | users, audit logs, approvals, reports, backups |
| SDRU Staff | `carmen.garcia@sicms.local` | case intake and management, legacy (migrated) cases, hearings |
| Discipline Coordinator | `maria.cruz@sicms.local` | assigned cases (e.g. 86, 93), respondent accounts, forwarding |
| Reformation Coordinator | `reform@sicms.local` | reformation records, sessions and reports (e.g. case 86) |
| Student / Complainant | `jasmine.delacruz@sicms.local`, `liza.ramirez@sicms.local` | filing complaints, evidence, tracking (Liza owns cases 86, 87, 93) |
| Respondent | `juan.delacruz.resp@sicms.local` | respondent portal; case 93 is already forwarded for a counter-statement |

Other `@sicms.local` students and staff are available too. Google sign-in is not needed for any of these.

## Troubleshooting
| Symptom | Fix |
|---|---|
| Pages unstyled or links point to the wrong address | `APP_URL` must match the address in the browser; `php artisan config:clear`; hard refresh (Ctrl+F5). |
| `SQLSTATE[HY000] [1045] Access denied` / `[2002]` | Check `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD`; MySQL must be running. |
| `419 Page Expired` | Session expired: reload the page and submit again. |
| "Invalid credentials" for test accounts | Check you imported `daris_dev_team.sql` and use the shared test password. |
| No email arrives | Expected: read `storage/logs/laravel.log` (`MAIL_MAILER=log`). |
| `Nothing to migrate` | Correct. The import already contains both DARIS migrations. |

More detail on the system, intentional differences from the legacy PHP version and deployment notes:
`MIGRATION_PROGRESS.md`.
