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
                    SUM(CASE WHEN (status IN ('Under Investigation') OR assigned_coordinator_account_id IS NOT NULL) AND status NOT IN ('Resolved', 'For Reformation', 'Reformation in Progress', 'Awaiting Reformation Approval', 'Reformation Completed') THEN 1 ELSE 0 END) AS ongoing_cases,
                    SUM(CASE WHEN status IN ('Resolved', 'For Reformation', 'Reformation in Progress', 'Awaiting Reformation Approval', 'Reformation Completed') THEN 1 ELSE 0 END) AS resolved_cases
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

    /**
     * $historyEntry (optional) is written to case_history in the same transaction;
     * $evidenceLinks are evidence URLs (already validated), recorded as added by $linksAddedBy.
     */
    public static function createComplaint(array $complaint, array $respondents, array $witnesses, array $evidenceFiles, ?array $historyEntry = null, array $evidenceLinks = [], $linksAddedBy = null): ?array
    {
        $dateKey = now()->format('Ymd');
        $lockName = 'sicms_case_number_' . $dateKey;
        $lockAcquired = (int) static::selectValue('SELECT GET_LOCK(?, 10) AS acquired', [$lockName], 0) === 1;

        if (!$lockAcquired) {
            throw new RuntimeException('Unable to allocate a case number. Please try again.');
        }

        try {
            return DB::transaction(function () use ($complaint, $respondents, $witnesses, $evidenceFiles, $dateKey, $historyEntry, $evidenceLinks, $linksAddedBy) {
                $now = now()->format('Y-m-d H:i:s');
                $complaint['case_number'] = self::nextDailyCaseNumber($dateKey);
                $createdComplaint = static::createRow($complaint);
                $complaintId = $createdComplaint['complaint_id'];

                foreach ($respondents as $respondent) {
                    self::createRelatedRecord('complaint_respondents', ['complaint_id' => $complaintId] + self::personRow($respondent, self::RESPONDENT_COLUMNS) + ['created_at' => $now]);
                }

                foreach ($witnesses as $witness) {
                    self::createRelatedRecord('complaint_witnesses', ['complaint_id' => $complaintId] + self::personRow($witness, self::WITNESS_COLUMNS) + ['created_at' => $now]);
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
                EvidenceLink::addMany($complaintId, $evidenceLinks, $linksAddedBy);
                SubmissionVersion::record(SubmissionVersion::COMPLAINT, (int) $complaintId, (int) $complaintId,
                    (int) ($complaint['submitted_by_account_id'] ?? 0) ?: ((int) ($complaint['encoded_by_account_id'] ?? 0) ?: null), null, $now);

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
     * $newLinks / $removeLinkIds add and remove evidence links.
     */
    public static function submitRevision($complaintId, $accountId, array $updates, ?array $respondents, ?array $witnesses, array $evidenceFiles, array $removeEvidenceIds, bool $byStaff = false, array $newLinks = [], array $removeLinkIds = []): array
    {
        return DB::transaction(function () use ($complaintId, $accountId, $updates, $respondents, $witnesses, $evidenceFiles, $removeEvidenceIds, $byStaff, $newLinks, $removeLinkIds) {
            $case = $byStaff
                ? static::selectRow("SELECT * FROM complaints WHERE complaint_id = ? AND case_source = ? FOR UPDATE",
                    [(int) $complaintId, CaseRecord::SOURCE_STAFF_ASSISTED])
                : static::selectRow('SELECT * FROM complaints WHERE complaint_id = ? AND submitted_by_account_id = ? FOR UPDATE',
                    [(int) $complaintId, (int) $accountId]);

            if (!$case || $case['status'] !== 'Returned for Revision') {
                throw new RuntimeException('This complaint is not available for revision.');
            }
            SubmissionVersion::ensureBaseline(SubmissionVersion::COMPLAINT, (int) $complaintId, (int) $complaintId,
                (int) ($case['submitted_by_account_id'] ?? 0) ?: ((int) ($case['encoded_by_account_id'] ?? 0) ?: null), $case['submitted_at'] ?? null);

            $revisedFields = [];
            try {
                $revisionRequest = CaseRecord::getLatestRevisionRequest($complaintId);
                $requestedFields = (array) ($revisionRequest['revision_fields'] ?? []);
            } catch (Throwable) {
                $revisionRequest = null;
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

                if ($respondents !== null && in_array('respondents', $requestedFields, true)
                    && self::peopleChanged($respondents, CaseRecord::getRespondents($complaintId), self::RESPONDENT_COLUMNS)) {
                    $revisedFields[] = 'respondents';
                }

                if ($witnesses !== null && in_array('witnesses', $requestedFields, true)
                    && self::peopleChanged($witnesses, CaseRecord::getWitnesses($complaintId), self::WITNESS_COLUMNS)) {
                    $revisedFields[] = 'witnesses';
                }

                if (in_array('evidence', $requestedFields, true) && ($removeEvidenceIds || $evidenceFiles || $newLinks || $removeLinkIds)) {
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
                self::syncPeople('complaint_respondents', 'respondent_id', $complaintId, $respondents, self::RESPONDENT_COLUMNS, (int) $accountId);
            }

            if ($witnesses !== null) {
                self::syncPeople('complaint_witnesses', 'witness_id', $complaintId, $witnesses, self::WITNESS_COLUMNS, (int) $accountId);
            }

            // Evidence taken out of this version stays stored (marked removed): earlier versions still reference it.
            $removedPaths = [];
            if ($removeEvidenceIds) {
                DB::table('complaint_evidence')->where('complaint_id', (int) $complaintId)->whereNull('removed_at')
                    ->whereIn('evidence_id', array_map('intval', $removeEvidenceIds))
                    ->update(['removed_at' => now()->format('Y-m-d H:i:s'), 'removed_by_account_id' => (int) $accountId]);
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
            EvidenceLink::removeMany($complaintId, $removeLinkIds);
            EvidenceLink::addMany($complaintId, $newLinks, $accountId);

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

            SubmissionVersion::record(SubmissionVersion::COMPLAINT, (int) $complaintId, (int) $complaintId, (int) $accountId, $revisionRequest ? [
                'requested_by_account_id' => (int) ($revisionRequest['created_by_account_id'] ?? 0) ?: null,
                'requested_by' => trim(($revisionRequest['actor_first_name'] ?? '') . ' ' . ($revisionRequest['actor_last_name'] ?? '')),
                'requested_at' => $revisionRequest['created_at'] ?? null,
                'official_remarks' => $revisionRequest['remarks'] ?? '',
                'fields' => $requestedFields,
                'revised_fields' => $revisedFieldList,
                'by_staff' => $byStaff,
            ] : null, $now);

            return $removedPaths;
        });
    }

    // ---- Respondent / witness rows ------------------------------------------------

    /* Columns a complaint form writes for each person. Columns outside these
     * lists (account links, invitations, release dates, identification
     * details) are managed by the case workflow and are never touched here. */
    public const RESPONDENT_COLUMNS = ['identity_status', 'identifying_description', 'respondent_type', 'respondent_type_other', 'full_name', 'gender', 'age',
        'student_no', 'employee_no', 'college', 'office_department', 'course_year', 'year_level', 'position', 'affiliation',
        'contact_info', 'email', 'address', 'details'];
    public const WITNESS_COLUMNS = ['identity_status', 'identifying_description', 'person_type', 'person_type_other', 'full_name', 'gender', 'age',
        'student_no', 'contact_info', 'email', 'address', 'statement', 'employee_no', 'college', 'office_department', 'position',
        'affiliation', 'course_year', 'year_level'];

    private static function personRow(array $person, array $columns): array
    {
        $row = [];
        foreach ($columns as $column) {
            $row[$column] = match ($column) {
                'identity_status' => ($person[$column] ?? '') === 'unknown' ? 'unknown' : 'known',
                'age' => ($person['age'] ?? '') === '' || $person['age'] === null ? null : (int) $person['age'],
                'identifying_description', 'respondent_type_other', 'person_type_other' => ($person[$column] ?? '') === '' ? null : $person[$column],
                default => (string) ($person[$column] ?? ''),
            };
        }

        return $row;
    }

    /**
     * Rows a revision may not remove: respondents already linked to an
     * account (or released/invited) and persons SDRU has identified.
     * Returns user-facing messages, empty when the removal is allowed.
     */
    public static function protectedPeopleRemovals($complaintId, ?array $respondents, ?array $witnesses): array
    {
        $messages = [];
        foreach ([
            ['complaint_respondents', 'respondent_id', $respondents, 'respondent'],
            ['complaint_witnesses', 'witness_id', $witnesses, 'witness'],
        ] as [$table, $key, $rows, $noun]) {
            if ($rows === null) continue;
            $kept = array_filter(array_map(fn ($row) => (int) ($row[$key] ?? 0), $rows));
            foreach (DB::table($table)->where('complaint_id', (int) $complaintId)->get() as $stored) {
                $stored = (array) $stored;
                if (in_array((int) $stored[$key], $kept, true)) continue;
                $linked = $noun === 'respondent' && (!empty($stored['account_id']) || !empty($stored['released_at']) || !empty($stored['invited_at']));
                if ($linked || !empty($stored['identified_at'])) {
                    $label = trim((string) $stored['full_name']) !== '' ? $stored['full_name'] : 'an unidentified ' . $noun;
                    $messages[] = ucfirst($noun) . ' ' . $label . ' is already part of the SDRU case record and cannot be removed in a revision. Ask the SDRU office if this information is wrong.';
                }
            }
        }

        return $messages;
    }

    /**
     * Applies revised respondents/witnesses in place: existing rows (matched by
     * id) are updated, new rows inserted, and only rows the revision removed are
     * deleted. Identifying descriptions are never discarded: a known row keeps
     * the stored description, and a row whose identity was learned during the
     * revision is recorded as identified.
     */
    private static function syncPeople(string $table, string $key, $complaintId, array $rows, array $columns, int $actorAccountId): void
    {
        $complaintId = (int) $complaintId;
        $now = now()->format('Y-m-d H:i:s');
        $stored = [];
        foreach (DB::table($table)->where('complaint_id', $complaintId)->lockForUpdate()->get() as $row) {
            $stored[(int) $row->{$key}] = (array) $row;
        }

        $keptIds = [];
        foreach ($rows as $row) {
            $id = (int) ($row[$key] ?? 0);
            $data = self::personRow($row, $columns);
            $existing = $stored[$id] ?? null;

            if (!$existing) {
                self::createRelatedRecord($table, ['complaint_id' => $complaintId] + $data + ['created_at' => $now]);
                continue;
            }

            $keptIds[] = $id;
            $storedDescription = trim((string) ($existing['identifying_description'] ?? ''));
            if (!empty($existing['identified_at'])) {
                // Already identified by SDRU: identity and the original description are fixed.
                $data['identity_status'] = 'known';
                $data['identifying_description'] = $existing['identifying_description'];
            } elseif ($data['identity_status'] === 'known') {
                if ($storedDescription !== '') $data['identifying_description'] = $existing['identifying_description'];
                if (($existing['identity_status'] ?? 'known') === 'unknown') {
                    $data += ['identified_at' => $now, 'identified_by_account_id' => $actorAccountId ?: null];
                    // Keep the observed sex unless a sex was chosen for the now-known person.
                    if ($data['gender'] === '' && trim((string) ($existing['gender'] ?? '')) !== '') $data['gender'] = $existing['gender'];
                }
            }
            DB::table($table)->where($key, $id)->where('complaint_id', $complaintId)->update($data);
        }

        $removedIds = array_diff(array_keys($stored), $keptIds);
        if ($removedIds && self::protectedPeopleRemovals($complaintId, $table === 'complaint_respondents' ? $rows : null, $table === 'complaint_witnesses' ? $rows : null)) {
            throw new RuntimeException('A person already on the SDRU case record cannot be removed in a revision.');
        }
        if ($removedIds) {
            DB::table($table)->where('complaint_id', $complaintId)->whereIn($key, $removedIds)->delete();
        }
    }

    private static function peopleChanged(array $newRows, array $oldRows, array $columns): bool
    {
        $normalize = static function (array $rows) use ($columns): array {
            $normalized = array_map(static function (array $row) use ($columns) {
                $values = array_map(static fn ($value) => trim((string) $value), self::personRow($row, $columns));
                // A known person's original description is kept by syncPeople, so it is not a revision.
                if ($values['identity_status'] === 'known') $values['identifying_description'] = '';
                return $values;
            }, $rows);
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
