@extends('layouts.app')
@section('title', 'Case Management')
@section('page-title', 'Case Management')
@section('content')
<div class="dashboard-content">
    <section class="panel">
        <div class="panel-heading"><div><h2 class="section-title">Cases</h2><p class="activity-description">Review and track cases assigned to your role.</p></div><span class="status-badge">{{ $cases->total() }} records</span></div>
        <form method="get" action="{{ route('cases.index') }}" class="dashboard-filters">
            <label>Search<input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Case number or complainant"></label>
            <label>Status<select name="status"><option value="">All statuses</option>@foreach ($statuses as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>@endforeach</select></label>
            <label>Classification<select name="classification"><option value="">All classifications</option>@foreach ($classifications as $classification)<option value="{{ $classification }}" @selected(($filters['classification'] ?? '') === $classification)>{{ $classification }}</option>@endforeach</select></label>
            <label>Source<select name="source"><option value="all">All cases</option><option value="online" @selected(($filters['source'] ?? '') === 'online')>Online</option><option value="legacy" @selected(($filters['source'] ?? '') === 'legacy')>Migrated</option></select></label>
            <label>Year<input type="number" name="year" min="1900" max="2100" value="{{ $filters['year'] ?? '' }}"></label>
            <button class="btn btn-primary" type="submit">Filter</button><a class="text-button" href="{{ route('cases.index') }}">Reset</a>
        </form>
        <div class="table-responsive" style="margin-top:18px"><table class="dashboard-table"><thead><tr><th>Case</th><th>Complainant</th><th>Respondent(s)</th><th>Classification</th><th>Status</th><th>Date</th><th></th></tr></thead><tbody>
            @forelse ($cases as $case)
                <tr><td><strong>{{ $case->case_number }}</strong><div class="student-case-meta">{{ $case->complaint_title }}</div></td><td>{{ $case->complainant_name }}</td><td>{{ $case->respondent_names ?: 'Not recorded' }}</td><td>{{ $case->case_classification ?: 'Unclassified' }}</td><td><span class="status-badge">{{ $case->status }}</span></td><td>{{ $case->original_case_date ? \Illuminate\Support\Carbon::parse($case->original_case_date)->format('M d, Y') : ($case->submitted_at ? \Illuminate\Support\Carbon::parse($case->submitted_at)->format('M d, Y') : '—') }}</td><td><a class="btn btn-secondary" href="{{ route('cases.show', $case->complaint_id) }}">View details</a></td></tr>
            @empty <tr><td colspan="7" class="empty-state">No cases match these filters.</td></tr>@endforelse
        </tbody></table></div>
        <div style="margin-top:16px">{{ $cases->links() }}</div>
    </section>
</div>
@endsection
