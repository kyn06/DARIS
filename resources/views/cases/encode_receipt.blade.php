<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complaint Acknowledgment | DARIS</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261006b">
    <link rel="stylesheet" href="{{ asset('css/system.css') }}?v=20261019a">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v=20261016d">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { align-items: stretch; justify-content: flex-start; background: var(--bg-page, #f5f7f4); padding: 0; }
        .receipt-wrap { max-width: 760px; margin: 0 auto; padding: 24px 16px; }
        .receipt-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 16px; }
        .receipt-notice { align-items: flex-start; background: rgba(26, 157, 0, 0.08); border: 1px solid rgba(26, 157, 0, 0.35); border-radius: 8px; color: var(--status-success-text, #137500); display: flex; font-size: 14px; gap: 10px; margin-bottom: 16px; padding: 12px 14px; }
        .receipt-notice strong { display: block; font-size: 15px; }
        .receipt { background: var(--surface-primary, #fff); border: 1px solid var(--border-primary, #dce5da); border-radius: 10px; color: var(--text-primary, #172017); padding: 28px 30px; }
        .receipt-head { align-items: center; border-bottom: 2px solid #1a9d00; display: flex; gap: 14px; margin-bottom: 18px; padding-bottom: 12px; }
        .receipt-head img { height: 60px; width: 60px; }
        .receipt-head .head-text { flex: 1; text-align: center; color: #123c1b; }
        .receipt-head .uni { font-size: 15px; font-weight: 700; letter-spacing: .03em; }
        .receipt-head .unit { font-size: 12.5px; }
        .receipt-head .sys { font-size: 13px; font-weight: 700; }
        .receipt h1 { font-size: 19px; letter-spacing: .04em; margin: 0 0 14px; text-align: center; color: #123c1b; }
        .receipt .reference { background: #eef6ee; border: 1.5px solid #1a9d00; border-radius: 8px; margin: 0 auto 16px; max-width: 360px; padding: 8px 12px; text-align: center; }
        .receipt .reference span { color: #2f4a2c; display: block; font-size: 12px; }
        .receipt .reference strong { color: #123c1b; font-size: 24px; letter-spacing: .04em; }
        .receipt .message { font-size: 14px; line-height: 1.6; margin: 0 0 14px; }
        .receipt dl { display: grid; gap: 0; grid-template-columns: max-content 1fr; margin: 0 0 16px; }
        .receipt dt, .receipt dd { border-bottom: 1px solid #dce5da; padding: 7px 14px 7px 0; }
        .receipt dt { color: var(--text-muted, #536052); font-size: 13px; }
        .receipt dd { font-size: 14px; font-weight: 600; margin: 0; }
        .claim-box { border: 2px dashed var(--accent, #1A9D00); border-radius: 10px; margin: 18px 0; padding: 14px 16px; }
        .claim-box .code { font-family: ui-monospace, SFMono-Regular, Consolas, monospace; font-size: 28px; font-weight: 700; letter-spacing: .14em; margin: 6px 0; }
        .receipt ol { font-size: 13.5px; line-height: 1.6; margin: 6px 0 0 18px; }
        .receipt .fine { color: var(--text-muted, #536052); font-size: 12px; margin-top: 16px; }
        .receipt .office { color: #123c1b; font-size: 12.5px; line-height: 1.5; margin-top: 16px; }
        @page { size: A4; margin: 18mm 18mm 16mm; }
        @media print {
            .dashboard-shell > :not(.app-content), .topbar, .receipt-actions, .receipt-notice, .no-print, .sidebar, #app-sidebar, .cookie-banner, .chatbot-widget { display: none !important; }
            html, body, .dashboard-shell, .app-content { background: #fff !important; display: block !important; height: auto !important; margin: 0 !important; min-height: 0 !important; padding: 0 !important; }
            body > :not(.dashboard-shell), .app-content > :not(.receipt-wrap), .receipt-wrap > :not(.receipt) { display: none !important; }
            .app-content, .receipt-wrap { border: 0 !important; box-shadow: none !important; }
            body, .receipt { color: #000 !important; font-size: 11pt; }
            .receipt { border: 0; border-radius: 0; box-shadow: none; padding: 0; }
            .receipt-wrap { max-width: none; padding: 0; }
            .receipt .reference, .claim-box { break-inside: avoid; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
        @media (max-width: 560px)        }
        @media (max-width: 560px) { .receipt dl { grid-template-columns: 1fr; } .receipt { padding: 18px; } }
    </style>
</head>

<body>
    <div class="dashboard-shell sicms-print-allowed">{{-- the acknowledgment is meant to be printed --}}
        @include('layouts.sidebar')
        <div class="app-content">
            @include('layouts.topbar', ['pageTitle' => 'Complaint Acknowledgment'])

            <main class="receipt-wrap">
                <div class="receipt-notice" role="status"><i class="bi bi-check2-circle" aria-hidden="true"></i>
                    <div><strong>Complaint submitted successfully.</strong>
                        Reference number {{ $acknowledgment['caseNumber'] }} was sent to the SDRU Head for verification.
                        @if ($invited) A link request was also sent to the existing DARIS account that matches the complainant's email or student number. @endif
                    </div>
                </div>
                <div class="receipt-actions">
                    <button type="button" class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer"></i> Print Acknowledgment</button>
                    <a class="btn btn-primary" href="{{ route('cases.encode_receipt_pdf') }}?id={!! (int) $case['complaint_id'] !!}"><i class="bi bi-file-earmark-pdf"></i> Save as PDF</a>
                    <a class="btn btn-secondary" href="{{ route('cases.show') }}?id={!! (int) $case['complaint_id'] !!}"><i class="bi bi-eye"></i> View Case</a>
                    <a class="btn btn-secondary" href="{{ route('cases.encode') }}"><i class="bi bi-plus-lg"></i> Encode Another</a>
                </div>

                {{-- Same content as the PDF (StaffComplaintController::acknowledgment): no narrative, statements or evidence. --}}
                <article class="receipt" aria-label="Complaint acknowledgment">
                    <header class="receipt-head">
                        <img src="{{ asset('assets/clsulogo.png') }}" alt="CLSU seal">
                        <div class="head-text">
                            <div class="uni">CENTRAL LUZON STATE UNIVERSITY</div>
                            <div class="unit">Student Discipline and Reformation Unit (SDRU)</div>
                            <div class="sys">Discipline and Reformation Information System (DARIS)</div>
                        </div>
                    </header>
                    <h1>COMPLAINT ACKNOWLEDGMENT</h1>
                    <div class="reference"><span>Complaint Reference Number</span><strong>{{ $acknowledgment['caseNumber'] }}</strong></div>
                    <p class="message">{{ $acknowledgment['message'] }}</p>
                    <dl>
                        @foreach ($acknowledgment['details'] as [$label, $value])
                            <dt>{{ $label }}</dt><dd>{{ $value }}</dd>
                        @endforeach
                    </dl>

                    @if ($acknowledgment['claim'])
                        <div class="claim-box">
                            <div>DARIS claim code (keep it private; it can be used once):</div>
                            <div class="code">{{ $acknowledgment['claim']['code'] }}</div>
                            <div>Valid until {{ $acknowledgment['claim']['valid_until'] }}.</div>
                        </div>
                        <strong>To track this complaint online (optional):</strong>
                        <ol>
                            @foreach ($acknowledgment['claim']['steps'] as $step)<li>{{ $step }}</li>@endforeach
                        </ol>
                    @else
                        <p class="no-print muted"><i class="bi bi-info-circle"></i> The claim code is shown only once, right after encoding. To give the complainant a new one, open the case and use <em>Issue New Claim Code</em>.</p>
                    @endif

                    <p class="fine">{{ $acknowledgment['closing'] }}</p>
                    <div class="office">
                        @foreach (\App\Services\ComplaintAcknowledgmentPdf::OFFICE_LINES as $index => $line)
                            <div @if ($index === 0) style="font-weight:700" @endif>{{ $line }}</div>
                        @endforeach
                    </div>
                </article>
            </main>
        </div>
    </div>
</body>

</html>
