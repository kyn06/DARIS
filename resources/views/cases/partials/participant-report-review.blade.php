{{--
    The Head's review of ONE participant's forwarded final report (cases with two or more participants).
    Shows only that participant's record: no other participant's sessions, reports or outcome.
    Expects: $reviewApproval (case_approvals row), $case.
--}}
@php
    $reviewParticipantId = (int) ($reviewApproval['participant_id'] ?? 0);
    $reviewParticipant = (array) \Illuminate\Support\Facades\DB::table('reformation_participants')
        ->where('participant_id', $reviewParticipantId)->where('complaint_id', (int) $case['complaint_id'])->first();
    $reviewSessions = array_values(array_filter(\App\Models\ReformationRecord::forCase((int) $case['complaint_id']),
        fn ($record) => (int) ($record['participant_id'] ?? 0) === $reviewParticipantId));
    usort($reviewSessions, fn ($a, $b) => [$a['progress_date'], $a['reformation_record_id']] <=> [$b['progress_date'], $b['reformation_record_id']]);
    $reviewPayload = json_decode((string) ($reviewApproval['payload'] ?? ''), true) ?: [];
    $forwardedReportIds = array_map('intval', (array) ($reviewPayload['report_ids'] ?? []));
    $reviewReports = array_values(array_filter(\App\Models\ReformationReport::forCase((int) $case['complaint_id']),
        fn ($report) => (int) ($report['participant_id'] ?? 0) === $reviewParticipantId));
    $reviewStatus = \App\Models\ReformationParticipant::statusLabel($reviewParticipant['status'] ?? '');
    $reviewAttendance = array_count_values(array_map(fn ($r) => (string) ($r['attendance'] ?? 'Attended'), $reviewSessions));
@endphp
@if ($reviewParticipant)
<div class="participant-review" data-participant-review="{{ $reviewParticipantId }}">
    <div class="details-grid">
        <div class="detail"><div class="label">Case Number</div><div class="value">{{ $case['case_number'] }}</div></div>
        <div class="detail"><div class="label">Participant</div><div class="value"><strong>{{ $reviewParticipant['full_name'] }}</strong> &middot; {{ ucfirst($reviewParticipant['participant_role']) }}</div></div>
        <div class="detail"><div class="label">Reformation Coordinator</div><div class="value">{{ person_name($case['reformation_coordinator_first_name'] ?? '', $case['reformation_coordinator_last_name'] ?? '') }}</div></div>
        <div class="detail"><div class="label">Individual Status</div><div class="value"><span class="participant-status is-{{ strtolower($reviewStatus) }}">{{ $reviewStatus }}</span>@if (!empty($reviewParticipant['completed_at'])) &middot; completed {{ date('M d, Y', strtotime($reviewParticipant['completed_at'])) }}@endif</div></div>
        @if (!empty($reviewParticipant['outcome']))
        <div class="detail full"><div class="label">Outcome</div><div class="value">{{ $reviewParticipant['outcome'] }}</div></div>
        @endif
    </div>

    <h3 class="participant-review-title">Sessions ({{ count($reviewSessions) }}) <span class="muted">Attended {{ $reviewAttendance['Attended'] ?? 0 }} &middot; Absent {{ $reviewAttendance['Absent'] ?? 0 }} &middot; Excused {{ $reviewAttendance['Excused'] ?? 0 }} &middot; Rescheduled {{ $reviewAttendance['Rescheduled'] ?? 0 }}</span></h3>
    @forelse ($reviewSessions as $index => $session)
    <div class="participant-review-session">
        <div><strong>Session {{ $index + 1 }} &middot; {{ $session['activity'] }}</strong> <span class="muted">{{ date('M d, Y', strtotime($session['progress_date'])) }}</span></div>
        <div class="muted">Attendance: {{ $session['attendance'] }} &middot; Progress: {{ $session['progress_status'] }}</div>
        <div class="long-case-text" style="white-space:pre-wrap">{{ $session['remarks'] }}</div>
    </div>
    @empty
    <p class="muted">No sessions recorded for this participant.</p>
    @endforelse

    <h3 class="participant-review-title">Final Report</h3>
    @forelse ($reviewReports as $report)
    <div class="reformation-report-item">
        <i class="bi bi-file-earmark-text"></i>
        <div class="reformation-report-name">
            <strong>{{ $report['report_title'] }}</strong>
            <span>{{ $report['original_filename'] }} &middot; {{ date('M d, Y', strtotime($report['created_at'])) }}{{ in_array((int) $report['report_id'], $forwardedReportIds, true) ? ' · forwarded with this request' : ' · earlier version' }}</span>
        </div>
        <div class="reformation-report-links">
            <a class="btn btn-secondary" target="_blank" rel="noopener" title="View report" aria-label="View {{ $report['report_title'] }}" href="{{ route('cases.reformation_report') }}?id={!! (int) $report['report_id'] !!}&amp;mode=view"><i class="bi bi-eye"></i> View</a>
            <a class="btn btn-secondary" title="Download report" aria-label="Download {{ $report['report_title'] }}" href="{{ route('cases.reformation_report') }}?id={!! (int) $report['report_id'] !!}&amp;mode=download"><i class="bi bi-download"></i> Download</a>
        </div>
    </div>
    @empty
    <p class="muted">No report is on file for this participant.</p>
    @endforelse
    <a class="btn btn-secondary participant-review-pdf" target="_blank" rel="noopener" href="{{ route('cases.reformation_pdf') }}?id={!! (int) $case['complaint_id'] !!}&amp;participant={{ $reviewParticipantId }}&amp;csrf_token={{ \App\Helpers\Security::csrfToken() }}"><i class="bi bi-file-earmark-pdf"></i> Participant Record (PDF)</a>
    @if (trim((string) ($reviewPayload['remarks'] ?? '')) !== '')
    <p class="muted" style="margin-top:8px"><strong>Coordinator's note:</strong> {{ $reviewPayload['remarks'] }}</p>
    @endif
</div>
@endif
