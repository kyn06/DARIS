@extends('layouts.app')
@section('title', 'Reformation Session History')
@section('page-title', 'Reformation Session History')
@section('content')
<div class="dashboard-content">
    <section class="panel"><div class="panel-heading"><div><a class="text-button" href="{{ route('cases.show', $caseRecord->complaint_id) }}"><i class="bi bi-arrow-left"></i> Back to case</a><h2 class="section-title" style="margin-top:12px">{{ $caseRecord->case_number }} · Complete Session History</h2><p class="activity-description">Chronological activity and attendance log.</p></div><span class="status-badge">{{ count($sessions) }} sessions</span></div>
        <div class="table-responsive"><table class="dashboard-table"><thead><tr><th>#</th><th>Activity</th><th>Date</th><th>Attendance</th><th>Progress</th><th>Next session</th><th>Notes</th><th>Coordinator</th></tr></thead><tbody>
            @forelse ($sessions as $session)<tr><td>{{ $loop->iteration }}</td><td>{{ $session->activity }}</td><td>{{ $session->progress_date }}</td><td>{{ $session->attendance }}</td><td>{{ $session->progress_status }}</td><td>{{ $session->next_session_date ?: '—' }}</td><td>{{ $session->remarks }}</td><td>{{ trim(($session->coordinator_first_name ?? '') . ' ' . ($session->coordinator_last_name ?? '')) ?: '—' }}</td></tr>@empty<tr><td colspan="8" class="empty-state">No reformation sessions have been recorded.</td></tr>@endforelse
        </tbody></table></div>
    </section>
</div>
@endsection
