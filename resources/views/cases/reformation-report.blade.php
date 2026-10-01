@extends('layouts.app')
@section('title', 'Reformation Report')
@section('page-title', 'Reformation Report')
@section('content')
<div class="dashboard-content">
    <section class="panel"><div class="panel-heading"><div><a class="text-button" href="{{ route('cases.show', $caseRecord->complaint_id) }}"><i class="bi bi-arrow-left"></i> Back to case</a><h2 class="section-title" style="margin-top:12px">Reformation progress · {{ $caseRecord->case_number }}</h2></div><button type="button" class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer"></i> Print / Save PDF</button></div>
        <p><strong>Complainant:</strong> {{ $caseRecord->complainant_name }} &nbsp; <strong>Current status:</strong> {{ $caseRecord->status }}</p>
        <h3 class="section-title" style="margin:20px 0 8px">Uploaded reports</h3>
        @forelse ($reports as $report)<div class="dashboard-list-row"><div><strong>{{ $report->report_title }}</strong><div class="student-case-meta">Uploaded {{ $report->created_at }}</div></div><a class="text-button" href="{{ asset($report->file_path) }}" target="_blank" rel="noopener">Open attachment</a></div>@empty<div class="empty-state">No reformation report files have been uploaded.</div>@endforelse
        <h3 class="section-title" style="margin:20px 0 8px">Session progress</h3>
        <div class="table-responsive"><table class="dashboard-table"><thead><tr><th>Date</th><th>Activity</th><th>Attendance</th><th>Status</th><th>Notes</th></tr></thead><tbody>@forelse ($sessions as $session)<tr><td>{{ $session->progress_date }}</td><td>{{ $session->activity }}</td><td>{{ $session->attendance }}</td><td>{{ $session->progress_status }}</td><td>{{ $session->remarks }}</td></tr>@empty<tr><td colspan="5" class="empty-state">No session records are available.</td></tr>@endforelse</tbody></table></div>
    </section>
</div>
@endsection
