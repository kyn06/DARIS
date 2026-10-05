<?php

namespace App\Models;

use App\Models\Concerns\QueriesRows;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Coordinator actions that wait for the Head of SDRU's approval. */
class CaseApproval extends Model
{
    use QueriesRows;

    protected $table = 'case_approvals';
    protected $primaryKey = 'approval_id';
    protected $guarded = [];
    public $timestamps = false;

    const STATUS_PENDING = 'Pending';
    const STATUS_APPROVED = 'Approved';
    const STATUS_REJECTED = 'Rejected';
    const STATUS_SUPERSEDED = 'Superseded';

    private const REQUESTER_COLUMNS = 'a.*, c.case_number, c.complainant_name,
                       requester.first_name AS requester_first_name, requester.last_name AS requester_last_name';

    public function caseRecord(): BelongsTo
    {
        return $this->belongsTo(CaseRecord::class, 'complaint_id', 'complaint_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_account_id', 'account_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_account_id', 'account_id');
    }

    public static function statuses(): array
    {
        return [self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_REJECTED, self::STATUS_SUPERSEDED];
    }

    public static function statusLabel($status): string
    {
        $status = (string) $status;
        if ($status === self::STATUS_SUPERSEDED) return 'No Longer Actionable';
        return $status !== '' ? $status : self::STATUS_PENDING;
    }

    public static function isSuperseded(array $approval): bool
    {
        return ($approval['status'] ?? '') === self::STATUS_SUPERSEDED;
    }

    public static function pendingForHead(): array
    {
        return static::selectRows('SELECT ' . self::REQUESTER_COLUMNS . "
                FROM case_approvals a
                INNER JOIN complaints c ON c.complaint_id = a.complaint_id
                LEFT JOIN accounts requester ON requester.account_id = a.requested_by_account_id
                WHERE a.status = 'Pending'
                ORDER BY a.created_at DESC, a.approval_id DESC");
    }

    public static function supersededForHead($limit = 20): array
    {
        return static::selectRows('SELECT ' . self::REQUESTER_COLUMNS . "
                FROM case_approvals a
                INNER JOIN complaints c ON c.complaint_id = a.complaint_id
                LEFT JOIN accounts requester ON requester.account_id = a.requested_by_account_id
                WHERE a.status = 'Superseded'
                ORDER BY a.reviewed_at DESC, a.approval_id DESC
                LIMIT " . max(1, (int) $limit));
    }

    public static function findForCase($approvalId, $complaintId): ?array
    {
        return static::selectRow('SELECT a.*, c.case_number FROM case_approvals a INNER JOIN complaints c ON c.complaint_id = a.complaint_id WHERE a.approval_id = ? AND a.complaint_id = ? LIMIT 1',
            [(int) $approvalId, (int) $complaintId]);
    }

    public static function findPendingForCaseAction($complaintId, $requestedBy, $actionType): ?array
    {
        return static::selectRow("SELECT * FROM case_approvals WHERE complaint_id = ? AND requested_by_account_id = ? AND action_type = ? AND status = 'Pending' ORDER BY approval_id DESC LIMIT 1",
            [(int) $complaintId, (int) $requestedBy, (string) $actionType]);
    }

    public static function findLatestForCaseAction($complaintId, $actionType): ?array
    {
        return static::selectRow('SELECT * FROM case_approvals WHERE complaint_id = ? AND action_type = ? ORDER BY approval_id DESC LIMIT 1',
            [(int) $complaintId, (string) $actionType]);
    }

    public static function findLatestForRequester($complaintId, $requestedBy): ?array
    {
        return static::selectRow('SELECT * FROM case_approvals WHERE complaint_id = ? AND requested_by_account_id = ? ORDER BY approval_id DESC LIMIT 1',
            [(int) $complaintId, (int) $requestedBy]);
    }

    public static function findPendingForRequester($complaintId, $requestedBy): ?array
    {
        return static::selectRow("SELECT * FROM case_approvals WHERE complaint_id = ? AND requested_by_account_id = ? AND status = 'Pending' ORDER BY approval_id DESC LIMIT 1",
            [(int) $complaintId, (int) $requestedBy]);
    }

    public static function findPendingForCase($complaintId): array
    {
        return static::selectRows("SELECT * FROM case_approvals WHERE complaint_id = ? AND status = 'Pending' ORDER BY approval_id DESC", [(int) $complaintId]);
    }

    /** Serialises concurrent reviews of the same approval (released at connection end). */
    public static function lockForReview($approvalId): bool
    {
        $approvalId = (int) $approvalId;
        if ($approvalId <= 0) return false;

        try {
            return (int) static::selectValue('SELECT GET_LOCK(?, 10) AS acquired', ['daris_case_approval_' . $approvalId], 0) === 1;
        } catch (Throwable) {
            return false;
        }
    }

    public static function releaseReviewLock($approvalId): void
    {
        try {
            DB::select('SELECT RELEASE_LOCK(?)', ['daris_case_approval_' . (int) $approvalId]);
        } catch (Throwable) {
        }
    }

    /** $participantId scopes the request to one reformation participant (participant-level report review). */
    public static function createForCase($complaintId, $requestedBy, $actionType, $actionLabel, array $payload, ?int $participantId = null): ?array
    {
        return static::createRow([
            'complaint_id' => (int) $complaintId,
            'participant_id' => $participantId,
            'requested_by_account_id' => (int) $requestedBy,
            'action_type' => $actionType,
            'action_label' => $actionLabel,
            'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
            'status' => 'Pending',
            'created_at' => now()->format('Y-m-d H:i:s'),
        ]);
    }

    public static function decide($approvalId, $reviewedBy, $status, $remarks = null): bool
    {
        try {
            return DB::table('case_approvals')->where('approval_id', (int) $approvalId)->where('status', 'Pending')->update([
                'status' => $status,
                'reviewed_by_account_id' => (int) $reviewedBy,
                'review_remarks' => $remarks,
                'reviewed_at' => now()->format('Y-m-d H:i:s'),
            ]) > 0;
        } catch (Throwable $exception) {
            throw new Exception('Unable to save approval decision.', 0, $exception);
        }
    }

    public static function markSuperseded($approvalId, $reviewedBy, $reasonCode, $message): bool
    {
        try {
            return DB::table('case_approvals')->where('approval_id', (int) $approvalId)->where('status', 'Pending')->update([
                'status' => 'Superseded',
                'reviewed_by_account_id' => (int) $reviewedBy,
                'review_remarks' => $message,
                'stale_reason_code' => substr(trim((string) $reasonCode), 0, 60),
                'reviewed_at' => now()->format('Y-m-d H:i:s'),
            ]) > 0;
        } catch (Throwable $exception) {
            throw new Exception('Unable to save the stale approval status.', 0, $exception);
        }
    }

    public static function newerRequestExists($complaintId, $actionType, $approvalId): ?array
    {
        // Case updates are independent submissions, not replacements for an
        // earlier request of the same action type.
        if ((string) $actionType === 'case_update') return null;

        // Only a newer request for the same participant replaces a participant-level request (NULL <=> NULL for all others).
        return static::selectRow('SELECT approval_id, status FROM case_approvals WHERE complaint_id = ? AND action_type = ? AND approval_id > ?
                AND participant_id <=> (SELECT own.participant_id FROM (SELECT participant_id FROM case_approvals WHERE approval_id = ?) own)
                ORDER BY approval_id ASC LIMIT 1',
            [(int) $complaintId, (string) $actionType, (int) $approvalId, (int) $approvalId]);
    }

    public static function description(array $approval): string
    {
        $payload = json_decode($approval['payload'] ?? '', true) ?: [];
        $parts = [];
        $keys = [
            'details', 'remarks', 'outcome', 'activity', 'activity_name', 'progress_status',
            'classification', 'classification_other', 'update_type', 'revision_fields',
            'coordinator_account_id', 'reformation_coordinator_account_id', 'respondent_type',
            'respondent_name', 'respondent_age', 'respondent_gender', 'respondent_student_no',
            'respondent_employee_no', 'respondent_college', 'respondent_course', 'respondent_section',
            'respondent_course_year', 'respondent_position', 'respondent_department',
            'respondent_affiliation', 'respondent_contact', 'respondent_email', 'respondent_address',
            'respondent_details', 'report_title', 'hearing_datetime', 'venue',
        ];
        foreach ($keys as $key) {
            if (!array_key_exists($key, $payload)) continue;
            $value = $payload[$key];
            if ($key === 'classification' && strcasecmp((string) $value, 'Others') === 0) {
                $value = trim((string) ($payload['classification_other'] ?? '')) ?: $value;
            }
            if (is_array($value)) {
                $value = implode(', ', array_map(static fn ($item) => is_scalar($item) ? (string) $item : '', $value));
            }
            $value = trim((string) $value);
            if ($value === '') continue;
            $parts[] = ucwords(str_replace('_', ' ', $key)) . ': ' . $value;
        }
        if (!empty($payload['_approval_files']) && is_array($payload['_approval_files'])) {
            $filenames = [];
            array_walk_recursive($payload['_approval_files'], function ($file) use (&$filenames) {
                if (is_array($file) && !empty($file['original_filename'])) {
                    $filenames[] = basename((string) $file['original_filename']);
                }
            });
            if (!empty($filenames)) {
                $parts[] = 'Attachments: ' . implode(', ', array_unique($filenames));
            }
        }

        return implode(' · ', $parts) ?: 'Coordinator requested this action for the case.';
    }

    public static function findLatestRejectedForRequester($complaintId, $requestedBy): ?array
    {
        return static::selectRow("SELECT * FROM case_approvals WHERE complaint_id = ? AND requested_by_account_id = ? AND status = 'Rejected' AND action_type IN ('reformation_report_submit', 'reformation_closure', 'reformation_completed') ORDER BY approval_id DESC LIMIT 1",
            [(int) $complaintId, (int) $requestedBy]);
    }

    public static function forCase($complaintId): array
    {
        return static::selectRows('SELECT a.*, reviewer.first_name AS reviewer_first_name, reviewer.last_name AS reviewer_last_name, requester.first_name AS requester_first_name, requester.last_name AS requester_last_name FROM case_approvals a LEFT JOIN accounts reviewer ON a.reviewed_by_account_id = reviewer.account_id LEFT JOIN accounts requester ON a.requested_by_account_id = requester.account_id WHERE a.complaint_id = ? ORDER BY a.approval_id DESC',
            [(int) $complaintId]);
    }
}
