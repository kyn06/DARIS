<?php

namespace App\Models;

use App\Models\Concerns\QueriesRows;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * A person who must undergo reformation on a case: the complainant and/or
 * specific respondents, chosen by the SDRU Head from the people already on the
 * case. Sessions (reformation_records.participant_id), progress and outcome are
 * kept per participant; each participant only sees their own.
 */
class ReformationParticipant extends Model
{
    use QueriesRows;

    public const COMPLAINANT = 'complainant';
    public const RESPONDENT = 'respondent';
    public const CHOICES = ['none', 'complainant', 'respondent', 'both'];
    /* Approval request for one participant's final report (complainant + respondent(s) cases only). */
    public const REPORT_REVIEW_ACTION = 'participant_report_submit';

    protected $table = 'reformation_participants';
    protected $primaryKey = 'participant_id';
    protected $guarded = [];
    public $timestamps = false;

    public static function forCase(int $complaintId): array
    {
        return static::selectRows('SELECT p.*, a.first_name AS assigned_by_first_name, a.last_name AS assigned_by_last_name
                FROM reformation_participants p LEFT JOIN accounts a ON a.account_id = p.assigned_by_account_id
                WHERE p.complaint_id = ? ORDER BY p.participant_role, p.participant_id', [$complaintId]);
    }

    /** The people the Head can choose from: the complainant and every identified respondent on the case. */
    public static function candidates(array $case): array
    {
        $respondents = DB::table('complaint_respondents')->where('complaint_id', (int) $case['complaint_id'])
            ->where(fn ($query) => $query->whereNull('identity_status')->orWhere('identity_status', '<>', 'unknown'))
            ->where('full_name', '<>', '')->orderBy('respondent_id')->get(['respondent_id', 'full_name', 'account_id', 'respondent_type'])
            ->map(fn ($row) => (array) $row)->all();

        return [
            'complainant' => ['name' => trim((string) ($case['complainant_name'] ?? '')), 'account_id' => (int) ($case['submitted_by_account_id'] ?? 0) ?: null],
            'respondents' => $respondents,
        ];
    }

    /**
     * Validates the Head's choice. Returns [participants to save, error message|null].
     * $respondentIds must be respondents on this case; "none" excludes everyone.
     */
    public static function fromSelection(array $case, string $choice, array $respondentIds): array
    {
        if (!in_array($choice, self::CHOICES, true)) return [[], 'Please choose who needs reformation.'];
        if ($choice === 'none') return [[], null];

        $candidates = self::candidates($case);
        $selected = [];
        if (in_array($choice, ['complainant', 'both'], true)) {
            if ($candidates['complainant']['name'] === '') return [[], 'This case has no named complainant to assign to reformation.'];
            $selected[] = ['participant_role' => self::COMPLAINANT, 'respondent_id' => null,
                'account_id' => $candidates['complainant']['account_id'], 'full_name' => $candidates['complainant']['name']];
        }
        if (in_array($choice, ['respondent', 'both'], true)) {
            $byId = array_column($candidates['respondents'], null, 'respondent_id');
            $ids = array_values(array_unique(array_map('intval', $respondentIds)));
            if (!$ids) return [[], 'Select at least one respondent who needs reformation.'];
            foreach ($ids as $id) {
                if (!isset($byId[$id])) return [[], 'Select respondents who are identified on this case.'];
                $selected[] = ['participant_role' => self::RESPONDENT, 'respondent_id' => $id,
                    'account_id' => (int) ($byId[$id]['account_id'] ?? 0) ?: null, 'full_name' => (string) $byId[$id]['full_name']];
            }
        }

        return [$selected, null];
    }

    /** Saves the selection (call inside the assignment transaction); earlier participants are kept as history. */
    public static function saveSelection(int $complaintId, array $selected, int $headAccountId, string $now): void
    {
        foreach ($selected as $person) {
            $existing = DB::table('reformation_participants')->where('complaint_id', $complaintId)->where('participant_role', $person['participant_role'])
                ->where(fn ($query) => $person['respondent_id'] === null ? $query->whereNull('respondent_id') : $query->where('respondent_id', $person['respondent_id']))
                ->first();
            if ($existing) continue;
            DB::table('reformation_participants')->insert($person + [
                'complaint_id' => $complaintId, 'status' => 'Assigned', 'assigned_by_account_id' => $headAccountId, 'assigned_at' => $now,
            ]);
        }
    }

    /**
     * Why the case-level reformation cannot be closed yet: participants who have not
     * completed their own reformation (null when everyone has, or the case has no
     * participants, e.g. assignments made before participants existed). Nobody is
     * marked completed automatically.
     */
    /**
     * Both the complainant and at least one respondent are in reformation. Only then does the coordinator
     * choose a participant for the PDF and for each uploaded report; single-participant cases stay simple.
     */
    public static function isMultiParticipant(array $participants): bool
    {
        $roles = array_column($participants, 'participant_role');

        return in_array(self::COMPLAINANT, $roles, true) && in_array(self::RESPONDENT, $roles, true);
    }

    /**
     * Each participant's latest final-report review on a case: participant_id => ['state' => Not Forwarded |
     * Awaiting Approval | Approved | Returned, 'approval' => row|null]. Read from case_approvals (no extra columns).
     */
    public static function reviewStates(int $complaintId): array
    {
        $states = [];
        foreach (DB::table('reformation_participants')->where('complaint_id', $complaintId)->pluck('participant_id') as $participantId) {
            $states[(int) $participantId] = ['state' => 'Not Forwarded', 'approval' => null];
        }
        $rows = DB::table('case_approvals as a')->leftJoin('accounts as reviewer', 'reviewer.account_id', '=', 'a.reviewed_by_account_id')
            ->where('a.complaint_id', $complaintId)->where('a.action_type', self::REPORT_REVIEW_ACTION)->whereNotNull('a.participant_id')
            ->orderBy('a.approval_id')->get(['a.*', 'reviewer.first_name as reviewer_first_name', 'reviewer.last_name as reviewer_last_name']);
        foreach ($rows as $row) {
            $state = ['Pending' => 'Awaiting Approval', 'Approved' => 'Approved', 'Rejected' => 'Returned'][$row->status] ?? 'Not Forwarded';
            $states[(int) $row->participant_id] = ['state' => $state, 'approval' => (array) $row];
        }

        return $states;
    }

    /** Every participant's final report has been approved by the Head (overall completion). */
    public static function allReportsApproved(int $complaintId): bool
    {
        $states = self::reviewStates($complaintId);

        return $states !== [] && count(array_filter($states, fn ($s) => $s['state'] === 'Approved')) === count($states);
    }

    /** Display label of a participant's stored status: Assigned -> Pending, In Progress -> Ongoing, Completed. */
    public static function statusLabel($status): string
    {
        return ['Assigned' => 'Pending', 'In Progress' => 'Ongoing', 'Completed' => 'Completed'][(string) $status] ?? (string) $status;
    }

    public static function incompleteError(int $complaintId): ?string
    {
        $pending = DB::table('reformation_participants')->where('complaint_id', $complaintId)->where('status', '<>', 'Completed')
            ->orderBy('participant_id')->get(['full_name', 'participant_role', 'status']);
        if ($pending->isEmpty()) return null;

        return 'Every participant must complete their reformation first. Not yet completed: '
            . $pending->map(fn ($p) => $p->full_name . ' (' . $p->participant_role . ', ' . $p->status . ')')->implode('; ') . '.';
    }

    /** After a session: Completed marks the participant's reformation completed (with the remarks as outcome). */
    public static function recordProgress(int $participantId, string $progressStatus, string $remarks): void
    {
        $now = now()->format('Y-m-d H:i:s');
        DB::table('reformation_participants')->where('participant_id', $participantId)->update($progressStatus === 'Completed'
            ? ['status' => 'Completed', 'completed_at' => $now, 'outcome' => trim($remarks) !== '' ? trim($remarks) : 'Completed']
            : ['status' => 'In Progress']);
    }

    /** A participant's own reformation (for their case page): status, sessions held, next session. Never other people's. */
    public static function ownSummary(int $complaintId, int $accountId): ?array
    {
        if ($accountId <= 0) return null;
        $participant = static::selectRow('SELECT participant_id, participant_role, status, assigned_at, completed_at FROM reformation_participants
                WHERE complaint_id = ? AND account_id = ? LIMIT 1', [$complaintId, $accountId]);
        if (!$participant) return null;
        $sessions = static::selectRows('SELECT progress_date, next_session_date, attendance FROM reformation_records WHERE participant_id = ? ORDER BY progress_date DESC, reformation_record_id DESC',
            [(int) $participant['participant_id']]);
        $next = null;
        foreach ($sessions as $session) {
            if (!empty($session['next_session_date']) && $session['next_session_date'] >= date('Y-m-d')) { $next = $session['next_session_date']; break; }
        }

        return $participant + ['sessions_attended' => count(array_filter($sessions, fn ($s) => ($s['attendance'] ?? '') === 'Attended')), 'next_session' => $next];
    }
}
