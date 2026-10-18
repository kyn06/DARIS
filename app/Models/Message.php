<?php

namespace App\Models;

use App\Models\Concerns\QueriesRows;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Person-level chat. One thread per account pair, stored in case_messages with
 * complaint_id = 0. conversation_participants keeps threads that have no
 * messages yet; hidden_conversations records per-user "delete conversation".
 */
class Message extends Model
{
    use QueriesRows;

    protected $table = 'case_messages';
    protected $primaryKey = 'message_id';
    protected $guarded = [];
    public $timestamps = false;

    private const STAFF_ROLES = ['admin', 'sdr staff', 'sdr-staff', 'sdru-staff', 'coordinator', 'reformation-coordinator', 'head-of-sdru', 'sdru-head', 'head of sdru'];
    private const HEAD_ROLES = ['head-of-sdru', 'sdru-head', 'head of sdru'];

    private static array $columnCache = [];

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_account_id', 'account_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_account_id', 'account_id');
    }

    // ---- Person-level conversation API ----------------------------------

    public static function createMessage($senderAccountId, $receiverAccountId, $message): ?array
    {
        $now = now()->format('Y-m-d H:i:s');
        $data = [
            'complaint_id' => 0,
            'sender_account_id' => (int) $senderAccountId,
            'receiver_account_id' => (int) $receiverAccountId,
            'message' => trim((string) $message),
            'is_read' => 0,
            'created_at' => $now,
        ];
        if (self::hasColumn('updated_at')) {
            $data['updated_at'] = $now;
        }

        $createdMessage = static::createRow($data);
        if ($createdMessage) {
            self::ensureParticipants((int) $senderAccountId, (int) $receiverAccountId);
            self::markPairVisible((int) $senderAccountId, (int) $receiverAccountId);
        }

        return $createdMessage ? self::findWithNames((int) $createdMessage['message_id']) : null;
    }

    public static function forPair($firstAccountId, $secondAccountId): array
    {
        $first = (int) $firstAccountId;
        $second = (int) $secondAccountId;

        $messages = self::rows('SELECT m.*, sender.first_name AS sender_first_name, sender.last_name AS sender_last_name,
                           receiver.first_name AS receiver_first_name, receiver.last_name AS receiver_last_name
                    FROM case_messages m
                    INNER JOIN accounts sender ON m.sender_account_id = sender.account_id
                    INNER JOIN accounts receiver ON m.receiver_account_id = receiver.account_id
                    WHERE m.complaint_id = 0
                      AND ((m.sender_account_id = ? AND m.receiver_account_id = ?)
                        OR (m.sender_account_id = ? AND m.receiver_account_id = ?))
                      AND NOT EXISTS (
                          SELECT 1 FROM hidden_conversations hc
                          WHERE hc.complaint_id = m.complaint_id
                            AND hc.account_id = ?
                            AND hc.counterpart_account_id = ?
                            AND m.created_at < hc.hidden_at
                      )
                    ORDER BY m.created_at ASC, m.message_id ASC', [$first, $second, $second, $first, $first, $second]);

        if (!$messages || !Schema::hasTable('message_attachments')) {
            return $messages;
        }

        $attachments = DB::table('message_attachments')
            ->whereIn('message_id', array_column($messages, 'message_id'))
            ->orderBy('attachment_id')
            ->get()
            ->groupBy('message_id');

        foreach ($messages as &$message) {
            $message['attachments'] = ($attachments->get($message['message_id']) ?? collect())
                ->map(fn ($attachment) => [
                    'attachment_id' => (int) $attachment->attachment_id,
                    'original_filename' => (string) $attachment->original_filename,
                    'mime_type' => (string) ($attachment->mime_type ?? 'application/octet-stream'),
                    'file_size' => (int) $attachment->file_size,
                    'download_url' => route('messages.attachment', ['attachment' => $attachment->attachment_id]),
                ])->values()->all();
        }
        unset($message);

        return $messages;
    }

    public static function markPairMessagesRead($receiverAccountId, $senderAccountId): bool
    {
        try {
            DB::table('case_messages')->where('complaint_id', 0)->where('receiver_account_id', (int) $receiverAccountId)
                ->where('sender_account_id', (int) $senderAccountId)->where('is_read', 0)
                ->update(['is_read' => 1, 'read_at' => now()->format('Y-m-d H:i:s')]);
            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public static function markAllRead($accountId): bool
    {
        try {
            DB::table('case_messages')->where('receiver_account_id', (int) $accountId)->where('is_read', 0)
                ->update(['is_read' => 1, 'read_at' => now()->format('Y-m-d H:i:s')]);
            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public static function threadsForUser(array $user): array
    {
        try {
            $accountId = (int) $user['account_id'];
            $counterparts = self::distinctCounterpartsForAccount($accountId);

            if (empty($counterparts) && !self::isStaffRole($user['role'])) {
                $defaultStaff = self::isRespondentRole($user['role'])
                    ? self::defaultStaffForRespondent($accountId)
                    : self::defaultStaffForStudent($accountId);
                foreach ($defaultStaff as $staff) {
                    $counterparts[] = $staff;
                }
            }

            $threads = [];
            $seen = [];
            foreach ($counterparts as $counterpart) {
                $peerId = (int) $counterpart['account_id'];
                if ($peerId === $accountId || in_array($peerId, $seen, true)) {
                    continue;
                }

                if (self::isAssignmentRole($user['role'])) {
                    $counterpartRoleKey = strtolower((string) ($counterpart['role'] ?? ''));
                    if (in_array($counterpartRoleKey, ['student', 'employee', 'private-individual'], true)
                        && !self::staffCanReachStudent($user['role'], $peerId, $accountId)) {
                        continue;
                    }
                }

                if (self::isPairHidden($accountId, $peerId)) {
                    continue;
                }

                $seen[] = $peerId;
                $summary = self::pairSummary($accountId, $peerId);
                $threads[] = [
                    'counterpart_account_id' => $peerId,
                    'counterpart_first_name' => $counterpart['first_name'],
                    'counterpart_last_name' => $counterpart['last_name'],
                    'counterpart_role' => $counterpart['role'],
                    'latest_message' => $summary['latest_message'],
                    'latest_message_at' => $summary['latest_message_at'],
                    'unread_total' => $summary['unread_total'],
                ];
            }

            usort($threads, fn ($left, $right) => strcmp((string) ($right['latest_message_at'] ?? ''), (string) ($left['latest_message_at'] ?? '')));

            return self::withAvatars($threads);
        } catch (Throwable) {
            return [];
        }
    }

    public static function unreadCountForUser(array $user): int
    {
        return array_sum(array_column(self::threadsForUser($user), 'unread_total'));
    }

    public const ARCHIVED_READ_ONLY_MESSAGE = 'This case has been archived. You can still view previous messages, but new messages are no longer allowed.';

    private static array $avatarCache = [];

    /**
     * A staff <-> student/respondent thread is read-only once every case that connects the two is Archived
     * (for a coordinator: the cases assigned to them; for the Head and staff: all of the person's cases).
     * Staff-to-staff threads, and people with no case or any case still active, are unaffected. Computed on
     * every request, so unarchiving a case reopens its chat; earlier messages are always kept and shown.
     */
    public static function isArchivedConversation(array $user, $peerAccountId): bool
    {
        $peer = self::findAccount((int) $peerAccountId);
        if (!$peer) {
            return false;
        }
        $userIsStaff = self::isStaffRole($user['role'] ?? '');
        if ($userIsStaff === self::isStaffRole($peer['role'] ?? '')) {
            return false;
        }

        [$staff, $party] = $userIsStaff ? [$user, $peer] : [$peer, $user];
        $partyId = (int) $party['account_id'];
        $sql = "SELECT DISTINCT c.status FROM complaints c
                WHERE COALESCE(c.case_source, 'Online Submission') <> 'Legacy'
                  AND (c.submitted_by_account_id = ?
                       OR EXISTS (SELECT 1 FROM complaint_respondents r WHERE r.complaint_id = c.complaint_id AND r.account_id = ? AND r.invitation_verified_at IS NOT NULL))";
        $params = [$partyId, $partyId];
        // From the student's side, an active case with any staff member keeps
        // their conversation available. Do not let the current staff peer's
        // assignment hide another ongoing case for the same student.
        $studentViewing = !self::isStaffRole($user['role'] ?? '')
            && in_array(strtolower((string) ($user['role'] ?? '')), ['student', 'employee', 'private-individual'], true);
        if (!$studentViewing && self::isAssignmentRole($staff['role'] ?? '')) {
            $sql .= ' AND c.' . self::assignmentColumn($staff['role']) . ' = ?';
            $params[] = (int) $staff['account_id'];
        }
        $statuses = array_column(self::rows($sql, $params), 'status');

        return $statuses !== [] && array_diff($statuses, ['Archived']) === [];
    }

    /** The account's saved profile picture as an authenticated URL (never the storage path), or null for initials. */
    public static function avatarUrl($accountId): ?string
    {
        $accountId = (int) $accountId;
        if ($accountId <= 0) {
            return null;
        }
        if (!array_key_exists($accountId, self::$avatarCache)) {
            $picture = DB::table('accounts')->where('account_id', $accountId)->value('profile_pic');
            self::$avatarCache[$accountId] = $picture ? profile_pic_url(['account_id' => $accountId, 'profile_pic' => $picture]) : null;
        }

        return self::$avatarCache[$accountId];
    }

    /** Adds counterpart_avatar_url to thread / candidate rows. */
    private static function withAvatars(array $rows): array
    {
        return array_map(fn (array $row) => $row + ['counterpart_avatar_url' => self::avatarUrl($row['counterpart_account_id'] ?? 0)], $rows);
    }

    public static function newConversationCandidates(array $user): array
    {
        if (!self::isStaffRole($user['role'])) {
            return [];
        }

        try {
            $accountId = (int) $user['account_id'];
            $exclude = [];
            foreach (self::distinctCounterpartsForAccount($accountId) as $peer) {
                $peerId = (int) $peer['account_id'];
                if ($peerId !== $accountId && !self::isPairHidden($accountId, $peerId)) {
                    $exclude[] = $peerId;
                }
            }

            $candidates = [];
            foreach (self::activeStudentAccounts() as $student) {
                $studentId = (int) $student['account_id'];
                if ($studentId === $accountId || in_array($studentId, $exclude, true)) {
                    continue;
                }
                if (self::isAssignmentRole($user['role']) && !self::staffCanReachStudent($user['role'], $studentId, $accountId)) {
                    continue;
                }
                $candidates[] = [
                    'counterpart_account_id' => $studentId,
                    'counterpart_first_name' => $student['first_name'],
                    'counterpart_last_name' => $student['last_name'],
                    'counterpart_role' => $student['role'],
                    'cases' => self::casesForComplainant($studentId),
                ];
            }

            foreach (self::activeStaffAccounts() as $staff) {
                $staffId = (int) $staff['account_id'];
                if ($staffId === $accountId || in_array($staffId, $exclude, true)) {
                    continue;
                }
                $candidates[] = [
                    'counterpart_account_id' => $staffId,
                    'counterpart_first_name' => $staff['first_name'],
                    'counterpart_last_name' => $staff['last_name'],
                    'counterpart_role' => $staff['role'],
                    'cases' => [],
                ];
            }

            $respondentPool = self::isAssignmentRole($user['role'])
                ? self::respondentAccountsForStaff($accountId, $user['role'])
                : self::allActiveRespondentAccounts();

            // Respondents are regular student accounts, so anyone already added
            // above must not be appended a second time.
            $seenCandidateIds = array_map(static fn ($candidate) => (int) $candidate['counterpart_account_id'], $candidates);

            foreach ($respondentPool as $respondent) {
                $respondentId = (int) $respondent['account_id'];
                if ($respondentId === $accountId
                    || in_array($respondentId, $exclude, true)
                    || in_array($respondentId, $seenCandidateIds, true)) {
                    continue;
                }
                $seenCandidateIds[] = $respondentId;
                $candidates[] = [
                    'counterpart_account_id' => $respondentId,
                    'counterpart_first_name' => $respondent['first_name'],
                    'counterpart_last_name' => $respondent['last_name'],
                    'counterpart_role' => $respondent['role'],
                    'cases' => self::casesForRespondent($respondentId),
                ];
            }

            usort($candidates, fn ($left, $right) => strcmp(
                strtolower($left['counterpart_last_name'] . ' ' . $left['counterpart_first_name']),
                strtolower($right['counterpart_last_name'] . ' ' . $right['counterpart_first_name'])
            ));

            return self::withAvatars($candidates);
        } catch (Throwable) {
            return [];
        }
    }

    public static function startThread($firstAccountId, $secondAccountId): void
    {
        self::ensureParticipants((int) $firstAccountId, (int) $secondAccountId);
        self::markPairVisible((int) $firstAccountId, (int) $secondAccountId);
    }

    public static function hidePair($accountId, $peerAccountId): bool
    {
        try {
            DB::insert('INSERT IGNORE INTO hidden_conversations (complaint_id, account_id, counterpart_account_id) VALUES (0, ?, ?)',
                [(int) $accountId, (int) $peerAccountId]);
            DB::update('UPDATE hidden_conversations SET visible = 0, hidden_at = ? WHERE complaint_id = 0 AND account_id = ? AND counterpart_account_id = ?',
                [now()->format('Y-m-d H:i:s'), (int) $accountId, (int) $peerAccountId]);
            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public static function isValidMessagingPeer(array $currentUser, $peerAccountId): ?array
    {
        $peer = self::findAccount((int) $peerAccountId);
        if (!$peer || ($peer['status'] ?? '') !== 'active') {
            return null;
        }
        if (self::isStaffRole($currentUser['role'])) {
            return $peer;
        }

        return self::isStaffRole($peer['role']) ? $peer : null;
    }

    public static function accountThreadExists($accountId, $peerAccountId): bool
    {
        try {
            $accountId = (int) $accountId;
            $peerAccountId = (int) $peerAccountId;
            if (self::hasParticipantRow($accountId, $peerAccountId)) {
                return true;
            }

            return static::selectRow('SELECT message_id FROM case_messages WHERE complaint_id = 0 AND ((sender_account_id = ? AND receiver_account_id = ?) OR (sender_account_id = ? AND receiver_account_id = ?)) LIMIT 1',
                [$accountId, $peerAccountId, $peerAccountId, $accountId]) !== null;
        } catch (Throwable) {
            return false;
        }
    }

    public static function canStartThread(array $currentUser, $peerAccountId): bool
    {
        if (!self::isValidMessagingPeer($currentUser, $peerAccountId)) {
            return false;
        }

        $peer = self::findAccount((int) $peerAccountId);
        if ($peer && self::isAssignmentRole($currentUser['role'])
            && in_array(strtolower((string) ($peer['role'] ?? '')), ['student', 'employee', 'private-individual'], true)
            && !self::staffCanReachStudent($currentUser['role'], (int) $peerAccountId, (int) $currentUser['account_id'])) {
            return false;
        }

        $accountId = (int) $currentUser['account_id'];
        $peerAccountId = (int) $peerAccountId;
        if (!self::accountThreadExists($accountId, $peerAccountId)) {
            return true;
        }

        return self::isPairHidden($accountId, $peerAccountId);
    }

    public static function casesForComplainant($accountId): array
    {
        return self::rows('SELECT c.complaint_id, c.case_number, c.case_classification, c.status,
                           coordinator.first_name AS coord_first_name,
                           coordinator.last_name AS coord_last_name
                    FROM complaints c
                    LEFT JOIN accounts coordinator ON coordinator.account_id = c.assigned_coordinator_account_id
                    WHERE c.submitted_by_account_id = ?
                    ORDER BY c.complaint_id DESC', [(int) $accountId]);
    }

    public static function casesForRespondent($accountId): array
    {
        return self::rows("SELECT c.complaint_id, c.case_number, c.case_classification, c.status,
                           coordinator.first_name AS coord_first_name,
                           coordinator.last_name AS coord_last_name
                    FROM complaint_respondents r
                    INNER JOIN complaints c ON c.complaint_id = r.complaint_id
                    LEFT JOIN accounts coordinator ON coordinator.account_id = c.assigned_coordinator_account_id
                    WHERE r.account_id = ? AND r.invitation_verified_at IS NOT NULL
                      AND COALESCE(c.case_source, 'Online Submission') <> 'Legacy'
                    ORDER BY c.complaint_id DESC", [(int) $accountId]);
    }

    private static function studentAssignedToStaff($staffRole, $studentId, $staffId): bool
    {
        $column = self::assignmentColumn($staffRole);

        return self::rows("SELECT complaint_id
                    FROM complaints
                    WHERE submitted_by_account_id = ?
                      AND $column = ?
                      AND COALESCE(case_source, 'Online Submission') <> 'Legacy'
                    LIMIT 1", [(int) $studentId, (int) $staffId]) !== [];
    }

    private static function respondentAssignedToStaff($staffRole, $respondentId, $staffId): bool
    {
        $column = self::assignmentColumn($staffRole);

        return self::rows("SELECT r.complaint_id
                    FROM complaint_respondents r
                    INNER JOIN complaints c ON c.complaint_id = r.complaint_id
                    WHERE r.account_id = ? AND r.invitation_verified_at IS NOT NULL
                      AND c.$column = ?
                      AND COALESCE(c.case_source, 'Online Submission') <> 'Legacy'
                    LIMIT 1", [(int) $respondentId, (int) $staffId]) !== [];
    }

    private static function caseAssignedToStaff(array $case, $staffRole, $staffId): bool
    {
        $column = self::assignmentColumn($staffRole);
        return !empty($case[$column]) && (int) $case[$column] === (int) $staffId;
    }

    private static function isAssignmentRole($role): bool
    {
        $roleKey = strtolower(str_replace(['_', ' '], '-', (string) $role));
        return $roleKey === 'coordinator' || $roleKey === 'reformation-coordinator';
    }

    private static function assignmentColumn($role): string
    {
        $roleKey = strtolower(str_replace(['_', ' '], '-', (string) $role));
        return $roleKey === 'reformation-coordinator' ? 'assigned_reformation_coordinator_account_id' : 'assigned_coordinator_account_id';
    }

    public static function findWithNames($messageId): ?array
    {
        try {
            return static::selectRow('SELECT m.*, sender.first_name AS sender_first_name, sender.last_name AS sender_last_name,
                           receiver.first_name AS receiver_first_name, receiver.last_name AS receiver_last_name
                    FROM case_messages m
                    INNER JOIN accounts sender ON m.sender_account_id = sender.account_id
                    INNER JOIN accounts receiver ON m.receiver_account_id = receiver.account_id
                    WHERE m.message_id = ?
                    LIMIT 1', [(int) $messageId]);
        } catch (Throwable) {
            return null;
        }
    }

    public static function accountName($accountId): string
    {
        $account = self::findAccount($accountId);
        if (!$account) {
            return 'User';
        }

        return trim(($account['first_name'] ?? '') . ' ' . ($account['last_name'] ?? ''));
    }

    public static function counterpartAccount($accountId): ?array
    {
        return self::findAccount((int) $accountId);
    }

    public static function canAccessCaseMessages(array $case, array $user): bool
    {
        if ((int) $case['submitted_by_account_id'] === (int) $user['account_id']) {
            return true;
        }
        if (!self::isStaffRole($user['role'])) {
            return false;
        }
        if (self::isAssignmentRole($user['role'] ?? '')) {
            return self::caseAssignedToStaff($case, $user['role'] ?? '', $user['account_id'] ?? 0);
        }

        return true;
    }

    public static function defaultCounterpartForCase(array $case, array $currentUser): ?array
    {
        if (!self::isStaffRole($currentUser['role'])) {
            $studentId = (int) $case['submitted_by_account_id'];

            if (!empty($case['assigned_coordinator_account_id'])
                && (int) $case['assigned_coordinator_account_id'] !== (int) $currentUser['account_id']) {
                $coordinator = self::findAccount((int) $case['assigned_coordinator_account_id']);
                if ($coordinator && ($coordinator['status'] ?? '') === 'active') {
                    return $coordinator;
                }
            }

            foreach (self::staffWithHistoryOnCase((int) $case['complaint_id'], $studentId) as $staff) {
                return $staff;
            }
            foreach (self::getHeadAccounts() as $head) {
                if ((int) $head['account_id'] !== (int) $currentUser['account_id']) {
                    return $head;
                }
            }
            foreach (self::getStaffAccounts() as $staff) {
                if ((int) $staff['account_id'] !== (int) $currentUser['account_id']) {
                    return $staff;
                }
            }

            return null;
        }

        $student = self::findAccount((int) $case['submitted_by_account_id']);
        if (!$student || ($student['status'] ?? '') !== 'active') {
            return null;
        }
        if (self::isAssignmentRole($currentUser['role'] ?? '')
            && !self::caseAssignedToStaff($case, $currentUser['role'] ?? '', $currentUser['account_id'] ?? 0)) {
            return null;
        }

        return $student;
    }

    public static function isStaffRole($role): bool
    {
        $roleKey = strtolower(str_replace(['_', ' '], '-', (string) $role));
        foreach (self::STAFF_ROLES as $staffRole) {
            if ($roleKey === strtolower(str_replace(['_', ' '], '-', $staffRole))) {
                return true;
            }
        }

        return false;
    }

    public static function isCoordinatorRole($role): bool
    {
        return strtolower(str_replace(['_', ' '], '-', (string) $role)) === 'coordinator';
    }

    public static function isRespondentRole($role): bool
    {
        return false;
    }

    /**
     * Every case a student counterpart is connected to, split into the cases
     * they filed themselves and the cases they are named in as a respondent.
     * A case is listed once: a case they filed belongs under "Complaints".
     */
    public static function caseGroupsForPeer($accountId): array
    {
        $accountId = (int) $accountId;
        $complaints = self::casesForComplainant($accountId);
        $seen = [];
        foreach ($complaints as $row) {
            $seen[(int) ($row['complaint_id'] ?? 0)] = true;
        }

        $involvingMe = [];
        foreach (self::casesForRespondent($accountId) as $row) {
            $complaintId = (int) ($row['complaint_id'] ?? 0);
            if ($complaintId <= 0 || isset($seen[$complaintId])) {
                continue;
            }
            $seen[$complaintId] = true;
            $involvingMe[] = $row;
        }

        // Shown to the SDRU staff member in the chat side panel.
        $withLabel = fn (array $rows) => array_map(fn ($row) => $row + ['status_label' => CaseRecord::statusLabel($row['status'] ?? '')], $rows);
        return ['complaints' => $withLabel($complaints), 'involving_me' => $withLabel($involvingMe)];
    }

    public static function casesForPeer($accountId): array
    {
        $groups = self::caseGroupsForPeer($accountId);
        return array_merge($groups['complaints'], $groups['involving_me']);
    }

    public static function canStartConversations(array $user): bool
    {
        return self::isStaffRole($user['role']);
    }

    public static function isHeadRole($role): bool
    {
        $roleKey = strtolower(str_replace(['_', ' '], '-', (string) $role));
        foreach (self::HEAD_ROLES as $headRole) {
            if ($roleKey === strtolower(str_replace(['_', ' '], '-', $headRole))) {
                return true;
            }
        }

        return false;
    }

    public static function roleLabel($role): string
    {
        $roleKey = strtolower(str_replace(['_', ' '], '-', (string) $role));

        return match ($roleKey) {
            'head-of-sdru', 'sdru-head' => 'Head SDRU',
            'sdr-staff', 'sdru-staff' => 'Staff',
            'admin' => 'Administrator',
            'student' => 'Student',
            default => ucwords(str_replace('-', ' ', $roleKey)),
        };
    }

    // ---- Internals --------------------------------------------------------

    /**
     * Respondents are stored as regular student accounts and linked through
     * complaint_respondents, so a student peer is reachable when they are
     * either the complainant or a respondent on a case assigned to this staff.
     */
    private static function staffCanReachStudent($staffRole, $studentId, $staffId): bool
    {
        return self::studentAssignedToStaff($staffRole, $studentId, $staffId)
            || self::respondentAssignedToStaff($staffRole, $studentId, $staffId);
    }

    private static function respondentAccountsForStaff($staffId, $staffRole): array
    {
        $column = self::assignmentColumn($staffRole);

        return self::rows("SELECT DISTINCT acct.account_id, acct.first_name, acct.last_name, acct.email, acct.role
                    FROM complaint_respondents r
                    INNER JOIN complaints c ON c.complaint_id = r.complaint_id
                    INNER JOIN accounts acct ON acct.account_id = r.account_id
                    WHERE c.$column = ? AND r.invitation_verified_at IS NOT NULL
                      AND COALESCE(c.case_source, 'Online Submission') <> 'Legacy'
                      AND acct.status = 'active'
                    ORDER BY acct.first_name, acct.last_name", [(int) $staffId]);
    }

    private static function allActiveRespondentAccounts(): array
    {
        return self::rows("SELECT DISTINCT acct.account_id, acct.first_name, acct.last_name, acct.email, acct.role
                    FROM complaint_respondents r
                    INNER JOIN complaints c ON c.complaint_id = r.complaint_id
                    INNER JOIN accounts acct ON acct.account_id = r.account_id
                    WHERE acct.status = 'active' AND r.invitation_verified_at IS NOT NULL
                      AND COALESCE(c.case_source, 'Online Submission') <> 'Legacy'
                    ORDER BY acct.first_name, acct.last_name");
    }

    private static function distinctCounterpartsForAccount($accountId): array
    {
        $accountId = (int) $accountId;

        return self::rows("SELECT DISTINCT o.account_id, o.first_name, o.last_name, o.role
                    FROM (
                        SELECT cp.counterpart_account_id AS other_id
                        FROM conversation_participants cp
                        WHERE cp.complaint_id = 0 AND cp.account_id = ?
                        UNION
                        SELECT cp.account_id AS other_id
                        FROM conversation_participants cp
                        WHERE cp.complaint_id = 0 AND cp.counterpart_account_id = ?
                        UNION
                        SELECT cm.sender_account_id AS other_id
                        FROM case_messages cm
                        WHERE cm.complaint_id = 0 AND cm.receiver_account_id = ?
                        UNION
                        SELECT cm.receiver_account_id AS other_id
                        FROM case_messages cm
                        WHERE cm.complaint_id = 0 AND cm.sender_account_id = ?
                    ) pair_pool
                    INNER JOIN accounts o ON o.account_id = pair_pool.other_id
                    WHERE o.account_id <> ? AND o.status = 'active'
                    ORDER BY o.first_name, o.last_name", array_fill(0, 5, $accountId));
    }

    private static function activeStudentAccounts(): array
    {
        return self::rows("SELECT account_id, first_name, last_name, email, role
                    FROM accounts
                    WHERE status = 'active' AND LOWER(role) IN ('student', 'employee', 'private-individual')
                    ORDER BY first_name, last_name");
    }

    private static function activeStaffAccounts(): array
    {
        return self::getStaffAccounts();
    }

    private static function defaultStaffForStudent($accountId): array
    {
        try {
            $case = static::selectRow('SELECT complaint_id, assigned_coordinator_account_id
                    FROM complaints
                    WHERE submitted_by_account_id = ?
                    ORDER BY complaint_id DESC
                    LIMIT 1', [(int) $accountId]);

            if ($case && !empty($case['assigned_coordinator_account_id'])) {
                $coordinator = self::findAccount((int) $case['assigned_coordinator_account_id']);
                if ($coordinator && ($coordinator['status'] ?? '') === 'active') {
                    return [$coordinator];
                }
            }

            $heads = self::getHeadAccounts();
            if (!empty($heads)) {
                return [$heads[0]];
            }

            return self::getStaffAccounts();
        } catch (Throwable) {
            return [];
        }
    }

    private static function defaultStaffForRespondent($accountId): array
    {
        try {
            $case = static::selectRow("SELECT c.complaint_id, c.assigned_coordinator_account_id, c.assigned_reformation_coordinator_account_id
                    FROM complaint_respondents r
                    INNER JOIN complaints c ON c.complaint_id = r.complaint_id
                    WHERE r.account_id = ? AND r.invitation_verified_at IS NOT NULL
                      AND (c.assigned_coordinator_account_id IS NOT NULL
                           OR c.assigned_reformation_coordinator_account_id IS NOT NULL)
                      AND COALESCE(c.case_source, 'Online Submission') <> 'Legacy'
                    ORDER BY c.complaint_id DESC
                    LIMIT 1", [(int) $accountId]);

            if ($case && !empty($case['assigned_coordinator_account_id'])) {
                $coordinator = self::findAccount((int) $case['assigned_coordinator_account_id']);
                if ($coordinator && ($coordinator['status'] ?? '') === 'active') {
                    return [$coordinator];
                }
            }
            if ($case && !empty($case['assigned_reformation_coordinator_account_id'])) {
                $refCoordinator = self::findAccount((int) $case['assigned_reformation_coordinator_account_id']);
                if ($refCoordinator && ($refCoordinator['status'] ?? '') === 'active') {
                    return [$refCoordinator];
                }
            }

            $heads = self::getHeadAccounts();
            if (!empty($heads)) {
                return [$heads[0]];
            }

            return self::getStaffAccounts();
        } catch (Throwable) {
            return [];
        }
    }

    private static function ensureParticipants(int $firstAccountId, int $secondAccountId): bool
    {
        try {
            DB::insert('INSERT IGNORE INTO conversation_participants (complaint_id, account_id, counterpart_account_id) VALUES (0, ?, ?), (0, ?, ?)',
                [$firstAccountId, $secondAccountId, $secondAccountId, $firstAccountId]);
            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private static function markPairVisible(int $firstAccountId, int $secondAccountId): bool
    {
        try {
            DB::insert("INSERT IGNORE INTO hidden_conversations (complaint_id, account_id, counterpart_account_id, hidden_at) VALUES (0, ?, ?, '1000-01-01 00:00:00'), (0, ?, ?, '1000-01-01 00:00:00')",
                [$firstAccountId, $secondAccountId, $secondAccountId, $firstAccountId]);
            DB::update('UPDATE hidden_conversations SET visible = 1 WHERE complaint_id = 0 AND ((account_id = ? AND counterpart_account_id = ?) OR (account_id = ? AND counterpart_account_id = ?))',
                [$firstAccountId, $secondAccountId, $secondAccountId, $firstAccountId]);
            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private static function isPairHidden($accountId, $peerAccountId): bool
    {
        return self::rows('SELECT hidden_id FROM hidden_conversations WHERE complaint_id = 0 AND account_id = ? AND counterpart_account_id = ? AND visible = 0 LIMIT 1',
            [(int) $accountId, (int) $peerAccountId]) !== [];
    }

    private static function pairSummary($accountId, $otherAccountId): array
    {
        $accountId = (int) $accountId;
        $otherAccountId = (int) $otherAccountId;

        try {
            $row = static::selectRow('SELECT m.message AS latest_message, m.created_at AS latest_message_at,
                           (SELECT COUNT(*)
                            FROM case_messages unread_messages
                            WHERE unread_messages.complaint_id = 0
                              AND unread_messages.sender_account_id = ?
                              AND unread_messages.receiver_account_id = ?
                              AND unread_messages.is_read = 0
                              AND NOT EXISTS (
                                  SELECT 1 FROM hidden_conversations hc2
                                  WHERE hc2.complaint_id = unread_messages.complaint_id
                                    AND hc2.account_id = ?
                                    AND hc2.counterpart_account_id = ?
                                    AND unread_messages.created_at < hc2.hidden_at
                              )) AS unread_total
                    FROM case_messages m
                    WHERE m.complaint_id = 0
                      AND ((m.sender_account_id = ? AND m.receiver_account_id = ?)
                        OR (m.sender_account_id = ? AND m.receiver_account_id = ?))
                      AND NOT EXISTS (
                          SELECT 1 FROM hidden_conversations hc
                          WHERE hc.complaint_id = m.complaint_id
                            AND hc.account_id = ?
                            AND hc.counterpart_account_id = ?
                            AND m.created_at < hc.hidden_at
                      )
                    ORDER BY m.message_id DESC
                    LIMIT 1', [$otherAccountId, $accountId, $accountId, $otherAccountId, $accountId, $otherAccountId, $otherAccountId, $accountId, $accountId, $otherAccountId]);

            return [
                'latest_message' => $row['latest_message'] ?? null,
                'latest_message_at' => $row['latest_message_at'] ?? null,
                'unread_total' => (int) ($row['unread_total'] ?? 0),
            ];
        } catch (Throwable) {
            return ['latest_message' => null, 'latest_message_at' => null, 'unread_total' => 0];
        }
    }

    private static function hasParticipantRow($accountId, $peerAccountId): bool
    {
        return self::rows('SELECT participant_id FROM conversation_participants WHERE complaint_id = 0 AND ((account_id = ? AND counterpart_account_id = ?) OR (account_id = ? AND counterpart_account_id = ?)) LIMIT 1',
            [(int) $accountId, (int) $peerAccountId, (int) $peerAccountId, (int) $accountId]) !== [];
    }

    private static function findAccount($accountId): ?array
    {
        try {
            return static::selectRow('SELECT account_id, first_name, last_name, email, role, status FROM accounts WHERE account_id = ? LIMIT 1', [(int) $accountId]);
        } catch (Throwable) {
            return null;
        }
    }

    private static function staffWithHistoryOnCase($complaintId, $accountId): array
    {
        $accountId = (int) $accountId;
        $others = self::rows('SELECT DISTINCT other.account_id, other.first_name, other.last_name, other.role
                    FROM case_messages cm
                    INNER JOIN accounts other
                        ON other.account_id = CASE WHEN cm.sender_account_id = ? THEN cm.receiver_account_id ELSE cm.sender_account_id END
                    WHERE cm.complaint_id = ?
                      AND (cm.sender_account_id = ? OR cm.receiver_account_id = ?)
                      AND other.account_id <> ?', [$accountId, (int) $complaintId, $accountId, $accountId, $accountId]);

        return array_values(array_filter($others, fn ($account) => self::isStaffRole($account['role'])));
    }

    private static function getStaffAccounts(): array
    {
        return self::accountsWithRoles(self::STAFF_ROLES, 'ORDER BY first_name, last_name');
    }

    private static function getHeadAccounts(): array
    {
        return self::accountsWithRoles(self::HEAD_ROLES);
    }

    private static function accountsWithRoles(array $roles, string $orderBy = ''): array
    {
        $normalizedRoles = array_values(array_unique(array_map(fn ($role) => strtolower(str_replace(['_', ' '], '-', $role)), $roles)));
        $placeholders = implode(', ', array_fill(0, count($normalizedRoles), '?'));

        return self::rows("SELECT account_id, first_name, last_name, email, role
                FROM accounts
                WHERE status = 'active' AND LOWER(REPLACE(REPLACE(role, '_', '-'), ' ', '-')) IN ($placeholders)
                $orderBy", $normalizedRoles);
    }

    private static function hasColumn(string $column): bool
    {
        if (!array_key_exists($column, self::$columnCache)) {
            try {
                self::$columnCache[$column] = Schema::hasColumn('case_messages', $column);
            } catch (Throwable) {
                self::$columnCache[$column] = false;
            }
        }

        return self::$columnCache[$column];
    }

    private static function rows(string $sql, array $params = []): array
    {
        try {
            return static::selectRows($sql, $params);
        } catch (Throwable) {
            return [];
        }
    }
}
