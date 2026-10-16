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

/*
 * Encrypts the existing personal information and confidential case text that
 * App\Support\FieldEncryption lists (run "php artisan migrate" first so the
 * columns are wide enough). Resumable and idempotent: already-encrypted values
 * are skipped, so an interrupted run can simply be started again.
 *
 *   php artisan daris:encrypt-fields --status      counts only, changes nothing
 *   php artisan daris:encrypt-fields               backup first, then encrypt
 *   php artisan daris:encrypt-fields --decrypt     restore plaintext (rollback)
 *
 * A password-protected backup is created first (BackupService) unless
 * --backup-taken confirms one was made another way. The backup password is
 * prompted for, or read from DARIS_BACKUP_PASSWORD for unattended runs.
 */
Artisan::command('daris:encrypt-fields {--status : Show plaintext/encrypted counts and exit} {--decrypt : Decrypt instead of encrypt}
        {--batch=200 : Rows per transaction} {--backup-taken : A verified database backup already exists} {--force : Do not ask for confirmation}', function () {
    $migrator = new App\Services\FieldEncryptionMigrator((int) $this->option('batch'));
    $report = function () use ($migrator) {
        $rows = [];
        foreach ($migrator->status() as $field => $counts) $rows[] = [$field, $counts['plaintext'], $counts['encrypted']];
        $this->table(['Field', 'Plaintext values', 'Encrypted values'], $rows);

        return array_sum(array_column($rows, 1));
    };

    $this->line('Database: ' . DB::connection()->getDatabaseName());
    if ($this->option('status')) {
        $report();
        return 0;
    }

    if ($narrow = $migrator->narrowColumns()) {
        $this->error('Run "php artisan migrate" first. These columns are too narrow for ciphertext: ' . implode(', ', $narrow));
        return 1;
    }

    $decrypt = (bool) $this->option('decrypt');
    if (!$this->option('backup-taken')) {
        // From the environment for unattended runs, otherwise asked for (never a command-line option).
        $password = (string) (getenv('DARIS_BACKUP_PASSWORD') ?: $this->secret('Password for the backup taken before this change (12+ characters)'));
        try {
            $backup = App\Services\BackupService::createEncryptedBackup($password, App\Services\BackupService::databaseConfig());
        } catch (Throwable $exception) {
            $this->error('Backup failed, nothing was changed: ' . $exception->getMessage());
            return 1;
        }
        $this->info('Backup saved: ' . $backup['filename'] . ' (' . $backup['local_size_label'] . ')');
    }
    if (!$this->option('force') && !$this->confirm(($decrypt ? 'Decrypt' : 'Encrypt') . ' the registered fields in ' . DB::connection()->getDatabaseName() . '?')) {
        return 1;
    }

    $migrator->run($decrypt, fn (string $table, int $changed) => $this->line(str_pad($table, 28) . $changed . ' row(s) ' . ($decrypt ? 'decrypted' : 'encrypted')));
    $remaining = $report();
    if (!$decrypt && $remaining > 0) {
        $this->error($remaining . ' plaintext value(s) remain. Re-run the command to finish.');
        return 1;
    }
    $this->info($decrypt ? 'Decryption complete.' : 'All registered fields are encrypted.');

    return 0;
})->purpose('Encrypt personal information and confidential case text at rest');

/*
 * Read-only review of College/Office/Department values recorded as free text
 * before the standard list (App\Helpers\Affiliations). Lists each value that is
 * not on the list with a suggested official name when the match is unambiguous.
 * Nothing is changed: forms keep such values as "previously recorded" until
 * someone picks a standard value for that record.
 */
Artisan::command('daris:affiliations-report', function () {
    $sources = [
        'accounts.department' => ['accounts', 'department', "role = 'employee'"],
        'complaints.complainant_department' => ['complaints', 'complainant_department', "complainant_type = 'Employee'"],
        'complaint_respondents.office_department' => ['complaint_respondents', 'office_department', null],
        'complaint_witnesses.office_department' => ['complaint_witnesses', 'office_department', null],
    ];
    $rows = [];
    foreach ($sources as $label => [$table, $column, $where]) {
        $query = DB::table($table)->selectRaw("$column AS value, COUNT(*) AS records")
            ->whereNotNull($column)->whereRaw("TRIM($column) <> ''")->groupBy($column);
        if ($where) $query->whereRaw($where);
        foreach ($query->get() as $row) {
            if (!App\Helpers\Affiliations::isLegacy($row->value)) continue;
            $rows[] = [$label, $row->value, $row->records, App\Helpers\Affiliations::suggest($row->value) ?? '(review manually)'];
        }
    }
    if (!$rows) {
        $this->info('Every recorded College/Office/Department value is on the standard list.');
        return 0;
    }
    $this->table(['Column', 'Recorded value', 'Records', 'Suggested standard value'], $rows);
    $this->line('Nothing was changed. Update a record by choosing the standard value on its form.');

    return 0;
})->purpose('List College/Office/Department values that are not on the standard list (read-only)');
