<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Previous Versions â€” {{ $case['case_number'] }} | DARIS</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261006b">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v=20261006a">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/system.css') }}?v=20261013b">
    <style>
        body { align-items: stretch; background: var(--bg-page, #f5f7f4); color: var(--text-primary, #157000); justify-content: flex-start; padding: 0; }
        .versions-wrap { margin: 0 auto; max-width: 1180px; padding: 24px 16px; }
        .versions-back-row { margin: 0 0 18px; }
        .versions-back {
            align-items: center;
            border: 1px solid transparent;
            display: inline-flex;
            font-size: 13px;
            font-weight: 700;
            gap: 9px;
            min-height: 44px;
            padding: 0 14px;
            text-decoration: none;
            transition: background-color .16s ease, border-color .16s ease, box-shadow .16s ease, transform .16s ease;
        }
        .versions-back:hover {
            transform: translateX(-2px);
        }
        .versions-back:focus-visible {
            outline: 3px solid var(--status-success-text, #1b6b2a);
            outline-offset: 3px;
        }
        .versions-back i { font-size: 16px; }
        .versions-note { color: var(--text-muted, #5f6f5c); font-size: 13px; margin: 0 0 16px; }
        .version-subject { margin-bottom: 22px; }
        .version-list { display: grid; gap: 10px; }
        .version-card { background: var(--surface-primary, #fff); border: 1px solid var(--border-primary, #dce5da); border-radius: 10px; padding: 14px 16px; }
        .version-card summary { cursor: pointer; display: flex; flex-wrap: wrap; gap: 6px 14px; align-items: baseline; }
        .version-badge { background: #123c1b; border-radius: 6px; color: #fff; font-size: 12px; font-weight: 800; padding: 2px 8px; }
        .version-meta { color: var(--text-muted, #5f6f5c); font-size: 12.5px; }
        .version-request { background: var(--surface-inset, #eef6ee); border-radius: 8px; font-size: 13px; margin: 10px 0 0; padding: 8px 10px; }
        .version-body { display: grid; gap: 8px; margin-top: 10px; font-size: 13.5px; }
        .version-body dl { display: grid; gap: 4px 14px; grid-template-columns: minmax(150px, max-content) 1fr; margin: 0; }
        .version-body dt { color: var(--text-muted, #5f6f5c); }
        .version-body dd { margin: 0; overflow-wrap: anywhere; white-space: pre-line; }
        .version-body h4 { font-size: 13px; margin: 8px 0 2px; }
        .compare-form { align-items: end; display: flex; flex-wrap: wrap; gap: 10px; margin: 10px 0 0; }
        .compare-form select { width: auto; min-width: 90px; }
        .diff-table { border-collapse: collapse; font-size: 13px; width: 100%; }
        .diff-table th, .diff-table td { border-bottom: 1px solid var(--border-primary, #dce5da); padding: 7px 8px; text-align: left; vertical-align: top; overflow-wrap: anywhere; white-space: pre-line; }
        .change { border-radius: 999px; font-size: 11px; font-weight: 800; padding: 2px 8px; text-transform: uppercase; white-space: nowrap; }
        .change-added { background: #e6f4e3; color: #1b6b12; }
        .change-removed { background: #fdeceb; color: #a92c23; }
        .change-changed { background: #fff4d6; color: #8a5a00; }
        .table-scroll { overflow-x: auto; }
    </style>
</head>
<body>
    <div class="dashboard-shell">
        @include('layouts.sidebar')
        <div class="app-content">
            @include('layouts.topbar', ['pageTitle' => 'Previous Versions â€” ' . $case['case_number']])
            <main class="versions-wrap">
                <div class="versions-back-row">
                    <a class="btn btn-primary versions-back" href="{{ route('cases.show') }}?id={!! (int) $case['complaint_id'] !!}">
                        <i class="bi bi-arrow-left" aria-hidden="true"></i>
                        <span>Back to case {{ $case['case_number'] }}</span>
                    </a>
                </div>
                <p class="versions-note"><i class="bi bi-shield-lock"></i> SDRU personnel only. Versions are read-only records of each formal submission.
                    Differences are listed as recorded, without interpretation.</p>

                @if ($comparison)
                    <section class="panel" id="comparison">
                        <h2>{{ $comparison['subject']['title'] }}: V{{ $comparison['from']['version_no'] }} compared with V{{ $comparison['to']['version_no'] }}</h2>
                        @if (!$comparison['rows'])
                            <p class="muted">No differences between these versions.</p>
                        @else
                            <div class="table-scroll"><table class="diff-table">
                                <thead><tr><th>Section</th><th>Item</th><th>Change</th><th>V{{ $comparison['from']['version_no'] }}</th><th>V{{ $comparison['to']['version_no'] }}</th></tr></thead>
                                <tbody>
                                    @foreach ($comparison['rows'] as $row)
                                        <tr><td>{{ $row['section'] }}</td><td>{{ $row['item'] }}</td><td><span class="change change-{{ $row['change'] }}">{{ $row['change'] }}</span></td><td>{{ $row['before'] }}</td><td>{{ $row['after'] }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table></div>
                        @endif
                    </section>
                @endif

                @foreach ($subjects as $subject)
                    <section class="version-subject">
                        <h2>{{ $subject['title'] }}</h2>
                        @if (!$subject['versions'])
                            <p class="muted">No versions recorded yet. A version is recorded at each formal submission.</p>
                        @else
                            @if (count($subject['versions']) > 1)
                                <form class="compare-form" method="GET" action="{{ route('cases.versions') }}">
                                    <input type="hidden" name="id" value="{!! (int) $case['complaint_id'] !!}">
                                    <input type="hidden" name="type" value="{{ $subject['type'] }}">
                                    <input type="hidden" name="subject" value="{!! (int) $subject['id'] !!}">
                                    <label>Compare <select name="from">@foreach ($subject['versions'] as $v)<option value="{{ $v['version_no'] }}" @selected($loop->remaining === 1)>V{{ $v['version_no'] }}</option>@endforeach</select></label>
                                    <label>with <select name="to">@foreach ($subject['versions'] as $v)<option value="{{ $v['version_no'] }}" @selected($loop->last)>V{{ $v['version_no'] }}</option>@endforeach</select></label>
                                    <button class="btn btn-secondary" type="submit"><i class="bi bi-arrow-left-right"></i> Compare</button>
                                </form>
                            @endif
                            <div class="version-list" style="margin-top:10px">
                                @foreach (array_reverse($subject['versions']) as $version)
                                    @php $snap = $version['snapshot']; @endphp
                                    <details class="version-card" @if ($loop->first) open @endif>
                                        <summary>
                                            <span class="version-badge">V{{ $version['version_no'] }}</span>
                                            <strong>{{ $loop->first ? 'Current submission' : 'Earlier submission' }}</strong>
                                            <span class="version-meta">Submitted {{ date('M d, Y h:i A', strtotime($version['submitted_at'])) }} by {{ person_name($version['first_name'] ?? '', $version['last_name'] ?? '') ?: 'Unknown' }}</span>
                                            @if ($version['is_baseline'])<span class="version-meta">(recorded from the stored record when version history began)</span>@endif
                                        </summary>
                                        @if ($version['revision_request'])
                                            <div class="version-request">
                                                <strong>Resubmitted after a revision request</strong>
                                                by {{ $version['revision_request']['requested_by'] ?: 'SDRU' }}@if (!empty($version['revision_request']['requested_at'])) on {{ date('M d, Y h:i A', strtotime($version['revision_request']['requested_at'])) }}@endif.
                                                @if (($version['revision_request']['official_remarks'] ?? '') !== '')<div><strong>Official remarks:</strong> {{ $version['revision_request']['official_remarks'] }}</div>@endif
                                                @if (!empty($version['revision_request']['fields']))<div><strong>Requested areas:</strong> {{ implode(', ', array_map(fn ($f) => ucwords(str_replace('_', ' ', $f)), $version['revision_request']['fields'])) }}</div>@endif
                                            </div>
                                        @endif
                                        <div class="version-body">
                                            <dl>
                                                @foreach ($snap['fields'] ?? [] as $field => $value)
                                                    @if ($value !== '')<dt>{{ ucwords(str_replace(['complainant_', '_'], ['', ' '], $field)) }}</dt><dd>{{ $value }}</dd>@endif
                                                @endforeach
                                            </dl>
                                            @foreach (['respondents' => 'Respondents', 'witnesses' => 'Witnesses'] as $group => $label)
                                                @if (!empty($snap[$group]))
                                                    <h4>{{ $label }}</h4>
                                                    <ul>@foreach ($snap[$group] as $person)<li>{{ \App\Models\SubmissionVersion::personSummary($person) }}</li>@endforeach</ul>
                                                @endif
                                            @endforeach
                                            <h4>Evidence</h4>
                                            @if (empty($snap['evidence']) && empty($snap['links']))
                                                <p class="muted">None.</p>
                                            @else
                                                <ul>
                                                    @foreach ($snap['evidence'] ?? [] as $file)
                                                        <li><a target="_blank" href="{{ route('complaints.attachment') }}?id={!! (int) $file['evidence_id'] !!}&amp;mode=view">{{ $file['original_filename'] }}</a></li>
                                                    @endforeach
                                                    @foreach ($snap['links'] ?? [] as $url)<li>{{ $url }}</li>@endforeach
                                                </ul>
                                            @endif
                                        </div>
                                    </details>
                                @endforeach
                            </div>
                        @endif
                    </section>
                @endforeach
            </main>
        </div>
    </div>
</body>
</html>
