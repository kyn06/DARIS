<?php

namespace App\Models;

use App\Helpers\PersonName;
use App\Models\Concerns\QueriesRows;
use App\Support\FieldEncryption;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Throwable;
use Illuminate\Support\Carbon;

/**
 * A disciplinary case. Online complaints, staff-assisted complaints (received
 * at the SDRU office and encoded by staff) and digitized ("Legacy") historical
 * cases share the `complaints` table; legacy rows carry case_source = 'Legacy'
 * and are dated by original_case_date.
 */
class CaseRecord extends Model
{
    use QueriesRows;

    protected $table = 'complaints';
    protected $primaryKey = 'complaint_id';
    protected $guarded = [];

    const SOURCE_ONLINE = 'Online Submission';
    const SOURCE_STAFF_ASSISTED = 'Staff-Assisted';
    /* Status of every new complaint (online or staff-encoded) until the SDRU Head verifies it by
     * assigning a discipline coordinator. One stored status, two labels: complainants see
     * "Complaint Submitted", SDRU sees "Pending Verification" (see statusLabel()). */
    const STATUS_SUBMITTED = 'Submitted';
    /* Verified and assigned; becomes "Under Investigation" only when the assigned discipline
     * coordinator clicks Start Investigation. */
    const STATUS_VERIFIED = 'Verified';
    const LABEL_COMPLAINANT_SUBMITTED = 'Complaint Submitted';
    const LABEL_SDRU_SUBMITTED = 'Pending Verification';
    /* The coordinator forwarded the completed Reformation Report; the SDRU Head's approval completes the reformation. */
    const STATUS_AWAITING_REFORMATION_APPROVAL = 'Awaiting Reformation Approval';
    /* Calendar days (application timezone) after the Head approves a reformation before the case is archived automatically. */
    const REFORMATION_AUTO_ARCHIVE_DAYS = 7;
    /* How a staff-assisted complaint reached the SDRU office. */
    const INTAKE_CHANNELS = ['Walk-in', 'Letter', 'Email', 'Referral', 'Other'];

    const INVITATION_VALID_HOURS = 72;
    /* Account roles that may be linked to a case as a respondent. */
    const RESPONDENT_ACCOUNT_ROLES = ['student', 'employee', 'private-individual'];

    /* Info sections a coordinator may release to the respondent when forwarding a case. */
    const RESPONDENT_VISIBILITY_KEYS = [
        'complaint_details',
        'incident',
        'hearings',
        'final_information',
    ];

    private const CASE_COLUMNS = "c.*, a.first_name AS submitted_by_first_name, a.last_name AS submitted_by_last_name,
                       coordinator.first_name AS coordinator_first_name,
                       coordinator.last_name AS coordinator_last_name,
                       reformation_coordinator.first_name AS reformation_coordinator_first_name,
                       reformation_coordinator.last_name AS reformation_coordinator_last_name,
                       encoder.first_name AS encoded_by_first_name, encoder.last_name AS encoded_by_last_name";

    private const CASE_JOINS = "FROM complaints c
                LEFT JOIN accounts a ON c.submitted_by_account_id = a.account_id
                LEFT JOIN accounts coordinator ON c.assigned_coordinator_account_id = coordinator.account_id
                LEFT JOIN accounts reformation_coordinator ON c.assigned_reformation_coordinator_account_id = reformation_coordinator.account_id
                LEFT JOIN accounts encoder ON c.encoded_by_account_id = encoder.account_id";

    // ---- Eloquent relationships ------------------------------------------

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by_account_id', 'account_id');
    }

    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_coordinator_account_id', 'account_id');
    }

    public function reformationCoordinator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_reformation_coordinator_account_id', 'account_id');
    }

    public function hearings(): HasMany
    {
        return $this->hasMany(Hearing::class, 'complaint_id', 'complaint_id');
    }

    public function counterStatements(): HasMany
    {
        return $this->hasMany(CounterStatement::class, 'complaint_id', 'complaint_id');
    }

    public function updates(): HasMany
    {
        return $this->hasMany(CaseUpdate::class, 'complaint_id', 'complaint_id');
    }

    // ---- Case queries ----------------------------------------------------

    /* Once the SDRU Head approves a reformation the case is final and read-only: only archiving it (manually,
     * before the automatic archive) remains, plus deciding requests already open (they are retired as stale)
     * and blocking/unblocking a respondent's login. Everything else is refused. */
    const REFORMATION_COMPLETED_ALLOWED_ACTIONS = ['archive', 'approval_decision', 'toggle_respondent_account'];

    public static function reformationCompletedLockError(string $status, string $action): ?string
    {
        if ($status !== 'Reformation Completed' || in_array($action, self::REFORMATION_COMPLETED_ALLOWED_ACTIONS, true)) return null;
        return 'This reformation is completed and the case is read-only. Only archiving is still available.';
    }

    public static function getStatuses(): array
    {
        return [
            self::STATUS_SUBMITTED,
            self::STATUS_VERIFIED,
            'Under Investigation',
            'Returned for Revision',
            'Rejected',
            'Resolved',
            'For Reformation',
            'Reformation in Progress',
            self::STATUS_AWAITING_REFORMATION_APPROVAL,
            'Reformation Completed',
            'Escalated',
            'Archived',
        ];
    }

    /** Display label of a stored case status; only "Submitted" differs by audience. */
    public static function statusLabel($status, bool $forComplainant = false): string
    {
        $status = (string) $status;
        if ($status === self::STATUS_SUBMITTED) {
            return $forComplainant ? self::LABEL_COMPLAINANT_SUBMITTED : self::LABEL_SDRU_SUBMITTED;
        }
        return $status;
    }

    /** Before Start Investigation: Add Case Update, Forward and respondent actions are not available yet. */
    public static function investigationNotStarted($status): bool
    {
        return in_array((string) $status, [self::STATUS_SUBMITTED, self::STATUS_VERIFIED], true);
    }

    /*
     * Free-text and name searches run in PHP, after the SQL filters, because
     * complainant and respondent names are encrypted at rest (FieldEncryption)
     * and SQL LIKE cannot see them. The search matches the same fields the
     * former SQL clause did: case number, complainant name, status,
     * classification, the case date (2026-10-05 / October 5, 2026 /
     * Oct 5, 2026) and any respondent name.
     */
    private static function applyTextFilters(array $rows, array $filters, string $nameFilterKey, callable $caseDate): array
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $name = trim((string) ($filters[$nameFilterKey] ?? ''));
        if ($search === '' && $name === '') return $rows;

        return array_values(array_filter($rows, static function (array $row) use ($search, $name, $caseDate) {
            if ($name !== '' && !FieldEncryption::contains($row['complainant_name'] ?? '', $name)) return false;
            if ($search === '') return true;

            $fields = [$row['case_number'] ?? '', $row['complainant_name'] ?? '', $row['status'] ?? '', $row['case_classification'] ?? ''];
            $timestamp = strtotime((string) $caseDate($row));
            if ($timestamp) array_push($fields, date('Y-m-d', $timestamp), date('F j, Y', $timestamp), date('M j, Y', $timestamp));
            if (array_key_exists('respondent_names', $row)) {
                $fields[] = str_replace('Unidentified respondent', '', (string) $row['respondent_names']);
            }
            foreach ($fields as $field) {
                if (FieldEncryption::contains($field, $search)) return true;
            }

            return false;
        }));
    }

    /* Case Source filter for non-migrated cases: 'online' (submitted through
     * DARIS) or 'staff_assisted' (encoded by SDRU staff); anything else = both. */
    private static function sourceClause($source): string
    {
        return match (strtolower(trim((string) $source))) {
            'online' => " AND COALESCE(c.case_source, 'Online Submission') = 'Online Submission'",
            'staff_assisted' => " AND c.case_source = 'Staff-Assisted'",
            default => '',
        };
    }

    public static function listCases(array $filters = []): array
    {
        $sql = 'SELECT ' . self::CASE_COLUMNS . ",
                       (SELECT GROUP_CONCAT(IF(TRIM(r.full_name) = '', 'Unidentified respondent', r.full_name) ORDER BY r.respondent_id SEPARATOR ', ') FROM complaint_respondents r WHERE r.complaint_id = c.complaint_id) AS respondent_names
                " . self::CASE_JOINS . '
                WHERE 1 = 1';
        $params = [];

        $statuses = array_values(array_filter((array) ($filters['statuses'] ?? []), static fn ($status) => trim((string) $status) !== ''));
        if ($statuses) {
            $sql .= ' AND c.status IN (' . implode(', ', array_fill(0, count($statuses), '?')) . ')';
            array_push($params, ...$statuses);
        } elseif (!empty($filters['status'])) {
            $sql .= ' AND c.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['classification'])) { $sql .= ' AND c.case_classification = ?'; $params[] = $filters['classification']; }
        if (!empty($filters['case_number'])) { $sql .= ' AND c.case_number LIKE ?'; $params[] = '%' . $filters['case_number'] . '%'; }
        if (!empty($filters['date_from'])) { $sql .= ' AND c.submitted_at >= ?'; $params[] = $filters['date_from'] . ' 00:00:00'; }
        if (!empty($filters['date_to'])) { $sql .= ' AND c.submitted_at <= ?'; $params[] = $filters['date_to'] . ' 23:59:59'; }
        if (!empty($filters['month'])) { $sql .= ' AND MONTH(c.submitted_at) = ?'; $params[] = (int) $filters['month']; }
        if (!empty($filters['year'])) { $sql .= ' AND YEAR(c.submitted_at) = ?'; $params[] = (int) $filters['year']; }
        if (!empty($filters['assigned_coordinator_account_id'])) {
            $sql .= ' AND c.assigned_coordinator_account_id = ?';
            $params[] = (int) $filters['assigned_coordinator_account_id'];
        }
        if (!empty($filters['assigned_reformation_coordinator_account_id'])) {
            $sql .= ' AND c.assigned_reformation_coordinator_account_id = ?';
            $params[] = (int) $filters['assigned_reformation_coordinator_account_id'];
        }
        if (empty($filters['include_archived'])) {
            $sql .= " AND c.status != 'Archived'";
        }

        $sql .= " AND COALESCE(c.case_source, 'Online Submission') <> 'Legacy'";
        $sql .= self::sourceClause($filters['case_source'] ?? '');
        $sql .= ' ORDER BY c.submitted_at DESC';

        return self::applyTextFilters(static::selectRows($sql, $params), $filters, 'student_name', static fn ($row) => $row['submitted_at'] ?? null);
    }

    /* Unpaginated compatibility query for archived rows across online and
     * migrated sources. Migrated rows use their original case date. */
    public static function listArchivedCasesAcrossSources(array $filters = []): array
    {
        $dateExpr = 'COALESCE(c.original_case_date, c.submitted_at)';
        $sql = 'SELECT ' . self::CASE_COLUMNS . ",
                       $dateExpr AS effective_date,
                       (SELECT GROUP_CONCAT(IF(TRIM(r.full_name) = '', 'Unidentified respondent', r.full_name) ORDER BY r.respondent_id SEPARATOR ', ') FROM complaint_respondents r WHERE r.complaint_id = c.complaint_id) AS respondent_names
                " . self::CASE_JOINS . "
                WHERE c.status = 'Archived'";
        $params = [];

        $source = strtolower(trim((string) ($filters['case_source'] ?? '')));
        if (in_array($source, ['migrated', 'legacy'], true)) {
            $sql .= " AND c.case_source = 'Legacy'";
        } else {
            $sql .= self::sourceClause($source);
        }

        if (!empty($filters['classification'])) { $sql .= ' AND c.case_classification = ?'; $params[] = $filters['classification']; }
        if (!empty($filters['case_number'])) { $sql .= ' AND c.case_number LIKE ?'; $params[] = '%' . $filters['case_number'] . '%'; }
        if (!empty($filters['assigned_coordinator_account_id'])) { $sql .= ' AND c.assigned_coordinator_account_id = ?'; $params[] = (int) $filters['assigned_coordinator_account_id']; }
        if (!empty($filters['assigned_reformation_coordinator_account_id'])) { $sql .= ' AND c.assigned_reformation_coordinator_account_id = ?'; $params[] = (int) $filters['assigned_reformation_coordinator_account_id']; }
        if (!empty($filters['date_from'])) { $sql .= " AND $dateExpr >= ?"; $params[] = $filters['date_from'] . ' 00:00:00'; }
        if (!empty($filters['date_to'])) { $sql .= " AND $dateExpr <= ?"; $params[] = $filters['date_to'] . ' 23:59:59'; }
        if (!empty($filters['month'])) { $sql .= " AND MONTH($dateExpr) = ?"; $params[] = (int) $filters['month']; }
        if (!empty($filters['year'])) { $sql .= " AND YEAR($dateExpr) = ?"; $params[] = (int) $filters['year']; }
        $sql .= " ORDER BY $dateExpr DESC, c.complaint_id DESC";

        return self::applyTextFilters(static::selectRows($sql, $params), $filters, 'student_name', static fn ($row) => $row['effective_date'] ?? null);
    }

    public static function listArchivedCases(array $filters = []): array
    {
        $sql = "SELECT c.*, a.first_name AS submitted_by_first_name, a.last_name AS submitted_by_last_name,
                       coordinator.first_name AS coordinator_first_name,
                       coordinator.last_name AS coordinator_last_name
                FROM complaints c
                LEFT JOIN accounts a ON c.submitted_by_account_id = a.account_id
                LEFT JOIN accounts coordinator ON c.assigned_coordinator_account_id = coordinator.account_id
                WHERE c.status = 'Archived'";
        $params = [];

        if (!empty($filters['case_number'])) { $sql .= ' AND c.case_number LIKE ?'; $params[] = '%' . $filters['case_number'] . '%'; }
        if (!empty($filters['assigned_coordinator_account_id'])) { $sql .= ' AND c.assigned_coordinator_account_id = ?'; $params[] = (int) $filters['assigned_coordinator_account_id']; }
        if (!empty($filters['assigned_reformation_coordinator_account_id'])) { $sql .= ' AND c.assigned_reformation_coordinator_account_id = ?'; $params[] = (int) $filters['assigned_reformation_coordinator_account_id']; }

        $sql .= ' ORDER BY c.updated_at DESC';

        return self::applyTextFilters(static::selectRows($sql, $params), ['student_name' => $filters['student_name'] ?? ''], 'student_name', static fn ($row) => $row['submitted_at'] ?? null);
    }

    /**
     * Fetch one server-side page of archived cases. Names are encrypted at rest,
     * so free-text searches scan decrypted rows after SQL access/filter scopes.
     */
    public static function paginateArchivedCases(array $filters, int $page, int $perPage): array
    {
        $page = max(1, $page);
        $perPage = min(100, max(10, $perPage));
        $archiveDate = "COALESCE((SELECT MAX(ch.created_at) FROM case_history ch WHERE ch.complaint_id = c.complaint_id AND ch.new_status = 'Archived' AND NOT (ch.previous_status <=> 'Archived')), c.updated_at)";
        $where = " WHERE c.status = 'Archived'";
        $params = [];

        if (!empty($filters['case_number'])) {
            $where .= ' AND c.case_number LIKE ?';
            $params[] = '%' . $filters['case_number'] . '%';
        }
        if (!empty($filters['classification'])) {
            $where .= ' AND c.case_classification = ?';
            $params[] = $filters['classification'];
        }
        if (!empty($filters['case_source'])) {
            $source = strtolower((string) $filters['case_source']);
            if (in_array($source, ['migrated', 'legacy'], true)) {
                $where .= " AND c.case_source = 'Legacy'";
            } else {
                $where .= self::sourceClause($source);
            }
        }
        if (!empty($filters['assigned_coordinator_account_id'])) {
            $where .= ' AND c.assigned_coordinator_account_id = ?';
            $params[] = (int) $filters['assigned_coordinator_account_id'];
        }
        if (!empty($filters['assigned_reformation_coordinator_account_id'])) {
            $where .= ' AND c.assigned_reformation_coordinator_account_id = ?';
            $params[] = (int) $filters['assigned_reformation_coordinator_account_id'];
        }
        if (!empty($filters['date_from'])) {
            $where .= " AND $archiveDate >= ?";
            $params[] = $filters['date_from'] . ' 00:00:00';
        }
        if (!empty($filters['date_to'])) {
            $where .= " AND $archiveDate <= ?";
            $params[] = $filters['date_to'] . ' 23:59:59';
        }

        $sortColumns = [
            'archive_date' => $archiveDate,
            'case_number' => 'c.case_number',
            'classification' => 'c.case_classification',
        ];
        $sortColumn = $sortColumns[$filters['sort'] ?? 'archive_date'] ?? $sortColumns['archive_date'];
        $direction = ($filters['direction'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';
        $orderBy = " ORDER BY $sortColumn $direction, c.complaint_id DESC";
        $select = 'SELECT ' . self::CASE_COLUMNS . ",
                       $archiveDate AS archive_date,
                       COALESCE(
                           (SELECT ch.previous_status FROM case_history ch
                            WHERE ch.complaint_id = c.complaint_id AND ch.new_status = 'Archived'
                              AND ch.previous_status IS NOT NULL AND ch.previous_status <> 'Archived'
                            ORDER BY ch.created_at DESC, ch.history_id DESC LIMIT 1),
                           -- Migrated cases arrive already archived (no transition into Archived):
                           -- a recorded resolution means the case was resolved before archiving.
                           CASE WHEN c.case_source = 'Legacy' THEN
                               IF(c.resolution_date IS NOT NULL OR NULLIF(TRIM(c.legacy_outcome), '') IS NOT NULL OR NULLIF(TRIM(c.action_taken), '') IS NOT NULL,
                                  'Resolved', 'Archived')
                           END
                       ) AS original_status,
                       (SELECT GROUP_CONCAT(IF(TRIM(r.full_name) = '', 'Unidentified respondent', r.full_name) ORDER BY r.respondent_id SEPARATOR ', ') FROM complaint_respondents r WHERE r.complaint_id = c.complaint_id) AS respondent_names
                " . self::CASE_JOINS . $where . $orderBy;
        $search = trim((string) ($filters['search'] ?? ''));
        $offset = ($page - 1) * $perPage;

        if ($search === '') {
            $total = (int) self::selectValue('SELECT COUNT(*) FROM complaints c' . $where, $params, 0);
            $rows = self::selectRows($select . ' LIMIT ' . $perPage . ' OFFSET ' . $offset, $params);
            return ['data' => array_map([self::class, 'normalizeArchivedCaseNames'], $rows), 'total' => $total];
        }

        $rows = [];
        $total = 0;
        foreach (DB::cursor($select, $params) as $row) {
            $row = self::normalizeArchivedCaseNames((array) $row);
            $matches = FieldEncryption::contains($row['case_number'] ?? '', $search)
                || FieldEncryption::contains($row['complainant_name'] ?? '', $search)
                || FieldEncryption::contains($row['respondent_names'] ?? '', $search);
            if (!$matches) continue;

            if ($total >= $offset && count($rows) < $perPage) {
                $rows[] = $row;
            }
            $total++;
        }

        return ['data' => $rows, 'total' => $total];
    }

    private static function normalizeArchivedCaseNames(array $row): array
    {
        foreach (['complainant_name', 'respondent_names'] as $field) {
            if (!isset($row[$field]) || !is_string($row[$field])) continue;

            $value = FieldEncryption::decryptTokens($row[$field]);
            if (str_contains($value, FieldEncryption::PREFIX)) {
                $value = preg_replace('/enc:v1:[A-Za-z0-9+\/=]+/', 'Name unavailable', $value) ?? 'Name unavailable';
            }
            $row[$field] = $value;
        }

        return $row;
    }

    public static function getClassifications(): array
    {
        return DB::table('complaints')->distinct()->orderBy('case_classification')->pluck('case_classification')->all();
    }

    public static function findCase($complaintId): ?array
    {
        return static::selectRow('SELECT ' . self::CASE_COLUMNS . ' ' . self::CASE_JOINS . '
                WHERE c.complaint_id = ?
                LIMIT 1', [(int) $complaintId]);
    }

    public static function getRespondents($complaintId): array
    {
        return static::selectRows('SELECT * FROM complaint_respondents WHERE complaint_id = ? ORDER BY respondent_id', [(int) $complaintId]);
    }

    public static function createRespondent($complaintId, array $data): int
    {
        if (array_key_exists('full_name', $data)) $data['full_name'] = PersonName::normalize($data['full_name']);
        $age = ($data['age'] ?? '') !== '' && (int) $data['age'] > 0 ? (int) $data['age'] : null;

        try {
            return static::insertRow('complaint_respondents', [
                'complaint_id' => (int) $complaintId,
                'respondent_type' => $data['respondent_type'] ?? null,
                'respondent_type_other' => ($data['respondent_type_other'] ?? '') !== '' ? $data['respondent_type_other'] : null,
                'full_name' => $data['full_name'] ?? null,
                'gender' => $data['gender'] ?? null,
                'age' => $age,
                'student_no' => $data['student_no'] ?? null,
                'employee_no' => $data['employee_no'] ?? null,
                'college' => $data['college'] ?? null,
                'office_department' => $data['office_department'] ?? null,
                'course_year' => $data['course_year'] ?? null,
                'position' => $data['position'] ?? null,
                'affiliation' => $data['affiliation'] ?? null,
                'contact_info' => $data['contact_info'] ?? null,
                'email' => (string) ($data['email'] ?? ''),
                'address' => (string) ($data['address'] ?? ''),
                'details' => $data['details'] ?? null,
                'created_at' => now()->format('Y-m-d H:i:s'),
            ]);
        } catch (Throwable $exception) {
            throw new Exception('Unable to create respondent.', 0, $exception);
        }
    }

    /**
     * Updates a respondent's details. When an unidentified respondent is given a
     * name, they become identified: identity_status 'known', identified_at/by
     * recorded. Their original identifying description is never changed here.
     */
    public static function updateRespondent($respondentId, $complaintId, array $data, $actorAccountId = null): bool
    {
        if (array_key_exists('full_name', $data)) $data['full_name'] = PersonName::normalize($data['full_name']);
        $allowed = ['respondent_type', 'respondent_type_other', 'full_name', 'gender', 'age', 'student_no', 'employee_no', 'college', 'office_department', 'course_year', 'position', 'affiliation', 'contact_info', 'email', 'address', 'details'];
        $changes = array_intersect_key($data, array_flip($allowed));
        if (empty($changes)) return false;

        try {
            $existing = static::selectRow('SELECT identity_status FROM complaint_respondents WHERE respondent_id = ? AND complaint_id = ?',
                [(int) $respondentId, (int) $complaintId]);
            if ($existing && ($existing['identity_status'] ?? 'known') === 'unknown' && trim((string) ($changes['full_name'] ?? '')) !== '') {
                $changes += [
                    'identity_status' => 'known',
                    'identified_at' => now()->format('Y-m-d H:i:s'),
                    'identified_by_account_id' => (int) $actorAccountId ?: null,
                ];
            }

            return DB::table('complaint_respondents')->where('respondent_id', (int) $respondentId)
                ->where('complaint_id', (int) $complaintId)->update($changes) > 0;
        } catch (Throwable $exception) {
            throw new Exception('Unable to save respondent details.', 0, $exception);
        }
    }

    /**
     * Records the identity of a previously unidentified witness. The original
     * identifying description is kept; a history entry records the change.
     */
    public static function identifyWitness($complaintId, $witnessId, array $data, $actorAccountId): bool
    {
        $complaintId = (int) $complaintId;
        $case = self::findCase($complaintId);
        $witness = static::selectRow('SELECT * FROM complaint_witnesses WHERE witness_id = ? AND complaint_id = ?', [(int) $witnessId, $complaintId]);
        if (!$case || !$witness || ($witness['identity_status'] ?? 'known') !== 'unknown') {
            return false;
        }

        $allowed = ['person_type', 'person_type_other', 'full_name', 'gender', 'age', 'student_no', 'employee_no', 'college', 'course_year', 'year_level',
            'office_department', 'position', 'affiliation', 'contact_info', 'email', 'address'];
        $changes = array_intersect_key($data, array_flip($allowed));
        $changes['full_name'] = PersonName::normalize($changes['full_name'] ?? '');
        if ($changes['full_name'] === '') {
            return false;
        }
        // Keep the observed sex (and other stored values) unless new ones were given.
        $changes = array_filter($changes, fn ($value, $column) => $column === 'full_name' || ($value !== '' && $value !== null), ARRAY_FILTER_USE_BOTH);

        return DB::transaction(function () use ($complaintId, $case, $witness, $changes, $actorAccountId) {
            $now = now()->format('Y-m-d H:i:s');
            DB::table('complaint_witnesses')->where('witness_id', (int) $witness['witness_id'])->where('complaint_id', $complaintId)
                ->update($changes + ['identity_status' => 'known', 'identified_at' => $now, 'identified_by_account_id' => (int) $actorAccountId ?: null]);

            self::createHistory([
                'complaint_id' => $complaintId,
                'action' => 'Witness Identified',
                'previous_status' => $case['status'],
                'new_status' => $case['status'],
                'remarks' => 'A previously unidentified witness was identified as ' . $changes['full_name'] . '. The original identifying description was kept.',
                'assigned_coordinator_account_id' => null,
                'created_by_account_id' => $actorAccountId,
                'created_at' => $now,
            ]);

            return true;
        });
    }

    public static function getWitnesses($complaintId): array
    {
        return static::selectRows('SELECT * FROM complaint_witnesses WHERE complaint_id = ? ORDER BY witness_id', [(int) $complaintId]);
    }

    public static function getEvidence($complaintId): array
    {
        return static::selectRows('SELECT * FROM complaint_evidence WHERE complaint_id = ? AND update_id IS NULL AND removed_at IS NULL ORDER BY uploaded_at DESC', [(int) $complaintId]);
    }

    public static function findEvidence($evidenceId): ?array
    {
        return static::selectRow('SELECT e.*, c.submitted_by_account_id, c.assigned_coordinator_account_id,
                       c.assigned_reformation_coordinator_account_id, c.case_number, c.case_source
                FROM complaint_evidence e
                INNER JOIN complaints c ON c.complaint_id = e.complaint_id
                WHERE e.evidence_id = ? LIMIT 1', [(int) $evidenceId]);
    }

    public static function getHistory($complaintId): array
    {
        return static::selectRows('SELECT h.*, actor.first_name AS actor_first_name, actor.last_name AS actor_last_name,
                       coordinator.first_name AS coordinator_first_name,
                       coordinator.last_name AS coordinator_last_name,
                       reformation_coordinator.first_name AS reformation_coordinator_first_name,
                       reformation_coordinator.last_name AS reformation_coordinator_last_name
                FROM case_history h
                LEFT JOIN accounts actor ON h.created_by_account_id = actor.account_id
                LEFT JOIN accounts coordinator ON h.assigned_coordinator_account_id = coordinator.account_id
                LEFT JOIN accounts reformation_coordinator ON h.reformation_coordinator_account_id = reformation_coordinator.account_id
                WHERE h.complaint_id = ?
                ORDER BY h.created_at DESC, h.history_id DESC', [(int) $complaintId]);
    }

    public static function getCoordinators($role = 'coordinator'): array
    {
        $normalized = strtolower(str_replace(['_', ' '], '-', (string) $role));

        return static::selectRows("SELECT account_id, first_name, last_name, role
                FROM accounts
                WHERE status = 'active' AND LOWER(REPLACE(REPLACE(role, '_', '-'), ' ', '-')) = ?
                ORDER BY first_name, last_name", [$normalized]);
    }

    // ---- Legacy (digitized historical) cases ---------------------------

    public static function listLegacyCases(array $filters = []): array
    {
        $dateExpr = 'COALESCE(c.original_case_date, c.submitted_at)';
        $sql = "SELECT c.*, a.first_name AS submitted_by_first_name, a.last_name AS submitted_by_last_name,
                       (SELECT GROUP_CONCAT(IF(TRIM(r.full_name) = '', 'Unidentified respondent', r.full_name) ORDER BY r.respondent_id SEPARATOR ', ') FROM complaint_respondents r WHERE r.complaint_id = c.complaint_id) AS respondent_names
                FROM complaints c
                LEFT JOIN accounts a ON c.submitted_by_account_id = a.account_id
                WHERE c.case_source = 'Legacy'";
        $params = [];

        $statuses = array_values(array_filter((array) ($filters['statuses'] ?? []), static fn ($status) => trim((string) $status) !== ''));
        if ($statuses) {
            $sql .= ' AND c.status IN (' . implode(', ', array_fill(0, count($statuses), '?')) . ')';
            array_push($params, ...$statuses);
        } elseif (!empty($filters['status'])) {
            $sql .= ' AND c.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['exclude_archived'])) { $sql .= " AND c.status <> 'Archived'"; }
        if (!empty($filters['classification'])) { $sql .= ' AND c.case_classification = ?'; $params[] = $filters['classification']; }
        if (!empty($filters['college'])) { $sql .= ' AND c.complainant_college LIKE ?'; $params[] = '%' . $filters['college'] . '%'; }
        if (!empty($filters['year'])) { $sql .= " AND YEAR($dateExpr) = ?"; $params[] = (int) $filters['year']; }
        if (!empty($filters['date_from'])) { $sql .= " AND $dateExpr >= ?"; $params[] = $filters['date_from'] . ' 00:00:00'; }
        if (!empty($filters['date_to'])) { $sql .= " AND $dateExpr <= ?"; $params[] = $filters['date_to'] . ' 23:59:59'; }
        if (!empty($filters['month'])) { $sql .= " AND MONTH($dateExpr) = ?"; $params[] = (int) $filters['month']; }
        if (!empty($filters['case_number'])) { $sql .= ' AND c.case_number LIKE ?'; $params[] = '%' . $filters['case_number'] . '%'; }

        if (!empty($filters['assigned_coordinator_account_id'])) {
            $sql .= ' AND c.assigned_coordinator_account_id = ?';
            $params[] = (int) $filters['assigned_coordinator_account_id'];
        }
        if (!empty($filters['assigned_reformation_coordinator_account_id'])) {
            $sql .= ' AND c.assigned_reformation_coordinator_account_id = ?';
            $params[] = (int) $filters['assigned_reformation_coordinator_account_id'];
        }

        $sql .= " ORDER BY $dateExpr DESC, c.complaint_id DESC";

        return self::applyTextFilters(static::selectRows($sql, $params), $filters, 'complainant_name', static fn ($row) => ($row['original_case_date'] ?? null) ?: ($row['submitted_at'] ?? null));
    }

    public static function findLegacyCase($complaintId): ?array
    {
        return static::selectRow("SELECT c.*, a.first_name AS submitted_by_first_name, a.last_name AS submitted_by_last_name
                FROM complaints c
                LEFT JOIN accounts a ON c.submitted_by_account_id = a.account_id
                WHERE c.complaint_id = ? AND c.case_source = 'Legacy'
                LIMIT 1", [(int) $complaintId]);
    }

    public static function legacyClassifications(): array
    {
        return DB::table('complaints')->where('case_source', 'Legacy')->distinct()->orderBy('case_classification')->pluck('case_classification')->all();
    }

    public static function createLegacyCase(array $complaint, array $respondents, array $witnesses, array $evidenceFiles, array $hearings, $actorAccountId, array $evidenceLinks = []): ?array
    {
        return DB::transaction(function () use ($complaint, $respondents, $witnesses, $evidenceFiles, $hearings, $actorAccountId, $evidenceLinks) {
            $now = now()->format('Y-m-d H:i:s');
            $complaint['case_source'] = 'Legacy';
            $complaint['created_at'] = $now;
            $complaint['updated_at'] = $now;
            $complaintId = static::insertRow('complaints', $complaint);

            foreach ($respondents as $respondent) {
                static::insertRow('complaint_respondents', array_merge($respondent, ['complaint_id' => $complaintId, 'created_at' => $now]));
            }
            foreach ($witnesses as $witness) {
                static::insertRow('complaint_witnesses', array_merge($witness, ['complaint_id' => $complaintId, 'created_at' => $now]));
            }
            foreach ($evidenceFiles as $file) {
                static::insertRow('complaint_evidence', array_merge($file, ['complaint_id' => $complaintId, 'uploaded_at' => $now]));
            }
            EvidenceLink::addMany($complaintId, $evidenceLinks, $actorAccountId);
            foreach ($hearings as $hearing) {
                static::insertRow('hearings', array_merge($hearing, ['complaint_id' => $complaintId, 'created_at' => $now, 'updated_at' => $now]));
            }

            self::createHistory([
                'complaint_id' => $complaintId,
                'action' => 'Legacy Case Digitized',
                'previous_status' => null,
                'new_status' => $complaint['status'] ?? null,
                'remarks' => 'Legacy case digitized into the system by staff.',
                'assigned_coordinator_account_id' => null,
                'created_by_account_id' => $actorAccountId,
                'created_at' => $now,
            ]);

            return static::findRow($complaintId);
        });
    }

    public static function updateLegacyCase($complaintId, array $complaint, ?array $respondents, ?array $witnesses, array $evidenceFiles, array $removeEvidenceIds, ?array $hearings, $actorAccountId, $recordHistory = true, array $newLinks = [], array $removeLinkIds = []): array
    {
        $previousStatus = $complaint['legacy_previous_status'] ?? null;
        $updateRemarks = trim((string) ($complaint['legacy_update_remarks'] ?? '')) ?: null;
        unset($complaint['legacy_previous_status'], $complaint['legacy_update_remarks']);

        return DB::transaction(function () use ($complaintId, $complaint, $respondents, $witnesses, $evidenceFiles, $removeEvidenceIds, $hearings, $actorAccountId, $recordHistory, $previousStatus, $updateRemarks, $newLinks, $removeLinkIds) {
            $now = now()->format('Y-m-d H:i:s');
            $complaint['updated_at'] = $now;
            DB::table('complaints')->where('complaint_id', (int) $complaintId)->where('case_source', 'Legacy')->update($complaint);

            if ($respondents !== null) {
                self::replaceLegacyPeople('complaint_respondents', 'respondent_id', $complaintId, $respondents);
            }
            if ($witnesses !== null) {
                self::replaceLegacyPeople('complaint_witnesses', 'witness_id', $complaintId, $witnesses);
            }

            $removedPaths = [];
            if ($removeEvidenceIds) {
                $query = DB::table('complaint_evidence')->where('complaint_id', (int) $complaintId)
                    ->whereIn('evidence_id', array_map('intval', $removeEvidenceIds));
                $removedPaths = (clone $query)->pluck('file_path')->all();
                $query->delete();
            }

            foreach ($evidenceFiles as $file) {
                static::insertRow('complaint_evidence', array_merge($file, ['complaint_id' => $complaintId, 'uploaded_at' => $now]));
            }
            EvidenceLink::removeMany($complaintId, $removeLinkIds);
            EvidenceLink::addMany($complaintId, $newLinks, $actorAccountId);

            if ($hearings !== null) {
                DB::table('hearings')->where('complaint_id', (int) $complaintId)->delete();
                foreach ($hearings as $hearing) {
                    static::insertRow('hearings', array_merge($hearing, ['complaint_id' => $complaintId, 'created_at' => $now, 'updated_at' => $now]));
                }
            }

            if ($recordHistory) {
                self::createHistory([
                    'complaint_id' => $complaintId,
                    'action' => 'Legacy Case Updated',
                    'previous_status' => $previousStatus,
                    'new_status' => $complaint['status'] ?? null,
                    'remarks' => $updateRemarks,
                    'assigned_coordinator_account_id' => null,
                    'created_by_account_id' => $actorAccountId,
                    'created_at' => $now,
                ]);
            }

            return $removedPaths;
        });
    }

    private static function replaceLegacyPeople(string $table, string $primaryKey, $complaintId, array $rows): void
    {
        DB::table($table)->where('complaint_id', (int) $complaintId)->delete();

        foreach ($rows as $row) {
            $row = array_diff_key($row, array_flip([$primaryKey, 'complaint_id', 'created_at']));
            static::insertRow($table, array_merge($row, ['complaint_id' => $complaintId, 'created_at' => now()->format('Y-m-d H:i:s')]));
        }
    }

    // ---- Workflow transitions -----------------------------------------

    /**
     * $remarks are internal SDRU notes; $officialRemarks (returned / rejected) is the
     * reason shown to the complainant and in their notification.
     */
    public static function updateStatus($complaintId, $newStatus, $remarks, $actorAccountId, array $revisionFields = [], ?string $officialRemarks = null): bool
    {
        $complaintId = (int) $complaintId;
        $case = self::findCase($complaintId);
        if (!$case) {
            return false;
        }

        return DB::transaction(function () use ($complaintId, $case, $newStatus, $remarks, $actorAccountId, $revisionFields, $officialRemarks) {
            $now = now()->format('Y-m-d H:i:s');
            $changes = ['status' => $newStatus, 'updated_at' => $now];
            if ($newStatus === 'Under Investigation'
                && in_array($case['status'] ?? '', ['Resolved', 'For Reformation', 'Reformation in Progress', 'Awaiting Reformation Approval', 'Reformation Completed'], true)) {
                $changes += ['assigned_reformation_coordinator_account_id' => null, 'reformation_started_at' => null, 'reformation_completed_at' => null];
            }
            DB::table('complaints')->where('complaint_id', $complaintId)->update($changes);

            self::createHistory([
                'complaint_id' => $complaintId,
                'action' => self::actionFromStatus($newStatus),
                'previous_status' => $case['status'],
                'new_status' => $newStatus,
                'remarks' => $remarks,
                'official_remarks' => $officialRemarks !== null && trim($officialRemarks) !== '' ? trim($officialRemarks) : null,
                'revision_fields' => $revisionFields ? json_encode(array_values($revisionFields)) : null,
                'assigned_coordinator_account_id' => null,
                'created_by_account_id' => $actorAccountId,
                'created_at' => $now,
            ]);

            self::notifyCaseStatusChanged($case, $newStatus, $officialRemarks);

            return true;
        });
    }

    /* Whether the case has been released/forwarded to its respondents. */
    public static function respondentReleased($complaintId): bool
    {
        $case = self::findCase($complaintId);
        return $case && !empty($case['respondent_released_at']);
    }

    /* The visibility array for a case (all keys true when never explicitly set). */
    public static function respondentVisibility($complaintId): array
    {
        $case = self::findCase($complaintId);
        $raw = (string) ($case['respondent_visibility'] ?? '');
        if ($raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $allowed = [];
                foreach (self::RESPONDENT_VISIBILITY_KEYS as $key) {
                    $allowed[$key] = !empty($decoded[$key]);
                }
                return $allowed;
            }
        }
        return array_fill_keys(self::RESPONDENT_VISIBILITY_KEYS, true);
    }

    /* Coordinator/head releases permitted case info to the selected linked respondents.
     * Pass $recipientIds (account IDs) to notify only those; null forwards to all. */
    public static function releaseToRespondents($complaintId, $actorAccountId, array $visibility = [], $recipientIds = null): bool
    {
        $complaintId = (int) $complaintId;
        $case = self::findCase($complaintId);
        if (!$case) return false;

        $selected = is_array($recipientIds)
            ? array_map('intval', array_values(array_filter($recipientIds, fn ($id) => (int) $id > 0)))
            : null;

        $normalized = [];
        foreach (self::RESPONDENT_VISIBILITY_KEYS as $key) {
            $normalized[$key] = isset($visibility[$key]) && $visibility[$key];
        }
        $normalized['complaint_details'] = true;

        return DB::transaction(function () use ($complaintId, $case, $actorAccountId, $normalized, $selected) {
            $now = now()->format('Y-m-d H:i:s');
            DB::table('complaints')->where('complaint_id', $complaintId)->update([
                'respondent_released_at' => $now,
                'respondent_released_by_account_id' => $actorAccountId,
                'respondent_visibility' => json_encode($normalized),
                'updated_at' => $now,
            ]);

            // Access is per respondent: only the linked accounts this forward was sent to may open the case.
            $releasedLinks = DB::table('complaint_respondents')->where('complaint_id', $complaintId)
                ->whereNotNull('account_id')->whereNotNull('invitation_verified_at');
            if ($selected !== null) {
                $releasedLinks->whereIn('account_id', $selected ?: [0]);
            }
            $releasedLinks->update(['released_at' => $now]);

            self::createHistory([
                'complaint_id' => $complaintId,
                'action' => 'Forwarded to Respondent',
                'previous_status' => $case['status'],
                'new_status' => $case['status'],
                'remarks' => 'Coordinator released the permitted case information to the respondent(s).',
                'revision_fields' => null,
                'assigned_coordinator_account_id' => $case['assigned_coordinator_account_id'],
                'created_by_account_id' => $actorAccountId,
                'created_at' => $now,
            ]);

            Notification::createForHeads(
                'respondent_case_released',
                'Case Forwarded to Respondent',
                'The permitted case information for ' . ($case['case_number'] ?? ('case #' . $complaintId)) . ' was released to the respondent(s).',
                'cases/show.php?id=' . $complaintId
            );

            foreach (self::linkedRespondentAccounts($complaintId) as $account) {
                if ($selected !== null && !in_array((int) $account['account_id'], $selected, true)) {
                    continue;
                }
                Notification::createForUser(
                    (int) $account['account_id'],
                    'respondent_case_released',
                    'Case Forwarded to You',
                    'The SDRU has forwarded case ' . ($case['case_number'] ?? ('case #' . $complaintId)) . ' to you as a respondent. You may now review the permitted details and file your counter-statement.',
                    'respondent/case_show.php?id=' . $complaintId,
                    false
                );
            }

            return true;
        });
    }

    /* Whether a respondent invitation link (sent at $invitedAt) has expired. */
    public static function invitationIsExpired($invitedAt, $now = null): bool
    {
        $invitedAt = trim((string) $invitedAt);
        if ($invitedAt === '') return true;
        $sentTs = strtotime($invitedAt);
        if ($sentTs === false) return true;
        $now = $now === null ? time() : (int) $now;
        return ($now - $sentTs) > self::INVITATION_VALID_HOURS * 3600;
    }

    /* Single complaint_respondents link row for an account on a case, or null. */
    public static function respondentLink($complaintId, $accountId): ?array
    {
        return static::selectRow("SELECT r.*, c.case_number, c.status AS case_status, c.case_source
                FROM complaint_respondents r
                INNER JOIN complaints c ON c.complaint_id = r.complaint_id
                INNER JOIN accounts respondent_account
                    ON respondent_account.account_id = r.account_id
                    AND respondent_account.role IN ('student', 'employee', 'private-individual')
                    AND respondent_account.status = 'active'
                WHERE r.complaint_id = ? AND r.account_id = ? AND r.invitation_verified_at IS NOT NULL
                  AND (c.case_source IS NULL OR c.case_source <> 'Legacy')
                LIMIT 1", [(int) $complaintId, (int) $accountId]);
    }

    public static function isAccountRespondentForCase($complaintId, $accountId): bool
    {
        return self::respondentLink($complaintId, $accountId) !== null;
    }

    /* Every complaint_respondents row on a case with any linked account info. */
    public static function respondentsWithAccounts($complaintId): array
    {
        return static::selectRows('SELECT r.*, a.account_id AS linked_account_id, a.email AS account_email,
                       a.status AS account_status, a.role AS account_role,
                       a.first_name AS account_first_name, a.last_name AS account_last_name,
                       (a.account_id IS NOT NULL AND a.password_hash IS NULL) AS account_pending_activation
                FROM complaint_respondents r
                LEFT JOIN accounts a ON a.account_id = r.account_id
                WHERE r.complaint_id = ?
                ORDER BY r.respondent_id ASC', [(int) $complaintId]);
    }

    public static function respondentsWithAccountsForCases(array $complaintIds): array
    {
        $complaintIds = array_values(array_unique(array_filter(array_map('intval', $complaintIds), static fn (int $id): bool => $id > 0)));
        if (!$complaintIds) return [];

        $placeholders = implode(', ', array_fill(0, count($complaintIds), '?'));
        $rows = static::selectRows('SELECT r.*, a.account_id AS linked_account_id, a.email AS account_email,
                       a.status AS account_status, a.role AS account_role,
                       a.first_name AS account_first_name, a.last_name AS account_last_name,
                       (a.account_id IS NOT NULL AND a.password_hash IS NULL) AS account_pending_activation
                FROM complaint_respondents r
                LEFT JOIN accounts a ON a.account_id = r.account_id
                WHERE r.complaint_id IN (' . $placeholders . ')
                ORDER BY r.complaint_id ASC, r.respondent_id ASC', $complaintIds);
        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int) $row['complaint_id']][] = $row;
        }
        return $grouped;
    }

    /* All non-legacy cases an account is explicitly named as a respondent on.
     * Unreleased cases are returned so the respondent can see their assignment
     * state, but case contents remain protected by respondentReleased(). */
    public static function casesForRespondent($accountId): array
    {
        return static::selectRows("SELECT c.*, r.respondent_id, r.full_name AS respondent_display_name, r.released_at AS respondent_released_at,
                       (SELECT MAX(cs.updated_at)
                        FROM counter_statements cs
                        WHERE cs.complaint_id = c.complaint_id AND cs.respondent_id = r.respondent_id) AS counter_updated_at
                FROM complaints c
                INNER JOIN complaint_respondents r
                    ON r.complaint_id = c.complaint_id AND r.account_id = ?
                INNER JOIN accounts respondent_account
                    ON respondent_account.account_id = r.account_id
                    AND respondent_account.role IN ('student', 'employee', 'private-individual')
                    AND respondent_account.status = 'active'
                WHERE r.invitation_verified_at IS NOT NULL AND (c.case_source IS NULL OR c.case_source <> 'Legacy')
                ORDER BY c.created_at DESC", [(int) $accountId]);
    }

    /* Claim the respondent row only through its valid case-specific invitation. */
    public static function linkRespondent($complaintId, $respondentId, $accountId, $token): bool
    {
        $row = DB::table('complaint_respondents')->where('respondent_id', (int) $respondentId)->where('complaint_id', (int) $complaintId)->first();
        $account = DB::table('accounts')->where('account_id', (int) $accountId)->whereIn('role', ['student', 'employee', 'private-individual'])->where('status', 'active')->first();
        if (!$row || !$account || empty($row->invitation_token) || empty($row->invitation_email)
            || !hash_equals((string) $row->invitation_token, hash('sha256', (string) $token))
            || strtolower(trim((string) $account->email)) !== strtolower(trim((string) $row->invitation_email))
            || self::invitationIsExpired((string) $row->invited_at)) return false;
        $linked = DB::table('complaint_respondents')->where('respondent_id', (int) $respondentId)->where('complaint_id', (int) $complaintId)
            ->where('invitation_token', $row->invitation_token)
            ->update(['account_id' => (int) $accountId, 'invitation_token' => null, 'invitation_email' => null,
                'invited_at' => null, 'invitation_verified_at' => now()->format('Y-m-d H:i:s'), 'released_at' => null]) > 0;
        if ($linked) {
            DB::table('reformation_participants')->where('complaint_id', (int) $complaintId)
                ->where('participant_role', ReformationParticipant::RESPONDENT)->where('respondent_id', (int) $respondentId)
                ->update(['account_id' => (int) $accountId]);
        }
        return $linked;
    }

    /* Store only a token hash and bind it to the respondent's recorded email. */
    public static function storeRespondentInvitation($complaintId, $respondentId, $token): bool
    {
        $email = DB::table('complaint_respondents')->where('respondent_id', (int) $respondentId)->where('complaint_id', (int) $complaintId)->value('email');
        if (!filter_var((string) $email, FILTER_VALIDATE_EMAIL)) return false;
        return DB::table('complaint_respondents')->where('respondent_id', (int) $respondentId)->where('complaint_id', (int) $complaintId)
            ->update(['invitation_token' => hash('sha256', (string) $token), 'invitation_email' => strtolower(trim((string) $email)),
                'account_id' => null, 'released_at' => null, 'invited_at' => now()->format('Y-m-d H:i:s'), 'invitation_verified_at' => null]) > 0;
    }

    /* Clear invitation token once the respondent activates their account. */
    public static function clearRespondentInvitation($complaintId, $respondentId): bool
    {
        DB::table('complaint_respondents')->where('respondent_id', (int) $respondentId)->where('complaint_id', (int) $complaintId)
            ->update(['invitation_token' => null, 'invitation_email' => null]);
        return true;
    }

    /* Active linked respondent account IDs + emails for a case (non-legacy). */
    public static function linkedRespondentAccounts($complaintId): array
    {
        return static::selectRows("SELECT a.account_id, a.email, a.first_name, a.last_name, r.released_at
                FROM complaint_respondents r
                INNER JOIN accounts a ON a.account_id = r.account_id
                WHERE r.complaint_id = ? AND r.invitation_verified_at IS NOT NULL AND a.status = 'active' AND a.role IN ('student', 'employee', 'private-individual')
                ORDER BY r.respondent_id ASC", [(int) $complaintId]);
    }

    public static function resolveCase($complaintId, $remarks, $outcome, $actorAccountId): bool
    {
        $complaintId = (int) $complaintId;
        $case = self::findCase($complaintId);
        if (!$case) {
            return false;
        }

        return DB::transaction(function () use ($complaintId, $case, $remarks, $outcome, $actorAccountId) {
            $now = now()->format('Y-m-d H:i:s');
            $outcome = $outcome !== '' ? $outcome : null;
            DB::table('complaints')->where('complaint_id', $complaintId)->update(['status' => 'Resolved', 'outcome' => $outcome, 'updated_at' => $now]);

            $historyRemarks = $outcome ? trim($remarks . ($remarks ? "\n\n" : '') . 'Outcome: ' . $outcome) : $remarks;

            self::createHistory([
                'complaint_id' => $complaintId,
                'action' => 'Resolved',
                'previous_status' => $case['status'],
                'new_status' => 'Resolved',
                'remarks' => $historyRemarks,
                'revision_fields' => null,
                'assigned_coordinator_account_id' => null,
                'created_by_account_id' => $actorAccountId,
                'created_at' => $now,
            ]);

            self::notifyCaseStatusChanged($case, 'Resolved');

            return true;
        });
    }

    public static function escalateCase($complaintId, $remarks, $actorAccountId): bool
    {
        $complaintId = (int) $complaintId;
        $case = self::findCase($complaintId);
        if (!$case) {
            return false;
        }

        return DB::transaction(function () use ($complaintId, $case, $remarks, $actorAccountId) {
            $now = now()->format('Y-m-d H:i:s');
            DB::table('complaints')->where('complaint_id', $complaintId)->update(['status' => 'Escalated', 'updated_at' => $now]);

            self::createHistory([
                'complaint_id' => $complaintId,
                'action' => 'Escalated Case',
                'previous_status' => $case['status'],
                'new_status' => 'Escalated',
                'remarks' => $remarks,
                'revision_fields' => null,
                'assigned_coordinator_account_id' => null,
                'created_by_account_id' => $actorAccountId,
                'created_at' => $now,
            ]);

            self::notifyCaseStatusChanged($case, 'Escalated');

            return true;
        });
    }

    /**
     * The SDRU decision a complainant must see when their case is Returned for
     * Revision or Rejected: action, date, official remarks and next step. Internal
     * notes are never included. A historical rejection without official remarks
     * shows none (its notes were not written for the complainant).
     */
    public static function latestDecision(array $case): ?array
    {
        $status = (string) ($case['status'] ?? '');
        if (!in_array($status, ['Returned for Revision', 'Rejected'], true)) return null;
        $row = static::selectRow("SELECT history_id, new_status, remarks, official_remarks, revision_fields, created_at
                FROM case_history WHERE complaint_id = ? AND new_status = ? ORDER BY created_at DESC, history_id DESC LIMIT 1",
            [(int) $case['complaint_id'], $status]);
        if (!$row) return null;
        $official = $row['official_remarks'] ?? ($status === 'Returned for Revision' ? $row['remarks'] : null);
        $fields = json_decode((string) ($row['revision_fields'] ?? ''), true);

        return [
            'action' => $status,
            'date' => $row['created_at'],
            'remarks' => trim((string) $official),
            'fields' => is_array($fields) ? $fields : [],
            'next_step' => $status === 'Returned for Revision'
                ? 'Correct the items listed below, then resubmit your complaint. Your earlier submission is kept on record.'
                : 'This complaint will not proceed. You may contact the SDRU office if you have questions about this decision.',
        ];
    }
    public static function getLatestRevisionRequest($complaintId): ?array
    {
        $request = static::selectRow("SELECT h.*, actor.first_name AS actor_first_name, actor.last_name AS actor_last_name,
                       actor.role AS actor_role
                FROM case_history h
                LEFT JOIN accounts actor ON h.created_by_account_id = actor.account_id
                WHERE h.complaint_id = ? AND h.new_status = 'Returned for Revision'
                  -- Entries recorded while the case is already returned (e.g. the complainant linking an account) are not the request.
                  AND NOT (h.previous_status <=> 'Returned for Revision' AND h.revision_fields IS NULL)
                ORDER BY h.created_at DESC, h.history_id DESC
                LIMIT 1", [(int) $complaintId]);

        if ($request) {
            $decoded = json_decode((string) ($request['revision_fields'] ?? ''), true);
            $request['revision_fields'] = is_array($decoded) ? $decoded : [];
            // The user-facing reason. Older returns stored it in `remarks`;
            // newer returns store it in `official_remarks`.
            $request['remarks'] = $request['official_remarks'] ?? $request['remarks'];
        }

        return $request;
    }

    public static function getLatestRevisionSubmission($complaintId): ?array
    {
        $submission = static::selectRow("SELECT h.*, actor.first_name AS actor_first_name, actor.last_name AS actor_last_name
                FROM case_history h
                LEFT JOIN accounts actor ON h.created_by_account_id = actor.account_id
                WHERE h.complaint_id = ? AND h.action = 'Submitted Revised Complaint'
                ORDER BY h.created_at DESC, h.history_id DESC
                LIMIT 1", [(int) $complaintId]);

        if ($submission) {
            $decoded = json_decode((string) ($submission['revision_fields'] ?? ''), true);
            $submission['revision_fields'] = is_array($decoded) ? $decoded : [];
        }

        return $submission;
    }

    public static function assignCoordinator($complaintId, $coordinatorAccountId, $remarks, $actorAccountId): bool
    {
        $case = self::findCase($complaintId);
        if (!$case) {
            return false;
        }

        return DB::transaction(function () use ($complaintId, $case, $coordinatorAccountId, $remarks, $actorAccountId) {
            $now = now()->format('Y-m-d H:i:s');
            // Assigning a coordinator to a submitted complaint is the Head's verification. It does
            // not start the investigation: the assigned coordinator does that (startInvestigation()).
            $verifying = ($case['status'] ?? '') === self::STATUS_SUBMITTED;
            $newStatus = $verifying ? self::STATUS_VERIFIED : $case['status'];
            DB::table('complaints')->where('complaint_id', (int) $complaintId)
                ->update(['assigned_coordinator_account_id' => (int) $coordinatorAccountId, 'status' => $newStatus, 'updated_at' => $now]);

            if ($verifying) {
                self::createHistory([
                    'complaint_id' => $complaintId,
                    'action' => 'Complaint Verified',
                    'previous_status' => $case['status'],
                    'new_status' => $newStatus,
                    'remarks' => 'The SDRU Head verified the complaint and assigned a discipline coordinator.',
                    'assigned_coordinator_account_id' => null,
                    'created_by_account_id' => $actorAccountId,
                    'created_at' => $now,
                ]);
            }

            self::createHistory([
                'complaint_id' => $complaintId,
                'action' => 'Assigned Coordinator',
                'previous_status' => $newStatus,
                'new_status' => $newStatus,
                'remarks' => $remarks,
                'assigned_coordinator_account_id' => $coordinatorAccountId,
                'created_by_account_id' => $actorAccountId,
                'created_at' => $now,
            ]);

            if ($verifying) {
                self::notifyCaseStatusChanged($case, $newStatus);
            }

            Notification::createForUser(
                (int) $coordinatorAccountId,
                'coordinator_assigned',
                'Case Assigned',
                'You were assigned as coordinator for case ' . $case['case_number'] . '.',
                'cases/show.php?id=' . $complaintId
            );

            return true;
        });
    }

    /**
     * The assigned discipline coordinator starts the investigation: Verified -> Under Investigation,
     * recording who started it and when. Only succeeds once (the update is conditional on the case
     * still being Verified and assigned to this coordinator), so repeated requests change nothing.
     */
    public static function startInvestigation($complaintId, $coordinatorAccountId): bool
    {
        $case = self::findCase($complaintId);
        if (!$case) return false;

        return DB::transaction(function () use ($complaintId, $case, $coordinatorAccountId) {
            $now = now()->format('Y-m-d H:i:s');
            $updated = DB::table('complaints')
                ->where('complaint_id', (int) $complaintId)
                ->where('status', self::STATUS_VERIFIED)
                ->where('assigned_coordinator_account_id', (int) $coordinatorAccountId)
                ->update([
                    'status' => 'Under Investigation',
                    'investigation_started_at' => $now,
                    'investigation_started_by_account_id' => (int) $coordinatorAccountId,
                    'updated_at' => $now,
                ]);
            if ($updated !== 1) return false;

            self::createHistory([
                'complaint_id' => $complaintId,
                'action' => 'Investigation Started',
                'previous_status' => self::STATUS_VERIFIED,
                'new_status' => 'Under Investigation',
                'remarks' => 'The assigned discipline coordinator started the investigation.',
                'assigned_coordinator_account_id' => (int) $coordinatorAccountId,
                'created_by_account_id' => (int) $coordinatorAccountId,
                'created_at' => $now,
            ]);
            self::notifyCaseStatusChanged($case, 'Under Investigation');

            return true;
        });
    }

    /**
     * Assigns reformation: the coordinator and the participants the Head selected.
     * The case becomes "For Reformation"; only the coordinator's Start Reformation
     * moves it to "Reformation in Progress". Only the coordinator and the selected
     * participants are notified.
     */
    public static function assignReformationCoordinator($complaintId, $coordinatorAccountId, $remarks, $actorAccountId, array $participants = []): bool
    {
        $case = self::findCase($complaintId);
        if (!$case) {
            return false;
        }

        return DB::transaction(function () use ($complaintId, $case, $coordinatorAccountId, $remarks, $actorAccountId, $participants) {
            $now = now()->format('Y-m-d H:i:s');
            ReformationParticipant::saveSelection((int) $complaintId, $participants, (int) $actorAccountId, $now);
            DB::table('complaints')->where('complaint_id', (int) $complaintId)->update([
                'status' => 'For Reformation',
                'reformation_decision' => 'required',
                'assigned_reformation_coordinator_account_id' => (int) $coordinatorAccountId,
                'reformation_started_at' => null,
                'reformation_referred_at' => $now,
                'reformation_completed_at' => null,
                'updated_at' => $now,
            ]);

            self::createHistory([
                'complaint_id' => $complaintId,
                'action' => 'Assigned Reformation Coordinator',
                'previous_status' => $case['status'],
                'new_status' => 'For Reformation',
                'remarks' => trim(((string) $remarks) . ($participants ? ' Participants: ' . implode(', ', array_map(fn ($p) => $p['full_name'] . ' (' . $p['participant_role'] . ')', $participants)) . '.' : '')),
                'assigned_coordinator_account_id' => null,
                'reformation_coordinator_account_id' => $coordinatorAccountId,
                'created_by_account_id' => $actorAccountId,
                'created_at' => $now,
            ]);

            Notification::createForUser(
                (int) $coordinatorAccountId,
                'reformation_assigned',
                'Reformation Case Assigned',
                'You were assigned as the reformation coordinator for case ' . $case['case_number'] . '.',
                'cases/show.php?id=' . $complaintId
            );
            // Only the selected participants hear about it, each about their own reformation.
            foreach ($participants as $participant) {
                if (empty($participant['account_id'])) continue;
                Notification::createForUser((int) $participant['account_id'], 'reformation_participant_assigned', 'Reformation Program',
                    'You are included in the reformation program for case ' . $case['case_number'] . '. The assigned reformation coordinator will contact you about your sessions.',
                    $participant['participant_role'] === ReformationParticipant::RESPONDENT ? 'respondent/case_show.php?id=' . $complaintId : self::caseDetailLink((int) $complaintId));
            }

            return true;
        });
    }

    /** The Head decided that no one needs reformation: the resolved case can proceed toward archival. */
    public static function markNoReformation($complaintId, $remarks, $actorAccountId): bool
    {
        $case = self::findCase($complaintId);
        if (!$case || ($case['status'] ?? '') !== 'Resolved') return false;

        return DB::transaction(function () use ($complaintId, $case, $remarks, $actorAccountId) {
            $now = now()->format('Y-m-d H:i:s');
            DB::table('complaints')->where('complaint_id', (int) $complaintId)->update(['reformation_decision' => 'none', 'updated_at' => $now]);
            self::createHistory([
                'complaint_id' => (int) $complaintId, 'action' => 'No Reformation Required', 'previous_status' => $case['status'], 'new_status' => $case['status'],
                'remarks' => trim((string) $remarks) !== '' ? trim((string) $remarks) : 'The SDRU head determined that no reformation is required. The case may proceed to archival.',
                'assigned_coordinator_account_id' => null, 'created_by_account_id' => (int) $actorAccountId, 'created_at' => $now,
            ]);

            return true;
        });
    }

    public static function startReformation($complaintId, $actorAccountId): bool
    {
        $case = self::findCase((int) $complaintId);
        if (!$case || empty($case['assigned_reformation_coordinator_account_id'])) return false;
        if (!empty($case['reformation_started_at'])) return true;

        return DB::transaction(function () use ($complaintId, $case, $actorAccountId) {
            $now = now()->format('Y-m-d H:i:s');
            DB::table('complaints')->where('complaint_id', (int) $complaintId)->whereNull('reformation_started_at')
                ->update(['reformation_started_at' => $now, 'status' => 'Reformation in Progress', 'updated_at' => $now]);
            // Participants stay Pending: each one becomes Ongoing only with their own first session (ReformationParticipant::recordProgress).

            self::createHistory([
                'complaint_id' => (int) $complaintId,
                'action' => 'Reformation Started',
                'previous_status' => $case['status'],
                'new_status' => 'Reformation in Progress',
                'remarks' => 'The assigned reformation coordinator started the reformation process.',
                'reformation_coordinator_account_id' => $case['assigned_reformation_coordinator_account_id'],
                'created_by_account_id' => (int) $actorAccountId,
                'created_at' => $now,
            ]);

            return true;
        });
    }

    public static function markReformationCompleted($complaintId, $actorAccountId, ?string $remarks = null): bool
    {
        $complaintId = (int) $complaintId;
        $case = self::findCase($complaintId);
        if (!$case) {
            return false;
        }

        return DB::transaction(function () use ($complaintId, $case, $actorAccountId, $remarks) {
            $now = now()->format('Y-m-d H:i:s');
            DB::table('complaints')->where('complaint_id', $complaintId)
                ->update(['status' => 'Reformation Completed', 'reformation_completed_at' => $now, 'updated_at' => $now]);

            self::createHistory([
                'complaint_id' => $complaintId,
                'action' => 'Reformation Completed',
                'previous_status' => $case['status'],
                'new_status' => 'Reformation Completed',
                'remarks' => $remarks !== null && trim($remarks) !== '' ? trim($remarks) : null,
                'assigned_coordinator_account_id' => null,
                'reformation_coordinator_account_id' => $case['assigned_reformation_coordinator_account_id'] ?? null,
                'created_by_account_id' => $actorAccountId,
                'created_at' => $now,
            ]);

            Notification::createForUser(
                (int) $case['submitted_by_account_id'],
                'reformation_completed',
                'Reformation Completed',
                'The reformation for case ' . $case['case_number'] . ' has been completed.',
                self::caseDetailLink($complaintId)
            );

            Notification::createForHeads(
                'reformation_completed',
                'Reformation Completed',
                'The reformation for case ' . $case['case_number'] . ' has been completed.',
                'cases/show.php?id=' . $complaintId
            );

            return true;
        });
    }

    public static function classifyCase($complaintId, $classification, $remarks, $actorAccountId): bool
    {
        $complaintId = (int) $complaintId;
        $case = self::findCase($complaintId);
        if (!$case) {
            return false;
        }

        return DB::transaction(function () use ($complaintId, $case, $classification, $remarks, $actorAccountId) {
            $now = now()->format('Y-m-d H:i:s');
            DB::table('complaints')->where('complaint_id', $complaintId)->update(['case_classification' => $classification, 'updated_at' => $now]);

            self::createHistory([
                'complaint_id' => $complaintId,
                'action' => 'Case Classification',
                'previous_status' => $case['status'],
                'new_status' => $case['status'],
                'remarks' => $remarks,
                'assigned_coordinator_account_id' => null,
                'created_by_account_id' => $actorAccountId,
                'created_at' => $now,
            ]);

            return true;
        });
    }

    public static function createHistory(array $data): void
    {
        try {
            DB::table('case_history')->insert($data);
        } catch (Throwable $exception) {
            throw new Exception('Error executing statement: ' . $exception->getMessage(), 0, $exception);
        }
    }

    private static function actionFromStatus($status): string
    {
        return match ($status) {
            self::STATUS_SUBMITTED => 'Complaint Submitted',
            self::STATUS_VERIFIED => 'Complaint Verified',
            'Under Investigation' => 'Under Investigation',
            'Returned for Revision' => 'Returned for Revision',
            'Rejected' => 'Rejected Complaint',
            'Resolved' => 'Resolved Case',
            'For Reformation' => 'For Reformation',
            'Reformation in Progress' => 'Reformation in Progress',
            self::STATUS_AWAITING_REFORMATION_APPROVAL => 'Awaiting Reformation Approval',
            'Reformation Completed' => 'Reformation Completed',
            'Escalated' => 'Escalated Case',
            'Archived' => 'Archived Case',
            'Unarchived' => 'Unarchived Case',
            default => 'Updated Status',
        };
    }

    /* Moves a reformation case between "Reformation in Progress" and "Awaiting Reformation Approval" (the
     * coordinator forwards the report / the Head returns it), only from the expected status, with one history
     * entry and the usual status notifications. */
    public static function setReformationReviewStatus($complaintId, string $fromStatus, string $newStatus, string $historyAction, $remarks, $actorAccountId): bool
    {
        $complaintId = (int) $complaintId;
        $case = self::findCase($complaintId);
        if (!$case || ($case['status'] ?? '') !== $fromStatus) return false;

        return DB::transaction(function () use ($complaintId, $case, $fromStatus, $newStatus, $historyAction, $remarks, $actorAccountId) {
            $now = now()->format('Y-m-d H:i:s');
            $updated = DB::table('complaints')->where('complaint_id', $complaintId)->where('status', $fromStatus)
                ->update(['status' => $newStatus, 'updated_at' => $now]);
            if (!$updated) return false;

            self::createHistory([
                'complaint_id' => $complaintId,
                'action' => $historyAction,
                'previous_status' => $fromStatus,
                'new_status' => $newStatus,
                'remarks' => $remarks !== null && trim((string) $remarks) !== '' ? trim((string) $remarks) : null,
                'reformation_coordinator_account_id' => $case['assigned_reformation_coordinator_account_id'] ?? null,
                'created_by_account_id' => (int) $actorAccountId > 0 ? (int) $actorAccountId : null,
                'created_at' => $now,
            ]);
            self::notifyCaseStatusChanged($case, $newStatus);

            return true;
        });
    }

    /* Reformation cases due for automatic archiving: completed (Head-approved) on a calendar day at least
     * REFORMATION_AUTO_ARCHIVE_DAYS before today, with nothing still open on them: no pending approval, no
     * scheduled hearing, no counter-statement returned for revision, and not unarchived again after completion. */
    private static function autoArchiveEligibleSql(): string
    {
        return "SELECT c.complaint_id FROM complaints c
                WHERE c.status = 'Reformation Completed'
                  AND c.reformation_completed_at IS NOT NULL AND c.reformation_completed_at < ?
                  AND COALESCE(c.case_source, 'Online Submission') <> 'Legacy'
                  AND NOT EXISTS (SELECT 1 FROM case_approvals a WHERE a.complaint_id = c.complaint_id AND a.status = 'Pending')
                  AND NOT EXISTS (SELECT 1 FROM hearings h WHERE h.complaint_id = c.complaint_id AND h.status = 'Scheduled')
                  AND NOT EXISTS (SELECT 1 FROM counter_statements cs WHERE cs.complaint_id = c.complaint_id AND cs.status = 'Draft' AND cs.revision_requested_at IS NOT NULL)
                  AND NOT EXISTS (SELECT 1 FROM case_history ch WHERE ch.complaint_id = c.complaint_id AND ch.action = 'Unarchived Case' AND ch.created_at >= c.reformation_completed_at)";
    }

    /**
     * Archives completed reformation cases REFORMATION_AUTO_ARCHIVE_DAYS calendar days after the SDRU Head's
     * approval, in the application timezone (approved on day D -> archived from 00:00 of D + 7). Only the status
     * changes: records, evidence, reports and history are kept; a history entry, notifications and an audit
     * entry are written. Idempotent: each case is re-checked under a row lock and archived at most once.
     * Returns the archived case numbers.
     */
    public static function autoArchiveCompletedReformations(?\DateTimeInterface $now = null): array
    {
        $timezone = (string) config('app.timezone');
        $now = $now ? Carbon::instance($now)->setTimezone($timezone) : now($timezone);
        $cutoff = $now->copy()->startOfDay()->subDays(self::REFORMATION_AUTO_ARCHIVE_DAYS - 1)->format('Y-m-d H:i:s');
        $remarks = 'Archived automatically ' . self::REFORMATION_AUTO_ARCHIVE_DAYS . ' days after the SDRU Head approved the reformation.';

        $archived = [];
        foreach (DB::select(self::autoArchiveEligibleSql(), [$cutoff]) as $row) {
            $complaintId = (int) $row->complaint_id;
            $case = DB::transaction(function () use ($complaintId, $cutoff, $now, $remarks) {
                DB::table('complaints')->where('complaint_id', $complaintId)->lockForUpdate()->first();
                if (!DB::select(self::autoArchiveEligibleSql() . ' AND c.complaint_id = ?', [$cutoff, $complaintId])) return null;
                $case = self::findCase($complaintId);
                $timestamp = $now->format('Y-m-d H:i:s');
                if (!DB::table('complaints')->where('complaint_id', $complaintId)->where('status', 'Reformation Completed')
                        ->update(['status' => 'Archived', 'updated_at' => $timestamp])) return null;

                self::createHistory([
                    'complaint_id' => $complaintId,
                    'action' => self::actionFromStatus('Archived'),
                    'previous_status' => 'Reformation Completed',
                    'new_status' => 'Archived',
                    'remarks' => $remarks,
                    'reformation_coordinator_account_id' => $case['assigned_reformation_coordinator_account_id'] ?? null,
                    'created_by_account_id' => null,
                    'created_at' => $timestamp,
                ]);
                self::notifyCaseStatusChanged($case, 'Archived');

                return $case;
            });
            if (!$case) continue;

            AuditLog::record(null, 'Case Archival', 'Automatically archived case ' . $case['case_number'] . ': ' . $remarks);
            $archived[] = (string) $case['case_number'];
        }

        return $archived;
    }

    public static function unarchiveCase($complaintId, $remarks, $actorAccountId): bool
    {
        $complaintId = (int) $complaintId;
        $case = self::findCase($complaintId);
        if (!$case || ($case['status'] ?? '') !== 'Archived') {
            return false;
        }

        // The status the case had when it was archived: the latest transition INTO Archived (activity
        // recorded while already archived has previous_status = Archived and is skipped).
        $historyRow = static::selectRow("SELECT previous_status FROM case_history WHERE complaint_id = ? AND new_status = 'Archived'
                  AND NOT (previous_status <=> 'Archived')
                ORDER BY created_at DESC, history_id DESC LIMIT 1", [$complaintId]);

        // Every status that can be archived (see the archive action) can be restored.
        $previousStatus = $historyRow['previous_status'] ?? '';
        if (!in_array($previousStatus, ['Resolved', 'For Reformation', 'Reformation in Progress', 'Reformation Completed', 'Escalated', 'Rejected'], true)) {
            $previousStatus = 'Resolved';
        }

        return DB::transaction(function () use ($complaintId, $case, $previousStatus, $remarks, $actorAccountId) {
            $now = now()->format('Y-m-d H:i:s');
            DB::table('complaints')->where('complaint_id', $complaintId)->update(['status' => $previousStatus, 'updated_at' => $now]);

            self::createHistory([
                'complaint_id' => $complaintId,
                'action' => 'Unarchived Case',
                'previous_status' => $case['status'],
                'new_status' => $previousStatus,
                'remarks' => $remarks,
                'revision_fields' => null,
                'assigned_coordinator_account_id' => null,
                'created_by_account_id' => $actorAccountId,
                'created_at' => $now,
            ]);

            self::notifyCaseStatusChanged($case, $previousStatus);

            return true;
        });
    }

    // Digitized historical cases are served by the Legacy Cases module; every
    // other case keeps the student-facing details page.
    public static function caseDetailLink($complaintId): string
    {
        $complaintId = (int) $complaintId;
        $legacy = self::findLegacyCase($complaintId) !== null;
        return ($legacy ? 'legacy-cases/show.php' : 'complaints/case_details.php') . '?id=' . $complaintId;
    }

    private static function notifyCaseStatusChanged(array $case, $newStatus, ?string $officialRemarks = null): void
    {
        $type = $newStatus === 'Resolved' ? 'case_resolved' : 'case_status_updated';
        $title = match ($newStatus) {
            'Resolved' => 'Case Resolved',
            'Escalated' => 'Case Escalated',
            default => 'Case Status Updated',
        };

        Notification::createForUser(
            (int) $case['submitted_by_account_id'],
            $type,
            $title,
            'Case ' . $case['case_number'] . ' is now ' . self::statusLabel($newStatus, true) . '.'
                . ($officialRemarks !== null && trim($officialRemarks) !== '' ? ' SDRU remarks: ' . mb_strimwidth(trim($officialRemarks), 0, 300, '…') : '')
                . ($newStatus === 'Returned for Revision' ? ' Open the case to see what to correct and resubmit.' : ''),
            self::caseDetailLink((int) $case['complaint_id'])
        );

        self::notifyRespondentsOfCaseUpdate(
            (int) $case['complaint_id'],
            $case['case_number'],
            $type,
            $title,
            'Case ' . $case['case_number'] . ' status updated to ' . $newStatus . '.'
        );

        // Until a staff-assisted complainant links an account, the encoding
        // staff member is SDRU's point of contact with them (informational only;
        // revisions are made by the linked complainant).
        if (($case['case_source'] ?? '') === self::SOURCE_STAFF_ASSISTED
            && empty($case['submitted_by_account_id'])
            && (int) ($case['encoded_by_account_id'] ?? 0) > 0) {
            Notification::createForUser(
                (int) $case['encoded_by_account_id'],
                'case_status_updated',
                'Encoded Complaint Status Updated',
                'Case ' . $case['case_number'] . ' is now ' . self::statusLabel($newStatus) . '. The complainant has no linked DARIS account; please inform them directly if needed.',
                'cases/show.php?id=' . (int) $case['complaint_id']
            );
        }
    }

    private static function notifyRespondentsOfCaseUpdate($complaintId, $caseNumber, $type, $title, $message): void
    {
        try {
            if (!self::respondentReleased($complaintId)) return;
            foreach (self::linkedRespondentAccounts($complaintId) as $account) {
                if (empty($account['released_at'])) continue;
                Notification::createForUser((int) $account['account_id'], $type, $title, $message, 'respondent/case_show.php?id=' . $complaintId);
            }
        } catch (Throwable) {
        }
    }

    /* Case status timeline for a respondent: only status-change events and the
     * respondent's own activity. Never exposes internal notes/remarks. */
    public static function respondentHistory($complaintId, $respondentAccountId): array
    {
        $allowedActions = [
            'Under Investigation',
            'Investigation Started',
            'Returned for Revision',
            'Rejected Complaint',
            'Resolved Case',
            'Escalated Case',
            'Archived Case',
            'Unarchived Case',
            'Reformation in Progress',
            'Reformation Completed',
            'Counter-Statement Submitted',
            'Counter-Statement Updated',
            'Respondent Account Activated',
            'Forwarded to Respondent',
        ];

        $timeline = [];
        foreach (self::getHistory($complaintId) as $row) {
            $isOwnAction = (int) $row['created_by_account_id'] === (int) $respondentAccountId;
            if (!$isOwnAction && !in_array($row['action'], $allowedActions, true)) {
                continue;
            }
            $timeline[] = [
                'action' => $row['action'],
                'new_status' => $row['new_status'],
                'created_at' => $row['created_at'],
                'is_own_action' => $isOwnAction,
            ];
        }

        return $timeline;
    }

    /* Activity visible to staff (and, for respondent-triggered actions, to the
     * respondent themselves), written to case_history. */
    public static function recordCaseActivity($complaintId, $action, $remarks, $actorAccountId): bool
    {
        $case = self::findCase($complaintId);
        if (!$case) return false;

        self::createHistory([
            'complaint_id' => $complaintId,
            'action' => $action,
            'previous_status' => $case['status'],
            'new_status' => $case['status'],
            'remarks' => $remarks,
            'revision_fields' => null,
            'assigned_coordinator_account_id' => null,
            'created_by_account_id' => $actorAccountId,
            'created_at' => now()->format('Y-m-d H:i:s'),
        ]);

        return true;
    }
}
