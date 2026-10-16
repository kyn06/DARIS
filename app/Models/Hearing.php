<?php

namespace App\Models;

use App\Models\Concerns\QueriesRows;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Throwable;

class Hearing extends Model
{
    use QueriesRows;

    protected $table = 'hearings';
    protected $primaryKey = 'hearing_id';
    protected $guarded = [];

    public function caseRecord(): BelongsTo
    {
        return $this->belongsTo(CaseRecord::class, 'complaint_id', 'complaint_id');
    }

    public static function getStatuses(): array
    {
        return ['Scheduled', 'Cancelled', 'Completed'];
    }

    public static function listHearings($user = null): array
    {
        $user = self::userArray($user);
        $sql = 'SELECT h.*, c.case_number, c.complainant_name, c.case_classification
                FROM hearings h
                INNER JOIN complaints c ON h.complaint_id = c.complaint_id';
        $params = [];

        if ($user && self::roleKey($user) === 'coordinator') {
            $sql .= ' WHERE c.assigned_coordinator_account_id = ?';
            $params[] = (int) $user['account_id'];
        }

        $sql .= ' ORDER BY h.hearing_datetime DESC';

        return static::selectRows($sql, $params);
    }

    public static function getUpcoming($limit = 5): array
    {
        try {
            return static::selectRows("SELECT h.*, c.case_number, c.complainant_name
                FROM hearings h
                INNER JOIN complaints c ON h.complaint_id = c.complaint_id
                WHERE h.status = 'Scheduled' AND h.hearing_datetime >= NOW()
                ORDER BY h.hearing_datetime ASC
                LIMIT ?", [(int) $limit]);
        } catch (Throwable) {
            return [];
        }
    }

    public static function getSchedulableCases($user = null): array
    {
        $user = self::userArray($user);
        $sql = "SELECT complaint_id, case_number, complainant_name, case_classification, status
                FROM complaints
                WHERE status = 'Under Investigation'";
        $params = [];

        if ($user && self::roleKey($user) === 'coordinator') {
            $sql .= ' AND assigned_coordinator_account_id = ?';
            $params[] = (int) $user['account_id'];
        }

        $sql .= ' ORDER BY submitted_at DESC';

        return static::selectRows($sql, $params);
    }

    public static function isSchedulableCase($complaintId, $user = null): bool
    {
        $user = self::userArray($user);
        $sql = "SELECT complaint_id
                FROM complaints
                WHERE complaint_id = ? AND status = 'Under Investigation'";
        $params = [(int) $complaintId];

        if ($user && self::roleKey($user) === 'coordinator') {
            $sql .= ' AND assigned_coordinator_account_id = ?';
            $params[] = (int) $user['account_id'];
        }

        return static::selectRow($sql . ' LIMIT 1', $params) !== null;
    }

    public static function findHearing($hearingId): ?array
    {
        return static::selectRow('SELECT h.*, c.case_number, c.complainant_name, c.case_classification
                FROM hearings h
                INNER JOIN complaints c ON h.complaint_id = c.complaint_id
                WHERE h.hearing_id = ?
                LIMIT 1', [(int) $hearingId]);
    }

    public static function forComplaint($complaintId): array
    {
        return static::selectRows('SELECT h.*, c.case_number, c.complainant_name, c.case_classification
                FROM hearings h
                INNER JOIN complaints c ON h.complaint_id = c.complaint_id
                WHERE h.complaint_id = ?
                ORDER BY h.hearing_datetime DESC', [(int) $complaintId]);
    }

    public static function schedule(array $data): ?array
    {
        $hearing = static::createRow($data);
        if ($hearing) {
            $case = CaseRecord::findCase((int) $hearing['complaint_id']);
            if ($case) {
                CaseRecord::createHistory([
                    'complaint_id' => (int) $hearing['complaint_id'],
                    'action' => 'Hearing Scheduled',
                    'previous_status' => (string) ($case['status'] ?? ''),
                    'new_status' => (string) ($case['status'] ?? ''),
                    'remarks' => 'Hearing scheduled for ' . date('M d, Y h:i A', strtotime((string) ($hearing['hearing_datetime'] ?? '')))
                        . (!empty($hearing['venue']) ? ' at ' . trim((string) $hearing['venue']) . '.' : '.'),
                    'created_by_account_id' => (int) ($hearing['scheduled_by_account_id'] ?? 0),
                    'created_at' => now()->format('Y-m-d H:i:s'),
                ]);
            }
            self::notifyHearingChange((int) $hearing['complaint_id'], 'scheduled', $hearing['hearing_datetime'] ?? '');
        }
        return $hearing;
    }

    public static function updateHearing($hearingId, array $data): ?array
    {
        $hearing = self::findHearing($hearingId);
        $updated = static::updateById($hearingId, $data);
        if ($updated && $hearing) {
            $case = CaseRecord::findCase((int) $hearing['complaint_id']);
            if ($case) {
                CaseRecord::createHistory([
                    'complaint_id' => (int) $hearing['complaint_id'],
                    'action' => 'Hearing Updated',
                    'previous_status' => (string) ($case['status'] ?? ''),
                    'new_status' => (string) ($case['status'] ?? ''),
                    'remarks' => 'Hearing updated to ' . date('M d, Y h:i A', strtotime((string) ($data['hearing_datetime'] ?? $hearing['hearing_datetime'] ?? '')))
                        . (!empty($data['venue']) ? ' at ' . trim((string) $data['venue']) . '.' : '.'),
                    'created_by_account_id' => (int) ($hearing['scheduled_by_account_id'] ?? 0),
                    'created_at' => now()->format('Y-m-d H:i:s'),
                ]);
            }
            self::notifyHearingChange((int) $hearing['complaint_id'], 'updated', $data['hearing_datetime'] ?? ($hearing['hearing_datetime'] ?? ''));
        }
        return $updated;
    }

    public static function updateStatus($hearingId, $status): ?array
    {
        $hearing = self::findHearing($hearingId);
        $updated = static::updateById($hearingId, ['status' => $status, 'updated_at' => now()->format('Y-m-d H:i:s')]);
        if ($updated && $hearing && in_array($status, ['Cancelled', 'Completed'], true)) {
            $case = CaseRecord::findCase((int) $hearing['complaint_id']);
            if ($case) {
                CaseRecord::createHistory([
                    'complaint_id' => (int) $hearing['complaint_id'],
                    'action' => 'Hearing ' . $status,
                    'previous_status' => (string) ($case['status'] ?? ''),
                    'new_status' => (string) ($case['status'] ?? ''),
                    'remarks' => 'Hearing on ' . date('M d, Y h:i A', strtotime((string) ($hearing['hearing_datetime'] ?? ''))) . ' was marked ' . strtolower($status) . '.',
                    'created_by_account_id' => (int) ($hearing['scheduled_by_account_id'] ?? 0),
                    'created_at' => now()->format('Y-m-d H:i:s'),
                ]);
            }
            self::notifyHearingChange((int) $hearing['complaint_id'], strtolower($status), $hearing['hearing_datetime'] ?? '');
        }
        return $updated;
    }

    // ---- Respondent hearing views ----

    public static function forRespondent($accountId): array
    {
        return static::selectRows("SELECT h.*, c.case_number
                FROM hearings h
                INNER JOIN complaints c ON h.complaint_id = c.complaint_id
                INNER JOIN complaint_respondents r ON r.complaint_id = c.complaint_id AND r.account_id = ?
                WHERE (c.case_source IS NULL OR c.case_source <> 'Legacy')
                  AND r.invitation_verified_at IS NOT NULL AND r.released_at IS NOT NULL
                ORDER BY h.hearing_datetime DESC", [(int) $accountId]);
    }

    public static function getUpcomingForRespondent($accountId, $limit = 5): array
    {
        try {
            return static::selectRows("SELECT h.*, c.case_number
                FROM hearings h
                INNER JOIN complaints c ON h.complaint_id = c.complaint_id
                INNER JOIN complaint_respondents r ON r.complaint_id = c.complaint_id AND r.account_id = ?
                WHERE (c.case_source IS NULL OR c.case_source <> 'Legacy')
                  AND r.invitation_verified_at IS NOT NULL AND r.released_at IS NOT NULL
                  AND h.status = 'Scheduled' AND h.hearing_datetime >= NOW()
                ORDER BY h.hearing_datetime ASC
                LIMIT ?", [(int) $accountId, (int) $limit]);
        } catch (Throwable) {
            return [];
        }
    }

    /* In-app notification to every linked active respondent on the case's hearings. */
    private static function notifyHearingChange(int $complaintId, string $verb, $scheduleText = ''): void
    {
        try {
            $case = CaseRecord::findCase($complaintId);
            if (!$case) return;
            $schedulePart = $scheduleText !== '' ? ' for ' . date('M d, Y h:i A', strtotime((string) $scheduleText)) : '';
            foreach (CaseRecord::linkedRespondentAccounts($complaintId) as $account) {
                Notification::createForUser(
                    (int) $account['account_id'],
                    'hearing_updated',
                    'Hearing ' . ucfirst($verb),
                    'A hearing' . $schedulePart . ' on case ' . $case['case_number'] . ' was ' . $verb . '.',
                    'respondent/case_show.php?id=' . $complaintId
                );
            }
        } catch (Throwable) {
        }
    }

    private static function userArray($user): ?array
    {
        if ($user === null) return null;
        return is_array($user) ? $user : $user->toArray();
    }

    private static function roleKey(array $user): string
    {
        return strtolower(str_replace(['_', ' '], '-', $user['role'] ?? ''));
    }
}
