# DARIS system flow guide

This guide follows a browser request through the Laravel app. It describes the main flows visible in the code; individual actions can have extra checks and side effects.

## The common pattern

**Browser link or form → route in `routes/web.php` → middleware checks → controller → model/service and database or file storage → Blade page, JSON, download, or redirect.**

- A **GET** usually asks for a page or a file.
- A **POST** usually submits a form or performs an action. Forms include a CSRF token.
- A **route** maps a URL and HTTP method to a controller method. Legacy `.php` URLs often remain so old links continue to work.
- **Middleware** applies shared checks, such as signed-in status, account status, accepted terms, and role.
- A **controller** coordinates the request: reads submitted fields, checks rules, calls application logic, and chooses the response.
- **Models** read or change stored records. **Services** hold reusable workflows such as complaint intake and file uploads.
- **Blade views** in `resources/views/` produce the HTML. JavaScript may send background requests for autosave, search, or updates.

## 1. Sign in

**GET `/login` → `LoginController::show()` → `resources/views/auth/login.blade.php` → submit email, password, and CSRF token with POST `/login` → `LoginController::login()` → find account and verify password → reject inactive/invalid/locked attempt, or start the authenticated session → redirect to dashboard (or invitation activation).**

`User::startSession()` establishes Laravel authentication, rotates the session ID, registers the device/session, and writes an audit record. Google sign-in has a separate route and controller.

## 2. Dashboard and access to pages

**GET `/dashboard` (or `/`) → `DashboardController::index()` → authentication, active-account, and terms middleware → dashboard data → `resources/views/dashboard/index.blade.php`.**

Most signed-in routes are inside the shared `auth`, `active`, and `terms` middleware group. Role-specific route groups add checks such as student, staff, intake, or head. Controllers can apply further checks, such as whether a coordinator is assigned to a particular case. Passing a route-level role check does not automatically grant access to every record.

User management and system backup / recovery are restricted to the `sysad` (System Administrator, SysAd) role. SysAd and the Head of SDRU can access audit logs. Backup and recovery live on a dedicated SysAd page; restoring a backup requires SysAd access and explicit confirmation.

### SysAd dashboard overview

The SysAd dashboard shows total and active / inactive account counts, recent administrative activity, the latest local backup, and application / database / storage health. Pending system issues remain planned for a later update.

## 3. Student submits a complaint

**GET `/complaints/create` → student-role check → `ComplaintController::create()` loads profile values and any saved draft → `resources/views/complaints/create.blade.php` → POST `/complaints/create` with complaint fields and evidence → `ComplaintController::store()` checks form token, validates fields/files, and uses `ComplaintIntake` and `FileUploadService` → complaint and related records saved → notifications and audit entry → redirect back with case number.**

The form can autosave or discard a draft through POST `/complaints/draft.php`. A failed submission returns errors and entered text so the student can correct it. Evidence downloads go through `AttachmentController`, which checks access to each file.

## 4. Student tracks a case or responds as a respondent

**GET `/complaints/mine` → `ComplaintController::myCases()` → list of the student's cases → `complaints/my_cases.blade.php`.**

**GET `/complaints/case-details?id=…` → `ComplaintController::caseDetails()` → ownership/access checks and case data → `complaints/case_details.blade.php`.**

For a student linked to a case as a respondent:

**GET `/student/cases-involving-me` → `RespondentController::cases()` → cases linked to that student → `respondent/cases.blade.php`; choose a case → GET `/student/case-involving-me` → `RespondentController::show()` → case-specific portal; submit an action → POST same URL → `RespondentController::action()` → validate and save the response/update.**

## 5. Staff reviews and manages a case

**GET `/cases` → staff-role check → `CaseController::index()` → case list or JSON search results → `cases/index.blade.php`; open a case → GET `/cases/show/{caseId}` → `CaseController::show()` → case access/assignment checks and related data → `cases/show.blade.php`.**

Actions on a case page post to `/cases/show` (or its legacy `.php` URL). `CaseController::action()` dispatches based on the submitted action and applies the relevant workflow rules. Depending on the action, the system may update case status, record a decision, assign or forward the case, create a notification, or write an audit entry. The exact action branches are in `CaseController` and its workflow helpers.

Staff may also encode a complaint received outside the student portal:

**GET `/cases/encode.php` → `StaffComplaintController::create()` → encode form → POST same URL → `StaffComplaintController::store()` → validate/save case and evidence → receipt page.**

## 6. Legacy or migrated cases

**GET `/legacy-cases` and related create/edit/show URLs → `LegacyCaseController` → legacy case views and data.**

These routes preserve workflows and URLs for records brought from the previous system. The controller also accepts some POST requests at the index URL and dispatches by the submitted `legacy_action`; see its comments and methods for the specific operation.

## 7. Hearings and reformation

**GET `/hearings` → `HearingController::index()` → hearing list; POST the same route to cancel or complete a hearing. GET/POST `/hearings/create` handles the create form and save; `/hearings/edit.php` handles edits.**

Case reformation history and reports are served from case/reformation controllers and attachments. Some reformation approval rules are centralized in `CaseApprovalWorkflow` and `CaseApprovalValidator`. Access still depends on role and, where applicable, case assignment.

## 8. Messages, notifications, settings, and administration

- **Messages:** GET `/messages` → `MessageController::index()` → inbox/thread view; POST `/messages/send.php`, `/messages/start.php`, or `/messages/delete.php` → validate and perform the selected messaging action.
- **Notifications:** GET `/notifications` → list; POST `/notifications` → update/read action. Shared layout endpoints under `/web/api/` return notification or status data, often as JSON.
- **Settings:** GET `/settings` → `SettingsController::index()`; POST `/settings` → validate and save profile/preferences. Profile pictures are served through a controller route.
- **Accounts and audit logs:** head-of-SDRU role routes GET `/accounts` and `/audit-logs` to their controllers; POST `/accounts` performs the selected account action. Audit records are written by workflows and displayed by `AuditLogController`.
- **Reports:** GET `/reports` and coordinator report routes use `ReportController`; report access is checked by that controller.

## 9. Password reset, activation, and sign out

- **Forgot password:** GET/POST `/auth/forgot-password` → `PasswordResetController` shows the form and sends a reset link. The reset screen and submission use `/auth/reset-password`.
- **Invitation activation:** GET/POST `/web/views/auth/activate.php` → `ActivationController` displays and processes the invitation/activation token.
- **Sign out:** `/logout.php` → `LoginController::logout()` records logout, revokes the session record, clears authentication/session state, then redirects to login.

## Where to look in the repository

| Concern | Main location |
| --- | --- |
| URL-to-controller map and role route groups | `routes/web.php` |
| Middleware aliases and global web middleware | `bootstrap/app.php` |
| Page HTML and form fields | `resources/views/` |
| Request handling | `app/Http/Controllers/` |
| Data models | `app/Models/` |
| Reusable workflows | `app/Services/` |
| CSS and browser JavaScript | `resources/css/`, `resources/js/` (some older assets may be under `public/`) |

## A way to trace any button

1. Find its label or form/button in the Blade file under `resources/views/` (use `rg` to search).
2. Read the form `action`, `method`, and input `name` values, or the JavaScript click/fetch handler.
3. Find that URL and method in `routes/web.php`.
4. Follow the controller method named by the route. Note middleware and any record-level access check.
5. Follow model/service calls to see what is saved, sent, or deleted.
6. Read the return statement to see whether the browser receives a view, JSON, file, or redirect.

The route may have both a modern URL and an older `.php` URL that reach the same controller; follow the route actually used by the form or link.
