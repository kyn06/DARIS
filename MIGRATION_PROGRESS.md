# DARIS → Laravel migration progress

Legacy source: `C:\xampp\htdocs\DARIS` (native PHP). Target: `C:\xampp\htdocs\daris-laravel` (Laravel 12).
Branch `kassy` checkpoints (pushed to `origin/kassy`; `main` untouched): `148343d` (module migration), `9b23c2d` (schema migration,
cleanup, regression), `88159a3` (dashboard stylesheet fix U1, UAT log, stabilization checklist), `7dfdf40` (dev environment
isolation E2), then the team development setup package (see "Team development setup package").

## Approach used
- **URLs and route names match legacy** (`/cases/show.php?id=`, `cases.show`, `auth.login`, …), so links stored in
  notifications/emails keep working. Old `web/views/...` links 301-redirect via `LegacyUrlController`.
- **Models** keep the legacy static API (same SQL, array rows) on Laravel's `DB` via `Models\Concerns\QueriesRows`.
- **Views** are converted to Blade with legacy markup/CSS/JS unchanged; legacy inline helper functions live in
  `app/Support/helpers.php` (Composer-autoloaded).
- Forms keep the legacy `csrf_token` field (custom `ValidateCsrfToken` middleware accepts it; Blade directive `@darisCsrf`).
- Large workflow controllers use `Http\Controllers\Concerns\HandlesLegacyRequest` (mutable `$this->post`, early exits via
  `HttpResponseException`) so business logic stays line-for-line.

## Status overview (2026-10-02)
**Implemented and tested** (details in the table and session sections below): foundation, models, services, layout, dashboard,
notifications, settings, users, audit logs, messaging, complainant portal, attachments, case management (list/archived/details + actions),
respondent portal and full respondent workflow (create / link / invite / resend / activate / forward / counter-statement / review),
reformation workflow end to end, reformation record page and PDF, Legacy (migrated) Cases, Hearings (+ approvals, reminder command), Reports (+ Excel/PDF/print).

**Implemented, not yet fully tested (needs a real Google account in a browser):** successful Google sign-in, Google Calendar connection, and hearing Calendar/Meet event creation, update and deletion. Everything else, including password reset, the 4 APIs and the 2 case actions, is verified (see "Remaining functional verification").

**Pending (not migrated):** nothing. All legacy pages are migrated, runtime schema guards are now migrations, cleanup and the
six-role regression pass are done (see "Final phase" below).

**Not yet production-ready:** the Google flows above still need a manual test with a real Google account, and the deployment steps
below have not been rehearsed on a copy of the production database. See "Remaining manual testing" and "Unresolved issues".

**Deployment:** see "Database deployment instructions" in the Final phase section. A plain `php artisan migrate` is now safe:
it runs only the two guarded DARIS migrations, because the default Laravel migrations were removed.

## Completed and verified against legacy (HTML/JSON diff on a test DB)
| Module | Notes |
|---|---|
| Foundation | composer deps (fpdf 1.86, geoip2), `.env`, `config/daris.php`, Google config, timezone Asia/Manila, bcrypt cost 10, DB session pinned to `NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION` (non-strict, like XAMPP) |
| All models (17 legacy + 4 relation models) | `app/Models/*` |
| All services | Mailer, FileUploadService, GoogleDrive/Calendar, UserGoogleMailer, BackupService, CaseApprovalValidator/Workflow, AuditLogPdf, ReformationProgressPdf, SicmsReportPdf |
| Middleware / layout | CSRF, no-store caching, `active` (status + revoked session), `role:` groups; sidebar/topbar/protection/theme-init/profile-gate partials + `LayoutComposer`; 403 / case-not-found pages |
| Dashboard (all roles + `?ajax=dashboard`) | identical markup & JSON |
| Notifications (+AJAX) | identical (only URL rewrites differ) |
| Settings (profile, avatar, password, Google link, devices, backups) | identical; POST actions tested |
| Users / accounts (Head) | identical; create + enable/disable tested |
| Audit logs (+AJAX, PDF export) | identical |
| Chat & messaging (+poll/conversation JSON, send) | identical; send tested |
| Complainant portal: create (with partials), drafts, my_cases, case_details, revise | identical; submission + evidence upload + duplicate guard tested |
| Attachments (evidence, reformation reports) | access rules tested |
| Case management: `/cases` (+`?ajax=1`, Archived/Migrated views), `/archived-cases` (+AJAX), `/cases/show.php` | HTML identical for head, sdru-staff, 2 coordinators, reformation coordinator × 8 cases/all statuses (incl. 403/404); AJAX JSON byte-identical |
| Case actions (Laravel only, mail→log) | classify, assign, case_update (+attachment), return, reject, resolve, archive/unarchive, escalate/withdraw, reopen, validation exits; coordinator approval requests (+staged attachment, duplicate guard) → head approve/reject; reformation start/activity (+attachment)/report upload; create respondent account; forward to respondent; counter-statement return for revision |
| Respondent portal | case_show identical; save draft, evidence upload, submit counter-statement tested; activation page tested |
| Respondent workflow (`respondent` role, end to end) | coordinator invite → 72 h one-time activation link (expiry at 73 h and token reuse rejected) → activation keeps `role = respondent` → forwarded-case access → draft / evidence / submit → coordinator return for revision → resubmit → proceed. Access: only linked + released cases (403 on unreleased, other respondents' cases, `/cases`, complainant pages, staff APIs); attachments limited to own counter-statement evidence. Linking by student number works for `respondent` and `student` accounts; student respondents still see forwarded cases in Track My Cases |

## Ported but not yet verified
- Successful Google sign-in, Google Calendar connection, and hearing Calendar/Meet event creation/update/deletion: **pending manual
  browser verification with a real Google account** (everything up to the Google redirect is verified).
- `forward_case_to_respondent`/`confirm_forward_case_to_respondent` work when posted, but neither legacy nor Laravel `cases/show`
  renders a form for them (the account-search UI is unreachable in both; kept as-is).

## Session 2026-10-02 changes (case management)
- `CaseController`: UploadedFile presence checks (attachments, progress_attachments, reformation_report_file) now use
  `FileUploadService::normalizeUploadedFiles()`.
- `CaseController::handleAction`: added `catch (HttpResponseException) { throw; }` before the catch-alls. Without it every early
  `redirectTo()` inside the try (validation errors, and the success redirects of head approval decisions) was swallowed and shown
  as "Unable to complete this case action", and could supersede the approval.
- `routes/web.php`: removed `POST /cases` (`indexAction`) and `POST /archived-cases` (both pages only submit GET forms);
  `archived_cases.index` → `CaseController@archivedIndex`; dropped `ArchivedCaseController` import.
- Views replaced by conversions of legacy: `resources/views/cases/{index,show}.blade.php`, `resources/views/archived_cases/index.blade.php`.
- `LayoutComposer`: removed `cases.show => cases.index` parent mapping (legacy highlights no sidebar item on the case page).

## Session 2026-10-02 changes (respondent workflow — intentional deviation from legacy)
Legacy created invited respondents with `role = 'respondent'` but every respondent check required `role = 'student'`, so invited
respondents could never activate or receive a case. Per the owner's decision, `respondent` stays a distinct role and respondent-specific
checks now accept `student` **or** `respondent` (`CaseRecord::RESPONDENT_ACCOUNT_ROLES`):
- `app/Models/CaseRecord.php`: `respondentLink`, `casesForRespondent`, `linkedRespondentAccounts` SQL → `role IN ('student','respondent')`.
- `app/Http/Controllers/Auth/ActivationController.php`: invitation lookup and activation update accept both; role is never changed.
- `app/Models/User.php`: `findComplainantsByStudentNo` (only used to match respondents to accounts) accepts both.
- `app/Http/Controllers/CaseController.php`: new `isRespondentAccountRole()` used by the 8 respondent checks (link by email, resend
  invite, toggle account, account search filter + confirm, auto-link ×3).
- Kept student-only on purpose: `User::findActiveStudentsByStudentNumber` (staff student-directory autofill API), complainant routes
  (`role:student`), staff APIs. Respondent-role accounts get no complainant, staff or admin access (verified 403s).
- Expected HTML difference vs legacy: staff case pages now list active `respondent`-role accounts as forward targets.

## Session 2026-10-02 changes (respondent invitation resend — new feature, deviates from legacy)
The 72-hour expiry is unchanged; invited respondents whose link expired can now get a new one.
- `app/Services/Mailer.php`: `invitationEmailBody(..., bool $isResend = false)` adds a highlighted notice "This link expires in 72 hours,
  on <date>" with what to do if it expires; the resend variant says earlier links no longer work.
- `app/Http/Controllers/CaseController.php` (`resend_respondent_invite`): every resend generates a new 32-byte token, which replaces the
  stored one (old link invalid) and restarts the 72 h window; refused for accounts that were already activated (even if staff later
  disabled them) so an invite can't bypass a deactivation. No account or respondent row is created. Audit: "Respondent Account Invited".
  Who can resend is unchanged: Head of SDRU and the assigned coordinator (others get 403 / "role cannot perform").
- `app/Models/CaseRecord.php`: `respondentsWithAccounts` adds `account_pending_activation` (linked account with no password yet).
- `resources/views/cases/show.blade.php`: each respondent card shows the invitation status (pending until / expired on / no valid link)
  and a **Resend Invitation** button (with confirmation) for the Head and the assigned coordinator, only while the account is not activated.
- `app/Http/Controllers/Auth/ActivationController.php` + `auth/activate.blade.php`: separate friendly messages for an expired link
  (explains 72 h and how to get a new one; account is kept) and for a replaced / used / invalid link; expired tokens are also refused on POST.
- Verified: initial invite email + case-page status; expiry at 73 h (page + POST); resend → new token, old token rejected, same single
  account and respondent row; activation keeps `respondent` role; reuse of the used token rejected (page + POST, password unchanged);
  activated account still logs in after the invitation window; resend refused after activation and after staff deactivation;
  unassigned coordinator / sdru-staff / reformation coordinator cannot resend; audit entries recorded. Unrelated case pages unchanged vs legacy
  apart from the two added JS entries.

## Session 2026-10-02 changes (Create Respondent Account UI — new feature, reuses existing backend)
- `resources/views/cases/show.blade.php`:
  - Each respondent card has an account panel (Head of SDRU and assigned coordinator only; hidden for reformation coordinators,
    view-only staff and Rejected cases): no account → "No DARIS account" + **Create Respondent Account**; invited, not activated →
    pending/expired status + **Resend Invitation**; activated → "Account active"/"Account disabled" (no create/resend).
  - New `#createRespondentAccountModalOverlay` (existing `.case-modal` pattern, AJAX `action-form` refreshing the case sections,
    SweetAlert confirm + "Creating account..." processing label). Prefilled first/last name and email from the respondent record,
    all required (browser + existing page validation).
  - New CSS classes `.respondent-account-panel/-copy/-badge`, `.create-account-note` using theme variables; dark-mode rules for
    `.case-modal-header h3` and `.case-modal-close` (pre-existing: modal titles were 1.35:1 in dark mode on every case modal).
- `CaseController` `create_respondent_account`: only the "account already exists" message changed (it referred to a non-existent
  "Link Existing Account" button). Validation, duplicate checks, role and audit logic untouched.
- Verified: button/modal visibility per role (head + assigned coordinator yes; sdru-staff no; reformation coordinator and unassigned
  coordinator 403); errors for missing name, invalid/missing email, existing email (case-insensitive), respondent of another case;
  unauthorized POSTs blocked; failed attempts create no account; success → inactive `respondent` account + invitation email + card shows
  "Pending activation" with Resend; second create for same respondent and same email on another respondent both refused (one account,
  no extra respondent rows); activation → card "Account active"; forward → respondent sees only that case. Light/dark: computed WCAG
  contrast of all new text ≥ 5.1:1 (primary buttons 3.4–3.6:1 = site-wide `.btn-primary`). Unaffected pages differ from legacy only
  by the added modal/CSS/JS.
- Note: headless Chrome screenshots of DARIS pages come out blank (page scripts); use `--dump-dom` with an injected probe instead
  (`scratchpad/probe.js`, served from the scratchpad via `php -S 127.0.0.1:8097`).

## Session 2026-10-02: Reformation record + PDF (completed, verified against legacy)
- `CaseController::reformationRecord` (route `cases.reformation_record` now points here): reuses `showData()` (same 404/403 and
  message-read side effects as legacy `show()`), then the reformation-coordinator-only check, sessions sorted by date/id.
- `resources/views/cases/reformation_record.blade.php`: converted from legacy `cases/reformation_record.php` (`to_blade.php`, 0 fallbacks;
  converter now also maps a plain `require topbar.php`).
- `app/Http/Controllers/ReformationController.php` (`pdf`): port of `cases/reformation_pdf.php` — GET `csrf_token` check, assigned
  reformation coordinator / Head with a reformation review approval / admin, `ReformationProgressPdf`, audit "Reformation PDF Generated",
  inline or `download=1` attachment.
- Removed unused old stubs `resources/views/cases/reformation-record.blade.php` and `reformation-report.blade.php` (deleted in the
  working tree, not staged).
- Verified: record page HTML identical for reformation coordinator (cases 86, 60), Head / coordinator / sdru-staff (403 text), 403 and 404
  pages; PDF byte-identical to legacy except timestamps (reformation coordinator, and Head after a `reformation_report_submit`);
  bad token 403, missing case 404, unauthorized Head/coordinator 403, download disposition and audit entry match.
  `reformation_report_submit` (coordinator → pending Head approval) also exercised.

## Session 2026-10-02: Link Existing Account + per-respondent release (implemented and tested)
- **UI** (`cases/show.blade.php`): respondent cards without a linked account show **Link Existing Account** beside Create Respondent
  Account, plus a hint when an account already uses the respondent's recorded email (eligible → Link is primary and Create is hidden;
  staff/inactive accounts → explains why it cannot be linked). New `#linkRespondentAccountModalOverlay` (same modal/SweetAlert/AJAX pattern;
  search prefilled with the recorded email; accepts exact email or exact full name, as the existing backend does). Linked active accounts
  show whether the case has been forwarded to that respondent. Same visibility as Create (Head + assigned coordinator).
- **Backend reused:** `link_respondent_account` (active, `student`/`respondent` role, email must equal the respondent's recorded email).
  Added: an account cannot be linked to two respondent rows on the same case. Message "Only respondent accounts…" →
  "Only student or respondent accounts…". `presentShow` adds read-only `respondentAccountMatches`.
- **Defect fixed (legacy too): premature respondent access.** Release was per case (`complaints.respondent_released_at`), so any account
  linked/activated after a case was forwarded to someone else could open it. Now per respondent:
  - migration `2026_10_02_000001_add_released_at_to_complaint_respondents` (nullable `released_at`, guarded; backfilled from the case
    release for accounts linked at the time, so existing access is unchanged);
  - `CaseRecord::releaseToRespondents` sets `released_at` for the selected linked accounts; `linkRespondent` clears it;
    `casesForRespondent` reports the per-respondent release; `notifyRespondentsOfCaseUpdate` and `Hearing::forRespondent/getUpcomingForRespondent`
    only include released respondents; `RespondentController::accessibleCase` requires the link to be released.
- **Tested:** card hints for eligible student, staff account, inactive respondent, no account, duplicate row, respondent account; errors for
  staff role, inactive, email mismatch, unknown account, empty search, duplicate association, already-linked respondent; sdru-staff refused,
  unassigned coordinator and reformation coordinator 403; no link created by failures; link by email (case-insensitive) and by full name;
  linked-but-not-forwarded → 403 for both; forward to one → only that one gets access, list entry and notification; previously forwarded
  respondents (cases 47/48/49) keep access. Light/dark contrast same as the create modal.

## Session 2026-10-02: Reformation workflow (tested end to end, case 53 + 54)
- Tested in order: Head resolve → coordinator/invalid RC assignment refused → Head assigns RC (status Reformation in Progress) → actions
  before start refused → RC start → sessions (+attachment, next session date) → report required before submit → upload → submit (pending,
  duplicate submit refused, sessions/uploads locked) → Head return without remarks refused → Head return → re-approve refused → RC adds session,
  uploads v2, resubmits → Head approves (reviewed; duplicate approval refused; sessions locked) → RC requests closure (duplicate refused) →
  Head returns closure → RC adds session → closure requested again → Head approves → **Reformation Completed** (completed date set, history
  entries for every step) → duplicate approval refused; session, upload, start, closure, classify, re-assign and escalate all refused on the
  completed case. Head direct `reformation_completed` (case 54) completes and supersedes the pending request; repeat refused.
- Completed-case pages: record page and PDF identical to legacy; case page identical apart from the added respondent UI/JS.
- **Defect fixed:** the "Returned for Revision by SDRU Head" banner stayed visible to the reformation coordinator after resubmission, approval
  and completion. Legacy never showed it (its view never read `latestRejectedReformationApproval`). `CaseController::openReformationReturn`
  now shows it only while the return is the newest reformation decision on an in-progress reformation (deliberate deviation from legacy:
  the banner is visible while a return is open).

## Session 2026-10-02: Legacy (migrated) Cases module (implemented and tested)
- `app/Http/Controllers/LegacyCaseController.php`: ported with `port_controller.php`, then by hand: entry points `index` (GET → Case
  Management, POST → create/update/autosave dispatch on `legacy_action`), `create`, `edit`, `show` (GET + POST approval decision /
  add evidence); mysqli → `DB`; `migration_review_status` column now comes from migration 000002 (only the data backfill runs); uploads rewritten for `UploadedFile`
  (same rules/messages: pdf/jpg/png/doc/docx, 5 MB, MIME check; stored in `storage/app/evidence`); autosave endpoints return JSON.
  Removed `search()`/old `index()` data (unreachable in legacy).
- Views: `resources/views/legacy_cases/{create,edit,show}.blade.php` + `partials/{respondent,witness,hearing}.blade.php` (create.php's
  markup closures; CRLF kept so the JSON-embedded templates are byte-identical).
- Routes: `/legacy-cases` and `/legacy-cases/index.php` accept GET+POST (forms post there, as in legacy); `show.php` GET+POST; removed
  POST `create.php`/`edit.php` (pointed to non-existent methods; legacy never posted there).
- **Defects fixed:** (1) catch-alls in store/update/autosave swallowed the success redirect → "Unable to create the legacy case" and the
  just-uploaded evidence files were deleted (rethrow `HttpResponseException`, as in CaseController); (2) legacy autosave-draft conflict
  echoed the 409 JSON and fell through to a 500 with two JSON bodies → now a clean 409; (3) create/edit errors stayed in the session and
  reappeared on the next details page (legacy too) → cleared once shown.
- **Tested:** create page identical (staff), 403 for head/coordinator; show/edit identical for staff, head, coordinator, reformation
  coordinator on pending/resolved/approved cases (24 pages) and on a Laravel-created case; 404 for missing/non-migrated ids. Workflows:
  create validation, create + evidence → Pending Review + approval request, duplicate case number, head create refused; staff evidence
  add refused while pending, staff decision ignored; head return without sections refused → return with sections (Returned for Revision,
  feedback on edit page) → duplicate decision refused → revision autosave (JSON) → resubmit with evidence → Pending → head approve →
  Approved, duplicate refused; evidence upload after approval; draft autosave, stale-version 409, draft restored on create page.
- Test-DB note: case 95 was created before fix (1); its evidence row points to a deleted file.

## Session 2026-10-02: Hearings module (implemented and tested)
- `app/Http/Controllers/HearingController.php` (port_controller + hand edits): `index` (list, month calendar, filters, `?ajax=1` JSON;
  POST cancel/complete), `create` (GET + POST store), `edit` (GET + POST update), `createMeet` (POST JSON: Google Calendar event + Meet
  link). Head/staff act directly (with Calendar sync when connected); coordinators submit approval requests executed from the case page.
- Views `resources/views/hearings/{index,create,edit}.blade.php` (converted; relative links → named routes).
- Routes: each page GET+POST to itself (legacy); removed the `role:hearing-staff` middleware so the controller returns legacy's denials
  (plain "Access denied. Staff account required.", JSON 403 for create_meet). Removed sidebar parent mappings `hearings.create`,
  `hearings.edit`, `reports.coordinator` (legacy highlights nothing there).
- `routes/console.php`: `daris:hearing-reminders` (port of `web/tasks/hearing_reminders.php`), scheduled hourly — production needs the
  Laravel scheduler cron (`* * * * * php artisan schedule:run`) in place of the old task cron.
- **Defects fixed:** (1) coordinator cancel/complete created `hearing_status` approvals the case-page approval handler could not execute
  ("approved hearing action is invalid") → now `hearing_cancel` with `hearing_action` cancel|complete (the type the handler supports);
  (2) reminders were de-duplicated per case (a second hearing on a case was never announced) → per hearing; (3) reminders linked every
  recipient to the staff case page → complainant: case details, respondent: respondent portal, staff: case page; only forwarded
  respondents are reminded.
- **Tested:** index (incl. status/year filters, month calendar), edit pages and AJAX JSON identical to legacy for head, sdru-staff,
  coordinator (index differs only by CSRF token/fetch URL); case-page hearing sections identical; reformation coordinator plain 403;
  create validation (required, past date, invalid Meet link, non-schedulable/unassigned case); head schedule (+ complainant notification);
  coordinator schedule → head approve; coordinator update → approve; coordinator cancel → approve (Cancelled); head edit keeping its
  time; invalid action; head complete (+ notification); unassigned coordinator edit/status 403; missing hearing 404; create_meet
  409 (Calendar not connected) / 422 / 403; reminders sent once per hearing per recipient with correct links.
- Not testable here: actual Google Calendar/Meet creation (needs OAuth credentials and a connected account) — listed under pending.

## Session 2026-10-02: Reports module (implemented and tested)
- `app/Http/Controllers/ReportController.php` (replaces the old simplified one; port_controller + `scratchpad/patch_report.php`):
  `index` and `coordinator` (sets `coordinator_report=1` like legacy `coordinator.php`) → analytics / yearly modes, `?ajax=1` JSON,
  `?export=excel|pdf|print` (GET with `csrf_token`, as legacy). Excel bodies are the legacy echoed HTML tables captured into a download
  response; PDFs via `Output('S')` with FPDF's download headers. Report calculations stay in the already-ported `App\Models\Report`.
- Views `resources/views/reports/{index,coordinator}.blade.php` (converted; logo via `asset()`). `_verify.php` not migrated (CLI-only dev
  shortcut that returns 404 over HTTP in legacy).
- Routes: GET only (removed POST routes to a non-existent `export`); moved out of `role:staff` so non-staff get legacy's plain-text 403
  ("Access denied. Admin or SDRU staff account required."); the controller checks the same roles.
- **Defect fixed (migration):** print view never got `sicms-print-allowed` (the data array's `isPrint = false` won over the query string),
  so the print CSS would have hidden the whole report → print mode now comes from `?export=print`, as in legacy.
- **Tested against legacy (same DB, same filters):** pages identical for head, sdru-staff, coordinator, reformation coordinator × default,
  year, status+classification, date range, month+year+source, coordinator filter, yearly, yearly+year, invalid date range; coordinator
  report page identical. JSON (analytics + yearly + 422 validation), Excel (analytics + yearly), PDF (all columns, selected columns,
  yearly) identical after masking timestamps; print pages identical apart from absolute URLs; coordinator report data/exports scoped to
  the coordinator; head on coordinator report 403; reformation coordinator scope; missing CSRF on export 403; invalid PDF columns 422;
  student / respondent 403 text identical.

## Session 2026-10-02: Remaining functional verification
| Item | Result |
|---|---|
| Password reset | **Verified.** Forgot/reset pages identical to legacy; unknown email → same generic message; invalid email message; reset email (60 min, one-time) logged; mismatch and weak-password errors; valid reset → login with new password; reused token rejected. (No audit row for student accounts: legacy `AuditLog::record` rule.) |
| Google sign-in | **Verified up to Google:** authorization URL parameters identical to legacy (scope, prompt, nonce/state); bad state, invalid code (real Google token endpoint: "Malformed auth code"), and cancel messages identical. A successful sign-in with a real Google account still needs a manual browser test. |
| Google Calendar connect | **Verified up to Google:** identical authorization URL (offline access, calendar.events + gmail.send + drive.file scopes, consent); bad-state and cancel messages identical. A real connection, and hearing event/Meet creation with it, still need a manual test with a Google account. |
| API `case_status` | **Verified** identical JSON for head, coordinator, student (403), missing case (404). |
| API `student_lookup` | **Verified** identical JSON for head, staff, student (403), empty (422), no match. |
| API `security_event` | **Verified + defect fixed:** Laravel's slash-less URLs (`/hearings`, `/reports`, …) were logged as "viewing the system"; paths without an extension are now treated like legacy's `hearings/`, and `/cases`, `/legacy-cases`, `/archived-cases`, `/audit-logs`, `/dashboard` were added (legacy's own clean URLs missed these too). Unknown event 422 and 30 s throttle (204) match. |
| API chatbot | **Verified** identical answers for 9 prompts (incl. empty and unknown). |
| `forward_counter_statement` | **Verified + gap fixed:** forward works, repeat refused, sdru-staff refused, complainant sees the statement exchange (page identical to legacy). Legacy never notified the complainant; Laravel now sends "Counter-Statement Available" with the case-details link (deliberate deviation). |
| `cancel_forward_case_to_respondent` | **Verified:** cancel clears the pending account search; a later confirm is refused and nothing is linked. (No UI for this flow in legacy or Laravel.) |

## Final phase (2026-10-02): schema migrations, cleanup, regression, deployment

### 1. Database migration cleanup
- New `database/migrations/2026_10_02_000002_add_legacy_runtime_schema.php` replaces every legacy runtime `ALTER TABLE` / `CREATE TABLE`
  guard (definitions copied from legacy, each step checked first, `down()` intentionally empty so a rollback can never drop DARIS data):
  `complaints.reformation_started_at/reformation_referred_at/migration_review_status`; `accounts.google_sub/google_linked_at/
  password_reset_token_hash/_expires_at/_requested_at/_request_count` + unique `uq_accounts_google_sub`; `case_approvals.stale_reason_code`
  + `Superseded` added to the `status` ENUM; `counter_statements.draft_version`; `reformation_records.attendance/next_session_date`;
  `complaint_evidence.storage_provider/drive_file_id/drive_web_view_link`; tables `complaint_drafts`, `legacy_case_drafts`,
  `user_google_connections` (+ `sub`).
- `LegacyCaseController::ensureMigrationReviewSchema()` no longer alters the table at runtime (it keeps only its data backfill of
  `migration_review_status`). `app/` now contains no runtime DDL.
- **Verified on throwaway databases only (port 3399):** scratch DB `daris_migtest` imported from the dump, then degraded (legacy-added
  columns/tables/index/enum value removed) → migrate restored `SHOW CREATE TABLE` identical to the original dump, row counts unchanged,
  no `users` table; re-run after deleting its `migrations` row → no change; run on the main test DB (already upgraded by legacy) → no
  change; `migrate:status` shows both DARIS migrations ran; a further `php artisan migrate` → "Nothing to migrate". The original DARIS
  database was never touched.

### 2. Code cleanup (only confirmed-unused code removed)
- Removed: `resources/views/layouts/app.blade.php` (unused placeholder; sole caller of the non-existent `route('logout')`);
  `app/Models/CaseHistory.php`, `ComplaintEvidence.php`, `ComplaintWitness.php` (never referenced; the legacy static models cover these
  tables); default Laravel migrations `create_users_table`, `create_cache_table`, `create_jobs_table` (DARIS uses `accounts`, file
  cache/sessions and sync queue; they would have created unused tables on the DARIS database).
- `.env.example`: `CACHE_STORE=file`, `QUEUE_CONNECTION=sync`, DB defaults → MySQL `daris`, Google client ID blanked (value from upstream
  commit `72cdfb9`; a client ID is public, the secret was never committed).
- Checked and kept: Composer deps (fpdf, geoip2) and vendored popper / tempus-dominus are all used; every route's controller exists
  (`route:list` = 83 routes); all Blade views compile (`view:cache`); no remaining references to removed classes/views; no duplicate
  controllers; remaining raw `header()` use is only `Security::clearSiteDataCache` (intentional).

### 3. Final system-wide regression (legacy 8098 vs Laravel 8099, same test DB)
- **Pages (164 comparisons):** 6 accounts — Head (`ricardo.santos`), SDRU staff (`carmen.garcia`), coordinator (`maria.cruz`),
  reformation coordinator (`reform`), student/complainant (`joshua.marquez`), respondent (`lea.santos.resp`) — × dashboard,
  notifications, settings, messages, case list (+ Archived / Migrated views), archived cases, 3 case pages, reformation record, legacy
  case show/edit/create, hearings index/edit/create, reports (+ yearly, coordinator), accounts, audit logs, complaint create / my cases /
  case details, respondent portal (+ 2 respondent case pages). Every allowed page and every denial matches legacy's HTTP status, except
  the intended respondent-role access below. All content differences were reviewed and are only: absolute URLs / CSRF / session-id /
  submission tokens in inline JS; the respondent-account panel, modals and JS on case pages; the styled 403 page from `role:` middleware
  (legacy prints plain text; same 403 status); respondent-role accounts seeing their forwarded cases (legacy shows none and returns 403
  on `respondent/case_show.php`).
- **Workflows after cleanup (Laravel):** login of all 6 roles; logout → protected page redirects to login; direct message send (AJAX)
  stored + recipient notification + visible in recipient's conversation poll; message without CSRF → 403; invalid recipient → 422;
  notifications mark-all (page and `web/api/notifications.php`); profile picture upload (cropped data URL) stored + served as
  `image/png`, non-image rejected, removal clears DB and file; audit log rows written ("Messages Sent", "User Update", logins) and
  shown on the Head's audit-log page. Earlier sessions (same build) cover case management, respondent workflow, migrated cases,
  hearings, reformation, reports, evidence/attachment uploads, password reset and the APIs.

### 4. Intentional differences from legacy (summary)
1. `respondent`-role accounts can activate, receive forwarded cases and submit counter-statements (legacy required `student`, so invited
   respondents could never use the system).
2. Per-respondent release (`complaint_respondents.released_at`): only the respondent(s) a case was forwarded to can open it.
3. Respondent invitation: 72-hour expiry notice, Resend Invitation (new token, old link invalidated), clear expired / invalid link messages.
4. New case-page UI: Create Respondent Account and Link Existing Account modals, account status per respondent; dark-mode modal title fix.
5. Complainant is notified when a counter-statement is forwarded ("Counter-Statement Available").
6. "Returned for Revision" reformation banner shown only while that return is open.
7. Hearings: coordinator cancel/complete approvals executable; reminders per hearing, role-correct links, only released respondents.
8. Reports print mode works; `security_event` logs correct page labels for clean URLs.
9. Legacy-cases: success redirects / evidence no longer lost to catch-alls; autosave conflict returns a clean 409; errors not repeated.
10. Styled 403 page for `role:`-middleware denials (controllers that legacy denied in plain text keep plain text).
11. Schema changes come from migrations instead of runtime `ALTER TABLE`; hearing reminders run from the Laravel scheduler.

### 5. Database deployment instructions
1. **Back up the production DARIS database first** (e.g. `mysqldump --single-transaction --routines daris > daris_before_laravel.sql`)
   and rehearse steps 2–5 on a restored copy before production.
2. `.env`: `DB_CONNECTION=mysql` + DARIS credentials, `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, new `APP_KEY`
   (`php artisan key:generate`), `SESSION_DRIVER=file`, `CACHE_STORE=file`, `QUEUE_CONNECTION=sync`, mail and Google settings
   (`GOOGLE_CLIENT_ID/SECRET/REDIRECT_URI`; add the Laravel callback URLs to the Google Cloud OAuth client).
3. `composer install --no-dev --optimize-autoloader`.
4. `php artisan migrate --pretend` (review), then `php artisan migrate`. It creates Laravel's `migrations` table and runs only the two
   guarded DARIS migrations; on a database the legacy system already upgraded, 000002 changes nothing and 000001 adds/backfills
   `complaint_respondents.released_at`. Never run `migrate:fresh`, `migrate:refresh`, `migrate:reset` or `db:wipe` on DARIS.
5. Copy legacy uploads into `storage/app/{evidence,profile_pics,message_attachments,outbound_emails}` and backups into
   `storage/app/private/backups`; make `storage/` and `bootstrap/cache/` writable.
6. `php artisan config:cache && php artisan route:cache && php artisan view:cache`.
7. Replace the legacy hearing-reminder task with the scheduler: `* * * * * php /path/to/daris-laravel/artisan schedule:run`
   (Windows: Task Scheduler every minute).
8. Point the web server document root at `public/`. Old `web/views/...` links redirect automatically.

### 6. Remaining manual testing (required before production)
- With a real Google account in a browser: Google sign-in (new link + existing linked account), Google Calendar connection from
  Settings, hearing scheduling with Calendar event + Meet link creation, event update on reschedule, deletion on cancel; Drive evidence
  upload if Drive storage is enabled. **Not tested; do not treat as working until verified.**
- Real outbound email delivery (tests used `MAIL_MAILER=log`): invitation, resend, password reset, hearing reminders.
- Browser pass of the new respondent-account modals and the main pages on the production-like host (light/dark, mobile width).
- Deployment rehearsal on a copy of the production DB (steps above), then `daris:hearing-reminders` once via the scheduler.

### 7. Unresolved issues / notes
- Google flows above are unverified (needs credentials and a real account).
- `forward_case_to_respondent` account-search flow has no UI in legacy or Laravel (backend kept; Link Existing Account covers the need).
- Legacy `CaseApproval::description()` never lists attachments (kept as legacy).
- Test-DB only: case 95's evidence row points to a deleted file (created before the legacy-cases fix); test account
  `andrea.domingo@sicms.local` had its test password changed during the reset test.
- XAMPP CLI lacks `gd`: image stamping on evidence is skipped (same as legacy); FPDF unaffected except GIFs.
- One unexplained log entry of a request on port 3307 while testing on 3399 (not reproduced).

## Known issues / environment notes
- XAMPP MySQL (port 3307, per `my.ini`) was **down** during the session (InnoDB crash-recovery warning in
  `C:\xampp\mysql\data\mysql_error.log`). Start it from the XAMPP control panel. `.env` uses `DB_PORT=3307`.
  (Port 3306 is a different MySQL that requires a password.)
- Legacy uploaded files were copied to `storage/app/{evidence,profile_pics,message_attachments,outbound_emails}` and
  backups to `storage/app/private/backups` (non-destructive copies).
- `composer.json` sets `config.platform.ext-gd` because XAMPP CLI lacks gd (FPDF only needs it for GIFs; image stamping
  on evidence is skipped without gd, as in legacy).
- One Laravel log entry showed a request hitting port 3307 while the test server ran with `DB_PORT=3399` (02:40, not reproduced).
- Legacy bugs found: `CaseApproval::description()` never lists attachments (kept as-is); `findAccountByResetToken` only worked
  with one pending reset (fixed); dead undefined-variable lines in `normalizeWitnesses` (dropped).

## Test setup used (recreate next session)
Previous scratchpad (still present 2026-10-02): `%TEMP%\claude\c--xampp-htdocs-daris-laravel\531d87ce-b8db-4c1d-a47b-27379d2bc585\scratchpad`
(`testdb/my.ini`, `legacy_router.php`, `web.sh`, `compare.sh <email> <legacyPath> [laravelPath]`).
2026-10-02 scratchpad `...\cba50b17-baea-4fc3-ae0f-31f4bcdabab1\scratchpad`: `to_blade.php <legacy.php> <out.blade.php> <indexRouteName>`
(token-based view converter: `h()` echos → `{{ }}`, control structures → directives, layout requires → `@include`, `app_route`/`app_url`
→ `route`, FQCN classes, escapes literal Blade syntax; output verified identical) and `act.sh <email> <id> case_action=... [field=value]`
(posts a case action and prints the flash + DB state; it logs in per call, so multi-step session flows need one curl cookie jar).
`web.sh`/`compare.sh` login-marker check fixed (`-s` on an empty marker re-logged in on every call).
Extra test data in the test DB: respondent accounts 98 (created from a respondent row of the dump), 99 (lea.santos.resp@example.com),
100 (paolo.reyes.resp@example.com), password `<demo password set on the test copy>`; 101 (mia.tan.resp@example.com, never activated, link expired);
test respondent rows on cases 47–50. `mailfor.sh <email>` prints the latest logged email (its token decode is unreliable; read
tokens from `complaint_respondents.invitation_token`).
If the scratchpads are gone, recreate as needed:
1. Throwaway MariaDB: `mysql_install_db.exe --datadir=<dir> --port=3399`, add to its `my.ini` `[mysqld]`:
   `character-set-server=utf8mb4`, `collation-server=utf8mb4_general_ci`, `sql_mode=NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION`;
   start `mysqld.exe --defaults-file=<dir>\my.ini`; create DB `daris`; import `C:\xampp\htdocs\DARIS\.kilo\worktrees\brassy-potassium\daris.sql`;
   set a known test password on the **test copy only** (choose any demo password; never reuse it elsewhere).
2. Laravel: `DB_PORT=3399 MAIL_MAILER=log php artisan serve --port=8099` (mail to log so real users get no email).
3. Legacy reference: `SICMS_DB_PORT=3399 php -S 127.0.0.1:8098 legacy_router.php` from `C:\xampp\htdocs\DARIS`, using a
   router that replays the `.htaccess` rewrites. Use it for GET comparisons only (legacy POSTs send real email).
4. View conversion: the converter (`to_blade.php`) turned legacy templates into Blade (echo/control directives, layout
   includes → `@include('layouts.*')`, relative URLs → `route()`, classes fully qualified); controller converter
   (`port_controller.php`) produced `CaseController`. These would need to be rewritten if more conversions are wanted.

## User Acceptance Test (UAT), started 2026-10-02 — email/password login
Google sign-in, Google Calendar connection and Meet events remain **Pending Manual Verification** (skipped for now at the owner's request).

**Environment (isolated):** fresh database `daris_uat` on the throwaway MariaDB (port 3399), imported from the DARIS dump, migrated with
`php artisan migrate` (both DARIS migrations ran cleanly on the fresh copy), one known UAT password set on every account of this copy only.
Laravel UAT server `http://localhost:8100` (`DB_PORT=3399 DB_DATABASE=daris_uat MAIL_MAILER=log`): emails are written to
`storage/logs/laravel.log`, not sent. The original DARIS database is not used.

**Accounts:** complainant `jasmine.delacruz@sicms.local`; Head `ricardo.santos@sicms.local`; SDRU staff `carmen.garcia@sicms.local`;
coordinator `maria.cruz@sicms.local`; reformation coordinator `reform@sicms.local`; respondent (student) `mark.villanueva@sicms.local`
and a respondent-role account created during the test.

**Registration note:** self-registration is closed in legacy and Laravel alike (`create_acc.php` → "New account registration is closed").
Student accounts come from Google sign-in (pending) or existing records; the Head can create only staff roles.

### UAT results
| # | Role / module | Scenario | Result | Notes |
|---|---|---|---|---|
| C1 | Complainant | Registration page closed message | pending | |
| C2 | Complainant | Login / dashboard / logout | pending | |
| C3 | Complainant | Account settings (profile, picture, password) | pending | |
| C4 | Complainant | Complaint submission (validation, draft, submit) | pending | |
| C5 | Complainant | Evidence uploads (valid, too large, wrong type, fake image) | pending | |
| C6 | Complainant | Case tracking (My Cases, details, notifications) | pending | |

### UAT issues found
| # | Severity | Module | Description | Status |
|---|---|---|---|---|
| U1 | High | Dashboard (all 6 roles) | Dashboard unstyled: `style.css`, `sidebar.css`, `accounts.css?v=2`, `system.css?v=7` returned 404 | **Fixed and verified** (see below) |
| U2 | Low (data) | Sidebar avatar | Head (account 2) and reformation coordinator (31) show a broken profile picture: their `profile_pic` rows point to files that exist neither in legacy `storage/profile_pics` nor in Laravel `storage/app/profile_pics` (not included with the dump). Legacy shows the same broken image. | Open: copy the real files when deploying (Final phase §5 step 5); no code change |

**U1 root cause:** `resources/views/dashboard/index.blade.php` kept legacy's relative links `web/views/layout/*.css`. Legacy served the
dashboard from the DARIS root (`index.php`), where that path exists. In Laravel the page sets `<base href="{{ url('/') }}/">`, so the
links resolved to `/web/views/layout/style.css` etc.; Laravel serves the stylesheets from `public/css/`, and `/web/views/...` is the
legacy-redirect route, which has no target for CSS, hence 404. Every other view already used `asset('css/...')`. The earlier
legacy-vs-Laravel HTML comparisons normalised every `href` to `URL`, so this difference was hidden; the asset check below now covers it.
- **Fix (one file):** the four links → `{{ asset('css/style.css') }}`, `{{ asset('css/sidebar.css') }}`, `{{ asset('css/accounts.css') }}?v=2`,
  `{{ asset('css/system.css') }}?v=7` (same files and cache-busting values; the `public/css` copies are identical to legacy apart from line endings).
- **Wider check:** all Blade views scanned for relative `href`/`src`/`action`/`fetch` and CSS `url()` paths. No other occurrence; the only `<base>` tag is
  on the dashboard, and the dashboard has no other relative URLs.
- **Verified (UAT server, all six roles):** 54 authenticated pages (dashboard, notifications, settings, messages, cases, case page, archived,
  hearings, reports, accounts, audit logs, legacy cases, reformation record, complainant and respondent pages) plus 5 public pages: every
  same-origin stylesheet / script / image returns 200 with the correct content type, and no relative asset URLs remain. Headless Chrome after a real form login,
  per role: all CSS responses 200; `style.css` 124 rules, `sidebar.css` 65, `accounts.css` 169, `system.css` 344 loaded; computed styles applied
  (Poppins font, sidebar flex column with gradient, page background `rgb(244,247,242)` light → `rgb(13,20,17)` dark); desktop (1366 px) and
  mobile (390 px) screenshots render the styled dashboard.

## Post-migration stabilization checklist (review 2026-10-02, nothing implemented yet)
Review basis: both progress docs, git state, route/middleware listing, route-name and asset-reference scans, `composer audit`
(no advisories), `php artisan test`, and probes on the isolated UAT server. Original DARIS project and database untouched.

**A. Essential (before production)**
| # | Item | Type |
|---|---|---|
| E1 | Commit the dashboard stylesheet fix (U1) and the doc updates. They are uncommitted on `kassy`. | git |
| E2 | ~~Local `.env` points at the original DARIS DB with real SMTP.~~ **Done 2026-10-02**, see "Development environment isolation (E2)". | config |
| E3 | Production `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`, new `APP_KEY`, remove `GOOGLE_TESTING_DOMAINS` (gmail.com is test-only), `SESSION_SECURE_COOKIE=true` under HTTPS, keep `GOOGLE_VERIFY_SSL` on. | config |
| E4 | Pending manual verification: Google sign-in, Calendar connection, Meet event create/update/delete; real email delivery (invitation, resend, password reset, hearing reminders); deployment rehearsal on a copy of the production DB. | verify |
| E5 | Scheduler cron (`schedule:run` every minute) so hearing reminders run. | deploy |
| E6 | Copy legacy uploads (evidence, profile pictures, message attachments), backups and `GeoLite2-City.mmdb` into `storage/app` (they are git-ignored); fixes U2 broken avatars. | deploy |
| E7 | Record the owner's six-role manual UAT results in the UAT table (C1–C6 still "pending") and log any issues found. | docs |
| E8 | Clear the dev `storage/logs/laravel.log`: the mail log driver wrote 8 activation and password-reset links into it during testing (they are test-DB tokens, but the log should not be shared). | housekeeping |

**Development environment isolation (E2), done 2026-10-02**
- New database `daris_dev` on XAMPP MySQL (127.0.0.1:3307): a copy of the isolated `daris_uat` (DARIS dump + both migrations, UAT test
  password on every account). Created with the owner's approval; the original `daris` was not read for it and was never written.
- New MySQL user `daris_dev` (`@localhost`, `@127.0.0.1`) with `ALL` on `daris_dev.*` only; its random password exists only in `.env`.
- `.env` (local, git-ignored): `DB_DATABASE=daris_dev`, `DB_USERNAME=daris_dev`, `MAIL_MAILER=log` (SMTP settings kept but unused);
  `APP_KEY` unchanged (hash compared); `config:clear` + `cache:clear` run. Production settings not changed.
- **Verified with the real `.env` (no overrides):** effective connection mysql / 127.0.0.1 / 3307 / `daris_dev` / user `daris_dev`,
  mail driver `log`; live session `DATABASE()=daris_dev`, `CURRENT_USER()=daris_dev@localhost`. MySQL refuses the dev user SELECT,
  UPDATE and ALTER on `daris.*`, `USE daris` and `CREATE DATABASE`. End-to-end password-reset request through the app: email written to
  `storage/logs/laravel.log` (outbound log `delivered: true` = handed to the log driver), token stored in `daris_dev`, original `daris`
  row unchanged. XAMPP Apache (`http://localhost/daris-laravel/public`) uses the same `.env`.
- **Residual paths to real email (only by deliberate action):** (1) if a staff user connects Google in this dev environment, case
  forwarding can send through the Gmail API and hearings can create real Calendar invitations (no Google tokens are stored in `daris_dev`
  today); (2) the MySQL `root` account (no password, used by phpMyAdmin) can still change the original `daris`. Neither is used by the app.
- **Server issue found (pre-existing, not caused by this work):** on XAMPP MySQL, `CHECK TABLE mysql.proxies_priv` reports **Corrupt**
  (Aria error 176). This made `FLUSH PRIVILEGES` fail; `mysql.db` and `mysql.roles_mapping` show size warnings. It
  may stop MySQL from starting next time it restarts. Recommended (needs the owner's approval): back up `C:\xampp\mysql\data\mysql`, then
  `REPAIR TABLE mysql.proxies_priv` (system schema only, does not touch `daris`).

**Team development setup package, completed and tested 2026-10-02**
- **In the repository:** `TEAM_SETUP.md` (clone → `kassy` → `composer install` → own `.env` → own MySQL database + user limited
  to `daris_dev` → import the privately shared export → `MAIL_MAILER=log` → run → six test roles, plus troubleshooting);
  `.env.example` rewritten as a DARIS development template with placeholders only (DARIS keys added; `BCRYPT_ROUNDS=10` to
  match legacy hashes, was 12); `.gitignore` extended with `.env.*` (except `.env.example`), `*.sql`/`*.sql.gz`/`*.sql.zip`/`*.dump`,
  `*.darisbak`, `*.mmdb`, upload/email/backup folders under `storage/app`, `/DARIS_Team_Package/` and local tool folders.
- **Outside the repository (shared privately, never committed):** `daris_dev_team.sql` (sanitized export) and `README.txt` (shared
  test-only password, account list, checksum), kept in the owner's Documents folder, not under `htdocs`.
- **Sanitization (built on a throwaway copy; `daris_dev` and the original `daris` untouched):** real student, respondents and
  complainants replaced with fictitious identities everywhere they appeared (accounts, cases, history, approvals, updates, audit logs,
  notifications, messages); one shared test password; reset/invitation tokens, Google identities/connections, evidence rows, profile
  picture paths, login sessions and drafts removed; one respondent-role test account added and forwarded on case 93 (same data as
  `CaseRecord::releaseToRespondents`). An automated scan of every text column (non-test emails, phone numbers, known names, tokens,
  secret patterns, public IPs) found 0 findings; a raw search of the export file showed only `@sicms.local` addresses.
- **Tested as a groupmate:** fresh clone of `kassy` + `composer install` + `.env` from the template + the guide's MySQL user SQL +
  import → `migrate:status` both Ran, `migrate` "Nothing to migrate"; all six roles log in, key pages 200, all CSS 200; a password
  reset is written to the clone's `storage/logs/laravel.log`; first upload creates its storage folder; `git status` in the clone lists
  no `.env`, logs, uploads or vendor files. Test clone, database and user removed afterwards.

**B. Recommended hardening (small, low risk)**
| # | Item |
|---|---|
| H1 | Set `'serve' => false` on the `local` disk: Laravel registers `GET/PUT /storage/{path}` over `storage/app/private` (backups). Requests are signature-checked (unsigned GET/PUT → 403, verified) and DARIS never issues signed storage URLs, so the route is unused surface. |
| H2 | Pin CDN versions (`chart.js` has no version, `sweetalert2@11` is major-only) and add SRI or self-host. Bootstrap, Icons, SweetAlert, Chart.js and Cropper all depend on jsdelivr availability. |
| H3 | Replace the default `tests/Feature/ExampleTest.php` (fails: `/` redirects to login) with DARIS smoke tests (login per role, role denials, key pages, asset 200s) built from `sweep.sh`/`smoke.sh`/`assetcheck.sh`. |
| H4 | DARIS-styled 404/419/500 pages. Only `errors/403` and `case-not-found` exist, so with `APP_DEBUG=false` visitors see Laravel's generic pages. |
| H5 | Remove the unused `Schema` import from `LegacyCaseController` (cosmetic). |

**C. Optional enhancements (after go-live)**
| # | Item |
|---|---|
| O1 | `forward_case_to_respondent` account search: backend only, with no UI in legacy or Laravel. Either add a UI or retire it (Link Existing Account covers the need). |
| O2 | Legacy bug kept: `CaseApproval::description()` never lists attachments. |
| O3 | Queue outbound mail (`QUEUE_CONNECTION=sync` makes requests wait on SMTP); needs a queue worker. |
| O4 | Content-Security-Policy header (pages use many inline scripts, so a nonce-based policy needs view changes). |
| O5 | Longer-term refactors (inline CSS/JS → bundled assets, Eloquent models / Form Requests): not needed for stability. |

## Exact next steps
1. Owner reviews the stabilization checklist above; then E1 (commit), E2, E7, E8.
2. Manual browser test with a real Google account: sign-in, Calendar connect, hearing Meet event create/update/delete.
3. Real email delivery check and a deployment rehearsal on a copy of the production database (Final phase §5–6, E3, E5, E6).
4. Hardening items H1–H5 as approved.
5. Only after 2–3 pass: declare the migration production-ready.

Regression scripts (scratchpad `...\cba50b17-...\scratchpad`): `sweep.sh` (six-role legacy-vs-Laravel page sweep → `sweep.out`),
`smoke.sh` (post-cleanup workflow smoke test).
