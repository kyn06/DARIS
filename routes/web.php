<?php

/*
|--------------------------------------------------------------------------
| DARIS web routes
|--------------------------------------------------------------------------
| URL paths and route names match the original system, so links stored in
| notifications and emails, bookmarks, and every form/AJAX endpoint keep
| working. Each page answers GET for the screen and POST for its form actions
| (the posted `action` field selects the operation, as before).
|
| Roles: student (complainant and case-linked participant), sdru-staff, coordinator
| (Discipline Coordinator), reformation-coordinator, head-of-sdru.
*/

use App\Http\Controllers\AccountController;
use App\Http\Controllers\ApiController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\ActivationController;
use App\Http\Controllers\Auth\GoogleCalendarConnectController;
use App\Http\Controllers\Auth\GoogleSignInController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\TermsAcknowledgmentController;
use App\Http\Controllers\CaseController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\ComplaintLinkController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HearingController;
use App\Http\Controllers\LegacyCaseController;
use App\Http\Controllers\LegacyUrlController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReformationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RespondentController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\StaffComplaintController;
use App\Http\Controllers\SubmissionVersionController;
use Illuminate\Support\Facades\Route;

// Permanent redirect of an old page address to its new path, keeping the query string.
$redirectKeepingQuery = fn (string $path) => fn () => redirect()->to(url($path) . (request()->getQueryString() ? '?' . request()->getQueryString() : ''), 301);

// ---- Public: sign-in, password reset, activation, legal pages -----------------

Route::get('/login', [LoginController::class, 'show'])->name('auth.login');
Route::post('/login', [LoginController::class, 'login'])->name('auth.login.submit');
Route::post('/register', [LoginController::class, 'register'])->name('auth.register');
Route::get('/auth/verify-email', [LoginController::class, 'verificationPage'])->name('auth.email_verify');
Route::post('/auth/verify-email', [LoginController::class, 'verifyEmailCode'])->name('auth.email_verify.submit');
Route::get('/auth/verify-email/{legacyToken}', fn () => redirect()->route('auth.login')->with('error', 'Email verification now uses a six-digit code. Sign in to request a new code.'));
Route::post('/auth/resend-verification', [LoginController::class, 'resendVerification'])->name('auth.resend_verification');
Route::get('/login.php', [LoginController::class, 'show']);
Route::post('/login.php', [LoginController::class, 'login']);
Route::get('/auth/login.php', fn () => redirect()->route('auth.login'));
Route::get('/auth/google', GoogleSignInController::class)->name('auth.google_signin');
Route::get('/auth/google/verify', [GoogleSignInController::class, 'verificationPage'])->name('auth.google_verify');
Route::post('/auth/google/verify', [GoogleSignInController::class, 'verifyCode'])->name('auth.google_verify.submit');
Route::get('/auth/forgot-password', [PasswordResetController::class, 'showForgot'])->name('auth.forgot_password');
Route::post('/auth/forgot-password', [PasswordResetController::class, 'sendLink']);
Route::get('/auth/reset-password', [PasswordResetController::class, 'showReset'])->name('auth.reset_password');
Route::post('/auth/reset-password', [PasswordResetController::class, 'reset']);
Route::get('/google-signin.php', GoogleSignInController::class);
Route::get('/forgot_password.php', [PasswordResetController::class, 'showForgot']);
Route::post('/forgot_password.php', [PasswordResetController::class, 'sendLink']);
Route::get('/reset_password.php', [PasswordResetController::class, 'showReset']);
Route::post('/reset_password.php', [PasswordResetController::class, 'reset']);
Route::get('/web/views/auth/activate.php', [ActivationController::class, 'show'])->name('respondent.activate');
Route::post('/web/views/auth/activate.php', [ActivationController::class, 'activate']);
Route::get('/web/views/auth/create_acc.php', [LoginController::class, 'createAccount'])->name('auth.create_acc');
Route::view('/terms', 'auth.terms')->name('auth.terms');
Route::view('/privacy', 'auth.privacy')->name('auth.privacy');
Route::get('/web/views/auth/terms.php', $redirectKeepingQuery('/terms'));
Route::get('/web/views/auth/privacy.php', $redirectKeepingQuery('/privacy'));
Route::match(['get', 'post'], '/logout.php', [LoginController::class, 'logout'])->name('auth.logout');

// Public help chatbot (also answered on POST /login.php with a JSON body).
Route::post('/web/chatbot/api/chat.php', [ApiController::class, 'chatbot'])->name('chatbot.chat');

// Session liveness probe used on back/forward-cache restores.
Route::get('/web/api/session_status.php', [ApiController::class, 'sessionStatus'])->name('api.session_status');

// ---- Authenticated -----------------------------------------------------------

// One-time Terms of Service / Privacy Notice acknowledgment, submitted from the modal on the
// login page after sign-in (outside the 'terms' gate below).
Route::post('/terms/acknowledge', [TermsAcknowledgmentController::class, 'accept'])
    ->middleware(['auth', 'active'])->name('terms.acknowledge');

Route::middleware(['auth', 'active', 'terms'])->group(function () use ($redirectKeepingQuery) {
    Route::get('/', [DashboardController::class, 'index']);
    Route::get('/index.php', [DashboardController::class, 'index']);
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/google-connect-calendar.php', GoogleCalendarConnectController::class)->name('auth.google_connect_calendar');

    // JSON endpoints used by the shared layout and pages.
    Route::post('/web/api/notifications.php', [ApiController::class, 'notifications'])->name('api.notifications');
    Route::post('/web/api/security_event.php', [ApiController::class, 'securityEvent'])->name('api.security_event');
    Route::get('/web/api/case_status.php', [ApiController::class, 'caseStatus'])->name('api.case_status');
    Route::get('/web/api/student_lookup.php', [ApiController::class, 'studentLookup'])->name('api.student_lookup');

    // Notifications & settings (every role).
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/index.php', [NotificationController::class, 'index']);
    Route::post('/notifications', [NotificationController::class, 'update']);
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::get('/settings/index.php', [SettingsController::class, 'index']);
    Route::post('/settings', [SettingsController::class, 'update']);
    Route::get('/settings/profile_pic.php', [SettingsController::class, 'profilePicture'])->name('settings.profile_pic');

    // Chat & messaging (every role).
    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/t/{token}', [MessageController::class, 'index'])->name('messages.thread');
    Route::get('/messages/c/{token}', [MessageController::class, 'index'])->name('messages.conversation');
    Route::get('/messages/index.php', [MessageController::class, 'index']);
    Route::post('/messages/send.php', [MessageController::class, 'send'])->name('messages.send');
    Route::get('/messages/attachments/{attachment}', [MessageController::class, 'attachment'])->whereNumber('attachment')->name('messages.attachment');
    Route::post('/messages/start.php', [MessageController::class, 'start'])->name('messages.start');
    Route::post('/messages/delete.php', [MessageController::class, 'delete'])->name('messages.delete');

    // Evidence / attachment downloads (access checked per file).
    Route::get('/complaints/attachment.php', [AttachmentController::class, 'show'])->name('complaints.attachment');

    // Complainant portal.
    Route::middleware('role:student')->group(function () use ($redirectKeepingQuery) {
        Route::get('/complaints/create', [ComplaintController::class, 'create'])->name('complaints.create');
        Route::post('/complaints/create', [ComplaintController::class, 'store']);
        Route::get('/complaints/create.php', $redirectKeepingQuery('/complaints/create'));
        Route::post('/complaints/create.php', [ComplaintController::class, 'store']);
        Route::match(['get', 'post'], '/complaints/draft.php', [ComplaintController::class, 'draft'])->name('complaints.draft');
        Route::get('/complaints/mine', [ComplaintController::class, 'myCases'])->name('complaints.my_cases');
        Route::get('/complaints/my_cases.php', [ComplaintController::class, 'myCases']);
        Route::get('/complaints/case-details', [ComplaintController::class, 'caseDetails'])->name('complaints.case_details');
        Route::get('/complaints/case_details.php', [ComplaintController::class, 'caseDetails']);
        Route::post('/complaints/case_details.php', [ComplaintController::class, 'caseDetailsAction'])->name('complaints.case_details_action');
        Route::get('/complaints/revise', [ComplaintController::class, 'revise'])->name('complaints.revise');
        Route::get('/complaints/revise.php', [ComplaintController::class, 'revise']);
        Route::post('/complaints/revise.php', [ComplaintController::class, 'submitRevision'])->name('complaints.revise_submit');
        // Link a complaint encoded at the SDRU office (claim code or confirmed link request).
        Route::get('/complaints/link.php', [ComplaintLinkController::class, 'show'])->name('complaints.link');
        Route::post('/complaints/link.php', [ComplaintLinkController::class, 'action']);
    });

    // Case-linked respondent functions are part of the Student account area.
    Route::middleware('role:student')->group(function () {
        Route::get('/student/cases-involving-me', [RespondentController::class, 'cases'])->name('student.involving_me');
        Route::get('/student/case-involving-me', [RespondentController::class, 'show'])->name('student.involved_case_show');
        Route::post('/student/case-involving-me', [RespondentController::class, 'action'])->name('student.involved_case_action');
        Route::get('/respondent', fn () => redirect()->route('student.involving_me', [], 301))->name('respondent.cases');
        Route::get('/respondent/cases.php', fn () => redirect()->route('student.involving_me', [], 301));
        Route::get('/respondent/case', fn () => redirect()->to(route('student.involved_case_show') . '?' . request()->getQueryString(), 301))->name('respondent.case_show');
        Route::get('/respondent/case_show.php', fn () => redirect()->to(route('student.involved_case_show') . '?' . request()->getQueryString(), 301));
        Route::post('/respondent/case_show.php', fn () => redirect()->to(route('student.involved_case_show') . '?' . request()->getQueryString(), 307))->name('respondent.case_action');
    });

    // Case management (SDRU staff, coordinators, Head of SDRU).
    Route::middleware('role:staff')->group(function () {
        Route::get('/cases', [CaseController::class, 'index'])->name('cases.index');
        Route::get('/cases/index.php', [CaseController::class, 'index']);
        Route::get('/cases/show', [CaseController::class, 'show'])->name('cases.show');
        Route::post('/cases/show', [CaseController::class, 'action']);
        Route::get('/cases/show/{caseId}', [CaseController::class, 'show'])->whereNumber('caseId')->name('cases.thread');
        Route::get('/cases/show.php', [CaseController::class, 'show']);
        Route::post('/cases/show.php', [CaseController::class, 'action']);
        Route::get('/cases/reformation_record.php', [CaseController::class, 'reformationRecord'])->name('cases.reformation_record');
        Route::get('/cases/versions.php', [SubmissionVersionController::class, 'index'])->name('cases.versions');
        Route::get('/cases/reformation_report.php', [AttachmentController::class, 'reformationReport'])->name('cases.reformation_report');
        Route::match(['get', 'post'], '/cases/reformation_pdf.php', [ReformationController::class, 'pdf'])->name('cases.reformation_pdf');
        Route::get('/archived-cases', [CaseController::class, 'archivedIndex'])->name('archived_cases.index');

        // Create/edit forms (and their autosaves) post to the index, which dispatches on legacy_action.
        Route::match(['get', 'post'], '/legacy-cases', [LegacyCaseController::class, 'index'])->name('legacy_cases.index');
        Route::match(['get', 'post'], '/legacy-cases/index.php', [LegacyCaseController::class, 'index']);
        Route::get('/legacy-cases/create.php', [LegacyCaseController::class, 'create'])->name('legacy_cases.create');
        Route::get('/legacy-cases/create', [LegacyCaseController::class, 'create']);
        Route::get('/legacy-cases/edit.php', [LegacyCaseController::class, 'edit'])->name('legacy_cases.edit');
        Route::get('/legacy-cases/edit', [LegacyCaseController::class, 'edit']);
        Route::match(['get', 'post'], '/legacy-cases/show.php', [LegacyCaseController::class, 'show'])->name('legacy_cases.show');
        Route::get('/legacy-cases/show', [LegacyCaseController::class, 'show']);

        // Staff-assisted complaints: new complaints received outside DARIS, encoded by SDRU staff.
        Route::middleware('role:intake')->group(function () {
            Route::get('/cases/encode.php', [StaffComplaintController::class, 'create'])->name('cases.encode');
            Route::post('/cases/encode.php', [StaffComplaintController::class, 'store']);
            Route::get('/cases/encode_receipt.php', [StaffComplaintController::class, 'receipt'])->name('cases.encode_receipt');
            Route::get('/cases/encode_receipt_pdf.php', [StaffComplaintController::class, 'receiptPdf'])->name('cases.encode_receipt_pdf');
            Route::post('/cases/encode_draft.php', [StaffComplaintController::class, 'draft'])->name('cases.encode_draft');
        });
        // Old "Encoded Complaint Returned" notifications/emails linked to the removed staff revision page; redirect them to the case.
        Route::get('/cases/encode_revise.php', [StaffComplaintController::class, 'legacyRevisionLink'])->name('cases.encode_revise_legacy');
        // Complainant account linking on staff-assisted complaints; a coordinator only on cases assigned to them (checked in the controller).
        Route::post('/cases/intake.php', [StaffComplaintController::class, 'intakeAction'])->middleware('role:intake-manage,coordinator')->name('cases.intake');
    });

    // Reports: ReportController enforces the staff roles itself (legacy plain-text denial for other roles).
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/index.php', [ReportController::class, 'index']);
    Route::get('/reports/coordinator.php', [ReportController::class, 'coordinator'])->name('reports.coordinator');

    // Hearings (not the reformation coordinator). HearingController enforces the staff roles itself so denied
    // requests get the legacy responses (plain text, or JSON for create_meet).
    // Each page posts to itself, as in legacy (index: cancel/complete; create: store; edit: update).
    Route::match(['get', 'post'], '/hearings', [HearingController::class, 'index'])->name('hearings.index');
    Route::match(['get', 'post'], '/hearings/index.php', [HearingController::class, 'index']);
    Route::match(['get', 'post'], '/hearings/create', [HearingController::class, 'create'])->name('hearings.create');
    Route::get('/hearings/create.php', $redirectKeepingQuery('/hearings/create'));
    Route::post('/hearings/create.php', [HearingController::class, 'create']);
    Route::match(['get', 'post'], '/hearings/create_meet.php', [HearingController::class, 'createMeet'])->name('hearings.create_meet');
    Route::match(['get', 'post'], '/hearings/edit.php', [HearingController::class, 'edit'])->name('hearings.edit');

    // System Administrator user management.
    Route::middleware('role:sysad')->group(function () {
        Route::get('/accounts', [AccountController::class, 'index'])->name('accounts.index');
        Route::get('/accounts/index.php', [AccountController::class, 'index']);
        Route::get('/logs', [AuditLogController::class, 'index'])->name('logs.index');
        Route::post('/accounts', [AccountController::class, 'action']);
        Route::get('/security', [SecurityController::class, 'index'])->name('security.index');
        Route::post('/security', [SecurityController::class, 'update'])->name('security.update');
    });

    // Audit logs are available to the Head of SDRU.
    Route::middleware('role:head')->group(function () {
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit_logs.index');
        Route::get('/audit-logs/index.php', [AuditLogController::class, 'index']);
    });

    // Backup files and recovery are restricted to the System Administrator.
    Route::middleware('role:sysad')->group(function () {
        Route::get('/backup-recovery', [SettingsController::class, 'backupRecovery'])->name('settings.backup_recovery');
        Route::post('/backup-recovery', [SettingsController::class, 'update'])->name('settings.backup_recovery.submit');
        Route::get('/settings/backup_download.php', [SettingsController::class, 'downloadBackup'])->name('settings.backup_download');
    });
});

// Old links that still carry the internal "web/views/..." folder path.
Route::get('/web/views/{path}', LegacyUrlController::class)->where('path', '.*');
