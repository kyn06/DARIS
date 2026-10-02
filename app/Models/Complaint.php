<?php

namespace App\Models;

use App\Models\Concerns\QueriesRows;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Student-facing view of the complaints table: submitting, tracking and
 * revising one's own complaints.
 */
class Complaint extends Model
{
    use QueriesRows;

    protected $table = 'complaints';
    protected $primaryKey = 'complaint_id';
    protected $guarded = [];

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by_account_id', 'account_id');
    }

    public function respondents(): HasMany
    {
        return $this->hasMany(ComplaintRespondent::class, 'complaint_id', 'complaint_id');
    }

    private static function nextDailyCaseNumber(string $dateKey): string
    {
        $prefix = 'SDRU-' . $dateKey . '-';
        $lastSequence = (int) static::selectValue(
            "SELECT COALESCE(MAX(CAST(RIGHT(case_number, 4) AS UNSIGNED)), 0) AS last_sequence
             FROM complaints
             WHERE case_number LIKE ? AND case_number REGEXP '^SDRU-[0-9]{8}-[0-9]{4}$'",
            [$prefix . '%'], 0);

        if ($lastSequence >= 9999) {
            throw new RuntimeException('The daily case number limit has been reached.');
        }

        return $prefix . str_pad((string) ($lastSequence + 1), 4, '0', STR_PAD_LEFT);
    }

    public static function forStudent($accountId, $limit = 5, array $filters = [], $offset = 0): array
    {
        [$where, $params] = self::studentWhere($accountId, $filters);
        $orderBy = match ($filters['sort'] ?? 'newest') {
            'oldest' => 'c.submitted_at ASC, c.complaint_id ASC',
            'updated' => 'c.updated_at DESC, c.complaint_id DESC',
            default => 'c.submitted_at DESC, c.complaint_id DESC',
        };
        $params[] = (int) $limit;
        $params[] = (int) $offset;

        return self::fetchAll("SELECT c.*, coordinator.first_name AS coordinator_first_name,
                       coordinator.last_name AS coordinator_last_name,
                       coordinator.role AS coordinator_role
                FROM complaints c
                LEFT JOIN accounts coordinator ON c.assigned_coordinator_account_id = coordinator.account_id
                $where
                ORDER BY $orderBy
                LIMIT ? OFFSET ?", $params);
    }

    public static function countForStudent($accountId, array $filters = []): int
    {
        [$where, $params] = self::studentWhere($accountId, $filters);
        $rows = self::fetchAll("SELECT COUNT(*) AS total FROM complaints c $where", $params);

        return (int) ($rows[0]['total'] ?? 0);
    }

    public static function summaryForStudent($accountId): array
    {
        $rows = self::fetchAll("SELECT
                    COUNT(*) AS total_complaints,
                    SUM(CASE WHEN status IN ('Pending Verification', 'Under Investigation', 'Returned for Revision') THEN 1 ELSE 0 END) AS pending_cases,
                    SUM(CASE WHEN (status IN ('Under Investigation') OR assigned_coordinator_account_id IS NOT NULL) AND status NOT IN ('Resolved', 'Reformation in Progress', 'Reformation Completed') THEN 1 ELSE 0 END) AS ongoing_cases,
                    SUM(CASE WHEN status IN ('Resolved', 'Reformation in Progress', 'Reformation Completed') THEN 1 ELSE 0 END) AS resolved_cases
                FROM complaints
                WHERE submitted_by_account_id = ?", [(int) $accountId]);
        $row = $rows[0] ?? [];

        return [
            'total_complaints' => (int) ($row['total_complaints'] ?? 0),
            'pending_cases' => (int) ($row['pending_cases'] ?? 0),
            'ongoing_cases' => (int) ($row['ongoing_cases'] ?? 0),
            'resolved_cases' => (int) ($row['resolved_cases'] ?? 0),
        ];
    }

    public static function findForStudent($complaintId, $accountId): ?array
    {
        $rows = self::fetchAll("SELECT c.*, coordinator.first_name AS coordinator_first_name,
                       coordinator.last_name AS coordinator_last_name,
                       coordinator.role AS coordinator_role
                FROM complaints c
                LEFT JOIN accounts coordinator ON c.assigned_coordinator_account_id = coordinator.account_id
                WHERE c.complaint_id = ? AND c.submitted_by_account_id = ?
                LIMIT 1", [(int) $complaintId, (int) $accountId]);

        return $rows[0] ?? null;
    }

    public static function hearingsForStudent($accountId, $limit = 5): array
    {
        return self::fetchAll("SELECT h.*, c.case_number, coordinator.first_name AS coordinator_first_name,
                       coordinator.last_name AS coordinator_last_name
                FROM hearings h
                INNER JOIN complaints c ON h.complaint_id = c.complaint_id
                LEFT JOIN accounts coordinator ON c.assigned_coordinator_account_id = coordinator.account_id
                WHERE c.submitted_by_account_id = ?
                  AND h.status = 'Scheduled'
                  AND h.hearing_datetime >= NOW()
                ORDER BY h.hearing_datetime ASC
                LIMIT ?", [(int) $accountId, (int) $limit]);
    }

    public static function hearingsForStudentCase($complaintId, $accountId): array
    {
        return self::fetchAll("SELECT h.*, coordinator.first_name AS coordinator_first_name,
                       coordinator.last_name AS coordinator_last_name
                FROM hearings h
                INNER JOIN complaints c ON h.complaint_id = c.complaint_id
                LEFT JOIN accounts coordinator ON c.assigned_coordinator_account_id = coordinator.account_id
                WHERE h.complaint_id = ? AND c.submitted_by_account_id = ?
                ORDER BY h.hearing_datetime DESC", [(int) $complaintId, (int) $accountId]);
    }

    private static function studentWhere($accountId, array $filters): array
    {
        $where = ['c.submitted_by_account_id = ?'];
        $params = [(int) $accountId];

        if (!empty($filters['case_number'])) { $where[] = 'c.case_number LIKE ?'; $params[] = '%' . $filters['case_number'] . '%'; }
        if (!empty($filters['status'])) { $where[] = 'c.status = ?'; $params[] = $filters['status']; }
        if (!empty($filters['classification'])) { $where[] = 'c.case_classification = ?'; $params[] = $filters['classification']; }
        if (!empty($filters['date_from'])) { $where[] = 'c.submitted_at >= ?'; $params[] = $filters['date_from'] . ' 00:00:00'; }
        if (!empty($filters['date_to'])) { $where[] = 'c.submitted_at <= ?'; $params[] = $filters['date_to'] . ' 23:59:59'; }
        if (!empty($filters['academic_year'])) { $where[] = 'YEAR(c.submitted_at) = ?'; $params[] = (int) $filters['academic_year']; }

        return ['WHERE ' . implode(' AND ', $where), $params];
    }

    private static function fetchAll(string $sql, array $params = []): array
    {
        try {
            return static::selectRows($sql, $params);
        } catch (Throwable) {
            return [];
        }
    }

    /** $historyEntry (optional) is written to case_history in the same transaction. */
    public static function createComplaint(array $complaint, array $respondents, array $witnesses, array $evidenceFiles, ?array $historyEntry = null): ?array
    {
        $dateKey = now()->format('Ymd');
        $lockName = 'sicms_case_number_' . $dateKey;
        $lockAcquired = (int) static::selectValue('SELECT GET_LOCK(?, 10) AS acquired', [$lockName], 0) === 1;

        if (!$lockAcquired) {
            throw new RuntimeException('Unable to allocate a case number. Please try again.');
        }

        try {
            return DB::transaction(function () use ($complaint, $respondents, $witnesses, $evidenceFiles, $dateKey, $historyEntry) {
                $now = now()->format('Y-m-d H:i:s');
                $complaint['case_number'] = self::nextDailyCaseNumber($dateKey);
                $createdComplaint = static::createRow($complaint);
                $complaintId = $createdComplaint['complaint_id'];

                foreach ($respondents as $respondent) {
                    self::createRelatedRecord('complaint_respondents', [
                        'complaint_id' => $complaintId,
                        'respondent_type' => $respondent['respondent_type'],
                        'full_name' => $respondent['full_name'],
                        'gender' => $respondent['gender'] ?? '',
                        'age' => $respondent['age'] ?? null,
                        'student_no' => $respondent['student_no'],
                        'employee_no' => $respondent['employee_no'],
                        'college' => $respondent['college'],
                        'office_department' => $respondent['office_department'],
                        'course_year' => $respondent['course_year'],
                        'position' => $respondent['position'],
                        'affiliation' => $respondent['affiliation'],
                        'contact_info' => $respondent['contact_info'],
                        'email' => $respondent['email'] ?? '',
                        'address' => $respondent['address'] ?? '',
                        'details' => $respondent['details'],
                        'created_at' => $now,
                    ]);
                }

                foreach ($witnesses as $witness) {
                    self::createRelatedRecord('complaint_witnesses', [
                        'complaint_id' => $complaintId,
                        'person_type' => $witness['person_type'],
                        'full_name' => $witness['full_name'],
                        'gender' => $witness['gender'] ?? '',
                        'age' => $witness['age'] ?? null,
                        'student_no' => $witness['student_no'],
                        'contact_info' => $witness['contact_info'],
                        'email' => $witness['email'] ?? '',
                        'address' => $witness['address'] ?? '',
                        'statement' => $witness['statement'],
                        'employee_no' => $witness['employee_no'],
                        'college' => $witness['college'],
                        'office_department' => $witness['office_department'],
                        'position' => $witness['position'],
                        'affiliation' => $witness['affiliation'] ?? '',
                        'course_year' => $witness['course_year'],
                        'created_at' => $now,
                    ]);
                }

                foreach ($evidenceFiles as $file) {
                    self::createRelatedRecord('complaint_evidence', [
                        'complaint_id' => $complaintId,
                        'original_filename' => $file['original_filename'],
                        'stored_filename' => $file['stored_filename'],
                        'file_path' => $file['file_path'],
                        'mime_type' => $file['mime_type'],
                        'file_size' => $file['file_size'],
                        'uploaded_at' => $now,
                    ] + (isset($file['doc_type']) ? ['doc_type' => $file['doc_type']] : []));
                }

                if ($historyEntry) {
                    self::createRelatedRecord('case_history', $historyEntry + [
                        'complaint_id' => $complaintId,
                        'created_at' => $now,
                    ]);
                }

                return $createdComplaint;
            });
        } finally {
            DB::select('SELECT RELEASE_LOCK(?)', [$lockName]);
        }
    }

    /**
     * The status a returned complaint goes back to once revised: a staff-encoded
     * complaint that was returned before the Head verified it goes back to
     * Pending Verification; everything else resumes Under Investigation.
     */
    public static function statusAfterRevision($complaintId): string
    {
        $returned = static::selectRow("SELECT previous_status FROM case_history
                WHERE complaint_id = ? AND new_status = 'Returned for Revision'
                ORDER BY created_at DESC, history_id DESC LIMIT 1", [(int) $complaintId]);

        return ($returned['previous_status'] ?? '') === CaseRecord::STATUS_PENDING_VERIFICATION
            ? CaseRecord::STATUS_PENDING_VERIFICATION
            : 'Under Investigation';
    }

    /**
     * Applies a revision. $accountId is the complainant's account; for a
     * staff-assisted complaint revised by SDRU staff, pass the staff account
     * and $byStaff = true (the complainant-ownership check is then skipped).
     */
    public static function submitRevision($complaintId, $accountId, array $updates, ?array $respondents, ?array $witnesses, array $evidenceFiles, array $removeEvidenceIds, bool $byStaff = false): array
    {
        return DB::transaction(function () use ($complaintId, $accountId, $updates, $respondents, $witnesses, $evidenceFiles, $removeEvidenceIds, $byStaff) {
            $case = $byStaff
                ? static::selectRow("SELECT * FROM complaints WHERE complaint_id = ? AND case_source = ? FOR UPDATE",
                    [(int) $complaintId, CaseRecord::SOURCE_STAFF_ASSISTED])
                : static::selectRow('SELECT * FROM complaints WHERE complaint_id = ? AND submitted_by_account_id = ? FOR UPDATE',
                    [(int) $complaintId, (int) $accountId]);

            if (!$case || $case['status'] !== 'Returned for Revision') {
                throw new RuntimeException('This complaint is not available for revision.');
            }

            $revisedFields = [];
            try {
                $revisionRequest = CaseRecord::getLatestRevisionRequest($complaintId);
                $requestedFields = (array) ($revisionRequest['revision_fields'] ?? []);
            } catch (Throwable) {
                $requestedFields = [];
            }

            if ($requestedFields) {
                foreach (['complaint_details', 'incident_location'] as $field) {
                    if (in_array($field, $requestedFields, true)
                        && array_key_exists($field, $updates)
                        && trim((string) $updates[$field]) !== trim((string) ($case[$field] ?? ''))) {
                        $revisedFields[] = $field;
                    }
                }

                $oldTimestamp = strtotime((string) ($case['incident_datetime'] ?? ''));
                $newTimestamp = strtotime((string) ($updates['incident_datetime'] ?? $case['incident_datetime'] ?? ''));
                if (in_array('incident_date', $requestedFields, true)
                    && date('Y-m-d', (int) $newTimestamp) !== date('Y-m-d', (int) $oldTimestamp)) {
                    $revisedFields[] = 'incident_date';
                }
                if (in_array('incident_time', $requestedFields, true)
                    && date('H:i', (int) $newTimestamp) !== date('H:i', (int) $oldTimestamp)) {
                    $revisedFields[] = 'incident_time';
                }

                if ($respondents !== null && in_array('respondents', $requestedFields, true)) {
                    $fields = ['respondent_type', 'full_name', 'gender', 'student_no', 'employee_no', 'college', 'office_department', 'course_year', 'position', 'affiliation', 'contact_info', 'details', 'age', 'email', 'address'];
                    $stored = array_map(static fn (array $row) => self::trimmedFields($row, $fields), CaseRecord::getRespondents($complaintId));
                    if (self::peopleChanged($respondents, $stored)) $revisedFields[] = 'respondents';
                }

                if ($witnesses !== null && in_array('witnesses', $requestedFields, true)) {
                    $fields = ['person_type', 'full_name', 'gender', 'student_no', 'contact_info', 'statement', 'employee_no', 'college', 'office_department', 'position', 'affiliation', 'course_year', 'age', 'email', 'address'];
                    $stored = array_map(static fn (array $row) => self::trimmedFields($row, $fields), CaseRecord::getWitnesses($complaintId));
                    if (self::peopleChanged($witnesses, $stored)) $revisedFields[] = 'witnesses';
                }

                if (in_array('evidence', $requestedFields, true) && ($removeEvidenceIds || $evidenceFiles)) {
                    $revisedFields[] = 'evidence';
                }
            }

            $revisedFieldList = array_values(array_unique($revisedFields));
            $now = now()->format('Y-m-d H:i:s');

            $restoredStatus = self::statusAfterRevision($complaintId);
            $updates['status'] = $restoredStatus;
            $updates['updated_at'] = $now;
            DB::table('complaints')->where('complaint_id', (int) $complaintId)->where('status', 'Returned for Revision')
                ->when(!$byStaff, fn ($query) => $query->where('submitted_by_account_id', (int) $accountId))
                ->update($updates);

            if ($respondents !== null) {
                self::replacePeople('complaint_respondents', $complaintId, $respondents, [
                    'respondent_type', 'full_name', 'gender', 'age', 'student_no', 'employee_no', 'college',
                    'office_department', 'course_year', 'position', 'affiliation', 'contact_info', 'email', 'address', 'details',
                ]);
            }

            if ($witnesses !== null) {
                self::replacePeople('complaint_witnesses', $complaintId, $witnesses, [
                    'person_type', 'full_name', 'gender', 'age', 'student_no', 'contact_info', 'email', 'address',
                    'statement', 'employee_no', 'college', 'office_department', 'position', 'affiliation', 'course_year',
                ]);
            }

            $removedPaths = [];
            if ($removeEvidenceIds) {
                $query = DB::table('complaint_evidence')->where('complaint_id', (int) $complaintId)
                    ->whereIn('evidence_id', array_map('intval', $removeEvidenceIds));
                $removedPaths = (clone $query)->pluck('file_path')->all();
                $query->delete();
            }

            foreach ($evidenceFiles as $file) {
                self::createRelatedRecord('complaint_evidence', [
                    'complaint_id' => $complaintId,
                    'original_filename' => $file['original_filename'],
                    'stored_filename' => $file['stored_filename'],
                    'file_path' => $file['file_path'],
                    'mime_type' => $file['mime_type'],
                    'file_size' => $file['file_size'],
                    'uploaded_at' => $now,
                ]);
            }

            self::createRelatedRecord('case_history', [
                'complaint_id' => $complaintId,
                'action' => 'Submitted Revised Complaint',
                'previous_status' => 'Returned for Revision',
                'new_status' => $restoredStatus,
                'remarks' => $byStaff
                    ? 'SDRU staff submitted the requested revisions on behalf of the complainant.'
                    : 'Student submitted the requested revisions.',
                'revision_fields' => $revisedFieldList ? json_encode($revisedFieldList) : null,
                'assigned_coordinator_account_id' => null,
                'created_by_account_id' => $accountId,
                'created_at' => $now,
            ]);

            return $removedPaths;
        });
    }

    private static function trimmedFields(array $row, array $fields): array
    {
        $out = [];
        foreach ($fields as $field) {
            $out[$field] = trim((string) ($row[$field] ?? ''));
        }
        return $out;
    }

    private static function replacePeople(string $table, $complaintId, array $rows, array $columns): void
    {
        DB::table($table)->where('complaint_id', (int) $complaintId)->delete();

        foreach ($rows as $row) {
            $data = ['complaint_id' => $complaintId];
            foreach ($columns as $column) $data[$column] = $row[$column] ?? '';
            $data['created_at'] = now()->format('Y-m-d H:i:s');
            self::createRelatedRecord($table, $data);
        }
    }

    private static function peopleChanged(array $newRows, array $oldRows): bool
    {
        $normalize = static function (array $rows): array {
            $normalized = [];
            foreach ($rows as $row) {
                foreach ($row as $key => $value) {
                    $row[$key] = is_scalar($value) ? (string) $value : '';
                }
                ksort($row);
                $normalized[] = $row;
            }
            usort($normalized, static fn ($a, $b) => strcmp((string) json_encode($a), (string) json_encode($b)));
            return $normalized;
        };

        return $normalize($newRows) !== $normalize($oldRows);
    }

    private static function createRelatedRecord(string $table, array $data): void
    {
        try {
            DB::table($table)->insert($data);
        } catch (Throwable $exception) {
            throw new Exception('Error executing statement: ' . $exception->getMessage(), 0, $exception);
        }
    }
}
