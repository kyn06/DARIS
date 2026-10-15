<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Link a Complaint | DARIS</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261006b">
    <link rel="stylesheet" href="{{ asset('css/system.css') }}?v=20261013b">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v=20261006a">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { align-items: stretch; background: var(--bg-page, #f5f7f4); color: var(--text-primary, #172017); display: block; justify-content: flex-start; padding: 0; }
        .link-wrap { max-width: 760px; margin: 0 auto; padding: 24px 16px; }
        .link-wrap h1 { font-size: 22px; margin: 0 0 4px; }
        .link-wrap .intro { color: var(--text-muted, #637060); font-size: 13px; margin: 0 0 18px; }
        .link-card { background: var(--surface-primary, #fff); border: 1px solid var(--border-primary, #dce5da); border-radius: 8px; margin-bottom: 16px; padding: 18px; }
        .link-card h2 { font-size: 16px; margin: 0 0 6px; }
        .link-card p { color: var(--text-muted, #637060); font-size: 13px; margin: 0 0 12px; }
        .link-grid { display: grid; gap: 12px; grid-template-columns: 1fr 1fr; }
        .link-grid .field { display: flex; flex-direction: column; gap: 6px; }
        .link-grid label { font-size: 13px; font-weight: 600; }
        .link-grid input { border: 1px solid var(--input-border, #b9c7b7); border-radius: 8px; font: inherit; padding: 10px 12px; text-transform: uppercase; }
        .link-actions { display: flex; flex-wrap: wrap; gap: 8px; justify-content: flex-end; margin-top: 12px; }
        .invite { align-items: center; border: 1px solid var(--border-primary, #dce5da); border-radius: 8px; display: flex; flex-wrap: wrap; gap: 10px; justify-content: space-between; margin-top: 10px; padding: 12px; }
        .invite form { display: inline; }
        @media (max-width: 560px) { .link-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<div class="dashboard-shell">
    @include('layouts.sidebar')
    <div class="app-content">
        @include('layouts.topbar', ['pageTitle' => 'Link a Complaint'])
        <main class="link-wrap">
            <h1>Link a Complaint Filed at the SDRU Office</h1>
            <p class="intro">If you reported a complaint in person, by letter, by email, or through a referral, SDRU staff recorded it for you. Link it to your account to track its status here. Linking does not change how SDRU handles your complaint.</p>

            @if ($linkError)<div class="alert alert-error" role="alert">{{ $linkError }}</div>@endif
            @if ($linkInfo)<div class="alert alert-success" role="status">{{ $linkInfo }}</div>@endif

            @if ($invites)
                <section class="link-card">
                    <h2><i class="bi bi-envelope-check"></i> Requests from SDRU</h2>
                    <p>SDRU asked you to confirm these complaints. Confirm only if you filed them.</p>
                    @foreach ($invites as $invite)
                        <div class="invite">
                            <div><strong>{{ $invite['case_number'] }}</strong>
                                <div class="muted" style="font-size:12px">Received {{ date('M d, Y', strtotime($invite['received_at'] ?: $invite['submitted_at'])) }}{{ $invite['intake_channel'] ? ' via ' . $invite['intake_channel'] : '' }}</div></div>
                            <div class="row-actions">
                                <form method="POST" action="{{ route('complaints.link') }}" data-no-ajax="true" data-confirm="Link {{ $invite['case_number'] }} to your account? Confirm only if you filed this complaint.">
                                    @darisCsrf
                                    <input type="hidden" name="link_id" value="{!! (int) $invite['link_id'] !!}">
                                    <button class="btn btn-primary" type="submit" name="link_action" value="accept_invite"><i class="bi bi-check-lg"></i> This Is Mine</button>
                                </form>
                                <form method="POST" action="{{ route('complaints.link') }}" data-no-ajax="true" data-confirm="Decline this request? The complaint will not be linked to your account.">
                                    @darisCsrf
                                    <input type="hidden" name="link_id" value="{!! (int) $invite['link_id'] !!}">
                                    <button class="btn btn-secondary" type="submit" name="link_action" value="decline_invite">Not Mine</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </section>
            @endif

            <section class="link-card">
                <h2><i class="bi bi-key"></i> Use Your Claim Code</h2>
                <p>Enter the case number and claim code printed on the acknowledgment slip SDRU gave you. Your account's email or student number must match the details you gave the SDRU office.</p>
                <form method="POST" action="{{ route('complaints.link') }}" data-no-ajax="true" data-sicms-once="true" autocomplete="off">
                    @darisCsrf
                    <div class="link-grid">
                        <div class="field">
                            <label for="case_number">Case Number</label>
                            <input id="case_number" name="case_number" value="{{ $oldCaseNumber }}" placeholder="SDRU-YYYYMMDD-0000" required maxlength="50">
                        </div>
                        <div class="field">
                            <label for="claim_code">Claim Code</label>
                            <input id="claim_code" name="claim_code" placeholder="XXXXX-XXXXX" required maxlength="20" autocomplete="one-time-code">
                        </div>
                    </div>
                    <div class="link-actions">
                        <a class="btn btn-secondary" href="{{ route('complaints.my_cases') }}">Back to My Cases</a>
                        <button class="btn btn-primary" type="submit" name="link_action" value="claim"><i class="bi bi-link-45deg"></i> Link Complaint</button>
                    </div>
                </form>
            </section>
            <p class="muted" style="font-size:12px">Lost your slip or details don't match? Contact or visit the SDRU office. Staff can confirm your identity and send a link request to your account.</p>
        </main>
    </div>
</div>
</body>
</html>
