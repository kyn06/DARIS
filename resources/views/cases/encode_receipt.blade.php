<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complaint Acknowledgment | DARIS</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261006b">
    <link rel="stylesheet" href="{{ asset('css/system.css') }}?v=8">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v=20261006a">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { align-items: stretch; justify-content: flex-start; background: var(--bg-page, #f5f7f4); padding: 0; }
        .receipt-wrap { max-width: 760px; margin: 0 auto; padding: 24px 16px; }
        .receipt-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 16px; }
        .receipt-notice { background: rgba(26, 157, 0, 0.08); border: 1px solid rgba(26, 157, 0, 0.35); border-radius: 8px; color: var(--status-success-text, #137500); font-size: 14px; margin-bottom: 16px; padding: 12px 14px; }
        .receipt { background: var(--surface-primary, #fff); border: 1px solid var(--border-primary, #dce5da); border-radius: 10px; color: var(--text-primary, #172017); padding: 26px; }
        .receipt h1 { font-size: 20px; margin: 0 0 4px; }
        .receipt .sub { color: var(--text-muted, #536052); font-size: 13px; margin: 0 0 18px; }
        .receipt dl { display: grid; gap: 8px 16px; grid-template-columns: max-content 1fr; margin: 0 0 18px; }
        .receipt dt { color: var(--text-muted, #536052); font-size: 13px; }
        .receipt dd { font-size: 14px; font-weight: 600; margin: 0; }
        .claim-box { border: 2px dashed var(--accent, #1A9D00); border-radius: 10px; margin: 18px 0; padding: 14px 16px; }
        .claim-box .code { font-family: ui-monospace, SFMono-Regular, Consolas, monospace; font-size: 28px; font-weight: 700; letter-spacing: .14em; margin: 6px 0; }
        .receipt ol { font-size: 13.5px; line-height: 1.6; margin: 6px 0 0 18px; }
        .receipt .fine { color: var(--text-muted, #536052); font-size: 12px; margin-top: 16px; }
        @media print {
            .dashboard-shell > :not(.app-content), .topbar, .receipt-actions, .receipt-notice, .no-print { display: none !important; }
            body, .receipt { background: #fff !important; color: #000 !important; }
            .receipt { border: 0; padding: 0; }
            .receipt-wrap { padding: 0; }
        }
        @media (max-width: 560px) { .receipt dl { grid-template-columns: 1fr; } .receipt { padding: 18px; } }
    </style>
</head>

<body>
    <div class="dashboard-shell">
        @include('layouts.sidebar')
        <div class="app-content">
            @include('layouts.topbar', ['pageTitle' => 'Complaint Acknowledgment'])

            <main class="receipt-wrap">
                <div class="receipt-notice"><i class="bi bi-check2-circle"></i>
                    Complaint {{ $case['case_number'] }} was encoded and sent to the SDRU Head for verification.
                    @if ($invited) A link request was also sent to the existing DARIS account that matches the complainant's email or student number. @endif
                </div>
                <div class="receipt-actions">
                    <button type="button" class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer"></i> Print Acknowledgment</button>
                    <a class="btn btn-secondary" href="{{ route('cases.show') }}?id={!! (int) $case['complaint_id'] !!}"><i class="bi bi-eye"></i> View Case</a>
                    <a class="btn btn-secondary" href="{{ route('cases.encode') }}"><i class="bi bi-plus-lg"></i> Encode Another</a>
                </div>

                <article class="receipt">
                    <h1>SDRU Complaint Acknowledgment</h1>
                    <p class="sub">Student Discipline and Reformation Unit · Central Luzon State University</p>
                    <p class="sub">Recorded in DARIS — Discipline and Reformation Information System</p>
                    <dl>
                        <dt>Case Number</dt><dd>{{ $case['case_number'] }}</dd>
                        <dt>Complainant</dt><dd>{{ $case['complainant_name'] }}</dd>
                        <dt>Received Via</dt><dd>{{ case_source_label($case) }}</dd>
                        <dt>Date Received</dt><dd>{{ !empty($case['received_at']) ? date('F j, Y g:i A', strtotime($case['received_at'])) : '—' }}</dd>
                        <dt>Date Encoded</dt><dd>{{ date('F j, Y g:i A', strtotime($case['submitted_at'])) }}</dd>
                        <dt>Received By</dt><dd>{{ person_name($case['encoded_by_first_name'] ?? '', $case['encoded_by_last_name'] ?? '') }}</dd>
                        <dt>Current Status</dt><dd>{{ $case['status'] }}</dd>
                        <dt>Evidence Received</dt><dd>{{ $evidenceFileCount || $evidenceLinkCount
                            ? trim(($evidenceFileCount ? $evidenceFileCount . ' ' . ($evidenceFileCount === 1 ? 'file' : 'files') : '') . ($evidenceFileCount && $evidenceLinkCount ? ', ' : '') . ($evidenceLinkCount ? $evidenceLinkCount . ' ' . ($evidenceLinkCount === 1 ? 'link' : 'links') : ''))
                            : 'None' }}</dd>
                    </dl>

                    @if ($claimCode !== '')
                        <div class="claim-box">
                            <div>Your DARIS claim code (keep it private):</div>
                            <div class="code">{{ $claimCode }}</div>
                            <div>Valid until {{ date('F j, Y', strtotime('+' . $claimCodeValidDays . ' days')) }}. It can be used once.</div>
                        </div>
                        <strong>To track this complaint online (optional):</strong>
                        <ol>
                            <li>Sign in to DARIS at {{ url('/') }} with your own account, or create one.</li>
                            <li>Open <em>My Cases</em>, choose <em>Link a Complaint</em>, and enter the case number and claim code above.</li>
                            <li>Your account's email or student number must match the details you gave the SDRU office.</li>
                        </ol>
                    @else
                        <p class="no-print muted"><i class="bi bi-info-circle"></i> The claim code is shown only once, right after encoding. To give the complainant a new one, open the case and use <em>Issue New Claim Code</em>.</p>
                    @endif

                    <p class="fine">You do not need a DARIS account for SDRU to process this complaint. The SDRU will contact you using the details you provided. Bring this slip or quote the case number when following up with the SDRU office.</p>
                </article>
            </main>
        </div>
    </div>
</body>

</html>
