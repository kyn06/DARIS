<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Permanent redirects for links that still use the original internal view
 * paths ("web/views/cases/show.php?id=5"), e.g. in older emails, notifications
 * or bookmarks. The query string is preserved.
 */
class LegacyUrlController extends Controller
{
    private const MAP = [
        'dashboard/index.php' => 'dashboard',
        'accounts/index.php' => 'accounts.index',
        'archived_cases/index.php' => 'archived_cases.index',
        'audit_logs/index.php' => 'audit_logs.index',
        'auth/login.php' => 'auth.login',
        'auth/forgot_password.php' => 'auth.forgot_password',
        'auth/reset_password.php' => 'auth.reset_password',
        'auth/google_signin.php' => 'auth.google_signin',
        'auth/google_connect_calendar.php' => 'auth.google_connect_calendar',
        'auth/logout.php' => 'auth.logout',
        'cases/index.php' => 'cases.index',
        'cases/show.php' => 'cases.show',
        'cases/reformation_record.php' => 'cases.reformation_record',
        'cases/reformation_report.php' => 'cases.reformation_report',
        'cases/reformation_pdf.php' => 'cases.reformation_pdf',
        'complaints/create.php' => 'complaints.create',
        'complaints/draft.php' => 'complaints.draft',
        'complaints/my_cases.php' => 'complaints.my_cases',
        'complaints/revise.php' => 'complaints.revise',
        'complaints/case_details.php' => 'complaints.case_details',
        'complaints/attachment.php' => 'complaints.attachment',
        'hearings/index.php' => 'hearings.index',
        'hearings/create.php' => 'hearings.create',
        'hearings/edit.php' => 'hearings.edit',
        'legacy_cases/index.php' => 'legacy_cases.index',
        'legacy_cases/create.php' => 'legacy_cases.create',
        'legacy_cases/edit.php' => 'legacy_cases.edit',
        'legacy_cases/show.php' => 'legacy_cases.show',
        'messages/index.php' => 'messages.index',
        'notifications/index.php' => 'notifications.index',
        'reports/index.php' => 'reports.index',
        'reports/coordinator.php' => 'reports.coordinator',
        'respondent/cases.php' => 'respondent.cases',
        'respondent/case_show.php' => 'respondent.case_show',
        'settings/index.php' => 'settings.index',
        'settings/profile_pic.php' => 'settings.profile_pic',
        'settings/backup_download.php' => 'settings.backup_download',
    ];

    public function __invoke(Request $request, string $path): RedirectResponse
    {
        $path = trim(str_replace('\\', '/', $path), '/');
        abort_unless(isset(self::MAP[$path]), 404);

        $query = $request->getQueryString();

        return redirect()->to(route(self::MAP[$path]) . ($query ? '?' . $query : ''), 301);
    }
}
