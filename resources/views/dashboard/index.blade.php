@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title')
    @if ($isRespondent) Respondent Portal
    @elseif ($isCoordinator) {{ $roleLabel }} Workspace
    @else DARIS Dashboard @endif
@endsection

@section('content')
<div class="dashboard-content">
    @if ($isStudent && count($profileMissingFields))
        <section class="student-profile-reminder"><div><h2 class="student-profile-reminder-title">Complete your profile</h2><p class="student-profile-reminder-text">Add the missing details before submitting a complaint: {{ implode(', ', $profileMissingFields) }}.</p></div></section>
    @endif

    @if ($isStudent)
        <section class="dashboard-stat-grid">
            <article class="stat-card"><span>Total complaints</span><strong>{{ $studentSummary['total_complaints'] ?? 0 }}</strong></article>
            <article class="stat-card"><span>Pending review</span><strong>{{ $studentSummary['pending_cases'] ?? 0 }}</strong></article>
            <article class="stat-card"><span>Ongoing</span><strong>{{ $studentSummary['ongoing_cases'] ?? 0 }}</strong></article>
            <article class="stat-card"><span>Resolved</span><strong>{{ $studentSummary['resolved_cases'] ?? 0 }}</strong></article>
        </section>
        <section class="dashboard-grid">
            <article class="panel dashboard-wide"><div class="panel-heading"><div><h2 class="section-title">My recent complaints</h2><p class="activity-description">Updates to the complaints submitted by your account.</p></div></div>
                @forelse ($studentCases as $case)
                    <div class="dashboard-list-row"><div><strong>{{ $case->case_number }}</strong><div class="student-case-meta">{{ $case->case_classification }} · Submitted {{ $case->submitted_at ? \Illuminate\Support\Carbon::parse($case->submitted_at)->format('M d, Y') : 'date unavailable' }}</div></div><span class="status-badge">{{ $case->status }}</span></div>
                @empty <div class="empty-state">You have not submitted any complaints yet.</div> @endforelse
            </article>
            <article class="panel"><h2 class="section-title">Upcoming hearings</h2>
                @forelse ($hearings as $hearing)<div class="dashboard-list-row"><div><strong>{{ $hearing->case_number ?? 'Case hearing' }}</strong><div class="student-case-meta">{{ \Illuminate\Support\Carbon::parse($hearing->hearing_datetime)->format('M d, Y · h:i A') }}</div></div></div>
                @empty <div class="empty-state">No upcoming hearings.</div> @endforelse
            </article>
            @if (count($studentForwardedCases))<article class="panel dashboard-wide"><h2 class="section-title">Cases involving you</h2><p class="activity-description">These cases have been released to your account as a respondent.</p>@foreach ($studentForwardedCases as $case)<div class="dashboard-list-row"><div><strong>{{ $case->case_number }}</strong><div class="student-case-meta">{{ $case->case_classification }}</div></div><span class="status-badge">{{ $case->status }}</span></div>@endforeach</article>@endif
        </section>
    @elseif ($isRespondent)
        <section class="dashboard-stat-grid"><article class="stat-card"><span>Cases shared with you</span><strong>{{ $respondentSummary['total'] }}</strong></article><article class="stat-card"><span>Active cases</span><strong>{{ $respondentSummary['active'] }}</strong></article><article class="stat-card"><span>Resolved</span><strong>{{ $respondentSummary['resolved'] }}</strong></article><article class="stat-card"><span>Unread notifications</span><strong>{{ $unreadCount }}</strong></article></section>
        <section class="dashboard-grid"><article class="panel dashboard-wide"><h2 class="section-title">Action required</h2>
            @forelse ($respondentRequiredAction as $case)<div class="dashboard-list-row"><div><strong>{{ $case->case_number }}</strong><div class="student-case-meta">A counter-statement is needed for this active case.</div></div><span class="status-badge">{{ $case->status }}</span></div>@empty<div class="empty-state">No pending response actions.</div>@endforelse
        </article><article class="panel dashboard-wide"><h2 class="section-title">Cases involving you</h2>
            @forelse ($respondentCases as $case)<div class="dashboard-list-row"><div><strong>{{ $case->case_number }}</strong><div class="student-case-meta">{{ $case->case_classification }}</div></div><span class="status-badge">{{ $case->status }}</span></div>@empty<div class="empty-state">No cases have been released to your account.</div>@endforelse
        </article><article class="panel"><h2 class="section-title">Upcoming hearings</h2>@forelse ($hearings as $hearing)<div class="dashboard-list-row"><div><strong>{{ $hearing->case_number ?? 'Case hearing' }}</strong><div class="student-case-meta">{{ \Illuminate\Support\Carbon::parse($hearing->hearing_datetime)->format('M d, Y · h:i A') }}</div></div></div>@empty<div class="empty-state">No upcoming hearings.</div>@endforelse</article></section>
    @else
        <section class="dashboard-stat-grid">
            <article class="stat-card"><span>Total cases</span><strong>{{ $summary['total_cases'] ?? 0 }}</strong></article>
            <article class="stat-card"><span>Under review</span><strong>{{ $summary['pending_cases'] ?? 0 }}</strong></article>
            <article class="stat-card"><span>Ongoing reformation</span><strong>{{ $summary['ongoing_cases'] ?? 0 }}</strong></article>
            <article class="stat-card"><span>Resolved</span><strong>{{ $summary['resolved_cases'] ?? 0 }}</strong></article>
            <article class="stat-card"><span>Upcoming hearings</span><strong>{{ $summary['scheduled_hearings'] ?? 0 }}</strong></article>
            <article class="stat-card"><span>Active student accounts</span><strong>{{ $summary['total_students'] ?? 0 }}</strong></article>
        </section>
        <form class="dashboard-filters panel" method="get" action="{{ route('dashboard') }}"><label>Year <input type="number" name="year" value="{{ $filters['year'] ?: '' }}" min="2000" max="{{ now()->year + 1 }}"></label><label>From <input type="date" name="date_from" value="{{ $filters['date_from'] }}"></label><label>To <input type="date" name="date_to" value="{{ $filters['date_to'] }}"></label><button class="btn btn-primary" type="submit">Filter</button><a class="text-button" href="{{ route('dashboard') }}">Reset</a></form>
        <section class="dashboard-grid">
            <article class="panel chart-panel"><h2 class="section-title">Cases by month</h2><canvas id="casesByMonth" aria-label="Cases by month chart"></canvas></article>
            <article class="panel chart-panel"><h2 class="section-title">Cases by status</h2><canvas id="casesByStatus" aria-label="Cases by status chart"></canvas></article>
            <article class="panel dashboard-wide"><div class="panel-heading"><div><h2 class="section-title">Recent cases</h2><p class="activity-description">Cases matching the selected reporting period.</p></div><a class="text-button" href="{{ route('reports.index') }}">Open reports</a></div>
                <div class="table-responsive"><table class="dashboard-table"><thead><tr><th>Case number</th><th>Classification</th><th>Complainant</th><th>Status</th><th>Submitted</th></tr></thead><tbody>
                    @forelse ($caseRows as $case)<tr><td>{{ $case->case_number }}</td><td>{{ $case->case_classification }}</td><td>{{ $case->complainant_name }}</td><td><span class="status-badge">{{ $case->status }}</span></td><td>{{ $case->submitted_at ? \Illuminate\Support\Carbon::parse($case->submitted_at)->format('M d, Y') : '—' }}</td></tr>@empty<tr><td colspan="5" class="empty-state">No cases match these filters.</td></tr>@endforelse
                </tbody></table></div>
            </article>
            @if (count($assignedCases))<article class="panel dashboard-wide"><h2 class="section-title">Assigned cases</h2>@foreach ($assignedCases as $case)<div class="dashboard-list-row"><div><strong>{{ $case->case_number }}</strong><div class="student-case-meta">{{ $case->case_classification }}</div></div><span class="status-badge">{{ $case->status }}</span></div>@endforeach</article>@endif
            <article class="panel"><h2 class="section-title">Upcoming hearings</h2>@forelse ($hearings as $hearing)<div class="dashboard-list-row"><div><strong>{{ $hearing->case_number ?? 'Case hearing' }}</strong><div class="student-case-meta">{{ \Illuminate\Support\Carbon::parse($hearing->hearing_datetime)->format('M d, Y · h:i A') }}</div></div></div>@empty<div class="empty-state">No scheduled hearings.</div>@endforelse</article>
            <article class="panel"><h2 class="section-title">Recent activity</h2>@forelse ($activities as $activity)<div class="dashboard-list-row"><div><strong>{{ $activity->action }}</strong><div class="student-case-meta">{{ $activity->user_name }} · {{ $activity->created_at ? \Illuminate\Support\Carbon::parse($activity->created_at)->diffForHumans() : '' }}</div></div></div>@empty<div class="empty-state">No recent activity.</div>@endforelse</article>
        </section>
    @endif

    <section class="dashboard-grid dashboard-bottom">
        <article class="panel"><div class="panel-heading"><h2 class="section-title">Recent notifications</h2><a class="text-button" href="{{ route('notifications.index') }}">View all</a></div>
            @forelse ($notifications as $notification)<a class="dashboard-list-row dashboard-notification" href="{{ url('/' . \App\Models\Notification::resolveLink($notification->link, ['role' => $roleKey])) }}"><div><strong>{{ $notification->title }}</strong><div class="student-case-meta">{{ $notification->message }}</div></div><small>{{ $notification->created_at?->diffForHumans() }}</small></a>@empty<div class="empty-state">No recent notifications.</div>@endforelse
        </article>
        <article class="panel dashboard-shortcuts"><h2 class="section-title">Shortcuts</h2>
            @if ($canViewAnalytics)<a class="dashboard-shortcut" href="{{ route('reports.index') }}"><i class="bi bi-bar-chart"></i> Reports</a>@endif
            <a class="dashboard-shortcut" href="{{ route('messages.index') }}"><i class="bi bi-chat-dots"></i> Messages</a>
            <a class="dashboard-shortcut" href="{{ route('notifications.index') }}"><i class="bi bi-bell"></i> Notifications</a>
        </article>
    </section>
</div>
@endsection

@push('head')<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>@endpush
@push('scripts')
<script>
const monthly = @json(collect($monthly)->map(fn($row) => ['label' => $row->month, 'value' => (int) $row->total])->all());
const statuses = @json(collect($statusRows)->map(fn($row) => ['label' => $row->label, 'value' => (int) $row->total])->all());
const monthCanvas = document.getElementById('casesByMonth');
const statusCanvas = document.getElementById('casesByStatus');
if (window.Chart && monthCanvas && statusCanvas) {
  new Chart(monthCanvas, {type:'line',data:{labels:monthly.map(x=>x.label),datasets:[{label:'Cases',data:monthly.map(x=>x.value),borderColor:'#1a9d00',backgroundColor:'rgba(26,157,0,.12)',fill:true,tension:.3}]},options:{responsive:true,maintainAspectRatio:false}});
  new Chart(statusCanvas, {type:'doughnut',data:{labels:statuses.map(x=>x.label),datasets:[{data:statuses.map(x=>x.value),backgroundColor:['#1a9d00','#e0a800','#2b6cb0','#7b61a8','#d05b45','#46a6a0']}]},options:{responsive:true,maintainAspectRatio:false}});
}
</script>
@endpush
