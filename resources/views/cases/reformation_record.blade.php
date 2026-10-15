<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $pageTitle }} | DARIS</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261006b">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v=20261006a">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/system.css') }}?v=20261013b">
    <style>
        body { align-items: stretch; background: var(--bg-page, #f5f7f4); color: var(--text-primary, #172017); justify-content: flex-start; padding: 0; }
        .record-page { min-height: 100vh; width: 100%; }
        .record-wrap { margin: 0 auto; max-width: 1240px; padding: 24px; }
        .record-hero { align-items: flex-start; background: linear-gradient(135deg, #123c1b, #1d602c); border-radius: 12px; color: #fff; display: flex; gap: 20px; justify-content: space-between; margin-bottom: 20px; padding: 22px 24px; }
        .record-back { align-items: center; color: rgba(255,255,255,.82); display: inline-flex; font-size: 12px; gap: 6px; margin-bottom: 12px; text-decoration: none; }
        .record-back:hover { color: #fff; }
        .record-hero h1 { color: #fff; font-size: 24px; margin: 0 0 6px; }
        .record-hero p { color: rgba(255,255,255,.78); font-size: 13px; margin: 0; }
        .record-status { background: rgba(255,255,255,.16); border: 1px solid rgba(255,255,255,0.3); border-radius: 999px; color: #fff; font-size: 12px; font-weight: 700; padding: 6px 12px; white-space: nowrap; }
        .record-panel { background: #fff; border: 1px solid #dce5da; border-radius: 10px; box-shadow: 0 2px 7px rgba(18,60,27,.04); margin-bottom: 20px; padding: 20px; }
        .session-table-wrap { overflow-x: auto; width: 100%; margin-top: 12px; }
        .session-table { width: 100%; border-collapse: collapse; text-align: left; font-size: 13px; }
        .session-table th { background: #f4f8f3; color: #203521; font-weight: 700; padding: 12px; border-bottom: 2px solid #d5e4d2; white-space: nowrap; }
        .session-table td { padding: 12px; border-bottom: 1px solid #e8f0e6; vertical-align: middle; color: #212b21; }
        .session-table tr:hover td { background: #f9fbf8; }
        .session-notes-cell { max-width: 320px; font-size: 12.5px; color: #536052; line-height: 1.45; }
        
        html[data-theme="dark"] .record-panel { background: var(--surface-primary) !important; border-color: var(--border-primary) !important; color: var(--text-primary) !important; }
        html[data-theme="dark"] .session-table th { background: var(--surface-secondary) !important; color: var(--text-primary) !important; border-color: var(--border-primary) !important; }
        html[data-theme="dark"] .session-table td { border-color: var(--border-primary) !important; color: var(--text-primary) !important; }
        html[data-theme="dark"] .session-table tr:hover td { background: rgba(255,255,255,0.02) !important; }
        html[data-theme="dark"] .session-notes-cell { color: var(--text-muted) !important; }
        @media (max-width: 768px) { .record-wrap { padding: 16px; } .record-hero { flex-direction: column; } }
    </style>
</head>
<body>
    <div class="dashboard-shell">
        @include('layouts.sidebar')
        <div class="record-page app-content">
            @include('layouts.topbar')

            <main class="record-wrap">
                <div class="record-hero">
                    <div>
                        <a class="record-back" href="{{ route('cases.show') }}?id={!! (int) $complaintId !!}"><i class="bi bi-arrow-left"></i> Back to View Case</a>
                        <h1><i class="bi bi-journal-text"></i> Complete Session History â€” {{ $case['case_number'] }}</h1>
                        <p>Complete chronological timeline and attendance log of all reformation sessions.</p>
                    </div>
                    <div>
                        <span class="record-status">{{ $caseStatus }}</span>
                    </div>
                </div>

                <!-- Complete Session History Table -->
                <section class="panel record-panel">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                        <h2 style="display:flex; align-items:center; gap:8px; font-size:17px; margin:0;"><i class="bi bi-journal-text" style="color:#198754;"></i> Session Records</h2>
                        <span class="status-pill" style="background:#edf4eb; color:#375237; font-weight:700;">{!! (int) $totalSessions !!} Sessions Recorded</span>
                    </div>

                    @if (empty($reformationRecords))
                    <div style="text-align:center; padding:36px; background:var(--card-bg, #f8f9fa); border-radius:8px; border:1px dashed var(--border-color, #e5e7eb);">
                        <i class="bi bi-journal-x" style="font-size:32px; color:var(--muted-color, #6c757d); display:block; margin-bottom:8px;"></i>
                        <p class="muted" style="margin:0;">No reformation sessions have been recorded for this case yet.</p>
                    </div>
                    @else
                    <div class="session-table-wrap">
                        <table class="session-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Activity Type</th>
                                    <th>Session Date</th>
                                    <th>Attendance</th>
                                    <th>Progress Status</th>
                                    <th>Next Session</th>
                                    <th>Notes &amp; Attachments</th>
                                    <th>Logged By</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($reformationRecords as $index => $record)
                                @php
$att = $record['attendance'] ?? 'Attended';
                                $attBg = $att === 'Attended' ? '#d1fae5; color:#065f46' : ($att === 'Absent' ? '#fee2e2; color:#991b1b' : ($att === 'Excused' ? '#fef3c7; color:#92400e' : '#e0f2fe; color:#0369a1'));
                                $attachments = \App\Models\ReformationRecord::attachments((int) $record['reformation_record_id']);
@endphp
                                <tr>
                                    <td><strong>#{!! $index + 1 !!}</strong></td>
                                    <td><strong>{{ $record['activity'] ?? 'Reformation Session' }}</strong></td>
                                    <td style="white-space:nowrap;">{{ date('M d, Y', strtotime($record['progress_date'] ?: $record['created_at'])) }}</td>
                                    <td><span class="status-pill" style="background:{!! $attBg !!}; font-size:11px;">{{ $att }}</span></td>
                                    <td><span class="status-pill" style="font-size:11px;">{{ $record['progress_status'] ?? 'Ongoing' }}</span></td>
                                    <td style="white-space:nowrap;">{!! !empty($record['next_session_date']) ? h(date('M d, Y', strtotime($record['next_session_date']))) : 'â€”' !!}</td>
                                    <td class="session-notes-cell">
                                        @if (!empty($record['remarks']))
                                            <div>{{ $record['remarks'] }}</div>
                                        @endif
                                        @if (!empty($attachments))
                                            <div style="margin-top:6px; display:flex; gap:5px; flex-wrap:wrap;">
                                                @foreach ($attachments as $att)
                                                <a class="btn btn-secondary" target="_blank" href="{{ $attachmentUrl }}?id={!! (int) $att['evidence_id'] !!}&amp;mode=view" style="font-size:11px; padding:2px 6px;" title="{{ $att['original_filename'] }}"><i class="bi bi-paperclip"></i> {{ $att['original_filename'] }}</a>
                                                @endforeach
                                            </div>
                                        @endif
                                        @if (empty($record['remarks']) && empty($attachments))
                                            <span class="muted">â€”</span>
                                        @endif
                                    </td>
                                    <td style="white-space:nowrap; font-size:12px;">{{ person_name($record['coordinator_first_name'] ?? '', $record['coordinator_last_name'] ?? '') }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                </section>
            </main>
        </div>
    </div>
</body>
</html>
