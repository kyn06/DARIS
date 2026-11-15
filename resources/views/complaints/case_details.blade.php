<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Case Details | DARIS</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261006b">
    <link rel="stylesheet" href="{{ asset('css/system.css') }}?v=20261019a">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v=20261115a">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { align-items: stretch; display: block; justify-content: flex-start; padding: 0; }
        .wrap { max-width: 1120px; margin: 0 auto; padding: 24px; }
        .case-heading { align-items: center; display: flex; justify-content: space-between; gap: 16px; margin-bottom: 18px; }
        .case-heading h1 { color: var(--text-primary, #172017); font-size: 23px; margin: 0 0 4px; }
        .case-heading p { color: var(--text-muted, #657164); font-size: 13px; margin: 0; }
        .status-pill { background: var(--surface-accent, #eaf5e8); border-radius: 999px; color: var(--text-secondary, #176f22); font-size: 12px; font-weight: 800; padding: 7px 10px; }
        .detail-grid { display: grid; gap: 16px; grid-template-columns: minmax(0, 1.25fr) minmax(290px, .75fr); }
        .panel { background: var(--surface-primary, #fff); border: 1px solid var(--border-primary, #dce5da); border-radius: 8px; box-shadow: var(--sicms-shadow, 0 4px 14px rgba(18,60,27,.06)); margin-bottom: 16px; padding: 18px; }
        .panel h2 { color: var(--text-secondary, #19311c); font-size: 16px; margin: 0 0 14px; }
        .info-grid { display: grid; gap: 14px; grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .label { color: var(--text-muted, #657164); font-size: 11px; font-weight: 800; text-transform: uppercase; }
        .value { color: var(--text-primary, #253024); font-size: 14px; line-height: 1.55; margin-top: 4px; overflow-wrap: anywhere; }
        .description { border-top: 1px solid var(--border-primary, #e5ebe3); margin-top: 16px; padding-top: 16px; }
        .timeline, .mini-list { display: grid; gap: 10px; }
        .timeline-step { align-items: center; display: grid; gap: 10px; grid-template-columns: 30px minmax(0, 1fr); padding: 8px; }
        .timeline-step.current { background: var(--surface-accent, #f0f8ee); border: 1px solid var(--border-primary, #b8d8b3); border-radius: 8px; }
        .timeline-dot { align-items: center; background: var(--surface-secondary, #edf1ec); border-radius: 50%; color: var(--text-muted, #728071); display: flex; height: 30px; justify-content: center; width: 30px; }
        .timeline-step.done .timeline-dot { background: var(--accent, #1a8c2b); color: var(--text-on-accent, #fff); }
        .timeline-title { color: var(--text-primary, #273526); font-size: 13px; font-weight: 800; }
        .timeline-note { color: var(--text-muted, #6a7768); font-size: 11px; margin-top: 2px; }
        .mini-item { background: var(--surface-soft, #f9fbf8); border: 1px solid var(--border-primary, #e0e8de); border-radius: 8px; padding: 12px; }
        .remarks, .hearing-item { border-left: 4px solid var(--accent, #1a8c2b); }
        .empty-state { color: var(--text-muted, #6a7768); font-size: 13px; padding: 16px; text-align: center; } 
        .back-row { margin-top: 4px; }
        .next-action { background:var(--surface-accent, #f4faf2); border:1px solid var(--border-primary, #cfe2cb); border-radius:8px; margin:0 0 16px; padding:12px 14px; }
        .next-action strong { color:var(--text-secondary, #19311c); display:block; font-size:13px; }
        .next-action p { color:var(--text-muted, #5d6b5b); font-size:13px; margin:3px 0 10px; }
        .statement-flow { border-left:3px solid var(--accent, #1a8c2b); padding-left:14px; }
        @media (max-width: 820px) { .detail-grid, .info-grid { grid-template-columns: 1fr; } .case-heading { align-items: flex-start; flex-direction: column; } }
    </style>
</head>
<body>
<div class="dashboard-shell">
    @include('layouts.sidebar')
    <div class="app-content">
        @include('layouts.topbar', ['pageTitle' => 'Case Details'])
        <main class="wrap case-detail-view">
            <div class="back-row" style="margin-bottom:14px"><a class="btn btn-secondary" href="{{ route('complaints.my_cases') }}"><i class="bi bi-arrow-left"></i> Back to My Complaints</a></div>
            <header class="case-heading"><div><h1>{{ $case['complaint_title'] ?? $case['case_classification'] }}</h1><p>{{ $case['case_number'] }}</p></div><span class="status-pill status-{{ status_class($case['status']) }}">{{ case_status_label($case['status'], true) }}</span></header>
            <nav class="case-detail-nav" aria-label="Case details sections">
                <a href="#case-overview">Overview</a>
                @if ($counterStatement)<a href="#respondent-counter-statement">Statement Exchange</a>@endif
                <a href="#hearing-schedule">Hearings</a><a href="#case-progress">Progress</a><a href="#case-evidence">Evidence</a>
            </nav>
            <section class="detail-grid">
                <div>
                    @if (!empty($decision))
                        @include('partials.sdru-decision', [
                            'decision' => $decision,
                            'fieldLabels' => ['complaint_details' => 'Complaint Description', 'incident_date' => 'Incident Date', 'incident_time' => 'Incident Time',
                                'incident_location' => 'Incident Location', 'respondents' => 'Respondent Information', 'witnesses' => 'Witness Information', 'evidence' => 'Supporting Evidence'],
                            'actionUrl' => $decision['action'] === 'Returned for Revision' && (int) ($case['submitted_by_account_id'] ?? 0) === (int) $user['account_id'] ? route('complaints.revise') . '?id=' . (int) $case['complaint_id'] : null,
                            'actionLabel' => 'Revise Complaint',
                        ])
                    @endif
                    @if (!empty($myReformation))@include('partials.my-reformation', ['reformation' => $myReformation])@endif
                    <section class="panel" id="case-overview">
                        <h2>Case Overview</h2>
                        <div class="info-grid">
                            <div><div class="label">Case Number</div><div class="value">{{ $case['case_number'] }}</div></div>
                            @if (!empty($case['complaint_title']) && $case['complaint_title'] !== $case['case_classification'])
                                <div><div class="label">Complaint Title</div><div class="value">{{ $case['complaint_title'] }}</div></div>
                            @endif
                            <div><div class="label">Classification</div><div class="value">{{ $case['case_classification'] }}</div></div>
                            <div><div class="label">Date Submitted</div><div class="value">{{ date('M d, Y', strtotime($case['submitted_at'])) }}</div></div>
                            <div><div class="label">Current Status</div><div class="value">{{ case_status_label($case['status'], true) }}</div></div>
                            <div><div class="label">Complainant Type</div><div class="value">{{ other_label($case['complainant_type'] ?? 'Student', $case['complainant_type_other'] ?? null) }}</div></div>
                            <div><div class="label">Complainant</div><div class="value">{{ $case['complainant_name'] }}</div></div>
                            <div><div class="label">Sex</div><div class="value">{{ \App\Helpers\Sex::display($case['complainant_gender'] ?? '') }}</div></div>
                            <div><div class="label">Age</div><div class="value">{{ $case['complainant_age'] ?? 'Not provided' }}</div></div>
                            @if (($case['complainant_type'] ?? 'Student') === 'Student')
                                <div><div class="label">Student Number</div><div class="value">{{ $case['complainant_student_no'] }}</div></div>
                                <div><div class="label">Academic Information</div><div class="value">{{ trim(($case['complainant_college'] ?? '') . ' | ' . ($case['complainant_course'] ?? '') . ' | ' . (($case['complainant_year_level'] ?? '') ?: \App\Helpers\Courses::yearLevel($case['complainant_section'] ?? '')) . ' | ' . ($case['complainant_section'] ?? ''), ' |') ?: $case['complainant_course_year'] }}</div></div>
                            @elseif (($case['complainant_type'] ?? '') === 'Employee')
                                <div><div class="label">Employee Number</div><div class="value">{{ $case['complainant_employee_no'] }}</div></div>
                                <div><div class="label">Department</div><div class="value">{{ $case['complainant_department'] }}</div></div>
                                <div><div class="label">Position</div><div class="value">{{ $case['complainant_position'] }}</div></div>
                            @elseif (($case['complainant_type'] ?? '') === 'Private Individual' && !empty($case['complainant_relationship']))
                                <div><div class="label">Relationship to CLSU</div><div class="value">{{ other_label($case['complainant_relationship'] ?? '', $case['complainant_relationship_other'] ?? null) }}</div></div>
                            @elseif (($case['complainant_type'] ?? '') === 'Others')
                                @if (!empty($case['complainant_affiliation']))<div><div class="label">Affiliation / Organization</div><div class="value">{{ $case['complainant_affiliation'] }}</div></div>@endif
                                @if (!empty($case['complainant_purpose']))<div><div class="label">Relationship or Purpose</div><div class="value">{{ $case['complainant_purpose'] }}</div></div>@endif
                            @endif
                        </div>
                        <div class="description"><div class="label">Original Complaint / Statement</div><div class="value">{!! nl2br(h($case['complaint_details'])) !!}</div></div>
                    </section>
                    @if ($counterStatement)
                    <section class="panel" id="respondent-counter-statement">
                        <h2>Statement Exchange</h2>
                        <div class="timeline-note" style="margin-bottom:10px">Case {{ $case['case_number'] }}{!! !empty($complaintResponse['forwarded_at']) ? ' &middot; forwarded to you for review on ' . h(date('M d, Y h:i A', strtotime($complaintResponse['forwarded_at']))) : '' !!}</div>
                        <div class="mini-item remarks statement-flow">
                            <div class="label">Respondent Counter-Statement</div>
                            <div class="value" style="white-space:pre-wrap">{!! nl2br(h($counterStatement['content'] ?? '')) !!}</div>
                            <div class="timeline-note">Submitted by: Respondent &middot; {{ date('M d, Y h:i A', strtotime($counterStatement['submitted_at'])) }}</div>
                        </div>
                        @if ($complaintResponseError)<div class="timeline-note" style="margin-top:10px;color:var(--sicms-danger,#b3261e)">{{ $complaintResponseError }}</div>@endif
                        @if ($complaintResponse)
                        @if ($complaintResponse['status'] === 'Submitted')
                        <div class="mini-item" style="margin-top:12px">
                            <strong>Your Response <span class="status-pill" style="font-size:10px">{{ $complaintResponse['status'] }}{!! !empty($complaintResponse['submitted_at']) ? ' &middot; ' . h(date('M d, Y h:i A', strtotime($complaintResponse['submitted_at']))) : '' !!}</span></strong>
                            <div class="value" style="margin-top:6px;white-space:pre-wrap">{!! nl2br(h($complaintResponse['content'])) !!}</div>
                        </div>
                        @elseif (!$complaintResponseClosed)
                        <div class="next-action" style="margin-top:14px">
                            <strong>Your response is requested</strong>
                            <p>Reply to the respondent&rsquo;s statement when you are ready.</p>
                            <button type="button" class="btn btn-primary" data-complaint-response-guide><i class="bi bi-pencil-square"></i> Respond to Statement</button>
                        </div>
                        <form method="POST" action="{{ route('complaints.case_details_action') }}?id={{ (int) $case['complaint_id'] }}" style="margin-top:14px" id="complaintResponseForm" data-sicms-validate>
                            {!! \App\Helpers\Security::csrfField() !!}
                            <div class="label">Your Response</div>
                            <textarea id="complaint_response" name="complaint_response" rows="6" required style="width:100%;min-height:120px;margin-top:6px;line-height:1.55" placeholder="Share your response to the respondent&rsquo;s counter-statement.">{{ $complaintResponse['content'] ?? '' }}</textarea>
                            <input type="hidden" name="case_action" id="complaintResponseAction" value="save_complaint_response">
                            <div class="button-row" style="margin-top:10px">
                                <button class="btn btn-secondary" type="submit" id="complaintResponseSaveBtn"><i class="bi bi-save"></i> Save Draft</button>
                                <button class="btn btn-primary" type="submit" id="complaintResponseSubmitBtn"><i class="bi bi-send"></i> Submit Response</button>
                            </div>
                        </form>
                        <script>
                            (function () {
                                var form = document.getElementById('complaintResponseForm');
                                if (!form) return;
                                var action = document.getElementById('complaintResponseAction');
                                document.getElementById('complaintResponseSaveBtn').addEventListener('click', function () { action.value = 'save_complaint_response'; });
                                var submitBtn = document.getElementById('complaintResponseSubmitBtn');
                                var submitting = false;
                                document.querySelector('[data-complaint-response-guide]').addEventListener('click', function () {
                                    if (!window.Swal) { form.querySelector('textarea[name="complaint_response"]').focus(); return; }
                                    window.DARISAlert?.toast('info', 'Respond to Statement', 'Write a focused response to the respondent’s counter-statement below.');
                                    form.querySelector('textarea[name="complaint_response"]').focus();
                                });
                                submitBtn.addEventListener('click', function (e) {
                                    action.value = 'submit_complaint_response';
                                    var responseField = form.querySelector('textarea[name="complaint_response"]');
                                    if (!(responseField.value || '').trim()) {
                                        e.preventDefault();
                                        window.DARISAlert?.toast('warning', 'Response Required', 'Please write your response before submitting it.');
                                        responseField.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                        window.setTimeout(function () { responseField.focus(); }, 180);
                                        return;
                                    }
                                    if (submitting) return;
                                    e.preventDefault();
                                    var continueSubmit = function () { submitting = true; submitBtn.dataset.sicmsProcessingLabel = 'Submitting Response...'; submitBtn.dataset.sicmsProcessingModal = 'true'; form.requestSubmit(submitBtn); };
                                    if (!window.Swal) return;
                                    (window.DARISAlert?.fire({ icon: 'question', title: 'Submit Response?', text: 'Your response will be added to the case and cannot be edited afterward.', showCancelButton: true, confirmButtonText: 'Yes, Submit Response', cancelButtonText: 'Cancel', reverseButtons: true }) || Swal.fire({ icon: 'question', title: 'Submit Response?', showCancelButton: true })).then(function (result) { if (result.isConfirmed) continueSubmit(); });
                                });
                            })();
                        </script>
                        @endif
                        @endif
                    </section>
                    @endif
                    <section class="panel" id="hearing-schedule">
                        @php
$scheduledHearings = array_values(array_filter($hearings, fn($hearing) => ($hearing['status'] ?? '') === 'Scheduled'));
                        $pastHearings = array_values(array_filter($hearings, fn($hearing) => in_array(($hearing['status'] ?? ''), ['Completed', 'Cancelled'], true)));
@endphp
                        <h2>Hearing Schedule</h2>
                        <div class="mini-list">
                            @if (empty($scheduledHearings))
                                <div class="empty-state">No hearing is currently scheduled for this case.</div>
                            @else
                                @foreach ($scheduledHearings as $hearing)
                                    <div class="mini-item hearing-item">
                                        <strong><i class="bi bi-calendar-event"></i> {{ date('M d, Y - h:i A', strtotime($hearing['hearing_datetime'])) }}</strong>
                                        <div class="value"><span class="label">Venue</span><br>{{ $hearing['venue'] }}</div>
                                        @if (!empty($hearing['google_meet_link']))<div class="value"><a href="{{ $hearing['google_meet_link'] }}" target="_blank" rel="noopener"><i class="bi bi-camera-video"></i> Join Google Meet</a></div>@endif
                                        @if (!empty($hearing['remarks']))<div class="timeline-note">{!! nl2br(h($hearing['remarks'])) !!}</div>@endif
                                    </div>
                                @endforeach
                            @endif
                            @if (!empty($pastHearings))
                                <div class="label" style="margin-top:6px">Previous Hearings</div>
                                @foreach ($pastHearings as $hearing)
                                    <div class="mini-item">
                                        <strong>{{ date('M d, Y - h:i A', strtotime($hearing['hearing_datetime'])) }}</strong>
                                        <div class="timeline-note">{{ $hearing['status'] }} · {{ $hearing['venue'] }}</div>
                                    </div>
                                @endforeach
                            @endif
                        </div>
                    </section>
                </div>
                <aside>
                    <section class="panel" id="case-progress">
                        <h2>Case Progress</h2>
                        <div class="timeline">
                            @foreach (progress_steps($case['status']) as $stage)
                                <div class="timeline-step {!! stage_done($case['status'], $stage) ? 'done' : '' !!} {!! $case['status'] === $stage ? 'current' : '' !!}">
                                    <div class="timeline-dot">@if (stage_done($case['status'], $stage))<i class="bi bi-check-lg"></i>@endif</div>
                                    <div><div class="timeline-title">{{ case_status_label($stage, true) }}</div><div class="timeline-note">{!! $case['status'] === $stage ? 'Current status' : (stage_done($case['status'], $stage) ? 'Completed' : 'Pending') !!}</div></div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                    <section class="panel" id="case-evidence">
                        <h2>Uploaded Evidence</h2>
                        <div class="mini-list">
                            @if (empty($evidence) && empty($evidenceLinks))<div class="empty-state">No evidence recorded.</div>@endif
                            @foreach ($evidenceLinks as $link)<div class="mini-item"><x-evidence-links :links="[$link]" /><div class="timeline-note">Evidence link · added {{ date('M d, Y', strtotime($link['added_at'])) }}</div></div>@endforeach
                            @foreach ($evidence as $file)<div class="mini-item"><strong><i class="bi bi-paperclip"></i> {{ $file['original_filename'] }}</strong><div class="timeline-note">{{ $file['mime_type'] }} · {{ number_format((int) $file['file_size'] / 1024, 1) }} KB · {{ date('M d, Y', strtotime($file['uploaded_at'])) }}</div><div style="display:flex;gap:7px;margin-top:9px"><a class="btn btn-secondary" target="_blank" href="{{ route('complaints.attachment') }}?id={{ (int) $file['evidence_id'] }}&amp;mode=view">View</a><a class="btn btn-secondary" href="{{ route('complaints.attachment') }}?id={{ (int) $file['evidence_id'] }}&amp;mode=download">Download</a></div></div>@endforeach
                        </div>
                    </section>
                </aside>
            </section>
        </main>
    </div>
</div>
@if ($complaintResponseInfo && strpos((string) $complaintResponseInfo, 'submitted') !== false)
<script>
document.addEventListener('DOMContentLoaded', function () {
    window.DARISAlert?.toast('success', 'Response Submitted', 'Your response has been added to the case successfully.');
}, { once: true });
</script>
@endif
</body>
</html>
