<?php

namespace App\Models;

use App\Models\Concerns\QueriesRows;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use App\Helpers\Security;

/**
 * Read-only snapshots (V1, V2, ...) of each formally submitted complaint and
 * counter-statement. A version is recorded when a submission is made, never for
 * drafts. A record submitted before version history existed gets a "baseline"
 * version taken from the stored record just before it is first changed.
 * Rows are only ever inserted, never updated or deleted by the application.
 */
class SubmissionVersion extends Model
{
    use QueriesRows;

    public const COMPLAINT = 'complaint';
    public const COUNTER_STATEMENT = 'counter_statement';

    protected $table = 'submission_versions';
    protected $primaryKey = 'version_id';
    protected $guarded = [];
    public $timestamps = false;

    private const COMPLAINT_FIELDS = [
        'complainant_type' => 'Complainant type', 'complainant_type_other' => 'Complainant type (specified)', 'complainant_name' => 'Complainant name',
        'complainant_gender' => 'Complainant sex', 'complainant_age' => 'Complainant age', 'complainant_student_no' => 'Student number',
        'complainant_email' => 'Complainant email', 'complainant_contact' => 'Complainant contact', 'complainant_college' => 'College',
        'complainant_course_year' => 'Course / Year & Section', 'incident_datetime' => 'Incident date and time', 'incident_location' => 'Incident location',
        'complaint_details' => 'Complaint statement',
    ];
    private const PERSON_FIELDS = [
        'identity_status' => 'Identity', 'full_name' => 'Name', 'identifying_description' => 'Identifying description', 'gender' => 'Sex',
        'student_no' => 'Student number', 'employee_no' => 'Employee number', 'college' => 'College', 'course_year' => 'Course / Year & Section',
        'office_department' => 'Office / Department', 'position' => 'Position', 'affiliation' => 'Affiliation', 'contact_info' => 'Contact',
        'details' => 'Details', 'statement' => 'Statement',
    ];

    /**
     * Who may see a case's submission history (and evidence kept only for it):
     * SDRU Head, SDRU Staff, admin, and the coordinator assigned to the case.
     * Complainants, respondents and other coordinators may not.
     */
    public static function canView(array $user, array $case): bool
    {
        $role = Security::normalizeRole($user['role'] ?? '');
        if (in_array($role, ['admin', 'head-of-sdru', 'sdru-head', 'sdru-staff', 'sdr-staff'], true)) return true;

        return $role === 'coordinator' && (int) ($case['assigned_coordinator_account_id'] ?? 0) === (int) ($user['account_id'] ?? -1);
    }

    // ---- Snapshots --------------------------------------------------------------

    public static function complaintSnapshot(int $complaintId): array
    {
        $case = (array) DB::table('complaints')->where('complaint_id', $complaintId)->first();
        $person = fn ($row, $type) => array_intersect_key((array) $row, self::PERSON_FIELDS) + ['type' => $row->{$type} ?? ''];

        return [
            'fields' => array_map(fn ($value) => $value === null ? '' : (string) $value, array_intersect_key($case, self::COMPLAINT_FIELDS)),
            'respondents' => DB::table('complaint_respondents')->where('complaint_id', $complaintId)->orderBy('respondent_id')->get()
                ->mapWithKeys(fn ($row) => [(string) $row->respondent_id => $person($row, 'respondent_type')])->all(),
            'witnesses' => DB::table('complaint_witnesses')->where('complaint_id', $complaintId)->orderBy('witness_id')->get()
                ->mapWithKeys(fn ($row) => [(string) $row->witness_id => $person($row, 'person_type')])->all(),
            'evidence' => DB::table('complaint_evidence')->where('complaint_id', $complaintId)->whereNull('update_id')->whereNull('counter_statement_id')->whereNull('removed_at')
                ->orderBy('evidence_id')->get(['evidence_id', 'original_filename', 'mime_type', 'file_size', 'doc_type'])
                ->mapWithKeys(fn ($row) => [(string) $row->evidence_id => (array) $row])->all(),
            'links' => DB::table('complaint_evidence_links')->where('complaint_id', $complaintId)->orderBy('link_id')->pluck('url')->all(),
        ];
    }

    public static function counterStatementSnapshot(int $counterStatementId): array
    {
        $statement = DB::table('counter_statements')->where('counter_statement_id', $counterStatementId)->first();

        return [
            'fields' => ['content' => (string) ($statement->content ?? '')],
            'evidence' => DB::table('complaint_evidence')->where('counter_statement_id', $counterStatementId)->whereNull('removed_at')
                ->orderBy('evidence_id')->get(['evidence_id', 'original_filename', 'mime_type', 'file_size', 'doc_type'])
                ->mapWithKeys(fn ($row) => [(string) $row->evidence_id => (array) $row])->all(),
        ];
    }

    // ---- Recording --------------------------------------------------------------

    public static function forSubject(string $type, int $subjectId): array
    {
        return array_map(function (array $row) {
            $row['snapshot'] = json_decode($row['snapshot'], true) ?: [];
            $row['revision_request'] = $row['revision_request'] ? json_decode($row['revision_request'], true) : null;
            return $row;
        }, static::selectRows('SELECT v.*, a.first_name, a.last_name, a.role FROM submission_versions v
                LEFT JOIN accounts a ON a.account_id = v.submitted_by_account_id
                WHERE v.subject_type = ? AND v.subject_id = ? ORDER BY v.version_no', [$type, $subjectId]));
    }

    /** Records the next version (call inside the submitting transaction, after the changes). */
    public static function record(string $type, int $complaintId, int $subjectId, ?int $authorId, ?array $revisionRequest = null, ?string $submittedAt = null, bool $baseline = false): int
    {
        $next = (int) DB::table('submission_versions')->where('subject_type', $type)->where('subject_id', $subjectId)->lockForUpdate()->max('version_no') + 1;
        $snapshot = $type === self::COMPLAINT ? self::complaintSnapshot($subjectId) : self::counterStatementSnapshot($subjectId);
        DB::table('submission_versions')->insert([
            'complaint_id' => $complaintId, 'subject_type' => $type, 'subject_id' => $subjectId, 'version_no' => $next,
            'snapshot' => json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'submitted_by_account_id' => $authorId, 'submitted_at' => $submittedAt ?? now()->format('Y-m-d H:i:s'),
            'revision_request' => $revisionRequest ? json_encode($revisionRequest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'is_baseline' => $baseline,
        ]);

        return $next;
    }

    /** For a submission made before version history existed: keep its stored state as V1 before it changes. */
    public static function ensureBaseline(string $type, int $complaintId, int $subjectId, ?int $authorId, ?string $submittedAt): void
    {
        if (!DB::table('submission_versions')->where('subject_type', $type)->where('subject_id', $subjectId)->exists()) {
            self::record($type, $complaintId, $subjectId, $authorId, null, $submittedAt ?: null, true);
        }
    }

    /** Evidence still referenced by any recorded version of the complaint (so it must not be deleted). */
    public static function referencedEvidenceIds(int $complaintId): array
    {
        $ids = [];
        foreach (DB::table('submission_versions')->where('complaint_id', $complaintId)->pluck('snapshot') as $json) {
            $ids = array_merge($ids, array_map('intval', array_keys((json_decode($json, true)['evidence'] ?? []))));
        }

        return array_values(array_unique($ids));
    }

    // ---- Comparison -------------------------------------------------------------

    /**
     * Objective differences between two snapshots: rows of
     * ['section', 'item', 'change' => added|removed|changed, 'before', 'after'].
     */
    public static function compare(array $older, array $newer): array
    {
        $rows = [];
        $labels = self::COMPLAINT_FIELDS + ['content' => 'Counter-statement'];
        foreach (array_unique(array_merge(array_keys($older['fields'] ?? []), array_keys($newer['fields'] ?? []))) as $field) {
            $before = (string) ($older['fields'][$field] ?? '');
            $after = (string) ($newer['fields'][$field] ?? '');
            if ($before !== $after) $rows[] = ['section' => 'Details', 'item' => $labels[$field] ?? $field, 'change' => $before === '' ? 'added' : ($after === '' ? 'removed' : 'changed'), 'before' => $before, 'after' => $after];
        }
        foreach (['respondents' => 'Respondent', 'witnesses' => 'Witness'] as $group => $label) {
            $a = $older[$group] ?? [];
            $b = $newer[$group] ?? [];
            foreach (array_unique(array_merge(array_keys($a), array_keys($b))) as $id) {
                $name = self::personName($b[$id] ?? $a[$id]);
                if (!isset($a[$id])) { $rows[] = ['section' => $label . 's', 'item' => $name, 'change' => 'added', 'before' => '', 'after' => self::personSummary($b[$id])]; continue; }
                if (!isset($b[$id])) { $rows[] = ['section' => $label . 's', 'item' => $name, 'change' => 'removed', 'before' => self::personSummary($a[$id]), 'after' => '']; continue; }
                foreach (self::PERSON_FIELDS + ['type' => 'Type'] as $field => $fieldLabel) {
                    $before = (string) ($a[$id][$field] ?? '');
                    $after = (string) ($b[$id][$field] ?? '');
                    if ($before !== $after) $rows[] = ['section' => $label . 's', 'item' => $name . ' — ' . $fieldLabel, 'change' => 'changed', 'before' => $before, 'after' => $after];
                }
            }
        }
        $a = $older['evidence'] ?? [];
        $b = $newer['evidence'] ?? [];
        foreach (array_diff_key($b, $a) as $file) $rows[] = ['section' => 'Evidence', 'item' => $file['original_filename'], 'change' => 'added', 'before' => '', 'after' => $file['original_filename']];
        foreach (array_diff_key($a, $b) as $file) $rows[] = ['section' => 'Evidence', 'item' => $file['original_filename'], 'change' => 'removed', 'before' => $file['original_filename'], 'after' => ''];
        $linksA = $older['links'] ?? [];
        $linksB = $newer['links'] ?? [];
        foreach (array_diff($linksB, $linksA) as $url) $rows[] = ['section' => 'Evidence links', 'item' => $url, 'change' => 'added', 'before' => '', 'after' => $url];
        foreach (array_diff($linksA, $linksB) as $url) $rows[] = ['section' => 'Evidence links', 'item' => $url, 'change' => 'removed', 'before' => $url, 'after' => ''];

        return $rows;
    }

    public static function personName(array $person): string
    {
        return ($person['identity_status'] ?? 'known') === 'unknown' || trim((string) ($person['full_name'] ?? '')) === ''
            ? 'Unidentified person' : (string) $person['full_name'];
    }

    public static function personSummary(array $person): string
    {
        $parts = [];
        foreach (['type' => 'Type', 'gender' => 'Sex', 'student_no' => 'Student no.', 'employee_no' => 'Employee no.', 'course_year' => 'Course/Section', 'identifying_description' => 'Description', 'statement' => 'Statement', 'details' => 'Details'] as $field => $label) {
            if (trim((string) ($person[$field] ?? '')) !== '') $parts[] = $label . ': ' . $person[$field];
        }

        return self::personName($person) . ($parts ? ' (' . implode('; ', $parts) . ')' : '');
    }
}
