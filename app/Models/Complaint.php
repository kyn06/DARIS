<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Complaint extends Model
{
    protected $table = 'complaints';

    protected $primaryKey = 'complaint_id';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'case_number', 'complaint_title', 'submitted_by_account_id',
        'complainant_name', 'complainant_gender', 'complainant_age', 'complainant_address',
        'complainant_type', 'complainant_relationship', 'complainant_employee_no',
        'complainant_department', 'complainant_position', 'complainant_affiliation',
        'complainant_purpose', 'complainant_student_no', 'complainant_email',
        'complainant_contact', 'complainant_college', 'complainant_course',
        'complainant_year_level', 'complainant_section', 'complainant_course_year',
        'case_classification', 'incident_datetime', 'incident_location', 'complaint_details',
        'status', 'migration_review_status', 'respondent_released_at',
        'respondent_released_by_account_id', 'respondent_visibility',
        'assigned_coordinator_account_id', 'assigned_reformation_coordinator_account_id',
        'reformation_started_at', 'reformation_referred_at', 'reformation_completed_at',
        'submitted_at', 'case_source', 'original_case_date', 'legacy_outcome',
        'action_taken', 'resolution_date', 'remarks_notes', 'legacy_entry_source', 'outcome',
    ];

    protected function casts(): array
    {
        return [
            'complainant_age' => 'integer',
            'incident_datetime' => 'datetime',
            'respondent_released_at' => 'datetime',
            'reformation_started_at' => 'datetime',
            'reformation_referred_at' => 'datetime',
            'reformation_completed_at' => 'datetime',
            'submitted_at' => 'datetime',
            'original_case_date' => 'date',
            'resolution_date' => 'date',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public static function forStudent($accountId, $limit = 5, array $filters = [], $offset = 0)
    {
        $query = static::studentQuery($accountId, $filters)
            ->leftJoin('accounts as coordinator', 'complaints.assigned_coordinator_account_id', '=', 'coordinator.account_id')
            ->select('complaints.*', 'coordinator.first_name as coordinator_first_name',
                'coordinator.last_name as coordinator_last_name', 'coordinator.role as coordinator_role');

        match ($filters['sort'] ?? 'newest') {
            'oldest' => $query->orderBy('complaints.submitted_at')->orderBy('complaints.complaint_id'),
            'updated' => $query->orderByDesc('complaints.updated_at')->orderByDesc('complaints.complaint_id'),
            default => $query->orderByDesc('complaints.submitted_at')->orderByDesc('complaints.complaint_id'),
        };

        return $query->offset(max(0, (int) $offset))->limit(max(0, (int) $limit))->get();
    }

    public static function countForStudent($accountId, array $filters = []): int
    {
        return static::studentQuery($accountId, $filters)->count();
    }

    public static function summaryForStudent($accountId): array
    {
        $row = static::query()->where('submitted_by_account_id', $accountId)
            ->selectRaw('COUNT(*) AS total_complaints')
            ->selectRaw("SUM(CASE WHEN status IN ('Under Investigation', 'Returned for Revision') THEN 1 ELSE 0 END) AS pending_cases")
            ->selectRaw("SUM(CASE WHEN (status = 'Under Investigation' OR assigned_coordinator_account_id IS NOT NULL) AND status NOT IN ('Resolved', 'Reformation in Progress', 'Reformation Completed') THEN 1 ELSE 0 END) AS ongoing_cases")
            ->selectRaw("SUM(CASE WHEN status IN ('Resolved', 'Reformation in Progress', 'Reformation Completed') THEN 1 ELSE 0 END) AS resolved_cases")
            ->first();

        return [
            'total_complaints' => (int) ($row->total_complaints ?? 0),
            'pending_cases' => (int) ($row->pending_cases ?? 0),
            'ongoing_cases' => (int) ($row->ongoing_cases ?? 0),
            'resolved_cases' => (int) ($row->resolved_cases ?? 0),
        ];
    }

    public static function findForStudent($complaintId, $accountId): ?object
    {
        return static::query()
            ->leftJoin('accounts as coordinator', 'complaints.assigned_coordinator_account_id', '=', 'coordinator.account_id')
            ->where('complaints.complaint_id', $complaintId)
            ->where('complaints.submitted_by_account_id', $accountId)
            ->select('complaints.*', 'coordinator.first_name as coordinator_first_name',
                'coordinator.last_name as coordinator_last_name', 'coordinator.role as coordinator_role')
            ->first();
    }

    public static function hearingsForStudent($accountId, $limit = 5)
    {
        return DB::table('hearings as h')
            ->join('complaints as c', 'h.complaint_id', '=', 'c.complaint_id')
            ->leftJoin('accounts as coordinator', 'c.assigned_coordinator_account_id', '=', 'coordinator.account_id')
            ->where('c.submitted_by_account_id', $accountId)
            ->where('h.status', 'Scheduled')
            ->where('h.hearing_datetime', '>=', now())
            ->orderBy('h.hearing_datetime')
            ->limit(max(0, (int) $limit))
            ->select('h.*', 'c.case_number', 'coordinator.first_name as coordinator_first_name',
                'coordinator.last_name as coordinator_last_name')
            ->get();
    }

    public static function hearingsForStudentCase($complaintId, $accountId)
    {
        return DB::table('hearings as h')
            ->join('complaints as c', 'h.complaint_id', '=', 'c.complaint_id')
            ->leftJoin('accounts as coordinator', 'c.assigned_coordinator_account_id', '=', 'coordinator.account_id')
            ->where('h.complaint_id', $complaintId)
            ->where('c.submitted_by_account_id', $accountId)
            ->orderByDesc('h.hearing_datetime')
            ->select('h.*', 'coordinator.first_name as coordinator_first_name',
                'coordinator.last_name as coordinator_last_name')
            ->get();
    }

    private static function studentQuery($accountId, array $filters = []): Builder
    {
        return static::query()->where('submitted_by_account_id', $accountId)
            ->when($filters['case_number'] ?? null, fn (Builder $q, $v) => $q->where('case_number', 'like', '%' . $v . '%'))
            ->when($filters['status'] ?? null, fn (Builder $q, $v) => $q->where('status', $v))
            ->when($filters['classification'] ?? null, fn (Builder $q, $v) => $q->where('case_classification', $v))
            ->when($filters['date_from'] ?? null, fn (Builder $q, $v) => $q->where('submitted_at', '>=', $v . ' 00:00:00'))
            ->when($filters['date_to'] ?? null, fn (Builder $q, $v) => $q->where('submitted_at', '<=', $v . ' 23:59:59'))
            ->when($filters['academic_year'] ?? null, fn (Builder $q, $v) => $q->whereYear('submitted_at', (int) $v));
    }

    public static function createComplaint(array $complaint, array $respondents, array $witnesses, array $evidenceFiles): self
    {
        $dateKey = Carbon::now()->format('Ymd');
        $lockName = 'sicms_case_number_' . $dateKey;
        $lock = DB::selectOne('SELECT GET_LOCK(?, 10) AS acquired', [$lockName]);

        if ((int) ($lock->acquired ?? 0) !== 1) {
            throw new RuntimeException('Unable to allocate a case number. Please try again.');
        }

        try {
            return DB::transaction(function () use ($complaint, $respondents, $witnesses, $evidenceFiles, $dateKey) {
                $prefix = 'SDRU-' . $dateKey . '-';
                $lastSequence = (int) DB::table('complaints')
                    ->where('case_number', 'like', $prefix . '%')
                    ->whereRaw("case_number REGEXP '^SDRU-[0-9]{8}-[0-9]{4}$'")
                    ->max(DB::raw('CAST(RIGHT(case_number, 4) AS UNSIGNED)'));

                if ($lastSequence >= 9999) {
                    throw new RuntimeException('The daily case number limit has been reached.');
                }

                $complaint['case_number'] = $prefix . str_pad((string) ($lastSequence + 1), 4, '0', STR_PAD_LEFT);
                $created = static::query()->create($complaint);
                $now = now();

                foreach ($respondents as $respondent) {
                    DB::table('complaint_respondents')->insert(array_merge(array_intersect_key($respondent, array_flip([
                        'respondent_type', 'full_name', 'gender', 'age', 'student_no', 'employee_no', 'college',
                        'office_department', 'course_year', 'position', 'affiliation', 'contact_info', 'email', 'address', 'details',
                    ])), [
                        'complaint_id' => $created->getKey(), 'gender' => $respondent['gender'] ?? '', 'age' => $respondent['age'] ?? null,
                        'created_at' => $now,
                        'email' => $respondent['email'] ?? '', 'address' => $respondent['address'] ?? '',
                    ]));
                }

                foreach ($witnesses as $witness) {
                    DB::table('complaint_witnesses')->insert(array_merge(array_intersect_key($witness, array_flip([
                        'person_type', 'full_name', 'gender', 'age', 'student_no', 'contact_info', 'email', 'address',
                        'statement', 'employee_no', 'college', 'office_department', 'position', 'affiliation', 'course_year',
                    ])), [
                        'complaint_id' => $created->getKey(), 'gender' => $witness['gender'] ?? '',
                        'age' => $witness['age'] ?? null, 'email' => $witness['email'] ?? '',
                        'address' => $witness['address'] ?? '', 'affiliation' => $witness['affiliation'] ?? '',
                        'created_at' => $now,
                    ]));
                }

                foreach ($evidenceFiles as $file) {
                    DB::table('complaint_evidence')->insert(array_merge(array_intersect_key($file, array_flip([
                        'original_filename', 'stored_filename', 'file_path', 'mime_type', 'file_size',
                    ])), [
                        'complaint_id' => $created->getKey(), 'uploaded_at' => $now,
                    ]));
                }

                return $created;
            });
        } finally {
            DB::selectOne('SELECT RELEASE_LOCK(?)', [$lockName]);
        }
    }

    public static function submitRevision($complaintId, $accountId, array $updates, ?array $respondents, ?array $witnesses, array $evidenceFiles, array $removeEvidenceIds): array
    {
        return DB::transaction(function () use ($complaintId, $accountId, $updates, $respondents, $witnesses, $evidenceFiles, $removeEvidenceIds) {
            $case = static::query()->whereKey($complaintId)
                ->where('submitted_by_account_id', $accountId)
                ->lockForUpdate()->first();

            if (!$case || $case->status !== 'Returned for Revision') {
                throw new RuntimeException('This complaint is not available for revision.');
            }

            $request = DB::table('case_history')->where('complaint_id', $complaintId)
                ->where('new_status', 'Returned for Revision')
                ->orderByDesc('created_at')->orderByDesc('history_id')->first();
            $requestedFields = json_decode((string) ($request->revision_fields ?? ''), true);
            $requestedFields = is_array($requestedFields) ? $requestedFields : [];
            $revisedFields = [];

            foreach (['complaint_details', 'incident_location'] as $field) {
                if (in_array($field, $requestedFields, true) && array_key_exists($field, $updates)
                    && trim((string) $updates[$field]) !== trim((string) $case->{$field})) {
                    $revisedFields[] = $field;
                }
            }

            $oldIncident = $case->incident_datetime ? Carbon::parse($case->incident_datetime) : null;
            $incidentValue = $updates['incident_datetime'] ?? $case->incident_datetime;
            $newIncident = $incidentValue ? Carbon::parse($incidentValue) : null;
            if (in_array('incident_date', $requestedFields, true) && $oldIncident?->toDateString() !== $newIncident?->toDateString()) {
                $revisedFields[] = 'incident_date';
            }
            if (in_array('incident_time', $requestedFields, true) && $oldIncident?->format('H:i') !== $newIncident?->format('H:i')) {
                $revisedFields[] = 'incident_time';
            }

            if ($respondents !== null && in_array('respondents', $requestedFields, true)
                && static::peopleChanged($respondents, DB::table('complaint_respondents')->where('complaint_id', $complaintId)->get()->map(fn ($r) => (array) $r)->all())) {
                $revisedFields[] = 'respondents';
            }
            if ($witnesses !== null && in_array('witnesses', $requestedFields, true)
                && static::peopleChanged($witnesses, DB::table('complaint_witnesses')->where('complaint_id', $complaintId)->get()->map(fn ($r) => (array) $r)->all())) {
                $revisedFields[] = 'witnesses';
            }
            if (in_array('evidence', $requestedFields, true) && ($removeEvidenceIds || $evidenceFiles)) {
                $revisedFields[] = 'evidence';
            }

            $case->fill($updates);
            $case->status = 'Under Investigation';
            $case->save();

            if ($respondents !== null) {
                static::replacePeople('complaint_respondents', $complaintId, $respondents, [
                    'respondent_type', 'full_name', 'gender', 'age', 'student_no', 'employee_no', 'college',
                    'office_department', 'course_year', 'position', 'affiliation', 'contact_info', 'email', 'address', 'details',
                ]);
            }
            if ($witnesses !== null) {
                static::replacePeople('complaint_witnesses', $complaintId, $witnesses, [
                    'person_type', 'full_name', 'gender', 'age', 'student_no', 'contact_info', 'email', 'address',
                    'statement', 'employee_no', 'college', 'office_department', 'position', 'affiliation', 'course_year',
                ]);
            }

            $removedPaths = [];
            if ($removeEvidenceIds) {
                $evidenceQuery = DB::table('complaint_evidence')->where('complaint_id', $complaintId)
                    ->whereIn('evidence_id', array_map('intval', $removeEvidenceIds));
                $removedPaths = $evidenceQuery->pluck('file_path')->all();
                $evidenceQuery->delete();
            }
            foreach ($evidenceFiles as $file) {
                DB::table('complaint_evidence')->insert($file + ['complaint_id' => $complaintId, 'uploaded_at' => now()]);
            }

            DB::table('case_history')->insert([
                'complaint_id' => $complaintId,
                'action' => 'Submitted Revised Complaint',
                'previous_status' => 'Returned for Revision',
                'new_status' => 'Under Investigation',
                'remarks' => 'Student submitted the requested revisions.',
                'revision_fields' => $revisedFields ? json_encode(array_values(array_unique($revisedFields))) : null,
                'assigned_coordinator_account_id' => null,
                'created_by_account_id' => $accountId,
                'created_at' => now(),
            ]);

            return $removedPaths;
        });
    }

    private static function replacePeople(string $table, $complaintId, array $rows, array $columns): void
    {
        DB::table($table)->where('complaint_id', $complaintId)->delete();
        foreach ($rows as $row) {
            $data = ['complaint_id' => $complaintId, 'created_at' => now()];
            foreach ($columns as $column) {
                $data[$column] = $row[$column] ?? '';
            }
            DB::table($table)->insert($data);
        }
    }

    private static function peopleChanged(array $newRows, array $oldRows): bool
    {
        $normalize = static function (array $rows): array {
            $sample = $rows ? reset($rows) : ($oldRows ? reset($oldRows) : []);
            $fields = array_key_exists('person_type', $sample)
                ? ['person_type', 'full_name', 'gender', 'student_no', 'contact_info', 'statement', 'employee_no', 'college', 'office_department', 'position', 'affiliation', 'course_year', 'age', 'email', 'address']
                : ['respondent_type', 'full_name', 'gender', 'student_no', 'employee_no', 'college', 'office_department', 'course_year', 'position', 'affiliation', 'contact_info', 'details', 'age', 'email', 'address'];
            foreach ($rows as &$row) {
                $normalizedRow = [];
                foreach ($fields as $field) {
                    $value = $row[$field] ?? '';
                    $normalizedRow[$field] = is_scalar($value) ? trim((string) $value) : '';
                }
                $row = $normalizedRow;
            }
            unset($row);
            usort($rows, static fn ($a, $b) => strcmp((string) json_encode($a), (string) json_encode($b)));
            return $rows;
        };

        return $normalize($newRows) !== $normalize($oldRows);
    }
}
