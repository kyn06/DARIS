<?php

namespace App\Http\Controllers;

use App\Models\CaseRecord;
use App\Models\CaseApproval;
use App\Models\CaseUpdate;
use App\Models\CounterStatement;
use App\Models\Hearing;
use App\Models\ReformationRecord;
use App\Models\ReformationReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CaseController extends Controller
{
    private const VIEW_ROLES = ['admin', 'sdr-staff', 'sdru-staff', 'coordinator', 'reformation-coordinator', 'head-of-sdru', 'sdru-head'];
    private const EDIT_ROLES = ['sdr-staff', 'sdru-staff'];

    public function index(Request $request)
    {
        $user = $request->user();
        $role = $this->role($user->role);
        abort_unless(in_array($role, self::VIEW_ROLES, true), 403);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'string', 'max:60'],
            'classification' => ['nullable', 'string', 'max:120'],
            'source' => ['nullable', 'in:online,legacy,all'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
        ]);
        $query = DB::table('complaints')
            ->select('complaints.*')
            ->selectSub(
                DB::table('complaint_respondents as respondent')
                    ->selectRaw('GROUP_CONCAT(respondent.full_name ORDER BY respondent.respondent_id SEPARATOR ", ")')
                    ->whereColumn('respondent.complaint_id', 'complaints.complaint_id'),
                'respondent_names'
            );

        if (($filters['source'] ?? '') === 'legacy') $query->where('complaints.case_source', 'Legacy');
        elseif (($filters['source'] ?? '') === 'online') $query->where(fn ($q) => $q->whereNull('complaints.case_source')->orWhere('complaints.case_source', '!=', 'Legacy'));
        if ($role === 'coordinator') $query->where('complaints.assigned_coordinator_account_id', $user->account_id);
        if ($role === 'reformation-coordinator') $query->where('complaints.assigned_reformation_coordinator_account_id', $user->account_id);
        if (!empty($filters['search'])) {
            $term = '%' . $filters['search'] . '%';
            $query->where(fn ($q) => $q->where('complaints.case_number', 'like', $term)->orWhere('complaints.complainant_name', 'like', $term)->orWhere('complaints.complaint_title', 'like', $term));
        }
        if (!empty($filters['status'])) $query->where('complaints.status', $filters['status']);
        if (!empty($filters['classification'])) $query->where('complaints.case_classification', $filters['classification']);
        if (!empty($filters['year'])) $query->whereYear(DB::raw('COALESCE(complaints.original_case_date, complaints.submitted_at)'), $filters['year']);
        $cases = $query->orderByDesc(DB::raw('COALESCE(complaints.original_case_date, complaints.submitted_at)'))
            ->paginate(20)->withQueryString();

        return view('cases.index', [
            'cases' => $cases,
            'filters' => $filters,
            'statuses' => CaseRecord::getStatuses(),
            'classifications' => CaseRecord::getClassifications(),
            'roleKey' => $role,
        ] + $this->layoutData($user));
    }

    public function show(Request $request, int $case)
    {
        $user = $request->user();
        $role = $this->role($user->role);
        abort_unless(in_array($role, self::VIEW_ROLES, true), 403);
        $record = CaseRecord::findCase($case);
        abort_unless($record, 404);
        if ($role === 'coordinator') abort_unless((int) $record->assigned_coordinator_account_id === (int) $user->account_id, 403);
        if ($role === 'reformation-coordinator') abort_unless((int) $record->assigned_reformation_coordinator_account_id === (int) $user->account_id, 403);

        return view('cases.show', [
            'caseRecord' => $record,
            'respondents' => CaseRecord::getRespondents($case),
            'witnesses' => CaseRecord::getWitnesses($case),
            'evidence' => CaseRecord::getEvidence($case),
            'history' => CaseRecord::getHistory($case),
            'updates' => CaseUpdate::forCase($case),
            'approvals' => CaseApproval::forCase($case),
            'counterStatements' => CounterStatement::forCase($case),
            'hearings' => Hearing::forComplaint($case),
            'reformationRecords' => ReformationRecord::forCase($case),
            'reformationReports' => ReformationReport::forCase($case),
            'roleKey' => $role,
            'canEdit' => in_array($role, self::EDIT_ROLES, true),
        ] + $this->layoutData($user));
    }

    public function update(Request $request, int $case)
    {
        $user = $request->user();
        $role = $this->role($user->role);
        abort_unless(in_array($role, self::EDIT_ROLES, true), 403);
        $record = CaseRecord::findCase($case);
        abort_unless($record, 404);
        if ($role === 'coordinator') abort_unless((int) $record->assigned_coordinator_account_id === (int) $user->account_id, 403);
        if ($role === 'reformation-coordinator') abort_unless((int) $record->assigned_reformation_coordinator_account_id === (int) $user->account_id, 403);

        $data = $request->validate([
            'case_classification' => ['nullable', 'string', 'max:120'],
            'status' => ['required', 'in:Under Investigation,Resolved,Escalated,Archived'],
            'outcome' => ['nullable', 'string', 'max:5000', 'required_if:status,Resolved'],
            'remarks' => ['nullable', 'string', 'max:2000', 'required_if:status,Escalated'],
        ]);
        $allowedTransitions = [
            'Under Investigation' => ['Under Investigation', 'Resolved', 'Escalated'],
            'Escalated' => ['Escalated', 'Under Investigation', 'Archived'],
            'Resolved' => ['Resolved', 'Under Investigation', 'Archived'],
            'Archived' => ['Archived', 'Under Investigation'],
        ];
        abort_unless(in_array($data['status'], $allowedTransitions[$record->status] ?? [], true), 422, 'This status change is not available for the current case state.');
        $changes = ['status' => $data['status'], 'updated_at' => now()];
        if (array_key_exists('case_classification', $data)) $changes['case_classification'] = $data['case_classification'];
        if (filled($data['outcome'] ?? null)) $changes['outcome'] = $data['outcome'];
        if (filled($data['remarks'] ?? null)) $changes['remarks_notes'] = $data['remarks'];
        DB::transaction(function () use ($case, $record, $changes, $data, $user) {
            DB::table('complaints')->where('complaint_id', $case)->update($changes);
            DB::table('case_history')->insert([
                'complaint_id' => $case,
                'action' => $record->status === $data['status'] ? 'Case Updated' : $data['status'],
                'previous_status' => $record->status,
                'new_status' => $data['status'],
                'remarks' => $data['remarks'] ?? ($data['outcome'] ?? null),
                'assigned_coordinator_account_id' => null,
                'created_by_account_id' => $user->account_id,
                'created_at' => now(),
            ]);
        });

        return redirect()->route('cases.show', $case)->with('success', 'Case details updated.');
    }

    public function reformationRecord(Request $request, int $case)
    {
        $user = $request->user();
        abort_unless($this->role($user->role) === 'reformation-coordinator', 403);
        $record = CaseRecord::findCase($case);
        abort_unless($record && (int) $record->assigned_reformation_coordinator_account_id === (int) $user->account_id, 404);
        $sessions = ReformationRecord::forCase($case);
        usort($sessions, fn ($a, $b) => strcmp((string) $a->progress_date, (string) $b->progress_date));

        return view('cases.reformation-record', [
            'caseRecord' => $record,
            'sessions' => $sessions,
            'roleKey' => $this->role($user->role),
        ] + $this->layoutData($user));
    }

    public function reformationReport(Request $request, int $case)
    {
        $user = $request->user();
        $role = $this->role($user->role);
        $record = CaseRecord::findCase($case);
        abort_unless($record, 404);
        $assigned = $role === 'reformation-coordinator'
            && (int) $record->assigned_reformation_coordinator_account_id === (int) $user->account_id;
        abort_unless($assigned || in_array($role, ['admin', 'head-of-sdru', 'sdru-head'], true), 403);
        $sessions = ReformationRecord::forCase($case);

        return view('cases.reformation-report', [
            'caseRecord' => $record,
            'sessions' => $sessions,
            'reports' => ReformationReport::forCase($case),
        ] + $this->layoutData($user));
    }

    public function storeReformationSession(Request $request, int $case)
    {
        [$user, $record] = $this->assignedReformationCase($request, $case);
        abort_unless($record->status === 'Reformation in Progress', 403);
        $data = $request->validate([
            'activity_name' => ['required', 'string', 'max:120'],
            'progress_date' => ['required', 'date'],
            'attendance' => ['required', 'in:Attended,Partially Attended,Absent'],
            'progress_status' => ['required', 'in:Ongoing,Completed,Needs Follow-up'],
            'remarks' => ['required', 'string', 'max:5000'],
            'next_session_date' => ['nullable', 'date', 'after_or_equal:progress_date'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,docx', 'max:5120'],
        ]);
        $files = [];
        if ($request->file('attachment')) $files[] = $this->storeEvidence($request->file('attachment'));
        ReformationRecord::add($case, (int) $user->account_id, $data['activity_name'], $data['progress_date'], $data['attendance'], $data['progress_status'], $data['remarks'], $data['next_session_date'] ?? null, $files);
        return back()->with('success', 'Reformation session recorded.');
    }

    public function storeReformationReport(Request $request, int $case)
    {
        [$user, $record] = $this->assignedReformationCase($request, $case);
        abort_unless($record->status === 'Reformation in Progress', 403);
        $data = $request->validate([
            'report_title' => ['required', 'string', 'max:120'],
            'report_file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,docx', 'max:5120'],
        ]);
        ReformationReport::add($case, (int) $user->account_id, $data['report_title'], $this->storeEvidence($request->file('report_file')));
        return back()->with('success', 'Reformation report uploaded.');
    }

    private function assignedReformationCase(Request $request, int $case): array
    {
        $user = $request->user();
        abort_unless($this->role($user->role) === 'reformation-coordinator', 403);
        $record = CaseRecord::findCase($case);
        abort_unless($record && (int) $record->assigned_reformation_coordinator_account_id === (int) $user->account_id, 404);
        return [$user, $record];
    }

    private function storeEvidence($file): array
    {
        $path = $file->storePublicly('case-files', 'public');
        return [
            'original_filename' => $file->getClientOriginalName(),
            'stored_filename' => basename($path),
            'file_path' => 'storage/' . $path,
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
        ];
    }

    private function role($role): string
    {
        return strtolower(str_replace(['_', ' '], '-', (string) $role));
    }

    private function layoutData($user): array
    {
        $role = $this->role($user->role);
        return [
            'user' => $user,
            'displayName' => trim($user->first_name . ' ' . $user->last_name) ?: $user->email,
            'initials' => strtoupper(substr($user->first_name ?: $user->email, 0, 1) . substr($user->last_name ?? '', 0, 1)) ?: 'U',
            'roleLabel' => $role === 'coordinator' ? 'Discipline Coordinator' : ($role === 'reformation-coordinator' ? 'Reformation Coordinator' : ucwords(str_replace('-', ' ', $role))),
            'canViewAnalytics' => in_array($role, ['admin', 'sdr-staff', 'sdru-staff', 'coordinator', 'reformation-coordinator', 'head-of-sdru', 'sdru-head'], true),
            'unreadCount' => \App\Models\Notification::unreadCount((int) $user->account_id),
        ];
    }
}
