# DARIS → Laravel migration progress

Legacy source: `C:\xampp\htdocs\DARIS` (native PHP). Target: `C:\xampp\htdocs\daris-laravel` (Laravel 12).
Nothing has been committed to git yet; all work is uncommitted on branch `kassy`.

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

**Pending (not migrated):** none of the legacy pages; remaining runtime schema guards as
migrations; cleanup and full role-by-role pass.

**Deployment note:** run only `php artisan migrate --path=database/migrations/2026_10_02_000001_add_released_at_to_complaint_respondents.php`
on the DARIS database. A plain `php artisan migrate` would also run Laravel's default `users`/`cache`/`jobs` migrations, which DARIS does not use.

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
- Auth: forgot/reset password, Google sign-in, Google Calendar connect not tested.
- API endpoints `case_status`, `student_lookup`, `security_event`, chatbot.
- Google Calendar/Meet event creation from hearings (`createMeet`, sync on schedule/update, delete on cancel).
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
  add evidence); mysqli → `DB`; runtime `migration_review_status` guard via `Schema::hasColumn`; uploads rewritten for `UploadedFile`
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

## Remaining legacy files to migrate
- All legacy controllers and views are migrated (`reports/_verify.php` intentionally skipped: CLI-only dev shortcut).
- Runtime schema guards from legacy (`ALTER TABLE`/`CREATE TABLE` in models/controllers, e.g. `complaints.migration_review_status`,
  `case_approvals.stale_reason_code`, `counter_statements.draft_version`, `reformation_records.attendance/next_session_date`,
  draft tables, `user_google_connections.sub`, accounts auth columns) → guarded Laravel migrations (`Schema::hasColumn`).
- Cleanup: unused `resources/views/layouts/app.blade.php`; `php artisan route:list` fails until all
  referenced controllers exist (`LegacyCaseController`, `HearingController`).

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

## Exact next steps
1. Restart the test services (see Test setup) — they stop after 2 h.
2. Add the remaining legacy runtime schema guards as guarded migrations (`case_approvals.stale_reason_code`, `counter_statements.draft_version`,
   `reformation_records.attendance/next_session_date`, draft tables, `user_google_connections.sub`, accounts auth columns; LegacyCaseController
   still adds `complaints.migration_review_status` at runtime) and run them with `--path` only.
3. Clean up obsolete files (`resources/views/layouts/app.blade.php`, default Laravel `users/cache/jobs` migrations if unused), full role-by-role pass,
   update `MIGRATION_CHECKLIST.md`.
4. Manual browser test with a real Google account: sign-in, Calendar connect, hearing Meet link creation.
