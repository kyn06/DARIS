# DARIS → Laravel migration checklist

Legacy source: `C:\xampp\htdocs\DARIS` (native PHP). Target: this Laravel 12 app.
Status key: ✅ done & verified against legacy · 🟡 ported, verification pending · ⬜ not started

## Foundation
| Item | Status | Notes |
|---|---|---|
| Composer deps (fpdf 1.86, geoip2) | ✅ | `config.platform.ext-gd` set because XAMPP CLI lacks gd (FPDF only needs it for GIFs). |
| `.env` / `config/daris.php` / `config/services.php` (Google) | ✅ | Mail + Google secrets copied from legacy `*.local.php`. |
| Timezone `Asia/Manila`, bcrypt cost 10 (matches legacy hashes) | ✅ | |
| Models (17 legacy + 4 relation models) | ✅ | Same SQL & array return shapes via `Models\Concerns\QueriesRows`. |
| Services (Mailer, Drive, Calendar, Gmail, uploads, backups, PDFs, approval workflow) | ✅ | |
| Helpers (Security, GoogleAuth, Colleges, Courses, …) | ✅ | Verified identical to legacy. |
| Middleware: CSRF (`csrf_token` field accepted), no-store caching, active account + revoked session, role gates | ✅ | |
| Layout partials (sidebar, topbar, protection, theme-init, profile gate) + `LayoutComposer` | ✅ | |
| Error pages (403 access denied, case not found) | ✅ | |
| Routes — legacy URL paths & route names preserved; `web/views/...` links redirect | ✅ | |
| Schema migrations for runtime `ALTER TABLE`/`CREATE TABLE` guards | ✅ | `2026_10_02_000001`, `2026_10_02_000002` (guarded, no-op `down()`); no runtime DDL left in `app/`. |
| Scheduled hearing reminders (artisan command) | ✅ | `daris:hearing-reminders`, hourly via the Laravel scheduler. |

## Modules
| Module | Legacy files | Status |
|---|---|---|
| Auth: login, logout, chatbot, forgot/reset password, activation | `views/auth/*`, `web/api/*`, `chatbot/*` | ✅ |
| Auth: Google sign-in, Google Calendar connect (successful round trip) | `views/auth/google_*` | 🟡 manual browser test with a real Google account pending |
| Dashboard (all roles) | `views/dashboard/index.php` | ✅ |
| Notifications | `views/notifications`, `NotificationController` | ✅ |
| Settings (profile, password, Google, sessions, backups) | `views/settings/*` | ✅ |
| Users (Head) | `views/accounts`, `AccountController` | ✅ |
| Audit logs (Head) | `views/audit_logs`, `AuditLogController` | ✅ |
| Chat & messaging | `views/messages/*`, `MessageController` | ✅ |
| Complainant portal (submit, drafts, track, details, revise, attachments) | `views/complaints/*`, `ComplaintController`, `AttachmentController` | ✅ |
| Respondent portal | `views/respondent/*`, `RespondentController` | ✅ |
| Case management (staff/coordinators/head) | `views/cases/*`, `CaseController` | ✅ |
| Archived cases | `views/archived_cases` | ✅ |
| Legacy (migrated) cases | `views/legacy_cases/*`, `LegacyCaseController` | ✅ |
| Hearings | `views/hearings/*`, `HearingController` | ✅ (Calendar/Meet event creation 🟡 pending Google test) |
| Reports & exports | `views/reports/*`, `ReportController` | ✅ |

## Renamed legacy APIs (Eloquent name clashes)
`Model::create` → `createRow` · `Model::find` → `findRow` · `Model::all` → `allRows` ·
`User::create` → `User::createAccount` · `$user->update()` → `$user->updateAccount()` ·
`LegacyCase::find` → `findCase` · `ReformationReport::find` → `findReport` ·
`LegacyCaseDraft::save` → `saveDraft` · `LoginSession::touch` → `touchSession` ·
`Report::increment` (private) → `incrementBucket`.

## Verification method
A throwaway MariaDB (port 3399) is loaded from `daris.sql`; the legacy app is served from it as a
read-only reference and each page's HTML is diffed against the Laravel page for the same user
(after normalising tokens/URLs/whitespace). Mail is forced to the `log` driver during tests.
