<?php

use App\Models\CaseRecord;
use App\Models\Notification;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Port of web/tasks/hearing_reminders.php: one reminder per recipient for each
 * scheduled hearing starting in 23–25 hours (run hourly). Differences from legacy:
 * reminders are de-duplicated per hearing (legacy keyed on the case link, so a
 * second hearing on the same case was never announced), each recipient gets a link
 * they can open (complainant → case details, respondent → respondent portal, staff
 * → case page; legacy sent everyone the staff page), and only respondents the case
 * was forwarded to are reminded.
 */
Artisan::command('daris:hearing-reminders', function () {
    $hearings = DB::select(
        "SELECT h.hearing_id, h.complaint_id, h.hearing_datetime, h.venue,
                c.case_number, c.submitted_by_account_id, c.assigned_coordinator_account_id
         FROM hearings h
         INNER JOIN complaints c ON c.complaint_id = h.complaint_id
         WHERE h.status = 'Scheduled'
           AND h.hearing_datetime > DATE_ADD(NOW(), INTERVAL 23 HOUR)
           AND h.hearing_datetime <= DATE_ADD(NOW(), INTERVAL 25 HOUR)"
    );

    $headIds = array_map(fn ($row) => (int) $row->account_id, DB::select(
        "SELECT account_id FROM accounts
         WHERE status = 'active'
           AND LOWER(REPLACE(REPLACE(role, '_', '-'), ' ', '-')) IN ('head-of-sdru', 'sdru-head')"
    ));

    $sent = 0;
    foreach ($hearings as $hearing) {
        $complaintId = (int) $hearing->complaint_id;
        $staffLink = 'cases/show.php?id=' . $complaintId;
        $links = [];
        foreach (array_merge([(int) $hearing->assigned_coordinator_account_id], $headIds) as $accountId) {
            if ($accountId > 0) $links[$accountId] = $staffLink;
        }
        foreach (CaseRecord::linkedRespondentAccounts($complaintId) as $respondent) {
            if (!empty($respondent['released_at'])) {
                $links[(int) $respondent['account_id']] = 'respondent/case_show.php?id=' . $complaintId;
            }
        }
        if ((int) $hearing->submitted_by_account_id > 0) {
            $links[(int) $hearing->submitted_by_account_id] = CaseRecord::caseDetailLink($complaintId);
        }

        $when = date('M d, Y h:i A', strtotime((string) $hearing->hearing_datetime));
        $message = 'Reminder: the hearing for case ' . $hearing->case_number . ' is scheduled for ' . $when . ' at ' . ($hearing->venue ?: 'the scheduled venue') . '.';

        foreach ($links as $accountId => $link) {
            $alreadySent = DB::table('notifications')
                ->where('account_id', $accountId)->where('type', 'hearing_reminder')->where('message', $message)
                ->exists();
            if ($alreadySent) continue;
            if (Notification::createForUser($accountId, 'hearing_reminder', 'Hearing Reminder', $message, $link)) {
                $sent++;
            }
        }
    }

    $this->line('Hearing reminders sent: ' . $sent);
})->purpose('Send reminders for hearings starting in about 24 hours');

Schedule::command('daris:hearing-reminders')->hourly();

/*
 * Archives completed reformation cases seven calendar days (application timezone) after the SDRU Head
 * approved them, unless something is still open on the case (see CaseRecord::autoArchiveCompletedReformations).
 * Only the status changes; nothing is deleted. Runs hourly and is idempotent, so a missed run catches up.
 */
Artisan::command('daris:archive-completed-reformations', function () {
    $archived = CaseRecord::autoArchiveCompletedReformations();
    $this->line('Reformation cases archived: ' . count($archived) . ($archived ? ' (' . implode(', ', $archived) . ')' : ''));
})->purpose('Archive reformation cases seven days after the SDRU Head approved them');

Schedule::command('daris:archive-completed-reformations')->hourly()->timezone(config('app.timezone'));
