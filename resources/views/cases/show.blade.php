<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Case Details | DARIS</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261006b">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v=20261115a">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
    body {
        align-items: stretch;
        justify-content: flex-end;
        background: var(--bg-page, #f5f7f4);
        color: var(--text-primary, #172017);
        padding: 0;
    }

    .case-page {
        min-height: 100vh;
        width: 100%;
    }

    .case-header {
        background: var(--bg-sidebar, #123c1b);
        color: #fff;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        padding: 22px 30px;
    }

    .case-header h1 {
        font-size: 24px;
        margin-bottom: 4px;
    }

    .case-header p {
        color: rgba(255,255,255,0.8);
        font-size: 13px;
    }

    .case-header a {
        background: var(--surface-primary, #fff);
        border-radius: 8px;
        color: var(--text-secondary, #123c1b);
        font-size: 14px;
        padding: 10px 14px;
        text-decoration: none;
    }

    .revision-banner {
        align-items: center;
        background: #fffbeb;
        border: 1px solid #f5d78e;
        border-left: 4px solid #d9a406;
        border-radius: 8px;
        color: #7a5c00;
        display: flex;
        flex-wrap: wrap;
        gap: 8px 12px;
        margin-bottom: 18px;
        padding: 12px 16px;
    }

    .revision-banner strong {
        font-size: 14px;
    }

    .revision-banner .revised-parts {
        font-size: 13px;
    }

    .revision-banner .revised-parts .chip {
        background: #fff3cd;
        border: 1px solid #eed08a;
        border-radius: 20px;
        display: inline-block;
        font-size: 12px;
        margin: 0 4px 2px 0;
        padding: 2px 10px;
    }
    .case-overview-revision-banner { margin: 0 0 12px; }

    .case-wrap {
        max-width: 1180px;
        margin: 0 auto;
        padding: 24px;
    }

    .case-section-nav { display:flex; gap:8px; overflow-x:auto; padding:10px 0 18px; position:sticky; top:0; z-index:5; background: var(--bg-page, #f5f7f4); }
    .case-section-tab { background:var(--surface-primary, #fff); border:1px solid var(--border-primary, #dce5da); border-radius:8px; color:var(--text-secondary, #123c1b); cursor:pointer; font:inherit; font-size:13px; font-weight:600; min-height:42px; padding:9px 16px; white-space:nowrap; }
    .case-section-tab:hover { background:rgba(26, 157, 0, .08); }
    .case-section-tab.active { background:var(--bg-sidebar, #123c1b); border-color:var(--bg-sidebar, #123c1b); color:#fff; }
    .case-section-tab:focus-visible { outline:3px solid rgba(26, 157, 0, .3); outline-offset:2px; }
    .case-detail-view [data-case-tab][hidden],
    .case-detail-view > .grid[hidden],
    .case-detail-view > .grid > [hidden] { display:none !important; }
    .case-detail-view > .grid.case-grid-single-column { grid-template-columns:minmax(0, 1fr) !important; }
    .case-tab-empty { background:var(--surface-primary, #fff); border:1px solid var(--border-primary, #dce5da); border-radius:10px; color:var(--text-muted, #637162); margin:16px 0 0; padding:20px; text-align:center; }
    .person-identity-box { background:var(--surface-secondary, #f2f6f1); border:1px solid var(--border-primary, #dce5da); border-radius:8px; font-size:13px; margin:6px 0 10px; padding:9px 11px; }
    .person-identity-box.is-unknown { background:#fff8e6; border-color:#f1d9a0; }
    .person-identity-title { font-weight:700; margin-bottom:4px; }
    .person-identity-text { line-height:1.55; white-space:normal; }
    .btn-identify-witness { margin-top:8px; }
    .identify-witness-description { background:#fff8e6; border:1px solid #f1d9a0; border-radius:8px; font-size:13px; margin-bottom:12px; padding:9px 11px; }
    html[data-theme="dark"] .person-identity-box.is-unknown, html[data-theme="dark"] .identify-witness-description { background:rgba(255, 196, 64, .12); border-color:rgba(255, 196, 64, .35); }
    .intake-heading { align-items:center; display:flex; flex-wrap:wrap; gap:10px; justify-content:space-between; margin-bottom:12px; }
    .intake-heading h2 { margin:0; }
    .intake-note { align-items:flex-start; background:#fff4d6; border:1px solid #f1d9a0; border-radius:8px; color:#6b4800; display:flex; font-size:13px; gap:10px; margin-bottom:14px; padding:10px 12px; }
    .intake-link-tools { border-top:1px solid var(--border-primary, #dce5da); margin-top:16px; padding-top:14px; }
    .intake-link-tools h3 { font-size:14px; margin:0 0 8px; }
    .intake-link-tools .muted { font-size:12.5px; margin:6px 0 10px; }
    .intake-actions { display:flex; flex-wrap:wrap; gap:8px; margin-bottom:12px; }
    .intake-invite label { display:block; font-size:12.5px; margin-bottom:6px; }
    .intake-invite-row { display:flex; flex-wrap:wrap; gap:8px; }
    .intake-invite-row input { flex:1 1 220px; min-width:0; }
    .intake-new-code { background:var(--surface-secondary, #f2f6f1); border:1px dashed var(--accent, #1A9D00); border-radius:8px; font-size:13px; margin-bottom:10px; padding:10px 12px; }
    .intake-new-code strong { display:block; font-family:ui-monospace, SFMono-Regular, Consolas, monospace; font-size:22px; letter-spacing:.12em; margin-top:4px; }
    html[data-theme="dark"] .intake-note { background:rgba(255, 196, 64, .12); border-color:rgba(255, 196, 64, .35); color:#ffd47a; }
    .case-content-section { scroll-margin-top:66px; }
    .case-summary-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:12px; margin:0 0 18px; }
    .case-summary-item { background: var(--surface-primary, #fff); border:1px solid var(--border-primary, #dce5da); border-radius:10px; padding:12px 14px; }
    .case-summary-item .label { color: var(--text-muted, #637162); font-size:11px; text-transform:uppercase; letter-spacing:.04em; }
    .case-summary-item .value { color: var(--text-secondary, #123c1b); font-weight:700; margin-top:4px; overflow-wrap:anywhere; }
    .people-summary { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px; }
    .people-summary details { background: var(--surface-secondary, #f9fcf8); border:1px solid var(--border-primary, #dce5da); border-radius:8px; padding:10px 12px; }
    .people-summary summary { cursor:pointer; color: var(--text-secondary, #123c1b); font-weight:700; }
    .respondent-record { background: var(--surface-primary, #fff); border:1px solid var(--border-primary, #dce5da); border-radius:10px; margin-bottom:10px; }
    .respondent-record > summary { cursor:pointer; color: var(--text-secondary, #123c1b); font-weight:700; list-style:none; padding:13px 14px; }
    .respondent-record > summary::-webkit-details-marker { display:none; }
    .respondent-record > summary::after { content:'View details'; color:var(--accent, #1A9D00); float:right; font-size:12px; font-weight:700; }
    .respondent-record[open] > summary::after { content:'Hide details'; }
    .respondent-record-body { border-top:1px solid #e7eee5; padding:12px 14px; }
    .long-case-text { max-height:15rem; overflow:auto; line-height:1.65; white-space:normal; }
    @media (max-width:720px) { .case-summary-grid,.people-summary { grid-template-columns:1fr; } .case-section-nav { top:0; } }

    .status-banner {
        --status-color: #5b6b5c;
        --status-bg: #edf4eb;
        align-items: center;
        background: linear-gradient(180deg, #ffffff, #f9fcf8);
        border: 1px solid #dce5da;
        border-left: 5px solid var(--status-color);
        border-radius: 10px;
        box-shadow: 0 1px 3px rgba(18, 60, 27, 0.07);
        display: flex;
        flex-wrap: wrap;
        gap: 10px 16px;
        justify-content: space-between;
        margin-bottom: 18px;
        padding: 14px 18px;
        transition: border-color 0.3s ease, box-shadow 0.4s ease;
    }

    .status-banner[data-status="under-investigation"] {
        --status-color: #1d5fa8;
        --status-bg: #e8f1fb;
    }

    .status-banner[data-status="verified"] {
        --status-color: #244f9e;
        --status-bg: #eaf1ff;
    }

    .status-banner[data-status="returned"],
    .status-banner[data-status="pending-verification"] {
        --status-color: #754b00;
        --status-bg: #fff4d6;
    }

    .status-banner[data-status="rejected"] {
        --status-color: #a92c23;
        --status-bg: #fff0ef;
    }

    .status-banner[data-status="resolved"] {
        --status-color: #116554;
        --status-bg: #e4f5f0;
    }

    .status-banner[data-status="for-reformation"] {
        --status-color: #6841a5;
        --status-bg: #f2eafd;
    }

    .status-banner[data-status="reformation-in-progress"] {
        --status-color: #0f6d63;
        --status-bg: #e0f2f0;
    }

    .status-banner[data-status="awaiting-reformation-approval"] {
        --status-color: #99520b;
        --status-bg: #fff0df;
    }

    .status-banner[data-status="reformation-completed"] {
        --status-color: #087f5b;
        --status-bg: #e1f6ef;
    }

    .status-banner[data-status="escalated"] {
        --status-color: #a53b12;
        --status-bg: #fdeee3;
    }

    .status-banner[data-status="archived"] {
        --status-color: #536052;
        --status-bg: #eef1ee;
    }

    .status-banner-main {
        align-items: center;
        display: flex;
        gap: 13px;
        min-width: 0;
    }

    .status-banner-badge {
        align-items: center;
        background: var(--status-bg);
        border-radius: 50%;
        color: var(--status-color);
        display: flex;
        flex: 0 0 44px;
        font-size: 20px;
        height: 44px;
        justify-content: center;
        width: 44px;
    }

    .status-banner-label {
        color: #536052;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        margin-bottom: 3px;
        text-transform: uppercase;
    }

    .status-pill {
        align-items: center;
        background: var(--status-bg);
        border-radius: 999px;
        color: var(--status-color);
        display: inline-flex;
        font-size: 14px;
        font-weight: 700;
        gap: 6px;
        padding: 5px 14px;
    }

    .status-banner-title {
        font-size: 14px;
    }

    .status-banner-side {
        align-items: center;
        display: flex;
        flex-wrap: wrap;
        gap: 8px 14px;
    }

    .status-banner-updated {
        color: #6b7969;
        font-size: 12.5px;
    }

    .status-banner.flash {
        animation: sicmsStatusFlash 0.8s ease;
    }

    @keyframes sicmsStatusFlash {
        0% {
            box-shadow: 0 0 0 0 var(--status-color);
        }
        100% {
            box-shadow: 0 0 0 16px rgba(18, 60, 27, 0);
        }
    }

    .grid {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 18px;
    }

    .case-slot {
        display: contents;
    }

    .panel {
        background: #fff;
        border: 1px solid #dce5da;
        border-radius: 8px;
        padding: 18px;
        margin-bottom: 18px;
    }

    .panel h2 {
        color: #172017;
        font-size: 18px;
        margin-bottom: 14px;
    }

    .details-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .detail {
        border-bottom: 1px solid #edf4eb;
        padding-bottom: 10px;
    }

    .detail.full {
        grid-column: 1 / -1;
    }

    .respondent-details-list {
        display: grid;
        gap: 14px;
    }

    .respondent-details-card {
        padding: 0;
    }

    .label {
        color: #536052;
        font-size: 12px;
        margin-bottom: 4px;
    }

    .value {
        color: #172017;
        font-size: 14px;
        line-height: 1.5;
    }

    .status {
        background: #edf4eb;
        border-radius: 999px;
        color: #123c1b;
        display: inline-block;
        font-size: 12px;
        padding: 5px 10px;
    }

    .alert {
        border-radius: 8px;
        font-size: 14px;
        margin-bottom: 18px;
        padding: 12px 14px;
    }

    .alert-success {
        background: #f0fdf0;
        border: 1px solid #1A9D00;
        color: #137500;
    }

    .alert-error {
        background: #fff5f5;
        border: 1px solid #dc3545;
        color: #b42318;
    }

    .action-form {
        display: flex;
        flex-direction: column;
        gap: 10px;
        margin-bottom: 14px;
    }

    .form-group {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .form-group label {
        color: #5c6a59;
        font-size: 12px;
    }

    .revision-form {
        border-top: 1px solid #dce7d9;
        margin-top: 16px;
        padding-top: 16px;
    }

    .revision-form h3 {
        color: #123c1b;
        font-size: 14px;
        margin: 0;
    }

    .revision-form p {
        color: #62705f;
        font-size: 12px;
        margin: 4px 0 10px;
    }

    .revision-fields {
        display: grid;
        gap: 8px;
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .revision-field {
        align-items: center;
        background: #f8fbf7;
        border: 1px solid #dce7d9;
        border-radius: 8px;
        display: flex;
        font-size: 12px;
        gap: 8px;
        padding: 9px;
    }

    .revision-field input {
        height: 16px;
        margin: 0;
        width: 16px;
    }

    select,
    textarea,
    input {
        border: 1px solid #b9c7b7;
        border-radius: 8px;
        font-family: inherit;
        font-size: 14px;
        padding: 10px 12px;
        width: 100%;
    }

    /* Checkboxes and radios are controls, not text boxes: undo the generic input box above. */
    input[type="checkbox"],
    input[type="radio"] {
        width: 15px;
        height: 15px;
        min-width: 15px;
        margin: 0;
        padding: 0;
        accent-color: #1c6dd0;
        flex-shrink: 0;
    }

    textarea {
        min-height: 78px;
        resize: vertical;
    }

    .button-row {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 8px;
    }

    .button-row.two {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    #updateModalOverlay .case-update-respondent-grid {
        display: grid;
        gap: 8px 10px;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        margin: 0;
    }

    .respondent-update-form {
        display: grid;
        gap: 8px;
        grid-template-columns: 1fr;
        margin-top: 6px;
    }

    .respondent-update-section {
        border: 1px solid #dce8dc;
        border-radius: 7px;
        background: #fcfefc;
        padding: 8px 10px 10px;
    }

    .respondent-update-section-title {
        display: flex;
        align-items: center;
        gap: 6px;
        margin: 0 0 6px;
        color: #176b38;
        font-size: 13px;
        font-weight: 700;
    }

    .respondent-update-section-title i { font-size: 15px; }

    .respondent-update-field {
        min-width: 0;
    }

    .respondent-update-field label {
        display: block;
        margin: 0 0 3px;
        color: #34443a;
        font-size: 12px;
        font-weight: 600;
    }

    .respondent-update-field input,
    .respondent-update-field select,
    .respondent-update-field textarea,
    .case-update-respondent-grid input,
    .case-update-respondent-grid select {
        min-width: 0;
        width: 100%;
        min-height: 38px;
        box-sizing: border-box;
    }

    .respondent-update-field textarea { min-height: 62px; }

    .respondent-update-field.is-wide { grid-column: 1 / -1; }

    #respondentUpdateFields .student-account-results { grid-column: 1 / -1; }

    #updateModalOverlay .case-modal {
        display: flex;
        flex-direction: column;
        overflow: hidden;
        padding: 16px;
        transition: width .2s ease;
        width: min(720px, calc(100vw - 28px));
    }

    #updateModalOverlay.is-respondent-update .case-modal { width: min(1280px, calc(100vw - 28px)); }

    #updateModalOverlay .action-form { display: flex; flex: 1 1 auto; flex-direction: column; min-height: 0; }

    #updateModalOverlay .case-modal-body { max-height: none; min-height: 0; overflow-y: auto; padding: 0 5px 2px 0; }

    #updateModalOverlay .case-modal-actions {
        align-items: center;
        background: #fff;
        border-top: 1px solid #e1e9e1;
        bottom: 0;
        margin: 8px -16px -16px;
        padding: 10px 16px;
        position: sticky;
        justify-content: flex-start;
        z-index: 2;
    }

    #updateModalOverlay .case-modal-actions .btn {
        align-items: center;
        border-radius: 8px;
        display: inline-flex;
        gap: 7px;
        justify-content: center;
        min-height: 40px;
        min-width: 132px;
        padding: 0 16px;
    }

    #updateModalOverlay .case-modal-actions .btn-assign {
        background: #16803b;
        border-color: #16803b;
        box-shadow: 0 2px 5px rgba(23, 107, 56, .24);
        color: #fff;
        margin-left: 0;
    }

    #updateModalOverlay .case-modal-actions .btn-assign:hover { background: #0f6830; border-color: #0f6830; }

    @media (max-width: 980px) {
        #updateModalOverlay .case-update-respondent-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }

    @media (max-width: 640px) {
        #updateModalOverlay .case-modal { width: calc(100vw - 18px); }

        #updateModalOverlay .case-update-respondent-grid { grid-template-columns: 1fr; }

        #updateModalOverlay .case-modal-actions .btn { flex: 1 1 0; min-width: 0; }
    }

    html[data-theme="dark"] .respondent-update-section {
        background: var(--surface-secondary, #1c2920);
        border-color: var(--border-primary, #395142);
    }

    html[data-theme="dark"] .respondent-update-section-title { color: #8fe29d; }

    html[data-theme="dark"] .respondent-update-field label { color: var(--text-primary, #edf6ee); }

    html[data-theme="dark"] #respondentUpdateFields input,
    html[data-theme="dark"] #respondentUpdateFields select,
    html[data-theme="dark"] #respondentUpdateFields textarea {
        background: var(--surface-primary, #162119);
        border-color: var(--border-primary, #395142);
        color: var(--text-primary, #edf6ee);
    }

    html[data-theme="dark"] #respondentUpdateFields select:disabled {
        background: var(--surface-secondary, #1c2920);
        color: var(--text-muted, #aab9ad);
    }

    html[data-theme="dark"] #updateModalOverlay .case-modal-actions {
        background: var(--surface-primary, #162119);
        border-top-color: var(--border-primary, #395142);
    }

    html[data-theme="dark"] #updateModalOverlay .case-modal-actions .btn-secondary {
        background: var(--surface-secondary, #1c2920);
        border-color: var(--border-primary, #395142);
        color: var(--text-primary, #edf6ee);
    }

    html[data-theme="dark"] #updateModalOverlay .case-modal-actions .btn-assign {
        background: #24934b;
        border-color: #38b761;
        color: #fff;
    }

    html[data-theme="dark"] #updateModalOverlay .case-modal-actions .btn-secondary:hover,
    html[data-theme="dark"] #respondentUpdateFields input:hover,
    html[data-theme="dark"] #respondentUpdateFields select:hover {
        border-color: #61c879;
    }

    #updateModalOverlay .case-modal-actions .btn:focus-visible,
    #respondentUpdateFields input:focus-visible,
    #respondentUpdateFields select:focus-visible,
    #respondentUpdateFields textarea:focus-visible {
        outline: 2px solid #42a85b;
        outline-offset: 2px;
    }

    .student-number-row {
        display: flex;
        gap: 8px;
        width: 100%;
    }

    .student-number-row input {
        flex: 1;
        min-width: 0;
    }

    .btn-find-student {
        flex: 0 0 auto;
        padding: 8px 14px;
        white-space: nowrap;
    }

    .student-account-results {
        grid-column: 1 / -1;
        margin-top: 8px;
        width: 100%;
    }

    .student-account-results .find-hint {
        color: #6b7a68;
        font-size: 12px;
        padding: 4px 0;
    }

    .find-student-card {
        align-items: center;
        background: #f4f7f2;
        border: 1px solid #ccd9c8;
        border-radius: 8px;
        display: flex;
        gap: 12px;
        justify-content: space-between;
        margin-top: 6px;
        padding: 10px 12px;
    }

    .find-student-card .find-student-meta {
        min-width: 0;
    }

    .find-student-card .find-student-meta strong {
        display: block;
        font-size: 13px;
    }

    .find-student-card .find-student-meta span {
        color: #6b7a68;
        font-size: 12px;
    }

    .btn {
        border: 0;
        border-radius: 8px;
        color: #fff;
        cursor: pointer;
        font-family: inherit;
        font-size: 13px;
        padding: 10px;
    }

    .case-action-group > .btn {
        width: 100%;
    }

    .case-action-group > .btn + .btn,
    .case-action-group > .btn + .reformation-assigned-note,
    .case-action-group > .reformation-assigned-note + .btn {
        margin-top: 14px;
    }

    .participant-status { border-radius: 999px; display: inline-block; flex: 0 0 auto; font-size: 11px; font-weight: 700; padding: 3px 10px; white-space: nowrap; }
    .participant-status.is-completed { background: #e2f5dc; color: #0d5c00; }
    .participant-status.is-ongoing { background: #fff4d6; color: #8a5a00; }
    .participant-status.is-pending { background: #edf0ed; color: #4b574a; }
    html[data-theme="dark"] .participant-status.is-completed { background: rgba(80, 200, 100, .16); color: #9fe6a9; }
    html[data-theme="dark"] .participant-status.is-ongoing { background: rgba(242, 190, 90, .16); color: #ffe2b0; }
    html[data-theme="dark"] .participant-status.is-pending { background: rgba(255, 255, 255, .08); color: #c7d2c8; }
    .forward-checklist { list-style: none; margin: 0 0 10px; padding: 0; }
    .forward-checklist li { align-items: center; border-bottom: 1px solid var(--divider, #e5ece3); display: flex; font-size: 13px; gap: 10px; justify-content: space-between; padding: 7px 0; }
    .forward-checklist li span:first-child { min-width: 0; overflow-wrap: anywhere; }
    .forward-awaiting { align-items: center; background: #fff4d6; border-radius: 8px; color: #8a5a00; display: flex; font-weight: 700; gap: 8px; padding: 10px 12px; }
    html[data-theme="dark"] .forward-awaiting { background: rgba(242, 190, 90, .16); color: #ffe2b0; }
    .reformation-pending-note { border-left: 3px solid var(--status-warning-text, #b7791f); margin: 8px 0; padding: 6px 10px; }
    .participant-forward { border: 1px solid var(--divider, #e5ece3); border-radius: 8px; margin-bottom: 10px; padding: 10px 12px; }
    .participant-forward-head { align-items: center; display: flex; flex-wrap: wrap; gap: 6px 10px; justify-content: space-between; }
    .participant-forward-meta { font-size: 12px; margin: 4px 0 8px; }
    .forward-state.is-approved, .forward-returned { align-items: center; border-radius: 8px; display: flex; font-weight: 700; gap: 8px; padding: 10px 12px; }
    .forward-state.is-approved { background: #e2f5dc; color: #0d5c00; }
    .forward-returned { background: #fff0ef; color: #a92c23; font-weight: 600; margin-bottom: 8px; }
    html[data-theme="dark"] .forward-state.is-approved { background: rgba(80, 200, 100, .16); color: #9fe6a9; }
    html[data-theme="dark"] .forward-returned { background: rgba(242, 96, 85, .15); color: #ffd7d4; }
    .participant-review .details-grid { margin-bottom: 10px; }
    .participant-review-title { font-size: 13px; margin: 12px 0 6px; }
    .participant-review-title .muted { font-size: 12px; font-weight: 400; }
    .participant-review-session { border-left: 3px solid #1A9D00; margin-bottom: 8px; padding: 4px 10px; }
    .participant-review-pdf { margin-top: 8px; }
    .reformation-report-group { align-items: center; color: #384638; display: flex; font-size: 12.5px; font-weight: 700; gap: 8px; justify-content: space-between; margin: 10px 0 6px; }
    html[data-theme="dark"] .reformation-report-group { color: var(--text-primary, #edf6ee); }
    .reformation-report-empty { font-size: 12px; margin: 0 0 6px; }
    .pdf-participant-choices { border: 0; margin: 0; min-width: 0; padding: 0; }
    .pdf-participant-choice { align-items: center; border: 1px solid var(--divider, #e5ece3); border-radius: 8px; cursor: pointer; display: flex; flex-wrap: wrap; gap: 6px 10px; margin-bottom: 8px; padding: 10px 12px; }
    .pdf-participant-choice .participant-status { margin-left: auto; }
    .pdf-participant-choice:has(input:checked) { border-color: #1A9D00; box-shadow: 0 0 0 1px #1A9D00 inset; }
    .pdf-participant-choice input { accent-color: #1A9D00; flex: 0 0 auto; }
    .pdf-participant-name { display: flex; flex: 1 1 160px; flex-direction: column; min-width: 0; overflow-wrap: anywhere; }
    .pdf-participant-name small { color: var(--text-muted, #5c6a59); }
    /* Participant names read as primary text in both themes (labels inherit the muted label colour otherwise). */
    .pdf-participant-name strong { color: var(--text-primary, #172017); }

    .reformation-assigned-note {
        border: 1px solid #cfe6ca;
        border-radius: 8px;
        padding: 10px 12px;
    }

    .reformation-assigned-note strong {
        margin-right: 6px;
    }

    html[data-theme="dark"] .reformation-assigned-note { border-color: var(--sicms-line); }

    .btn-return {
        background: #b57600;
    }

    .btn-return:hover {
        background: #936d00;
    }

    .btn-reject {
        background: #c62828;
    }

    .btn-reject:hover {
        background: #a01818;
    }

    .btn-assign {
        background: #1c6dd0;
    }

    .btn-assign:hover {
        background: #15549e;
    }

    .btn-resolve {
        background: #157000;
    }

    .btn-resolve:hover {
        background: #0f5a00;
    }

    .approval-panel {
        background: #fff;
        border: 1px solid #ead9a5;
        border-left: 3px solid #b57600;
        box-shadow: none;
        margin: 0 0 16px;
        padding: 16px;
    }

    .approval-heading {
        align-items: flex-start;
        display: flex;
        gap: 12px;
        margin-bottom: 4px;
    }

    .approval-heading-icon {
        align-items: center;
        background: transparent;
        border-radius: 0;
        color: #966500;
        display: inline-flex;
        flex: 0 0 24px;
        font-size: 17px;
        height: 28px;
        justify-content: center;
    }

    .approval-heading h2 {
        margin: 0;
    }

    .approval-intro {
        color: #6a614c;
        font-size: 13px;
        line-height: 1.55;
        margin: 8px 0 10px;
    }

    .approval-summary {
        background: rgba(255, 255, 255, .78);
        border: 1px solid #eadfbd;
        border-radius: 8px;
        color: #283126;
        font-size: 13px;
        line-height: 1.55;
        margin: 0 0 10px;
        padding: 9px 12px;
    }

    .approval-form {
        gap: 8px;
        margin: 0;
    }

    .approval-form textarea {
        background: #fff;
        min-height: 52px;
    }

    .approval-form textarea.is-invalid,
    .approval-form textarea.is-invalid:focus,
    html[data-theme="dark"] .approval-form textarea.is-invalid,
    html[data-theme="dark"] .approval-form textarea.is-invalid:focus {
        border-color: #d93025 !important;
        box-shadow: 0 0 0 3px rgba(217, 48, 37, .18) !important;
    }

    .approval-remarks-error {
        color: #c62828;
        font-size: 12.5px;
        font-weight: 600;
    }

    .approval-remarks-error[hidden] {
        display: none;
    }

    html[data-theme="dark"] .approval-remarks-error {
        color: #ff8a80;
    }

    .approval-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        justify-content: flex-end;
    }

    .approval-actions .btn {
        align-items: center;
        display: inline-flex;
        gap: 7px;
        justify-content: center;
        min-height: 42px;
        min-width: 170px;
        width: auto;
    }

    .btn-escalate {
        background: #c2410c;
    }

    .btn-escalate:hover {
        background: #9a3307;
    }

    .btn-archive {
        background: #59635a;
    }

    .btn-archive:hover {
        background: #454d45;
    }

    .btn-reopen {
        background: #1c6dd0;
    }

    .btn-secondary {
        background: #eef1ee;
        color: #3f4c3e;
    }

    .btn-secondary:hover {
        background: #e2e7df;
    }

    .badge-status {
        border-radius: 20px;
        display: inline-block;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: .3px;
        padding: 3px 10px;
        text-transform: uppercase;
    }

    .badge-status.active {
        background: #e2f5dc;
        color: #0d5c00;
    }

    .badge-status.inactive {
        background: #ffe9e2;
        color: #a02b00;
    }

    .staff-actions-extra .btn {
        text-align: center;
        width: 100%;
    }

    .btn:disabled,
    .revision-fieldset:disabled .btn {
        cursor: not-allowed;
        filter: grayscale(0.5);
        opacity: 0.45;
    }

    .case-outcome-panel {
        background: #fbfdf9;
        border: 1px solid #cfe6ca;
        border-left: 4px solid #1a9d00;
        border-radius: 8px;
        min-width: 0;
        padding: 16px 18px;
        margin-top: 8px;
    }

    .case-outcome-panel h2 {
        align-items: center;
        color: #145c00;
        display: flex;
        font-size: 15px;
        gap: 8px;
        margin: 0 0 10px;
    }

    .case-outcome-meta {
        color: #5c6a59;
        font-size: 12px;
        margin-bottom: 8px;
    }

    .case-outcome-text {
        color: #172017;
        font-size: 14px;
        line-height: 1.6;
        min-width: 0;
        overflow-wrap: anywhere;
        white-space: pre-wrap;
        word-break: break-word;
    }

    .outcome-field {
        margin-bottom: 12px;
    }

    .outcome-field label {
        display: block;
        font-size: 12px;
        font-weight: 700;
        margin-bottom: 5px;
    }

    .outcome-field textarea {
        border: 1px solid #b9c7b7;
        border-radius: 8px;
        font-family: inherit;
        font-size: 14px;
        min-height: 70px;
        padding: 10px 12px;
        width: 100%;
        resize: vertical;
    }

    /* Head approval and resolution surfaces need stronger semantic contrast in
       dark mode: amber for pending review, green for approval/outcome, and red
       for rejection without falling back to the generic dark button style. */
    html[data-theme="dark"] .approval-panel {
        background: #18211b !important;
        border-color: #39463d !important;
        border-left-color: #c89a3d !important;
        box-shadow: none !important;
    }

    html[data-theme="dark"] .approval-panel-blocked {
        background: linear-gradient(135deg, #29201b 0%, #1b211c 72%) !important;
        border-color: #66463a !important;
        border-left-color: #d97955 !important;
    }

    html[data-theme="dark"] .approval-heading-icon {
        background: transparent !important;
        border: 0;
        color: #f0c76c !important;
    }

    html[data-theme="dark"] .approval-panel-blocked .approval-heading-icon {
        background: rgba(217, 121, 85, .14) !important;
        border-color: rgba(255, 158, 122, .25);
        color: #ffb092 !important;
    }

    html[data-theme="dark"] .approval-heading h2 {
        color: #fff7e4 !important;
    }

    html[data-theme="dark"] .approval-intro {
        color: #d8ccb0 !important;
    }

    html[data-theme="dark"] .approval-intro strong {
        color: #ffe5a4 !important;
    }

    html[data-theme="dark"] .approval-summary {
        background: #121a16 !important;
        border-color: #3d4a41 !important;
        color: #edf3e9 !important;
    }

    html[data-theme="dark"] .approval-form textarea,
    html[data-theme="dark"] .outcome-field textarea {
        background: #101914 !important;
        border-color: #45574b !important;
        color: #edf6ee !important;
        color-scheme: dark;
    }

    html[data-theme="dark"] .approval-form textarea::placeholder,
    html[data-theme="dark"] .outcome-field textarea::placeholder {
        color: #89998c !important;
    }

    html[data-theme="dark"] .approval-form textarea:focus,
    html[data-theme="dark"] .outcome-field textarea:focus {
        border-color: #5cc46f !important;
        box-shadow: 0 0 0 3px rgba(92, 196, 111, .16) !important;
        outline: 0;
    }

    html[data-theme="dark"] .approval-actions .btn-resolve,
    html[data-theme="dark"] .case-action-group .btn-resolve {
        background: #218c37 !important;
        border: 1px solid #42b357 !important;
        color: #f4fff5 !important;
        box-shadow: none !important;
    }

    html[data-theme="dark"] .approval-actions .btn-resolve:hover:not(:disabled),
    html[data-theme="dark"] .case-action-group .btn-resolve:hover:not(:disabled) {
        background: #2da844 !important;
        border-color: #62d276 !important;
    }

    html[data-theme="dark"] .approval-actions .btn-reject {
        background: #8f3034 !important;
        border: 1px solid #c15a5f !important;
        color: #fff3f3 !important;
        box-shadow: none !important;
    }

    html[data-theme="dark"] .approval-actions .btn-reject:hover:not(:disabled) {
        background: #aa3d42 !important;
        border-color: #df7378 !important;
    }

    html[data-theme="dark"] .approval-actions .btn:focus-visible,
    html[data-theme="dark"] .case-action-group .btn-resolve:focus-visible {
        outline: 3px solid rgba(126, 224, 145, .34) !important;
        outline-offset: 2px;
    }

    html[data-theme="dark"] .approval-actions .btn-reject:focus-visible {
        outline-color: rgba(255, 151, 151, .36) !important;
    }

    html[data-theme="dark"] .approval-actions .btn:disabled,
    html[data-theme="dark"] .case-action-group .btn-resolve:disabled {
        background: #27322c !important;
        border-color: #3b4940 !important;
        box-shadow: none !important;
        color: #859289 !important;
        opacity: 1;
    }

    html[data-theme="dark"] .participant-review .detail,
    html[data-theme="dark"] .participant-review-session,
    html[data-theme="dark"] .participant-review .reformation-report-item {
        background: #131d18 !important;
        border-color: #38493e !important;
    }

    html[data-theme="dark"] .participant-review-title,
    html[data-theme="dark"] .participant-review .value,
    html[data-theme="dark"] .participant-review-session strong,
    html[data-theme="dark"] .participant-review .reformation-report-name strong {
        color: #edf6ee !important;
    }

    html[data-theme="dark"] .case-outcome-panel {
        background: #17231c !important;
        border-color: #355e41 !important;
        border-left-color: #45ad59 !important;
        box-shadow: none !important;
    }

    html[data-theme="dark"] .case-outcome-panel h2 {
        color: #a8ebb5 !important;
    }

    html[data-theme="dark"] .case-outcome-meta {
        color: #9fb1a2 !important;
    }

    html[data-theme="dark"] .case-outcome-text {
        color: #eef8f0 !important;
    }

    html[data-theme="dark"] .outcome-field label {
        color: #dbe8dd !important;
    }

    .case-action-group {
        margin-top: 16px;
        padding-top: 14px;
        border-top: 1px solid #eef1ed;
    }

    .case-action-group:first-of-type {
        border-top: 0;
        margin-top: 0;
        padding-top: 0;
    }

    .case-action-label {
        color: #5c6a59;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 0.04em;
        margin: 0 0 8px;
        text-transform: uppercase;
    }

    /* Reformation coordinator workspace */
    .reformation-action-panel {
        overflow: hidden;
        padding: 0;
    }

    .reformation-action-header {
        align-items: center;
        background: #f4faf2;
        border-bottom: 1px solid #dcebde;
        color: #172017;
        display: flex;
        gap: 12px;
        justify-content: space-between;
        padding: 16px 18px;
    }

    .reformation-action-header h2 {
        color: #123c1b;
        font-size: 16px;
        margin: 0;
    }

    .reformation-action-header p {
        color: #5f6f5c;
        font-size: 12.5px;
        margin: 4px 0 0;
    }

    .reformation-action-body { padding: 16px; }

    /* Case Actions panel shares the same header band treatment. */
    .case-detail-view .panel.case-action-panel,
    .case-detail-view .panel.reformation-action-panel {
        overflow: hidden;
        padding: 0 !important;
    }

    .case-action-header {
        align-items: center;
        background: #f4faf2;
        border-bottom: 1px solid #dcebde;
        color: #172017;
        display: flex;
        gap: 12px;
        justify-content: space-between;
        padding: 16px 18px;
    }

    /* The shared .case-detail-view .panel h2 rule is !important, so the header
       headings need !important too or they keep the panel divider and margin. */
    .case-action-header h2,
    .reformation-action-header h2 {
        border-bottom: 0 !important;
        color: #123c1b !important;
        font-size: 16px !important;
        line-height: 1.3;
        margin: 0 !important;
        padding-bottom: 0;
    }

    .case-action-header p {
        color: #5f6f5c;
        font-size: 12.5px;
        margin: 4px 0 0;
    }

    .case-action-body { padding: 16px; }
    .reformation-progress { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); margin-bottom: 16px; }
    .reformation-step { color: #788376; font-size: 9px; font-weight: 700; padding-top: 22px; position: relative; text-align: center; text-transform: uppercase; }
    .reformation-step::before { background: #dfe7dd; border: 3px solid #fff; border-radius: 50%; box-shadow: 0 0 0 1px #ccd8ca; content: ''; height: 13px; left: calc(50% - 6px); position: absolute; top: 0; width: 13px; z-index: 2; }
    .reformation-step:not(:last-child)::after { background: #dfe7dd; content: ''; height: 2px; left: 50%; position: absolute; top: 6px; width: 100%; }
    .reformation-step.done, .reformation-step.active { color: #155e24; }
    .reformation-step.done::before, .reformation-step.done::after { background: #4d9b50; }
    .reformation-step.active::before { background: #fff; box-shadow: 0 0 0 3px #1a7d2d; }
    .recommended-action { background: #f4faf2; border: 1px solid #cfe1cb; border-radius: 10px; margin-bottom: 14px; padding: 12px; }
    .recommended-action-label { color: #557052; font-size: 9px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; }
    .recommended-action strong { display: block; font-size: 14px; margin-top: 3px; }
    .recommended-action p { color: #657363; font-size: 11px; line-height: 1.45; margin: 3px 0 0; }
    .party-chat-actions { display: grid; gap: 8px; grid-template-columns: 1fr; margin-top: 10px; }
    .party-chat-actions .btn { align-items: center; display: inline-flex; gap: 6px; justify-content: center; min-height:44px; text-decoration: none; width:100%; }
    .reformation-action-state {
        align-items: center;
        background: #f5faf4;
        border: 1px solid #dce8d9;
        border-radius: 9px;
        display: flex;
        gap: 10px;
        margin-bottom: 14px;
        padding: 10px 12px;
    }

    .reformation-action-state i { color: #157000; font-size: 18px; }
    .reformation-action-state strong { display: block; font-size: 13px; }
    .reformation-action-state span { color: #637162; display: block; font-size: 11px; margin-top: 2px; }

    .reformation-quick-actions { display: grid; gap: 9px; }
    .reformation-quick-action {
        align-items: center;
        background: #ffffff;
        border: 1px solid #d9e4d7;
        border-radius: 10px;
        color: #123c1b;
        display: grid;
        gap: 11px;
        grid-template-columns: 38px minmax(0, 1fr) auto;
        min-height: 62px;
        padding: 10px 11px;
        text-align: left;
        width: 100%;
    }

    button.reformation-quick-action { background: #157000; border-color: #157000; color: #fff; min-height: 52px; }
    button.reformation-quick-action:hover:not(:disabled) { background: #0f5a00; border-color: #0f5a00; transform: translateY(-1px); }
    button.reformation-quick-action:disabled { background: #eef2ec; border-color: #dde5da; color: #46564a; cursor: not-allowed; }
    button.reformation-quick-action:disabled:hover { transform: none; }
    .reformation-quick-action .action-icon {
        align-items: center;
        background: #eaf5e7;
        border-radius: 8px;
        color: #157000;
        display: flex;
        flex-shrink: 0;
        font-size: 17px;
        height: 38px;
        justify-content: center;
        width: 38px;
    }

    .reformation-quick-action .action-copy strong { color: inherit; display: block; font-size: 13px; }
    .reformation-quick-action .action-copy small { color: #56684f; display: block; font-size: 11px; line-height: 1.35; margin-top: 2px; }
    .reformation-quick-action > .bi-chevron-right { color: #76876f; }

    /* Only the solid-green variants flip to white text. Anything else (neutral
       button, disabled state) keeps the readable palette declared above so the
       label can never render white-on-white. */
    button.reformation-quick-action:not(:disabled) .action-icon,
    .reformation-submit-form .reformation-quick-action .action-icon { background: rgba(255, 255, 255, 0.16); color: #fff; }
    button.reformation-quick-action:not(:disabled) .action-copy small,
    button.reformation-quick-action:not(:disabled) > .bi-chevron-right,
    .reformation-submit-form .reformation-quick-action .action-copy small,
    .reformation-submit-form .reformation-quick-action > .bi-chevron-right { color: rgba(255, 255, 255, 0.84); }
    button.reformation-quick-action:disabled .action-icon { background: #dee6da; color: #75876f; }
    button.reformation-quick-action:disabled .action-copy small,
    button.reformation-quick-action:disabled > .bi-chevron-right { color: #62735c; }
    .reformation-session-helper{background:#f4faf2;border:1px solid #cfe1cb;border-radius:9px;color:#526451;font-size:12px;line-height:1.5;margin:0 0 10px;padding:10px 12px}.reformation-session-helper i{color:#157000;margin-right:5px}
    .reformation-submit-form { margin: 9px 0 0; }
    .reformation-action-group { border-top: 1px solid #e3ebe1; margin-top: 14px; padding-top: 12px; }
    .reformation-action-group > .reformation-submit-form { margin-top: 0; }
    .reformation-group-title { color: #384638; font-size: 12px; letter-spacing: .05em; margin: 0 0 9px; text-transform: uppercase; }
    .reformation-chat-actions { grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); }
    .reformation-chat-actions .reformation-quick-action { min-height: 52px; }
    a.reformation-quick-action { text-decoration: none; }
    .reformation-quick-action .action-copy { flex: 1 1 auto; min-width: 0; }
    a.reformation-quick-action-secondary:hover { background: #f4faf2; border-color: #157000; color: #123c1b; transform: translateY(-1px); }
    .reformation-submit-form .reformation-quick-action { background: #157000; border-color: #157000; color: #fff; }
    .reformation-submit-form .reformation-quick-action:hover:not(:disabled) { background: #0f5a00; border-color: #0f5a00; }

    .reformation-reports { border-top: 1px solid #e3ebe1; margin-top: 16px; padding-top: 15px; }
    .reformation-reports-title { align-items: center; display: flex; justify-content: space-between; margin-bottom: 9px; }
    .reformation-reports-title h3 { color: #384638; font-size: 12px; letter-spacing: .05em; margin: 0; text-transform: uppercase; }
    .reformation-reports-title span { background: #edf4eb; border-radius: 999px; color: #3d563e; font-size: 11px; padding: 3px 8px; }
    .reformation-report-item { align-items: center; background: #f8faf7; border: 1px solid #e3e9e1; border-radius: 9px; display: grid; gap: 9px; grid-template-columns: 32px minmax(0, 1fr) auto; margin-top: 8px; padding: 9px; }
    .reformation-report-item > i { color: #b42318; font-size: 22px; }
    .reformation-report-name { min-width: 0; }
    .reformation-report-name strong, .reformation-report-name span { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .reformation-report-name strong { font-size: 12px; }
    .reformation-report-name span { color: #6a7768; font-size: 10px; margin-top: 2px; }
    .reformation-report-links { display: flex; gap: 5px; }
    .reformation-report-links .btn { align-items: center; display: inline-flex; padding: 7px 8px; }
    .reformation-overview-head { align-items: flex-start; display: flex; justify-content: space-between; margin-bottom: 14px; }
    .reformation-overview-head h2 { margin: 0 0 4px; }
    .reformation-overview-head p { color: #697667; font-size: 12px; margin: 0; }
    .reformation-metrics { display: grid; gap: 10px; grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .reformation-metric { background: #f8fbf7; border: 1px solid #e0e9de; border-radius: 9px; padding: 11px 12px; }
    .reformation-metric span { color: #667363; display: block; font-size: 10px; letter-spacing: .04em; margin-bottom: 4px; text-transform: uppercase; }
    .reformation-metric strong { color: #203020; display: block; font-size: 13px; overflow-wrap: anywhere; }
    .reformation-attendance { display: flex; flex-wrap: wrap; gap: 7px; margin-top: 12px; }
    .attendance-chip { background: #edf4eb; border-radius: 999px; color: #40523f; font-size: 11px; font-weight: 700; padding: 5px 9px; }
    .attendance-chip.attended { background: #dff4e4; color: #11602e; }
    .attendance-chip.absent { background: #fce8e6; color: #962a21; }
    .attendance-chip.excused { background: #fff1c9; color: #805800; }
    .attendance-chip.rescheduled { background: #e5f2fb; color: #185d85; }
    html[data-theme="dark"] .reformation-overview-head h2 { color: var(--text-primary) !important; }
    html[data-theme="dark"] .reformation-overview-head p { color: var(--text-muted) !important; }
    html[data-theme="dark"] .reformation-step { color: var(--text-muted) !important; }
    html[data-theme="dark"] .reformation-step::before { background: var(--surface-secondary) !important; border-color: var(--surface-primary) !important; box-shadow: 0 0 0 1px var(--border-primary) !important; }
    html[data-theme="dark"] .reformation-step:not(:last-child)::after { background: var(--border-primary) !important; }
    html[data-theme="dark"] .reformation-step.done, html[data-theme="dark"] .reformation-step.active { color: #4ade80 !important; }
    html[data-theme="dark"] .reformation-step.done::before, html[data-theme="dark"] .reformation-step.done::after { background: #22c55e !important; }
    html[data-theme="dark"] .reformation-step.active::before { background: var(--surface-primary) !important; box-shadow: 0 0 0 3px #22c55e !important; }
    html[data-theme="dark"] .attendance-chip { background: rgba(255, 255, 255, 0.08) !important; color: var(--text-primary) !important; }
    html[data-theme="dark"] .attendance-chip.attended { background: rgba(34, 197, 94, 0.18) !important; color: #4ade80 !important; }
    html[data-theme="dark"] .attendance-chip.absent { background: rgba(239, 68, 68, 0.18) !important; color: #f87171 !important; }
    html[data-theme="dark"] .attendance-chip.excused { background: rgba(234, 179, 8, 0.18) !important; color: #facc15 !important; }
    html[data-theme="dark"] .attendance-chip.rescheduled { background: rgba(59, 130, 246, 0.18) !important; color: #60a5fa !important; }
    html[data-theme="dark"] .reformation-reports-title h3 { color: var(--text-primary) !important; }
    html[data-theme="dark"] .reformation-reports-title span { background: rgba(255, 255, 255, 0.08) !important; color: var(--text-muted) !important; }
    html[data-theme="dark"] .reformation-reports { border-color: var(--border-primary) !important; }
    html[data-theme="dark"] .reformation-action-group { border-color: var(--border-primary) !important; }
    html[data-theme="dark"] .reformation-group-title { color: var(--text-primary) !important; }
    html[data-theme="dark"] a.reformation-quick-action-secondary { background: var(--surface-primary) !important; border-color: var(--border-primary) !important; color: var(--text-primary) !important; }
    html[data-theme="dark"] a.reformation-quick-action-secondary:hover { background: var(--surface-secondary) !important; border-color: #2e9442 !important; }
    html[data-theme="dark"] a.reformation-quick-action-secondary .action-icon { background: rgba(46,148,66,.18) !important; color: #7fd18e !important; }
    html[data-theme="dark"] .reformation-action-header {
        background: linear-gradient(135deg, #123c1b 0%, #1b5a29 100%) !important;
        border-bottom-color: var(--border-primary) !important;
        color: #fff !important;
    }
    html[data-theme="dark"] .reformation-action-header h2 {
        color: #fff !important;
    }
    html[data-theme="dark"] .reformation-action-header p {
        color: rgba(255, 255, 255, .8) !important;
    }
    html[data-theme="dark"] .reformation-action-header .btn-secondary {
        background: rgba(255, 255, 255, 0.18) !important;
        border-color: rgba(255, 255, 255, 0.35) !important;
        color: #fff !important;
    }
    html[data-theme="dark"] .case-action-header {
        background: linear-gradient(135deg, #123c1b 0%, #1b5a29 100%) !important;
        border-bottom-color: var(--border-primary) !important;
        color: #fff !important;
    }
    html[data-theme="dark"] .case-action-header h2 { color: #fff !important; }
    html[data-theme="dark"] .case-action-header p { color: rgba(255, 255, 255, .8) !important; }
    html[data-theme="dark"] .reformation-action-body,
    html[data-theme="dark"] button.reformation-quick-action,
    html[data-theme="dark"] .reformation-report-item,
    html[data-theme="dark"] .reformation-metric { background: var(--surface-primary) !important; border-color: var(--border-primary) !important; color: var(--text-primary) !important; }
    html[data-theme="dark"] .recommended-action,
    html[data-theme="dark"] .reformation-action-state { background: var(--surface-secondary) !important; border-color: var(--border-primary) !important; }
    html[data-theme="dark"] .reformation-quick-action .action-copy strong,
    html[data-theme="dark"] .reformation-metric strong,
    html[data-theme="dark"] .recommended-action strong,
    html[data-theme="dark"] .reformation-action-state strong,
    html[data-theme="dark"] .reformation-report-name strong { color: var(--text-primary) !important; }
    html[data-theme="dark"] .reformation-quick-action .action-copy small,
    html[data-theme="dark"] .recommended-action p,
    html[data-theme="dark"] .reformation-action-state span,
    html[data-theme="dark"] .reformation-report-name span { color: var(--text-muted) !important; }
    html[data-theme="dark"] button.reformation-quick-action { background:#1f7f32!important;border-color:#2e9442!important;color:#fff!important; }
    html[data-theme="dark"] button.reformation-quick-action:hover:not(:disabled) { background:#27983e!important;border-color:#39aa50!important; }
    html[data-theme="dark"] button.reformation-quick-action:disabled { background:var(--surface-secondary)!important;border-color:var(--border-primary)!important;color:var(--text-muted)!important; }
    html[data-theme="dark"] button.reformation-quick-action:not(:disabled) .action-icon { background: rgba(255,255,255,0.18) !important; color: #fff !important; }
    html[data-theme="dark"] button.reformation-quick-action:not(:disabled) .action-copy small,
    html[data-theme="dark"] button.reformation-quick-action:not(:disabled) > .bi-chevron-right { color: rgba(255,255,255,0.82) !important; }
    html[data-theme="dark"] button.reformation-quick-action:disabled .action-icon { background: rgba(255,255,255,0.08) !important; color: var(--text-muted) !important; }
    html[data-theme="dark"] button.reformation-quick-action:disabled .action-copy small,
    html[data-theme="dark"] button.reformation-quick-action:disabled > .bi-chevron-right { color: var(--text-muted) !important; }
    /* Secondary actions rendered as a <button> (the "Chat with Respondent" picker and the multi-participant "Download PDF / Print" picker)
       keep the same outlined look as their <a> counterparts (direct chat links, single-participant PDF link). */
    .reformation-chat-actions button.reformation-quick-action-secondary:not(:disabled) ,
    button#openReformationPdfModal.reformation-quick-action-secondary:not(:disabled) { background: #ffffff; border-color: #d9e4d7; color: #123c1b; }
    .reformation-chat-actions button.reformation-quick-action-secondary:not(:disabled):hover ,
    button#openReformationPdfModal.reformation-quick-action-secondary:not(:disabled):hover { background: #f4faf2; border-color: #157000; color: #123c1b; }
    .reformation-chat-actions button.reformation-quick-action-secondary:not(:disabled) .action-icon ,
    button#openReformationPdfModal.reformation-quick-action-secondary:not(:disabled) .action-icon { background: #eaf5e7; color: #157000; }
    .reformation-chat-actions button.reformation-quick-action-secondary:not(:disabled) .action-copy small ,
    button#openReformationPdfModal.reformation-quick-action-secondary:not(:disabled) .action-copy small { color: #56684f; }
    .reformation-chat-actions button.reformation-quick-action-secondary:not(:disabled) > .bi-chevron-right ,
    button#openReformationPdfModal.reformation-quick-action-secondary:not(:disabled) > .bi-chevron-right { color: #76876f; }
    html[data-theme="dark"] .reformation-chat-actions button.reformation-quick-action-secondary:not(:disabled) ,
    html[data-theme="dark"] button#openReformationPdfModal.reformation-quick-action-secondary:not(:disabled) { background: var(--surface-primary) !important; border-color: var(--border-primary) !important; color: var(--text-primary) !important; }
    html[data-theme="dark"] .reformation-chat-actions button.reformation-quick-action-secondary:not(:disabled):hover ,
    html[data-theme="dark"] button#openReformationPdfModal.reformation-quick-action-secondary:not(:disabled):hover { background: var(--surface-secondary) !important; border-color: #2e9442 !important; }
    html[data-theme="dark"] .reformation-chat-actions button.reformation-quick-action-secondary:not(:disabled) .action-icon ,
    html[data-theme="dark"] button#openReformationPdfModal.reformation-quick-action-secondary:not(:disabled) .action-icon { background: rgba(46,148,66,.18) !important; color: #7fd18e !important; }
    html[data-theme="dark"] .reformation-chat-actions button.reformation-quick-action-secondary:not(:disabled) .action-copy small,
    html[data-theme="dark"] button#openReformationPdfModal.reformation-quick-action-secondary:not(:disabled) .action-copy small,
    html[data-theme="dark"] .reformation-chat-actions button.reformation-quick-action-secondary:not(:disabled) > .bi-chevron-right ,
    html[data-theme="dark"] button#openReformationPdfModal.reformation-quick-action-secondary:not(:disabled) > .bi-chevron-right { color: var(--text-muted) !important; }
    html[data-theme="dark"] .reformation-quick-action .action-copy strong { color: inherit !important; }
    html[data-theme="dark"] .reformation-session-helper{background:var(--surface-secondary);border-color:var(--border-primary);color:var(--text-muted)}

    .case-modal-overlay {
        -webkit-backdrop-filter: blur(2px);
        align-items: center;
        backdrop-filter: blur(2px);
        background: rgba(15, 24, 16, 0.55);
        display: none;
        inset: 0;
        justify-content: center;
        padding: 20px;
        position: fixed;
        z-index: 3000;
    }

    .swal2-container {
        z-index: 4000 !important;
    }

    .case-modal-overlay.open {
        display: flex;
    }

    .case-modal {
        animation: sicmsModalIn 0.18s ease;
        background: #fff;
        border-radius: 10px;
        box-shadow: 0 18px 50px rgba(0, 0, 0, 0.28);
        max-height: calc(100vh - 40px);
        overflow: auto;
        padding: 22px;
        width: min(720px, 100%);
    }

    @keyframes sicmsModalIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }
    }

    .case-modal-header {
        align-items: flex-start;
        display: flex;
        gap: 12px;
        justify-content: space-between;
        margin-bottom: 14px;
    }

    .case-modal-header h3 {
        color: #123c1b;
        font-size: 17px;
        margin: 0 0 3px;
    }

    .case-modal-header h3 .bi {
        color: #1a9d00;
    }

    html[data-theme="dark"] .case-modal-header h3 {
        color: var(--sicms-text, #edf6ee);
    }

    html[data-theme="dark"] .case-modal-close {
        background: var(--surface-secondary, #1f2924);
        color: var(--sicms-text, #edf6ee);
    }

    /* Dark mode: the modal form divider and the Return for Revision section options (light mode unchanged). */
    html[data-theme="dark"] .case-modal .action-form { border-top-color: var(--divider); }
    html[data-theme="dark"] .revision-field {
        background: var(--surface-elevated);
        border-color: var(--border-primary);
        color: var(--text-primary);
        cursor: pointer;
        transition: background-color .15s, border-color .15s;
    }
    html[data-theme="dark"] .revision-field span { color: var(--text-primary); }
    html[data-theme="dark"] .revision-field:hover { background: var(--surface-accent); border-color: var(--accent); }
    html[data-theme="dark"] .revision-field:has(input:checked) { background: var(--selected-bg); border-color: var(--accent); box-shadow: 0 0 0 1px var(--accent) inset; }
    html[data-theme="dark"] .revision-field input { accent-color: var(--accent); color-scheme: dark; }
    html[data-theme="dark"] .revision-field input:focus-visible { outline: 2px solid var(--accent-hover); outline-offset: 2px; }

    .case-modal-header p {
        color: #5c6a59;
        font-size: 12.5px;
        margin: 0;
    }

    .respondent-account-panel {
        align-items: center;
        border-top: 1px solid var(--divider, #e6ece4);
        display: flex;
        flex-wrap: wrap;
        gap: 10px 14px;
        justify-content: space-between;
        margin-top: 12px;
        padding-top: 12px;
    }

    .respondent-account-copy {
        color: var(--text-muted, #637060);
        display: flex;
        flex: 1 1 260px;
        flex-direction: column;
        font-size: 13px;
        gap: 6px;
    }

    .respondent-account-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    .respondent-account-badge {
        align-items: center;
        align-self: flex-start;
        border-radius: 999px;
        display: inline-flex;
        font-size: 11.5px;
        font-weight: 800;
        gap: 6px;
        padding: 4px 10px;
    }

    .respondent-account-badge.is-none { background: var(--status-muted-bg, #edf0ed); color: var(--status-muted-text, #59635a); }
    .respondent-account-badge.is-pending { background: var(--status-warning-bg, #fff5d8); color: var(--status-warning-text, #825e00); }
    .respondent-account-badge.is-expired { background: var(--status-danger-bg, #fff0ef); color: var(--status-danger-text, #a92c23); }
    .respondent-account-badge.is-active { background: var(--status-success-bg, #e5f6e3); color: var(--status-success-text, #157000); }

    .create-account-note {
        background: var(--surface-secondary, #f7faf6);
        border: 1px solid var(--divider, #e6ece4);
        border-radius: 8px;
        color: var(--text-muted, #637060);
        font-size: 12.5px;
        line-height: 1.5;
        margin-top: 4px;
        padding: 10px 12px;
    }

    .case-modal-close {
        background: #eef1ee;
        border: none;
        border-radius: 8px;
        color: #435241;
        cursor: pointer;
        flex: 0 0 30px;
        font-size: 15px;
        height: 30px;
        line-height: 1;
    }

    .case-modal-body {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .case-modal-body textarea,
    .case-modal-body select {
        border: 1px solid #b9c7b7;
        border-radius: 8px;
        font-family: inherit;
        font-size: 14px;
        padding: 10px 12px;
        width: 100%;
        resize: vertical;
    }

    .case-modal-body textarea {
        min-height: 80px;
    }

    .forward-modal {
        width: min(640px, 100%);
    }

    .forward-intro {
        color: #536052;
        font-size: 13px;
        line-height: 1.55;
        margin: 0;
    }

    .forward-intro strong {
        color: #263d2b;
    }

    .forward-section {
        border-top: 1px solid #e5ece3;
        margin-top: 18px;
        padding-top: 16px;
    }

    .forward-section-title {
        color: #123c1b;
        font-size: 13px;
        margin: 0 0 4px;
    }

    .forward-section-copy {
        color: #637162;
        font-size: 12px;
        line-height: 1.45;
        margin: 0 0 10px;
    }

    .forward-respondent-list,
    .forward-permission-list {
        display: grid;
        gap: 8px;
    }

    .forward-respondent-card,
    .forward-permission-card,
    .forward-always-card {
        align-items: flex-start;
        background: #f8fbf7;
        border: 1px solid #dce7d9;
        border-radius: 8px;
        display: flex;
        gap: 10px;
        padding: 10px 12px;
    }

    .forward-respondent-card input,
    .forward-permission-card input {
        flex: 0 0 auto;
        margin-top: 3px;
        width: 15px;
    }

    .forward-respondent-card strong,
    .forward-permission-card strong,
    .forward-always-card strong {
        color: #263d2b;
        display: block;
        font-size: 13px;
    }

    .forward-respondent-meta,
    .forward-permission-copy,
    .forward-always-copy {
        color: #637162;
        display: block;
        font-size: 12px;
        line-height: 1.45;
        margin-top: 2px;
    }

    .forward-respondent-meta a {
        color: #1c6dd0;
    }

    .forward-note {
        color: #637162;
        font-size: 11.5px;
        line-height: 1.45;
        margin: 8px 0 0;
    }

    .forward-notice {
        background: #fffdf5;
        border: 1px solid #ead9a5;
        border-left: 4px solid #b57600;
        border-radius: 8px;
        color: #6a614c;
        font-size: 12px;
        line-height: 1.5;
        margin-top: 12px;
        padding: 11px 12px;
    }

    .forward-notice strong {
        color: #4f452e;
    }

    .case-modal-label {
        display: block;
        font-size: 12px;
        font-weight: 700;
        margin-bottom: 2px;
    }

    .case-modal-actions {
        display: flex;
        gap: 10px;
        justify-content: flex-end;
        margin-top: 16px;
    }

    /* Add Reformation Session: wide multi-column form; only the body scrolls, the footer stays in view. */
    .session-modal { display: flex; flex-direction: column; overflow: hidden; padding: 18px 20px 0; width: min(960px, 100%); }
    .session-modal .case-modal-header { margin-bottom: 12px; }
    .session-modal .action-form { display: flex; flex: 1 1 auto; flex-direction: column; min-height: 0; }
    .session-modal .case-modal-body { gap: 12px; min-height: 0; overflow-y: auto; padding: 2px 2px 14px; }
    .session-modal .session-row { display: grid; gap: 12px 14px; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); }
    .session-modal .session-field { display: flex; flex-direction: column; gap: 4px; min-width: 0; }
    .session-modal [hidden] { display: none !important; }
    .session-modal .case-modal-label { color: var(--text-primary, #263d2b); margin: 0; }
    .session-modal .case-modal-body select,
    .session-modal .case-modal-body input[type="date"],
    .session-modal .case-modal-body input[type="text"] {
        border: 1px solid #b9c7b7; border-radius: 8px; box-sizing: border-box; font: inherit; font-size: 14px;
        height: 40px; padding: 0 11px; width: 100%;
    }
    .session-modal #reformationActivityNameInput { margin-top: 6px; }
    .session-modal .case-modal-body textarea { min-height: 84px; padding: 9px 11px; }
    .session-modal .session-field-note { font-size: 12px; margin: 2px 0 0; }
    .session-modal .session-upload {
        background: var(--surface-secondary, #f7faf6); border: 1px dashed var(--border-primary, #c9d8c6);
        border-radius: 9px; padding: 10px 12px;
    }
    .session-modal .session-upload .upload-limits { font-size: 11.5px !important; margin: 0 0 4px !important; }
    .session-modal .session-upload input[type="file"] { font-size: 13px; width: 100%; }
    .session-modal .case-modal-actions {
        background: var(--surface-primary, #fff); border-top: 1px solid var(--border-primary, #e1e9e1);
        flex: 0 0 auto; margin: 0 -20px; padding: 12px 20px;
    }
    .session-modal .case-modal-actions .btn {
        align-items: center; border-radius: 8px; display: inline-flex; font-weight: 700; gap: 7px;
        justify-content: center; min-height: 40px; min-width: 140px; padding: 0 16px;
    }
    .session-modal .case-modal-actions .btn-assign { background: #16803b; border-color: #16803b; box-shadow: 0 2px 5px rgba(23, 107, 56, .24); color: #fff; margin-left: 0; }
    .session-modal .case-modal-actions .btn-assign:hover:not(:disabled) { background: #0f6830; border-color: #0f6830; }
    .session-modal .case-modal-actions .btn-assign:disabled { cursor: not-allowed; opacity: .55; }
    html[data-theme="dark"] .session-modal .case-modal-body select,
    html[data-theme="dark"] .session-modal .case-modal-body input[type="date"],
    html[data-theme="dark"] .session-modal .case-modal-body input[type="text"],
    html[data-theme="dark"] .session-modal .case-modal-body textarea {
        background: var(--surface-primary, #162119); border-color: var(--border-primary, #395142); color: var(--text-primary, #edf6ee); color-scheme: dark;
    }
    html[data-theme="dark"] .session-modal .case-modal-label { color: var(--text-primary, #edf6ee); }
    html[data-theme="dark"] .session-modal .session-upload { background: var(--surface-secondary, #1c2920); border-color: var(--border-primary, #395142); }
    html[data-theme="dark"] .session-modal .case-modal-actions { background: var(--sicms-surface, #162119); border-top-color: var(--border-primary, #395142); }
    html[data-theme="dark"] .session-modal .case-modal-actions .btn-assign { background: #24934b; border-color: #38b761; }
    @media (max-width: 640px) {
        .session-modal { padding: 14px 14px 0; width: calc(100vw - 18px); }
        .session-modal .session-row { grid-template-columns: 1fr; }
        .session-modal .case-modal-actions { margin: 0 -14px; padding: 10px 14px; }
        .session-modal .case-modal-actions .btn { flex: 1 1 0; min-width: 0; }
    }

    .btn-resolve:disabled,
    .btn-archive:disabled {
        cursor: not-allowed;
        opacity: .45;
    }

    .update-list { display: flex; flex-direction: column; gap: 12px; min-width: 0; }
    .update-item { border: 1px solid #e8efe6; border-left-width: 4px; border-radius: 10px; min-width: 0; overflow-wrap: anywhere; padding: 12px 14px; }
    .update-body { min-width: 0; }
    .update-body .value { overflow-wrap: anywhere; word-break: break-word; }
    .update-item.original { border-left-color: #1A9D00; }
    .update-item.closed-stage { border-left-color: #cfd8cc; }
    .update-item.case-stage { border-left-color: #2f6dbc; }
    .update-stage { display: inline-block; font-size: 11px; font-weight: 800; letter-spacing: .3px; text-transform: uppercase; border-radius: 999px; padding: 4px 9px; margin-bottom: 8px; }
    .update-stage-original { background: #eaf5e8; color: #176f22; }
    .update-stage-closed { background: #eef1ed; color: #4c5a4f; }
    .update-stage-case { background: #e8f0fb; color: #234a86; }
    .update-body strong { display: block; font-size: 14px; }
    .update-meta { align-items: center; display: flex; flex-wrap: wrap; gap: 6px 12px; margin-bottom: 6px; }
    .update-type { background: #f4f7f3; border: 1px solid #e0e8de; border-radius: 999px; color: #3c5241; font-size: 12px; font-weight: 700; padding: 3px 9px; }
    .update-attachments { display: flex; flex-wrap: wrap; gap: 7px; margin-top: 10px; }
    .update-attachments .btn { font-size: 12px; padding: 4px 9px; }

    .list {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .list-item {
        border: 1px solid #edf4eb;
        border-radius: 8px;
        padding: 12px;
    }

    .timeline-item {
        border-left: 3px solid #1A9D00;
        padding: 0 0 16px 12px;
    }

    .timeline-item:last-child {
        padding-bottom: 0;
    }

    .timeline-scroll {
        max-height: 1019px;
        overflow-y: auto;
    }

    .timeline-disclosure > summary {
        align-items: center;
        border-bottom: 1px solid var(--border-primary, #e6ece4);
        color: var(--text-secondary, #123c1b);
        cursor: pointer;
        display: flex;
        font-size: 16px;
        font-weight: 700;
        justify-content: space-between;
        list-style: none;
        margin: 0 0 14px;
        padding-bottom: 10px;
    }
    .timeline-disclosure > summary::-webkit-details-marker { display: none; }
    .timeline-toggle-label {
        background: var(--surface-secondary, #f2f6f1);
        border: 1px solid var(--border-primary, #dce5da);
        border-radius: 7px;
        color: var(--accent, #157000);
        font-size: 12px;
        font-weight: 700;
        padding: 5px 9px;
    }
    .timeline-disclosure .show-timeline { display: none; }
    .timeline-disclosure:not([open]) .hide-timeline { display: none; }
    .timeline-disclosure:not([open]) .show-timeline { display: inline; }

    .muted {
        color: #536052;
        font-size: 13px;
    }

    @media (max-width: 900px) {
        .case-header {
            align-items: flex-start;
            flex-direction: column;
        }

        .details-grid,
        .button-row {
            grid-template-columns: 1fr;
        }

        /* Keep Case Actions / Timeline in the side column; only narrow it. */
        .grid {
            grid-template-columns: minmax(0, 1.9fr) minmax(210px, 1fr);
            gap: 12px;
        }

        .approval-intro,
        .approval-summary,
        .approval-form {
            margin-left: 0;
        }

        .approval-actions {
            grid-template-columns: 1fr;
        }

        .case-update-respondent-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 700px) {
        .approval-actions .btn {
            flex: 1 1 100%;
            width: 100%;
        }

        .grid {
            grid-template-columns: 1fr;
        }
    }

    @media (min-width: 701px) {
        .case-detail-view .grid > aside { align-self: start; }
    }

    .discipline-workspace .grid {
        grid-template-columns: minmax(0, 1.85fr) minmax(280px, .85fr);
        gap: 16px;
    }

    .discipline-workspace .panel {
        border-radius: 10px;
        box-shadow: 0 1px 3px rgba(18, 60, 27, .04);
        margin-bottom: 14px;
        padding: 16px;
    }

    .discipline-workspace .panel > h2 {
        align-items: center;
        border-bottom: 1px solid var(--border-primary, #e6ece4);
        display: flex;
        font-size: 16px;
        margin: 0 0 14px;
        padding-bottom: 10px;
    }

    .discipline-workspace .case-summary-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
        margin: 0;
    }

    .discipline-workspace .case-summary-item {
        background: var(--surface-secondary, #f7faf6);
        border: 0;
        border-radius: 8px;
        min-width: 0;
        padding: 10px 11px;
    }

    .discipline-workspace .case-summary-item .value { font-size: 13px; }
    .coordinator-overview-workspace .status-banner { display: none; }
    .coordinator-overview-workspace .head-overview-grid { display: grid; gap: 12px; grid-template-columns: minmax(0, 2fr) minmax(280px, 1fr); }
    .coordinator-overview-workspace .head-overview-grid > .panel { margin: 0; min-width: 0; }
    .coordinator-overview-workspace .head-summary-title { align-items: center; display: flex; justify-content: space-between; margin-bottom: 8px; }
    .coordinator-overview-workspace .head-summary-title h2 { margin: 0; }
    .coordinator-overview-workspace .head-last-updated { color: var(--text-muted, #637060); font-size: 11.5px; }
    .coordinator-overview-workspace .head-overview-grid .case-summary-grid { gap: 0; grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .coordinator-overview-workspace .head-overview-grid .case-summary-item { background: transparent; border: 0; border-right: 1px solid var(--border-primary, #e1e9df); border-radius: 0; min-width: 0; padding: 7px 12px; }
    .coordinator-overview-workspace .head-overview-grid .case-summary-item:nth-child(3n) { border-right: 0; }
    .coordinator-overview-workspace .head-case-progress-list { display: grid; gap: 7px; }
    .coordinator-overview-workspace .head-case-progress-step { align-items: center; border: 1px solid transparent; border-radius: 8px; display: grid; gap: 9px; grid-template-columns: 28px minmax(0, 1fr); padding: 7px; }
    .coordinator-overview-workspace .head-case-progress-step.current { background: var(--surface-accent, #f0f8ee); border-color: var(--border-primary, #b8d8b3); }
    .coordinator-overview-workspace .head-case-progress-dot { align-items: center; background: var(--surface-secondary, #edf1ec); border-radius: 50%; color: var(--text-muted, #728071); display: flex; height: 28px; justify-content: center; width: 28px; }
    .coordinator-overview-workspace .head-case-progress-step.done .head-case-progress-dot { background: var(--accent, #1a8c2b); color: var(--text-on-accent, #fff); }
    .coordinator-overview-workspace .head-case-progress-title { color: var(--text-primary, #273526); font-size: 12px; font-weight: 800; }
    .coordinator-overview-workspace .head-case-progress-note { color: var(--text-muted, #6a7768); font-size: 10.5px; margin-top: 2px; }
    .discipline-workspace .details-grid { gap: 9px 14px; }
    .discipline-workspace .detail { padding-bottom: 8px; }
    .discipline-workspace .long-case-text { max-height: 12rem; }

    .discipline-workspace .case-action-body { padding: 14px; }
    .discipline-workspace .case-action-group { margin-top: 12px; padding-top: 12px; }
    .discipline-workspace .case-action-group > .btn + .btn { margin-top: 8px; }
    .discipline-workspace .action-form { gap: 8px; }
    .discipline-workspace .action-form textarea { min-height: 64px; }
    .discipline-workspace .case-action-label { margin-bottom: 7px; }
    .discipline-workspace .button-row.two { gap: 7px; }

    .case-chat-action {
        align-items: center;
        background: #157000;
        border: 1px solid #157000;
        border-radius: 8px;
        box-shadow: 0 2px 6px rgba(21, 112, 0, .18);
        display: inline-flex;
        flex: 0 0 auto;
        font-weight: 700;
        gap: 7px;
        justify-content: center;
        min-height: 36px;
        padding: 8px 12px;
        text-decoration: none;
        transition: background .18s ease, border-color .18s ease, box-shadow .18s ease, transform .18s ease;
        width: auto;
    }

    .case-action-heading {
        align-items: center;
        display: flex;
        gap: 10px;
    }

    .case-action-heading-icon {
        align-items: center;
        background: #e4f3e0;
        border: 1px solid #cce4c7;
        border-radius: 9px;
        color: #157000;
        display: inline-flex;
        flex: 0 0 36px;
        font-size: 16px;
        height: 36px;
        justify-content: center;
    }

    .case-action-panel .case-action-header {
        background: linear-gradient(135deg, #f4faf2 0%, #eef7ec 100%);
        min-height: 66px;
        padding: 14px 16px;
    }

    .case-action-heading h2 {
        align-items: center;
        display: flex;
        height: 36px;
        letter-spacing: -.01em;
        line-height: 1 !important;
        margin: 0 !important;
        padding: 0 !important;
        transform: translateY(4px);
    }

    .case-chat-action:hover {
        background: #0f5a00;
        border-color: #0f5a00;
        box-shadow: 0 4px 10px rgba(21, 112, 0, .22);
        transform: translateY(-1px);
    }

    .case-chat-action:focus-visible { outline: 3px solid rgba(21, 112, 0, .22); outline-offset: 2px; }
    .case-action-header > div { min-width: 0; }
    .discipline-workspace .timeline-scroll { max-height: 520px; padding-right: 5px; }
    .discipline-workspace .timeline-item { padding-bottom: 13px; }
    .discipline-workspace .update-item { padding: 11px 12px; }

    html[data-theme="dark"] .discipline-workspace .case-summary-item {
        background: var(--surface-secondary) !important;
    }
    html[data-theme="dark"] .coordinator-overview-workspace .head-overview-grid .case-summary-item { background: transparent !important; }

    html[data-theme="dark"] .case-chat-action {
        background: #1f7f32;
        border-color: #2e9442;
        color: #fff;
    }

    html[data-theme="dark"] .case-chat-action:hover { background: #27983e; border-color: #39aa50; }

    html[data-theme="dark"] .case-action-heading-icon {
        background: rgba(74, 222, 128, .12);
        border-color: rgba(74, 222, 128, .24);
        color: #4ade80;
    }

    html[data-theme="dark"] .case-action-panel .case-action-header {
        background: linear-gradient(135deg, #174521 0%, #12371b 100%) !important;
    }

    @media (max-width: 1050px) {
        .discipline-workspace .case-summary-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }

    @media (max-width: 700px) {
        .discipline-workspace .grid { grid-template-columns: 1fr; }
        .discipline-workspace .case-summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .discipline-workspace .case-section-nav { margin-inline: -4px; padding-inline: 4px; }
    }

    @media (max-width: 480px) {
        .discipline-workspace .case-summary-grid { grid-template-columns: 1fr; }
        .reformation-quick-action { grid-template-columns: 34px minmax(0, 1fr) auto; }
        .reformation-report-item { grid-template-columns: 28px minmax(0, 1fr); }
        .reformation-report-links { grid-column: 1 / -1; }
        .reformation-report-links .btn { flex: 1; justify-content: center; }
        .reformation-metrics { grid-template-columns: 1fr 1fr; }
        .recent-sessions-head { align-items: stretch; flex-direction: column; }
        .recent-sessions-head .btn { justify-content: center; }
        .party-chat-actions { grid-template-columns: 1fr; }
    }

    .case-readonly-mode .case-detail-view form,
    .case-readonly-mode .case-detail-view #case-actions,
    .case-readonly-mode .case-detail-view .case-modal-overlay,
    .case-readonly-mode .case-detail-view button,
    .case-readonly-mode .case-detail-view [id^="open"] {
        display: none !important;
    }
    .case-readonly-mode .case-detail-view [data-case-tab-nav] button {
        display: inline-flex !important;
    }
    .case-readonly-notice { align-items:center; background:var(--surface-accent, #eef8ec); border:1px solid var(--border-primary, #dce5da); border-radius:8px; color:var(--text-secondary, #123c1b); display:flex; font-size:12.5px; gap:8px; margin-bottom:14px; padding:9px 12px; }
    .reformation-workspace-embed {
        background: transparent !important;
        min-height: 0;
        overflow: hidden;
        padding: 0;
    }
    html:has(body.reformation-workspace-embed) { background: transparent !important; }
    /* The embedded workspaces sit over Case Management in a transparent frame;
       out-rank the global dark-mode page background so the list stays visible
       (dimmed) behind the modal instead of a solid dark page. */
    html[data-theme="dark"] body.reformation-workspace-embed,
    html[data-theme="dark"] body.case-actions-workspace-embed {
        background: transparent !important;
        background-image: none !important;
    }
    .reformation-workspace-embed .dashboard-shell {
        display: none !important;
    }
    .case-actions-workspace-embed {
        background: transparent !important;
        overflow: auto;
        padding: 0;
    }
    html:has(body.case-actions-workspace-embed) { background: transparent !important; }
    .case-actions-workspace-embed .dashboard-shell { background: transparent !important; display: block; min-height: 0; }
    .case-actions-workspace-embed #app-sidebar,
    .case-actions-workspace-embed .case-page > .app-topbar-container,
    .case-actions-workspace-embed .case-section-nav,
    .case-actions-workspace-embed .case-detail-view > :not(#case-actions):not(#respondents):not(#witnesses):not(#case-intake):not(#updateModalOverlay):not(#returnModalOverlay) {
        display: none !important;
    }
    .case-actions-workspace-embed .case-page { background: transparent !important; min-height: 0; width: 100%; }
    .case-actions-workspace-embed .case-wrap { background: transparent !important; max-width: none; padding: 0; }
    .case-actions-workspace-embed .case-detail-view { margin: 0; max-width: none; padding: 0; width: 100%; }
    .case-actions-workspace-embed #case-actions,
    .case-actions-workspace-embed #respondents,
    .case-actions-workspace-embed #witnesses,
    .case-actions-workspace-embed #case-intake {
        border: 0;
        border-radius: 0;
        box-shadow: none;
        margin: 0;
        max-width: none;
        width: 100%;
    }
    /* The source controls are clicked programmatically by the staff Actions
       menu.  Hide that source page so only the requested modal is visible. */
    .case-actions-workspace-embed #case-actions,
    .case-actions-workspace-embed #respondents,
    .case-actions-workspace-embed #witnesses,
    .case-actions-workspace-embed #case-intake { display: none !important; }
    .case-actions-workspace-embed .case-modal-overlay {
        -webkit-backdrop-filter: none;
        background: transparent;
        backdrop-filter: none;
    }

    /* Head of SDRU: compact record-first case workspace. */
    .head-case-details .case-wrap { max-width: none; padding: 16px 20px 28px; }
    .head-case-details .status-banner { display: none; }
    .head-case-details .case-detail-view > .grid {
        align-items: start;
        display: grid;
        gap: 16px;
        grid-template-columns: minmax(0, 1fr);
    }
    .head-case-details .case-detail-view > .grid > div,
    .head-case-details .case-detail-view > .grid > aside { display: grid; gap: 12px; min-width: 0; }
    .head-case-details .head-overview-grid { display: grid; gap: 12px; grid-template-columns: minmax(0, 2fr) minmax(280px, 1fr); }
    .head-case-details .head-overview-grid > .panel { margin: 0; min-width: 0; }
    .head-case-details .head-case-progress-list { display: grid; gap: 7px; }
    .head-case-details .head-case-progress-step { align-items: center; border: 1px solid transparent; border-radius: 8px; display: grid; gap: 9px; grid-template-columns: 28px minmax(0, 1fr); padding: 7px; }
    .head-case-details .head-case-progress-step.current { background: var(--surface-accent, #f0f8ee); border-color: var(--border-primary, #b8d8b3); }
    .head-case-details .head-case-progress-dot { align-items: center; background: var(--surface-secondary, #edf1ec); border-radius: 50%; color: var(--text-muted, #728071); display: flex; height: 28px; justify-content: center; width: 28px; }
    .head-case-details .head-case-progress-step.done .head-case-progress-dot { background: var(--accent, #1a8c2b); color: var(--text-on-accent, #fff); }
    .head-case-details .head-case-progress-title { color: var(--text-primary, #273526); font-size: 12px; font-weight: 800; }
    .head-case-details .head-case-progress-note { color: var(--text-muted, #6a7768); font-size: 10.5px; margin-top: 2px; }
    .head-case-details .case-content-section,
    .head-case-details .case-slot > .panel,
    .head-case-details #reformation-records-slot > .panel { margin: 0; }
    .head-case-details .panel { border-radius: 10px; box-shadow: 0 3px 12px rgba(18,60,27,.05); padding: 14px; }
    .head-case-details .panel h2 { font-size: 15px; margin-bottom: 10px; }
    .head-case-details .case-summary-grid {
        display: grid;
        gap: 0;
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
    /* Transparent cells: the panel's own gradient background shows through
       evenly, instead of white cells over it (which left the empty last cell
       and the lower rows looking half-tinted). */
    .head-case-details .case-summary-item { background: transparent !important; border: 0; border-right: 1px solid var(--border-primary, #e1e9df); border-radius: 0; min-width: 0; padding: 7px 12px; }
    .head-case-details .case-summary-item:nth-child(3n) { border-right: 0; }
    .head-case-details .head-summary-title { align-items: center; display: flex; justify-content: space-between; margin-bottom: 8px; }
    .head-case-details .head-summary-title h2 { margin: 0; }
    .head-case-details .head-last-updated { color: var(--text-muted, #637060); font-size: 11.5px; }
    .head-case-details .details-grid { gap: 8px 12px; }
    .head-case-details .detail { padding: 8px 0; }
    .head-case-details .head-record-heading { align-items: center; display: flex; gap: 8px; justify-content: space-between; margin-bottom: 0 !important; }
    .head-case-details .head-record-heading-copy { align-items: center; display: flex; flex-wrap: wrap; gap: 7px; }
    .head-case-details .head-record-meta { color: var(--text-muted, #637060); font-size: 11px; font-weight: 500; }
    .head-case-details .head-update-badge { background: rgba(26,157,0,.1); border: 1px solid rgba(26,157,0,.2); border-radius: 999px; color: #177328; font-size: 10px; font-weight: 800; padding: 3px 7px; text-transform: uppercase; }
    .head-case-details .head-section-toggle { align-items: center; background: transparent; border: 0; color: var(--text-secondary, #536052); cursor: pointer; display: inline-flex; height: 30px; justify-content: center; width: 30px; }
    .head-case-details .head-section-toggle i { transition: transform .16s ease; }
    .head-case-details .head-collapsible.is-collapsed > :not(.head-record-heading) { display: none !important; }
    .head-case-details .head-collapsible.is-collapsed .head-section-toggle i { transform: rotate(-90deg); }
    .head-case-details .head-recent-record { background: rgba(26,157,0,.035); border-left: 3px solid rgba(26,157,0,.45); }
    .head-case-details .head-sidebar-card { position: relative; }
    .head-case-details .head-group-title { color: var(--text-primary, #18301d); font-size: 13px; font-weight: 800; letter-spacing: .02em; margin: 4px 2px -4px; text-transform: uppercase; }
    .head-case-details .head-parties-layout { align-items: stretch; display: grid; gap: 12px; grid-template-columns: minmax(0, 1fr); }
    .head-case-details .head-parties-layout > .panel { height: 100%; }
    .head-case-details .head-parties-layout > #witnesses { grid-column: 1 / -1; }
    .head-case-details .head-classification-history { border-top: 1px solid var(--border-primary, #e1e9df); display: grid; gap: 7px; margin-top: 10px; padding-top: 10px; }
    .head-case-details .head-classification-event { align-items: start; display: grid; font-size: 12px; gap: 10px; grid-template-columns: minmax(0, 1fr) auto; }
    .head-case-details .head-classification-event time { color: var(--text-muted, #637060); white-space: nowrap; }
    .head-case-details .head-quick-info { display: grid; gap: 8px; }
    .head-case-details .head-quick-row { display: flex; font-size: 12px; gap: 12px; justify-content: space-between; }
    .head-case-details .head-quick-row span { color: var(--text-muted, #637060); }
    .head-case-details #case-actions { order: 4; }
    .head-case-details #case-timeline { order: 1; }
    .head-case-details #case-evidence { order: 3; }
    .head-case-details #case-evidence .list-item:nth-child(n+4),
    .head-case-details #case-evidence .evidence-links-heading,
    .head-case-details #case-evidence .evidence-links-heading ~ .list { display: none; }
    .head-case-details #case-evidence.is-showing-all .list-item,
    .head-case-details #case-evidence.is-showing-all .evidence-links-heading,
    .head-case-details #case-evidence.is-showing-all .evidence-links-heading ~ .list { display: block; }
    .head-case-details #case-timeline .timeline-scroll { max-height: 430px; }
    .head-case-details .timeline-item:nth-child(n+7) { display: none; }
    .head-case-details #case-timeline.is-showing-all .timeline-item { display: block; }
    .head-case-details .head-view-all { background: transparent; border: 0; color: var(--accent, #1a8c2b); cursor: pointer; font-size: 12px; font-weight: 700; margin-top: 8px; padding: 4px 0; }
    .head-case-details #case-actions .case-action-body { display: none; }
    .head-case-details #case-actions.is-actions-open .case-action-body { display: block; margin-top: 12px; }
    .head-case-details #case-actions .case-action-header { cursor: pointer; margin: 0; }
    .head-case-details #case-actions .case-action-header::after { content: '\F282'; font-family: 'bootstrap-icons'; margin-left: auto; }
    .head-case-details #case-actions.is-actions-open .case-action-header::after { transform: rotate(180deg); }
    @media (max-width: 1050px) {
        .head-case-details .case-detail-view > .grid { grid-template-columns: minmax(0, 1fr); }
        .head-case-details .case-detail-view > .grid > aside { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .head-case-details .head-overview-grid { grid-template-columns: minmax(0, 1fr); }
        .coordinator-overview-workspace .head-overview-grid { grid-template-columns: minmax(0, 1fr); }
        .head-case-details #case-actions { grid-column: 1 / -1; }
    }
    @media (max-width: 680px) {
        .head-case-details .case-wrap { padding: 12px; }
        .head-case-details .case-summary-grid { grid-template-columns: 1fr 1fr; }
        .coordinator-overview-workspace .head-overview-grid .case-summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .coordinator-overview-workspace .head-overview-grid .case-summary-item:nth-child(3n) { border-right: 1px solid var(--border-primary, #e1e9df); }
        .coordinator-overview-workspace .head-overview-grid .case-summary-item:nth-child(2n) { border-right: 0; }
        .head-case-details .case-summary-item:nth-child(3n) { border-right: 1px solid var(--border-primary, #e1e9df); }
        .head-case-details .case-summary-item:nth-child(2n) { border-right: 0; }
        .head-case-details .case-detail-view > .grid > aside { grid-template-columns: 1fr; }
        .head-case-details .head-parties-layout { grid-template-columns: 1fr; }
        .head-case-details .head-parties-layout > #witnesses { grid-column: auto; }
    }
    </style>
    <link rel="stylesheet" href="{{ asset('css/system.css') }}?v=20261019a">
</head>

<body class="{{ $readOnlyDetails ? 'case-readonly-mode' : '' }} {{ $embeddedReformation ? 'reformation-workspace-embed' : '' }} {{ $embeddedCaseActions ? 'case-actions-workspace-embed' : '' }} {{ $isHeadViewer ? 'head-case-details' : '' }} {{ in_array($viewerRoleKey, ['coordinator', 'reformation-coordinator'], true) ? 'coordinator-overview-workspace' : '' }}">
    <div class="dashboard-shell">
        @include('layouts.sidebar')
        <div class="case-page app-content">
            @include('layouts.topbar', ['pageTitle' => $case['case_number']])

            <main class="case-wrap case-detail-view {!! $viewerRoleKey === 'coordinator' ? 'discipline-workspace' : '' !!}">
                <div style="margin-bottom:14px"><a class="btn btn-primary"
                        href="{{ $caseBackUrl ?? route('cases.index') }}"><i class="bi bi-arrow-left"></i> {{ $caseBackLabel ?? 'Back to Case Management' }}</a></div>
                @if (!$embeddedReformation && !$embeddedCaseActions)
                <nav class="case-section-nav" aria-label="Case detail views" data-case-tab-nav>
                    <button class="case-section-tab active" type="button" data-case-tab-target="overview" aria-pressed="true">Overview</button>
                    <button class="case-section-tab" type="button" data-case-tab-target="complaint" aria-pressed="false">Complaint</button>
                    <button class="case-section-tab" type="button" data-case-tab-target="respondent" aria-pressed="false">Respondent</button>
                    <button class="case-section-tab" type="button" data-case-tab-target="witness" aria-pressed="false">Witness</button>
                    <button class="case-section-tab" type="button" data-case-tab-target="updates" aria-pressed="false">Updates</button>
                    <button class="case-section-tab" type="button" data-case-tab-target="hearings" aria-pressed="false">Hearings</button>
                    <button class="case-section-tab" type="button" data-case-tab-target="timeline" aria-pressed="false">Timeline</button>
                </nav>
                @endif

                <div class="status-banner" id="caseStatusBanner" data-case-tab="overview" data-status="{{ $caseStatusSlug }}"
                    data-status-endpoint="{{ route('api.case_status') }}"
                    data-case-id="{!! (int) $case['complaint_id'] !!}">
                    <div class="status-banner-main">
                        <span class="status-banner-badge"><i class="bi {{ $caseStatusIcon }}"></i></span>
                        <div>
                            <div class="status-banner-label">Current Status</div>
                            <div class="status-banner-title"><span class="status-pill status-{{ status_class($case['status']) }}"
                                    id="caseStatusPill">{{ case_status_label($caseStatus) }}</span></div>
                        </div>
                    </div>
                    <div class="status-banner-side">
                        <span class="status-banner-updated" id="caseStatusUpdated">Updated
                            {!! $caseUpdatedAt ? h(date('M d, Y h:i A', strtotime($caseUpdatedAt))) : '' !!}</span>
                    </div>
                </div>

                <div id="case-approval-slot" data-case-tab="overview">
                    @if ($pendingApprovalActionable)
                    <section class="panel approval-panel" id="case-approval-panel">
                        <div class="approval-heading">
                            <span class="approval-heading-icon"><i class="bi bi-shield-check"></i></span>
                            <h2>Approve This Action?</h2>
                        </div>
                        @php $isParticipantReview = ($pendingApproval['action_type'] ?? '') === \App\Models\ReformationParticipant::REPORT_REVIEW_ACTION; @endphp
                        <p class="approval-intro">A coordinator requested <strong>{{ $pendingApproval['action_label'] }}</strong>. Review the submitted details before deciding.</p>
                        @if ($isParticipantReview)
                        @include('cases.partials.participant-report-review', ['reviewApproval' => $pendingApproval, 'case' => $case])
                        @else
                        <div class="approval-summary">{{ \App\Models\CaseApproval::description($pendingApproval) }}</div>
                        @endif
                        <form class="action-form approval-form" method="POST" action="{{ route('cases.show') }}?id={!! (int) $case['complaint_id'] !!}" data-no-ajax="true">
                            @darisCsrf
                            <textarea name="review_remarks" placeholder="{{ in_array($pendingApproval['action_type'] ?? '', ['reformation_report_submit', \App\Models\ReformationParticipant::REPORT_REVIEW_ACTION], true) ? 'Official remarks (required when returning for revision)' : 'Review note (required when rejecting)' }}" aria-describedby="approvalRemarksError"></textarea>
                            <div class="approval-remarks-error" id="approvalRemarksError" role="alert" hidden><i class="bi bi-exclamation-circle" aria-hidden="true"></i> Please provide the reason for rejection.</div>
                            <div class="approval-actions">
                                <input type="hidden" name="approval_id" value="{!! (int) $pendingApproval['approval_id'] !!}">
                                <input type="hidden" name="case_action" value="approval_decision">
                                @if ($isParticipantReview)
                                <button class="btn btn-resolve" type="submit" name="approval_decision" value="approve" data-swal-action="approval_decision" data-swal-confirm="Approve this participant's final report? Other participants are not affected; the case is completed only when every participant's report is approved." data-confirm-title="Approve Final Report?" data-confirm-button="Yes, Approve Report" data-sicms-success-title="Report Approved"><i class="bi bi-check-lg"></i> Approve Report</button>
                                <button class="btn btn-reject" type="submit" name="approval_decision" value="reject" data-swal-action="approval_decision" data-swal-confirm="Return this participant's report for revision? Only this participant's report is returned." data-confirm-title="Return Final Report?" data-confirm-button="Yes, Return for Revision" data-sicms-success-title="Report Returned"><i class="bi bi-arrow-return-left"></i> Return for Revision</button>
                                @elseif (($pendingApproval['action_type'] ?? '') === 'reformation_report_submit')
                                <button class="btn btn-resolve" type="submit" name="approval_decision" value="approve" data-swal-action="approval_decision" data-swal-confirm="Approve the Reformation Report? The case becomes Reformation Completed and is archived automatically {{ \App\Models\CaseRecord::REFORMATION_AUTO_ARCHIVE_DAYS }} days later." data-confirm-title="Approve Reformation Report?" data-confirm-button="Yes, Approve Report" data-sicms-success-title="Report Approved"><i class="bi bi-check-lg"></i> Approve Report</button>
                                <button class="btn btn-reject" type="submit" name="approval_decision" value="reject" data-swal-action="approval_decision" data-swal-confirm="Return the Reformation Report for revision? The case stays in progress so the coordinator can revise and forward it again." data-confirm-title="Return Reformation Report?" data-confirm-button="Yes, Return for Revision" data-sicms-success-title="Report Returned"><i class="bi bi-arrow-return-left"></i> Return for Revision</button>
                                @else
                                <button class="btn btn-resolve" type="submit" name="approval_decision" value="approve" data-swal-action="approval_decision" data-swal-confirm="Approve this coordinator action? It will be applied to the case immediately." data-confirm-title="Approve This Action?" data-confirm-button="Yes, Approve Action" data-sicms-success-title="Action Approved"><i class="bi bi-check-lg"></i> Approve Action</button>
                                <button class="btn btn-reject" type="submit" name="approval_decision" value="reject" data-swal-action="approval_decision" data-swal-confirm="Reject this coordinator action? It will not be applied to the case." data-confirm-title="Reject This Action?" data-confirm-button="Yes, Reject Action" data-sicms-success-title="Action Rejected"><i class="bi bi-x-lg"></i> Reject Action</button>
                                @endif
                            </div>
                        </form>
                    </section>
                    @elseif ($pendingApprovalBlocked)
                    <section class="panel approval-panel approval-panel-blocked" id="case-approval-panel">
                        <div class="approval-heading">
                            <span class="approval-heading-icon"><i class="bi bi-slash-circle"></i></span>
                            <h2>Review No Longer Actionable</h2>
                        </div>
                        <p class="approval-intro">A coordinator requested <strong>{{ $pendingApproval['action_label'] }}</strong>. This request can no longer be approved or rejected.</p>
                        <div class="alert alert-warning approval-block-reason">
                            <i class="bi bi-exclamation-triangle"></i>
                            <div>{{ $pendingApprovalState['reason']['message'] }}</div>
                        </div>
                        <div class="approval-summary">{{ \App\Models\CaseApproval::description($pendingApproval) }}</div>
                        <p class="muted approval-block-note">Status: <strong>{{ $pendingApprovalState['label'] ?? '' }}</strong> &middot; No case action was executed.</p>
                    </section>
                    @elseif ($requesterApprovalBlocked)
                    <section class="panel approval-panel approval-panel-blocked" id="case-approval-pending">
                        <div class="approval-heading">
                            <span class="approval-heading-icon"><i class="bi bi-slash-circle"></i></span>
                            <h2>Request No Longer Actionable</h2>
                        </div>
                        <p class="approval-intro">Your <strong>{{ $pendingApprovalForRequester['action_label'] }}</strong> request is no longer waiting for review.</p>
                        <div class="alert alert-warning approval-block-reason">
                            <i class="bi bi-exclamation-triangle"></i>
                            <div>{{ $requesterApprovalReason }}</div>
                        </div>
                        <div class="approval-summary">{{ \App\Models\CaseApproval::description($pendingApprovalForRequester) }}</div>
                        <p class="muted approval-block-note">Status: <strong>{{ $requesterApprovalState['label'] ?? '' }}</strong> &middot; No case action was executed. Submit a new request if the action is still needed.</p>
                    </section>
                    @elseif ($pendingApprovalForRequester)
                    <section class="panel approval-panel" id="case-approval-pending">
                        <div class="approval-heading">
                            <span class="approval-heading-icon"><i class="bi bi-hourglass-split"></i></span>
                            <h2>Approval Pending</h2>
                        </div>
                        <p class="approval-intro">Your <strong>{{ $pendingApprovalForRequester['action_label'] }}</strong> request is waiting for the SDRU head's review.</p>
                        <div class="approval-summary">{{ \App\Models\CaseApproval::description($pendingApprovalForRequester) }}</div>
                    </section>
                    @endif
                </div>


                @if ($message)
                <div class="alert alert-success" @if (in_array($message, ['Approved action executed successfully.', 'Approval request rejected. No case action was executed.', 'Reformation Report returned for revision. The coordinator can revise and forward it again.'], true)) hidden data-swal-flash @endif>{{ $message }}</div>
                @endif

                @if (!empty($errors))
                <div class="alert alert-error">
                    @foreach ($errors as $error)
                    <div>{{ $error }}</div>
                    @endforeach
                </div>
                @endif

                @if ($isHeadViewer)
                @php
                    $headNewest = static function (array $rows, array $fields): ?string {
                        $timestamps = [];
                        foreach ($rows as $row) {
                            foreach ($fields as $field) {
                                if (!empty($row[$field]) && ($timestamp = strtotime((string) $row[$field]))) $timestamps[] = $timestamp;
                            }
                        }
                        return $timestamps ? date('Y-m-d H:i:s', max($timestamps)) : null;
                    };
                    usort($updates, static fn ($left, $right) => strcmp((string) ($right['created_at'] ?? ''), (string) ($left['created_at'] ?? '')));
                    usort($timelineItems, static fn ($left, $right) => strcmp((string) ($right['created_at'] ?? ''), (string) ($left['created_at'] ?? '')));
                    usort($evidence, static fn ($left, $right) => strcmp((string) ($right['uploaded_at'] ?? ''), (string) ($left['uploaded_at'] ?? '')));
                    usort($reformationRecords, static fn ($left, $right) => strcmp((string) ($right['progress_date'] ?? $right['created_at'] ?? ''), (string) ($left['progress_date'] ?? $left['created_at'] ?? '')));
                    $headRecordMeta = [
                        'case-updates' => ['count' => count($updates), 'latest' => $headNewest($updates, ['created_at'])],
                        'hearings' => ['count' => count($caseHearings), 'latest' => $headNewest($caseHearings, ['updated_at', 'created_at', 'hearing_datetime'])],
                        'reformation-records-slot' => ['count' => count($reformationRecords) + count($reformationReports), 'latest' => $headNewest(array_merge($reformationRecords, $reformationReports), ['updated_at', 'uploaded_at', 'created_at', 'progress_date'])],
                        'case-evidence' => ['count' => count($evidence) + count($evidenceLinks), 'latest' => $headNewest(array_merge($evidence, $evidenceLinks), ['uploaded_at', 'added_at', 'created_at'])],
                        'counter-statements' => ['count' => count($counterStatements), 'latest' => $headNewest($counterStatements, ['submitted_at', 'updated_at', 'created_at'])],
                    ];
                @endphp
                @endif

                @if (!empty($resubmission))
                <div class="revision-banner case-overview-revision-banner" data-case-tab="overview">
                    <strong><i class="bi bi-arrow-repeat"></i> Resubmitted after revision</strong>
                    <div class="revised-parts">
                        {{ date('M d, Y h:i A', strtotime($resubmission['created_at'])) }} &middot; Revised:
                        @forelse (($resubmission['revision_fields'] ?? []) as $revisedField)
                        <span class="chip">{{ $revisionFieldLabels[$revisedField] ?? ucwords(str_replace('_', ' ', $revisedField)) }}</span>
                        @empty
                        <span class="chip">Details updated</span>
                        @endforelse
                    </div>
                </div>
                @endif

                <div class="grid">
                    <div>
                        <div class="head-overview-grid">
                        <section class="panel case-content-section" id="case-overview" data-case-tab="overview">
                            @if ($isHeadViewer || in_array($viewerRoleKey, ['coordinator', 'reformation-coordinator'], true))
                            <div class="head-summary-title">
                                <h2>Case Summary</h2>
                                <span class="head-last-updated"><i class="bi bi-clock-history"></i> Last updated {{ $caseUpdatedAt ? date('M d, Y h:i A', strtotime($caseUpdatedAt)) : 'Not recorded' }}</span>
                            </div>
                            @else
                            <h2>Case Overview</h2>
                            @endif
                            <div class="case-summary-grid">
                                @if ($isHeadViewer || in_array($viewerRoleKey, ['coordinator', 'reformation-coordinator'], true))
                                <div class="case-summary-item"><div class="label">Case Number</div><div class="value">{{ $case['case_number'] }}</div></div>
                                <div class="case-summary-item"><div class="label">Status</div><div class="value"><span class="status-pill status-{{ status_class($caseStatus) }}">{{ case_status_label($caseStatus) }}</span></div></div>
                                @endif
                                <div class="case-summary-item"><div class="label">Classification</div><div class="value">{{ $case['case_classification'] ?: 'Unclassified' }}</div></div>
                                <div class="case-summary-item"><div class="label">{!! $isReformationCoordinator || !empty($case['assigned_reformation_coordinator_account_id']) ? 'Reformation Coordinator' : 'Discipline Coordinator' !!}</div><div class="value">{{ $isReformationCoordinator || !empty($case['assigned_reformation_coordinator_account_id']) ? person_name($case['reformation_coordinator_first_name'], $case['reformation_coordinator_last_name']) : person_name($case['coordinator_first_name'], $case['coordinator_last_name']) }}</div></div>
                                <div class="case-summary-item"><div class="label">{!! $isStaffAssisted ? 'Encoded' : 'Submitted' !!}</div><div class="value">{{ date('M d, Y h:i A', strtotime($case['submitted_at'])) }}</div></div>
                                @if ($isHeadViewer || in_array($viewerRoleKey, ['coordinator', 'reformation-coordinator'], true))
                                <div class="case-summary-item"><div class="label">Complainant Type</div><div class="value">{{ other_label($case['complainant_type'] ?? 'Student', $case['complainant_type_other'] ?? null) }}</div></div>
                                <div class="case-summary-item"><div class="label">Incident Date</div><div class="value">{{ !empty($case['incident_datetime']) ? date('M d, Y h:i A', strtotime($case['incident_datetime'])) : 'Not recorded' }}</div></div>
                                <div class="case-summary-item"><div class="label">Source</div><div class="value">{{ case_source_label($case) }}</div></div>
                                <div class="case-summary-item"><div class="label">Respondents</div><div class="value">{{ count($respondents) }}</div></div>
                                <div class="case-summary-item"><div class="label">Witnesses</div><div class="value">{{ count($witnesses) }}</div></div>
                                <div class="case-summary-item"><div class="label">Evidence Items</div><div class="value">{{ count($evidence) + count($evidenceLinks) }}</div></div>
                                @endif
                            </div>
                        </section>
                        @if ($isHeadViewer || in_array($viewerRoleKey, ['coordinator', 'reformation-coordinator'], true))
                        <section class="panel case-content-section" id="case-progress" data-case-tab="overview">
                            <h2>Case Progress</h2>
                            <div class="head-case-progress-list" aria-label="Case workflow progress">
                                @foreach (progress_steps($caseStatus) as $stage)
                                    @php $stageDone = stage_done($caseStatus, $stage); $stageCurrent = (string) $caseStatus === (string) $stage; @endphp
                                    <div class="head-case-progress-step {!! $stageDone ? 'done' : '' !!} {!! $stageCurrent ? 'current' : '' !!}" {!! $stageCurrent ? 'aria-current="step"' : '' !!}>
                                        <span class="head-case-progress-dot">@if ($stageDone)<i class="bi bi-check-lg" aria-hidden="true"></i>@endif</span>
                                        <span><span class="head-case-progress-title">{{ case_status_label($stage) }}</span><br><span class="head-case-progress-note">{{ $stageCurrent ? 'Current status' : ($stageDone ? 'Completed' : 'Pending') }}</span></span>
                                    </div>
                                @endforeach
                            </div>
                        </section>
                        @endif
                        </div>

                        @if ($isStaffAssisted)
                        <section class="panel case-content-section intake-panel" id="case-intake" data-case-tab="complaint">
                            <div class="intake-heading">
                                <h2><i class="bi bi-person-workspace"></i> Staff-Assisted Intake</h2>
                            </div>
                            @if ($intakeMessage)<div class="alert alert-success">{{ $intakeMessage }}</div>@endif
                            @if ($intakeError)<div class="alert alert-error">{{ $intakeError }}</div>@endif
                            @if ($caseStatus === \App\Models\CaseRecord::STATUS_SUBMITTED)
                                <div class="intake-note"><i class="bi bi-hourglass-split"></i>
                                    <div>This complaint was encoded by SDRU staff and is <strong>awaiting SDRU Head verification</strong>.
                                    {!! $isHeadViewer ? 'Review the details, then assign a discipline coordinator to verify it (the coordinator then starts the investigation), or return or reject it.' : 'The SDRU Head verifies it by assigning a discipline coordinator.' !!}</div>
                                </div>
                            @endif
                            <div class="details-grid">
                                <div class="detail"><div class="label">Received Via</div><div class="value">{{ case_source_label($case) }}</div></div>
                                <div class="detail"><div class="label">Date Received</div><div class="value">{{ !empty($case['received_at']) ? date('M d, Y h:i A', strtotime($case['received_at'])) : 'Not recorded' }}</div></div>
                                <div class="detail"><div class="label">Encoded By</div><div class="value">{{ person_name($case['encoded_by_first_name'] ?? '', $case['encoded_by_last_name'] ?? '') }}</div></div>
                                @if (!empty($case['referring_office']))
                                <div class="detail"><div class="label">Referred By</div><div class="value">{{ $case['referring_office'] }}</div></div>
                                @endif
                                @if (!empty($case['reported_on_behalf']))
                                <div class="detail"><div class="label">Reported On Behalf By</div><div class="value">{{ $case['reporter_name'] }} ({{ other_label($case['reporter_relationship'] ?? '', $case['reporter_relationship_other'] ?? null) }}){{ !empty($case['reporter_contact']) ? ' · ' . $case['reporter_contact'] : '' }}</div></div>
                                @endif
                                <div class="detail"><div class="label">Complainant DARIS Account</div><div class="value">
                                    @if ($complainantAccount)
                                        <span class="badge-status active">Linked</span> {{ trim(($complainantAccount['first_name'] ?? '') . ' ' . ($complainantAccount['last_name'] ?? '')) }} · {{ $complainantAccount['email'] ?? '' }}{{ !empty($case['complainant_linked_at']) ? ' · since ' . date('M d, Y', strtotime($case['complainant_linked_at'])) : '' }}
                                    @else
                                        Not linked to the complainant does not track this case in DARIS yet. Link their account before the complaint can be returned for revision.
                                    @endif
                                </div></div>
                            </div>

                            @if ($canManageIntake && !$complainantAccount)
                            <div class="intake-link-tools">
                                <h3>Complainant Account Linking</h3>
                                @if ($newClaimCode !== '')
                                    <div class="intake-new-code" role="status">
                                        <div>New claim code — give it to the complainant now. It will not be shown again.</div>
                                        <strong>{{ $newClaimCode }}</strong>
                                    </div>
                                @endif
                                <p class="muted">
                                    @if ($activeClaimCode)
                                        A claim code is active (issued {{ date('M d, Y', strtotime($activeClaimCode['issued_at'])) }}, expires {{ date('M d, Y', strtotime($activeClaimCode['expires_at'])) }}@if ((int) $activeClaimCode['failed_attempts'] > 0), {{ (int) $activeClaimCode['failed_attempts'] }} incorrect attempt(s)@endif).
                                    @else
                                        No active claim code. Issue one if the complainant wants to track this case online.
                                    @endif
                                    The complainant enters it under <em>My Cases → Link a Complaint</em>; their account must also match the recorded email or student number.
                                </p>
                                <div class="intake-actions">
                                    <form method="POST" action="{{ route('cases.intake') }}?id={!! (int) $case['complaint_id'] !!}" data-no-ajax="true"
                                        data-confirm="{{ $activeClaimCode ? 'Issue a new claim code? The current code will stop working.' : 'Issue a claim code for this complaint?' }}">
                                        @darisCsrf
                                        <button class="btn btn-primary" type="submit" name="intake_action" value="regenerate_code"><i class="bi bi-key"></i> {{ $activeClaimCode ? 'Issue New Claim Code' : 'Issue Claim Code' }}</button>
                                    </form>
                                    @if ($activeClaimCode)
                                    <form method="POST" action="{{ route('cases.intake') }}?id={!! (int) $case['complaint_id'] !!}" data-no-ajax="true" data-confirm="Revoke the claim code? The complainant will not be able to use it.">
                                        @darisCsrf
                                        <button class="btn btn-secondary" type="submit" name="intake_action" value="revoke_code"><i class="bi bi-x-circle"></i> Revoke Code</button>
                                    </form>
                                    @endif
                                </div>
                                <form class="intake-invite" method="POST" action="{{ route('cases.intake') }}?id={!! (int) $case['complaint_id'] !!}" data-no-ajax="true"
                                    data-confirm="Send a link request to this account? The case is linked only if the account owner confirms it.">
                                    @darisCsrf
                                    <label for="intakeAccountEmail">Send a link request to an existing student account (after confirming the complainant's identity)</label>
                                    <div class="intake-invite-row">
                                        <input id="intakeAccountEmail" type="email" name="account_email" placeholder="complainant@clsu2.edu.ph" required>
                                        <button class="btn btn-secondary" type="submit" name="intake_action" value="send_link_request"><i class="bi bi-send"></i> Send Request</button>
                                    </div>
                                </form>
                                @if ($pendingLinkInvites)
                                    <p class="muted">Waiting for confirmation:
                                        @foreach ($pendingLinkInvites as $invite){{ $loop->first ? '' : ', ' }}{{ $invite['email'] }} (sent {{ date('M d, Y', strtotime($invite['issued_at'])) }})@endforeach
                                    </p>
                                @endif
                            </div>
                            @endif
                        </section>
                        @endif

                        <section class="panel case-content-section" id="complaint-details" data-case-tab="complaint">
                            <h2>Complaint Details</h2>
                            <div class="details-grid">
                                <div class="detail">
                                    <div class="label">Complainant</div>
                                    <div class="value">{{ $case['complainant_name'] }}</div>
                                </div>
                                <div class="detail">
                                    <div class="label">Sex</div>
                                    <div class="value">{{ \App\Helpers\Sex::display($case['complainant_gender'] ?? '') }}</div>
                                </div>
                                <div class="detail">
                                    <div class="label">Age</div>
                                    <div class="value">{{ $case['complainant_age'] ?? 'Not provided' }}</div>
                                </div>
                                <div class="detail">
                                    <div class="label">Complainant Type</div>
                                    <div class="value">{{ other_label($case['complainant_type'] ?? 'Student', $case['complainant_type_other'] ?? null) }}</div>
                                </div>
                                <div class="detail">
                                    <div class="label">Case Classification</div>
                                    <div class="value">{{ $case['case_classification'] ?: 'Unclassified' }}</div>
                                </div>
                                <div class="detail">
                                    <div class="label">Email</div>
                                    <div class="value">{{ $case['complainant_email'] }}</div>
                                </div>
                                <div class="detail">
                                    <div class="label">Contact</div>
                                    <div class="value">{{ $case['complainant_contact'] }}</div>
                                </div>
                                @if (($case['complainant_type'] ?? 'Student') === 'Student')
                                <div class="detail">
                                    <div class="label">Student Number</div>
                                    <div class="value">{{ $case['complainant_student_no'] }}</div>
                                </div>
                                <div class="detail">
                                    <div class="label">College</div>
                                    <div class="value">{{ $case['complainant_college'] }}</div>
                                </div>
                                <div class="detail">
                                    <div class="label">Course and Section</div>
                                    <div class="value">
                                        {{ trim(($case['complainant_course'] ?? '') . ' ' . (($case['complainant_year_level'] ?? '') ?: \App\Helpers\Courses::yearLevel($case['complainant_section'] ?? '')) . ' ' . ($case['complainant_section'] ?? '')) ?: $case['complainant_course_year'] }}                                    </div>
                                </div>
                                @elseif (($case['complainant_type'] ?? '') === 'Employee')
                                <div class="detail">
                                    <div class="label">Employee Number</div>
                                    <div class="value">{{ $case['complainant_employee_no'] }}</div>
                                </div>
                                <div class="detail">
                                    <div class="label">College / Office / Department</div>
                                    <div class="value">{{ $case['complainant_department'] }}</div>
                                </div>
                                <div class="detail">
                                    <div class="label">Position</div>
                                    <div class="value">{{ $case['complainant_position'] }}</div>
                                </div>
                                @elseif (($case['complainant_type'] ?? '') === 'Private Individual' && !empty($case['complainant_relationship']))
                                <div class="detail">
                                    <div class="label">Relationship to CLSU</div>
                                    <div class="value">{{ other_label($case['complainant_relationship'] ?? '', $case['complainant_relationship_other'] ?? null) }}</div>
                                </div>
                                @elseif (($case['complainant_type'] ?? '') === 'Others')
                                @if (!empty($case['complainant_affiliation']))<div class="detail">
                                    <div class="label">Affiliation / Organization</div>
                                    <div class="value">{{ $case['complainant_affiliation'] }}</div>
                                </div>@endif
                                @if (!empty($case['complainant_purpose']))<div class="detail">
                                    <div class="label">Relationship or Purpose</div>
                                    <div class="value">{{ $case['complainant_purpose'] }}</div>
                                </div>@endif
                                @endif
                                <div class="detail">
                                    <div class="label">Incident Date</div>
                                    <div class="value">
                                        {{ date('M d, Y h:i A', strtotime($case['incident_datetime'])) }}</div>
                                </div>
                                <div class="detail">
                                    <div class="label">Location</div>
                                    <div class="value">{{ $case['incident_location'] }}</div>
                                </div>
                                <details class="respondent-record" open style="grid-column:1 / -1">
                                    <summary>Details</summary>
                                    <div class="respondent-record-body">
                                        <div class="value long-case-text">{!! nl2br(h($case['complaint_details'])) !!}</div>
                                    </div>
                                </details>
                            </div>
                        </section>

                        <section class="panel case-content-section" id="respondents" data-case-tab="respondent" {!! $hasRespondents ? '' : 'hidden' !!}>
                            <h2>Respondents</h2>
                            <div class="respondent-details-list">
                                @php $respondentAccountById = array_column($respondentAccounts, null, 'respondent_id'); @endphp
                                @foreach ($respondents as $respondent)
                                @php
                                    $rtype = $respondent['respondent_type'] ?? 'Student';
                                    $respondentUnknown = ($respondent['identity_status'] ?? 'known') === 'unknown';
                                @endphp
                                <details class="respondent-record" open>
                                    <summary>{{ person_display_name($respondent) }} · {{ $respondentUnknown ? 'Identity not known' : other_label($rtype, $respondent['respondent_type_other'] ?? null) }}</summary>
                                    <div class="respondent-record-body">
                                    @include('cases.partials.person-identity', ['person' => $respondent, 'kind' => 'respondent'])
                                    <div class="details-grid">
                                    @unless ($respondentUnknown)
                                    <div class="detail">
                                        <div class="label">Full Name</div>
                                        <div class="value"><strong>{{ $respondent['full_name'] }}</strong></div>
                                    </div>
                                    <div class="detail">
                                        <div class="label">Respondent Type</div>
                                        <div class="value">{{ other_label($rtype, $respondent['respondent_type_other'] ?? null) }}</div>
                                    </div>
                                    @endunless
                                    @if (!empty($respondent['gender']) || $respondentUnknown)
                                    <div class="detail"><div class="label">{{ $respondentUnknown ? 'Observed Sex' : 'Sex' }}</div><div class="value">{{ \App\Helpers\Sex::display($respondent['gender'] ?? '', 'Unknown') }}</div></div>
                                    @endif
                                    @if (!empty($respondent['age']))
                                    <div class="detail"><div class="label">Age</div><div class="value">{{ $respondent['age'] }}</div></div>
                                    @endif
                                    @if (!empty($respondent['birthday']))
                                    <div class="detail"><div class="label">Birthday</div><div class="value">{{ $respondent['birthday'] }}</div></div>
                                    @endif
                                    @if ($rtype === 'Student')
                                        @if (!empty($respondent['student_no']))
                                        <div class="detail"><div class="label">Student Number</div><div class="value">{{ $respondent['student_no'] }}</div></div>
                                        @endif
                                        @if (!empty($respondent['college']))
                                        <div class="detail"><div class="label">College</div><div class="value">{{ $respondent['college'] }}</div></div>
                                        @endif
                                        @if (!empty($respondent['course_year']))
                                        <div class="detail"><div class="label">Course and Section</div><div class="value">{{ $respondent['course_year'] }}</div></div>
                                        @endif
                                    @elseif ($rtype === 'Employee')
                                        @if (!empty($respondent['employee_no']))
                                        <div class="detail"><div class="label">Employee Number</div><div class="value">{{ $respondent['employee_no'] }}</div></div>
                                        @endif
                                        @if (!empty($respondent['position']))
                                        <div class="detail"><div class="label">Position</div><div class="value">{{ $respondent['position'] }}</div></div>
                                        @endif
                                        @if (!empty($respondent['office_department']))
                                        <div class="detail"><div class="label">College / Office / Department</div><div class="value">{{ $respondent['office_department'] }}</div></div>
                                        @endif
                                    @elseif ($rtype === 'Other')
                                        @if (!empty($respondent['affiliation']))
                                        <div class="detail"><div class="label">Affiliation / Organization</div><div class="value">{{ $respondent['affiliation'] }}</div></div>
                                        @endif
                                    @endif
                                    @if (!empty($respondent['contact_info']))
                                    <div class="detail"><div class="label">Contact Number</div><div class="value">{{ $respondent['contact_info'] }}</div></div>
                                    @endif
                                    @if (!empty($respondent['email']))
                                    <div class="detail"><div class="label">Email</div><div class="value">{{ $respondent['email'] }}</div></div>
                                    @endif
                                    @if (!empty($respondent['address']))
                                    <div class="detail"><div class="label">Address</div><div class="value">{{ $respondent['address'] }}</div></div>
                                    @endif
                                    @if (!empty($respondent['details']))
                                    <div class="detail full"><div class="label">Details</div><div class="value">{!! nl2br(h($respondent['details'])) !!}</div></div>
                                    @endif
                                    </div>
                                    @php
                                        $inviteAccount = $respondentAccountById[$respondent['respondent_id']] ?? null;
                                        $canInviteRespondent = $canManageRespondentAccounts && !$isReformationCoordinator && $caseStatus !== 'Rejected';
                                        // The Head of SDRU does not get the "No linked DARIS account" block (Link Existing / Create Respondent
                                        // Account); the assigned coordinator still does. Other account states are shown as before.
                                        $hideUnlinkedForHead = $isHeadViewer && $inviteAccount && empty($inviteAccount['linked_account_id']);
                                    @endphp
                                    @if ($canInviteRespondent && $inviteAccount && !$hideUnlinkedForHead)
                                    <div class="respondent-account-panel">
                                        @if (!empty($inviteAccount['invitation_verified_at']) && !empty($inviteAccount['linked_account_id']))
                                        <div class="respondent-account-copy">
                                            <span class="respondent-account-badge is-active"><i class="bi bi-patch-check"></i> Invitation verified</span>
                                            <span>Linked DARIS account: {{ $inviteAccount['account_email'] }}.
                                                @if (!empty($inviteAccount['released_at']))
                                                    Case information forwarded on {{ date('M d, Y h:i A', strtotime((string) $inviteAccount['released_at'])) }}.
                                                @else
                                                    The case has not been forwarded to this respondent yet, so they cannot view it.
                                                @endif
                                            </span>
                                        </div>
                                        @elseif (!empty($inviteAccount['invitation_token']) || !empty($inviteAccount['invited_at']))
                                        @php
                                            $invitedTs = !empty($inviteAccount['invited_at']) ? strtotime((string) $inviteAccount['invited_at']) : false;
                                            $inviteExpiresTs = $invitedTs !== false ? $invitedTs + \App\Models\CaseRecord::INVITATION_VALID_HOURS * 3600 : false;
                                            $inviteExpired = $invitedTs === false || empty($inviteAccount['invitation_token'])
                                                || \App\Models\CaseRecord::invitationIsExpired((string) $inviteAccount['invited_at']);
                                        @endphp
                                        <div class="respondent-account-copy">
                                            @if ($inviteExpired)
                                                <span class="respondent-account-badge is-expired"><i class="bi bi-clock-history"></i> Invitation expired</span>
                                                <span>The respondent has not verified the invitation. Send a replacement link.</span>
                                            @else
                                                <span class="respondent-account-badge is-pending"><i class="bi bi-hourglass-split"></i> Pending acceptance</span>
                                                <span>The invitation expires {{ date('M d, Y h:i A', $inviteExpiresTs) }}.</span>
                                            @endif
                                        </div>
                                        <form class="action-form" method="POST" action="{{ route('cases.show') }}?id={!! (int) $case['complaint_id'] !!}" data-ajax-target="{{ $caseRefreshTargets }}">
                                            @darisCsrf
                                            <input type="hidden" name="case_action" value="resend_respondent_invite">
                                            <input type="hidden" name="respondent_id" value="{!! (int) $respondent['respondent_id'] !!}">
                                            <button class="btn btn-secondary" type="submit" data-swal-confirm="A new invitation link will be emailed to {{ $respondent['email'] }}. Any earlier link will stop working.">
                                                <i class="bi bi-envelope-arrow-up"></i> Resend Invitation
                                            </button>
                                        </form>
                                        @else
                                        @php $accountMatch = $respondentAccountMatches[(int) $respondent['respondent_id']] ?? null; @endphp
                                        <div class="respondent-account-copy">
                                            <span class="respondent-account-badge is-none"><i class="bi bi-person-dash"></i> No linked DARIS account</span>
                                            @if ($accountMatch)
                                                <span>An existing account uses this respondent's email: <strong>{{ $accountMatch['name'] }}</strong> ({{ $accountMatch['email'] }} · {{ $accountMatch['role'] }}{{ $accountMatch['active'] ? '' : ' · inactive' }}).
                                                    {{ !$accountMatch['eligible'] ? 'Only Student accounts can receive invitations.'
                                                        : (!$accountMatch['active'] ? 'This account is inactive and cannot verify an invitation.' : 'Send an invitation; the student must sign in through it before this case is linked.') }}</span>
                                            @else
                                                <span>Send a secure invitation{{ !empty($respondent['email']) ? ' to ' . $respondent['email'] : '' }}. The invitation will not create or link an account.</span>
                                            @endif
                                        </div>
                                        <div class="respondent-account-actions">
                                            <button class="btn {{ $accountMatch && $accountMatch['eligible'] && $accountMatch['active'] ? 'btn-primary' : 'btn-secondary' }}" type="button" data-link-respondent-account
                                                data-respondent-id="{!! (int) $respondent['respondent_id'] !!}"
                                                data-full-name="{{ $respondent['full_name'] }}"
                                                data-email="{{ $respondent['email'] ?? '' }}">
                                                <i class="bi bi-envelope-plus"></i> Invite Existing Account
                                            </button>
                                            @unless ($accountMatch)
                                            <button class="btn btn-primary" type="button" data-create-respondent-account
                                                data-respondent-id="{!! (int) $respondent['respondent_id'] !!}"
                                                data-full-name="{{ $respondent['full_name'] }}"
                                                data-email="{{ $respondent['email'] ?? '' }}">
                                                <i class="bi bi-envelope-plus"></i> Send Invitation
                                            </button>
                                            @endunless
                                        </div>
                                        @endif
                                    </div>
                                    @endif
                                    </div>
                                </details>
                                @endforeach
                            </div>
                        </section>

                        <section class="panel case-content-section" id="witnesses" data-case-tab="witness" {!! $hasWitnesses ? '' : 'hidden' !!}>
                            <h2>Witnesses</h2>
                            <div class="list">
                                @foreach ($witnesses as $witness)
                                @php
                                    $wtype = $witness['person_type'] ?? 'Private Individual';
                                    $witnessUnknown = ($witness['identity_status'] ?? 'known') === 'unknown';
                                @endphp
                                <div class="list-item">
                                    <strong>{{ person_display_name($witness, 'witness') }} <span class="muted">({{ $witnessUnknown ? 'identity not known' : other_label($wtype, $witness['person_type_other'] ?? null) }})</span></strong>
                                    @include('cases.partials.person-identity', ['person' => $witness, 'kind' => 'witness'])
                                    @if (!empty($witness['gender']) || $witnessUnknown)
                                        <div class="muted">{{ $witnessUnknown ? 'Observed sex' : 'Sex' }}: {{ \App\Helpers\Sex::display($witness['gender'] ?? '', 'Unknown') }}</div>
                                    @endif
                                    @if ($witnessUnknown && $canIdentifyWitness)
                                        <button type="button" class="btn btn-secondary btn-identify-witness" data-identify-witness="{{ (int) $witness['witness_id'] }}"><i class="bi bi-person-check"></i> Identify Witness</button>
                                    @endif
                                    @if (!empty($witness['age']))
                                        <div class="muted">Age: {{ $witness['age'] }}</div>
                                    @endif
                                    @if (!empty($witness['birthday']))
                                        <div class="muted">Birthday: {{ $witness['birthday'] }}</div>
                                    @endif
                                    @if (($witness['student_no'] ?? '') !== '')
                                        <div class="muted">Student Number: {{ $witness['student_no'] }}</div>
                                    @endif
                                    @if (($witness['employee_no'] ?? '') !== '')
                                        <div class="muted">Employee Number: {{ $witness['employee_no'] }}</div>
                                    @endif
                                    @if (($witness['college'] ?? '') !== '' || ($witness['course_year'] ?? '') !== '')
                                        <div class="muted">{{ trim(($witness['college'] ?? '') . ' | ' . ($witness['course_year'] ?? ''), ' |') }}</div>
                                    @endif
                                    @if (($witness['position'] ?? '') !== '')
                                        <div class="muted">Position: {{ $witness['position'] }}</div>
                                    @endif
                                    @if (($witness['office_department'] ?? '') !== '')
                                        <div class="muted">College/Office or Department: {{ $witness['office_department'] }}</div>
                                    @endif
                                    @if (($witness['affiliation'] ?? '') !== '')
                                        <div class="muted">Affiliation/Organization: {{ $witness['affiliation'] }}</div>
                                    @endif
                                    @if (($witness['contact_info'] ?? '') !== '')
                                        <div class="muted">Contact Number: {{ $witness['contact_info'] }}</div>
                                    @endif
                                    @if (($witness['email'] ?? '') !== '')
                                        <div class="muted">Email: {{ $witness['email'] }}</div>
                                    @endif
                                    @if (($witness['address'] ?? '') !== '')
                                        <div class="muted">Address: {{ $witness['address'] }}</div>
                                    @endif
                                    @if (($witness['statement'] ?? '') !== '')
                                        <details class="respondent-record" open>
                                            <summary>Statement</summary>
                                            <div class="respondent-record-body">
                                                <div class="value long-case-text">{!! nl2br(e($witness['statement'])) !!}</div>
                                            </div>
                                        </details>
                                    @endif
                                </div>
                                @endforeach
                            </div>
                        </section>

                        <section class="panel case-content-section" id="case-evidence" data-case-tab="complaint" {!! $hasEvidence ? '' : 'hidden' !!}>
                            <h2>Evidence Attachments</h2>
                            <div class="list">
                                @foreach ($evidence as $file)
                                <div class="list-item">
                                    <strong>{{ $file['original_filename'] }}</strong>
                                    @if (($file['doc_type'] ?? '') === 'intake_document')<span class="badge-status inactive" style="margin-left:6px">Intake document</span>@endif
                                    <div class="muted">{{ $file['mime_type'] }} |
                                        {{ number_format($file['file_size'] / 1024, 1) }} KB |
                                        {{ date('M d, Y', strtotime($file['uploaded_at'])) }}</div>
                                    <div class="button-row"><a class="btn btn-secondary" target="_blank"
                                            href="{{ $attachmentUrl }}?id={!! (int) $file['evidence_id'] !!}&amp;mode=view">View</a><a
                                            class="btn btn-secondary"
                                            href="{{ $attachmentUrl }}?id={!! (int) $file['evidence_id'] !!}&amp;mode=download">Download</a>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                            @if (!empty($evidenceLinks))
                            <h3 class="evidence-links-heading" style="font-size:14px;margin:16px 0 8px">Evidence Links</h3>
                            <div class="list">
                                @foreach ($evidenceLinks as $link)
                                <div class="list-item">
                                    <x-evidence-links :links="[$link]" />
                                    <div class="muted">Added {{ date('M d, Y', strtotime($link['added_at'])) }}</div>
                                </div>
                                @endforeach
                            </div>
                            @endif
                        </section>

                        @if (!$isReformationCoordinator)
                        <section class="panel case-content-section" id="counter-statements" data-case-tab="respondent" {!! $hasCounterStatements ? '' : 'hidden' !!}>
                            <h2>Statement Exchange</h2>
                            @foreach ($counterStatements as $statement)
                                @php
$statementAttachments = \App\Models\CounterStatement::attachments((int) $statement['counter_statement_id']);
                                $statementStatus = $statement['status'] ?? 'Draft';
                                // Official remarks / Request Revision only while the submitted statement awaits the coordinator's decision.
                                $statementAwaitingDecision = $statementStatus === 'Submitted' && empty($statement['coordinator_action']);
                                $statementVersionCount = $canViewVersions ? (int) \Illuminate\Support\Facades\DB::table('submission_versions')
                                    ->where('subject_type', \App\Models\SubmissionVersion::COUNTER_STATEMENT)->where('subject_id', (int) $statement['counter_statement_id'])->count() : 0;
@endphp
                                <div class="respondent-details-card" style="margin-bottom:12px">
                                    <div class="details-grid">
                                    <div class="detail">
                                        <div class="label">Respondent</div>
                                        <div class="value"><strong>{{ $statement['respondent_full_name'] }}</strong></div>
                                    </div>
                                    <div class="detail">
                                        <div class="label">Status</div>
                                        <div class="value">
                                            <span class="badge-status {!! $statementStatus === 'Submitted' ? 'active' : 'inactive' !!}">{{ $statementStatus }}</span>
                                            @if (!empty($statement['submitted_at']))
                                                &middot; submitted {{ date('M d, Y h:i A', strtotime($statement['submitted_at'])) }}                                            @endif
                                        </div>
                                    </div>
                                    @if (!empty($statement['account_first_name']))
                                    <div class="detail">
                                        <div class="label">Submitted by</div>
                                        <div class="value">{{ trim($statement['account_first_name'] . ' ' . $statement['account_last_name']) }} ({{ $statement['respondent_account_id'] ?? '-' }})</div>
                                    </div>
                                    @endif
                                    <details class="respondent-record" open style="grid-column:1 / -1">
                                        <summary>Statement Content</summary>
                                        <div class="respondent-record-body">
                                            <div class="value long-case-text" style="white-space:pre-wrap">{!! nl2br(h($statement['content'] ?? '')) !!}</div>
                                        </div>
                                    </details>
                                    @if (!empty($statementAttachments))
                                    <div class="detail full">
                                        <div class="label">Evidence Attachments</div>
                                        <div class="button-row" style="margin-top:6px">
                                            @foreach ($statementAttachments as $attachment)
                                                <a class="btn btn-secondary" target="_blank" href="{{ $attachmentUrl }}?id={!! (int) $attachment['evidence_id'] !!}&amp;mode=view"><i class="bi bi-paperclip"></i> View</a>
                                                <a class="btn btn-secondary" href="{{ $attachmentUrl }}?id={!! (int) $attachment['evidence_id'] !!}&amp;mode=download"><i class="bi bi-download"></i> Download</a>
                                                <span class="muted" style="display:inline-block;margin-left:4px">{{ $attachment['original_filename'] }} ({{ number_format($attachment['file_size'] / 1024, 1) }} KB)</span>
                                            @endforeach
                                        </div>
                                    </div>
                                    @endif
                                    @if ($statementVersionCount > 1)
                                    <div class="detail full">
                                        <a class="btn btn-secondary" href="{{ route('cases.versions') }}?id={!! (int) $case['complaint_id'] !!}"><i class="bi bi-clock-history"></i> View Previous Versions ({{ $statementVersionCount }})</a>
                                    </div>
                                    @endif
                                    </div>
                                    @if ($statementAwaitingDecision && !in_array($viewerRoleKey, ['sdr-staff', 'sdru-staff'], true))
                                    <form class="action-form" method="POST" action="{{ route('cases.show') }}?id={!! (int) $case['complaint_id'] !!}" data-ajax-target="{{ $caseRefreshTargets . ',#counter-statements' }}"
                                        style="margin-top:10px">
                                        @darisCsrf
                                        <input type="hidden" name="case_action" value="request_counter_revision">
                                        <input type="hidden" name="counter_statement_id" value="{!! (int) $statement['counter_statement_id'] !!}">
                                        <textarea name="official_remarks" required aria-label="Official remarks to the respondent" placeholder="Official remarks to the respondent: what to correct before resubmitting"></textarea>
                                        <button class="btn btn-archive" type="submit" data-swal-confirm="Return this counter-statement to the respondent for revision?"><i class="bi bi-arrow-counterclockwise"></i> Request Revision</button>
                                    </form>
                                    @endif

                                    @if ($statementStatus === 'Submitted')
                                    @if (!empty($statement['coordinator_action']))
                                    <div class="details-grid" style="margin-top:12px">
                                        <div class="detail">
                                            <div class="label">Coordinator Decision</div>
                                            <div class="value">
                                                {!! $statement['coordinator_action'] === 'proceed_to_investigation'
                                                    ? 'Proceeded to Investigation'
                                                    : 'Forwarded to Complainant' !!}                                                @if (!empty($statement['coordinator_action_at']))
                                                    &middot; {{ date('M d, Y h:i A', strtotime($statement['coordinator_action_at'])) }}                                                @endif
                                            </div>
                                        </div>
                                        @if (trim((string) ($statement['complaint_response_content'] ?? '')) !== '')
                                        <details class="respondent-record" open style="grid-column:1 / -1">
                                            <summary>Complainant Response
                                                @if (!empty($statement['complaint_response_submitted_at']))
                                                    <span class="badge-status active">Submitted {{ date('M d, Y h:i A', strtotime($statement['complaint_response_submitted_at'])) }}</span>
                                                @else
                                                    <span class="badge-status inactive">Draft</span>
                                                @endif
                                            </summary>
                                            <div class="respondent-record-body">
                                                <div class="value long-case-text" style="white-space:pre-wrap">{!! nl2br(h($statement['complaint_response_content'])) !!}</div>
                                            </div>
                                        </details>
                                        @endif
                                    </div>
                                    @if ($statement['coordinator_action'] === 'forwarded_to_complainant' && $canDecideCounterStatement)
                                        @if (!empty($statement['complaint_response_submitted_at']))
                                        <div style="margin-top:12px">
                                            <div class="label">Next Action</div>
                                            <div class="value" style="margin:6px 0 10px">The complainant has submitted a response. You may now advance the case to the investigation stage.</div>
                                            <div class="button-row">
                                    <form class="action-form" method="POST" action="{{ route('cases.show') }}?id={!! (int) $case['complaint_id'] !!}" data-ajax-target="{{ $caseRefreshTargets . ',#counter-statements' }}">
                                        @darisCsrf
                                                    <input type="hidden" name="case_action" value="proceed_counter_statement">
                                                    <input type="hidden" name="counter_statement_id" value="{!! (int) $statement['counter_statement_id'] !!}">
                                                    <button class="btn btn-assign" type="submit" {!! $caseLocked ? 'disabled title="This case is already resolved."' : 'data-swal-confirm="Continue the investigation using the submitted counter-statement?"' !!}><i class="bi bi-search"></i> Continue Investigation</button>
                                                </form>
                                            </div>
                                        </div>
                                        @else
                                        <div style="margin-top:12px">
                                            <div class="value" style="margin:6px 0 10px">The complainant has not yet responded to the forwarded counter-statement.</div>
                                        </div>
                                        @endif
                                    @endif
                                    @elseif ($canDecideCounterStatement)
                                    <div style="margin-top:12px">
                                        <div class="label">Next Action</div>
                                        <div class="value" style="margin:6px 0 10px">What would you like to do with the Respondent&rsquo;s Counter-Statement?</div>
                                        <div class="button-row">
                                            <form class="action-form" method="POST" action="{{ route('cases.show') }}?id={!! (int) $case['complaint_id'] !!}" data-ajax-target="{{ $caseRefreshTargets . ',#counter-statements' }}">
                                                @darisCsrf
                                                <input type="hidden" name="case_action" value="proceed_counter_statement">
                                                <input type="hidden" name="counter_statement_id" value="{!! (int) $statement['counter_statement_id'] !!}">
                                                <button class="btn btn-assign" type="submit" {!! $caseLocked ? 'disabled title="This case is already resolved."' : 'data-swal-confirm="Continue the investigation using the submitted counter-statement?"' !!}><i class="bi bi-search"></i> Continue Investigation</button>
                                            </form>
                                            <form class="action-form" method="POST" action="{{ route('cases.show') }}?id={!! (int) $case['complaint_id'] !!}" data-ajax-target="{{ $caseRefreshTargets . ',#counter-statements' }}">
                                                @darisCsrf
                                                <input type="hidden" name="case_action" value="forward_counter_statement">
                                                <input type="hidden" name="counter_statement_id" value="{!! (int) $statement['counter_statement_id'] !!}">
                                                <button class="btn btn-archive" type="submit" data-swal-confirm="Are you sure you want to forward the permitted Respondent Counter-Statement information to the Complainant?"><i class="bi bi-send"></i> Forward to Complainant</button>
                                            </form>
                                        </div>
                                    </div>
                                    @endif
                                    @endif
                                </div>
                                @endforeach
                        </section>
                        @endif

                        @if (!$isReformationCoordinator)
                        <section class="panel case-content-section" id="hearings" data-case-tab="hearings" {!! ($hasHearings || (in_array($viewerRoleKey, ['sdr-staff', 'sdru-staff'], true) && $caseStatus === 'Under Investigation')) ? '' : 'hidden' !!}>
                            <h2>Hearing Schedule</h2>
                            @php
$scheduledHearings = array_values(array_filter($caseHearings, fn($h) => ($h['status'] ?? '') === 'Scheduled'));
                            $pastHearings = array_values(array_filter($caseHearings, fn($h) => in_array(($h['status'] ?? ''), ['Completed', 'Cancelled'], true)));
@endphp
                            <div class="list">
                                @if (!$hasHearings)
                                    <p class="muted">No hearings are currently scheduled.</p>
                                @endif
                                @foreach ($scheduledHearings as $hearing)
                                    <div class="list-item" style="border-left: 4px solid #1A9D00">
                                        <strong><i class="bi bi-calendar-event"></i> {{ date('M d, Y - h:i A', strtotime($hearing['hearing_datetime'])) }}</strong>
                                        <div class="value"><span class="label">Venue</span><br>{{ $hearing['venue'] }}</div>
                                        @if (!empty($hearing['google_meet_link']))
                                            <div class="value"><a href="{{ $hearing['google_meet_link'] }}" target="_blank" rel="noopener"><i class="bi bi-camera-video"></i> Join Google Meet</a></div>
                                        @endif
                                        @if (!empty($hearing['remarks']))
                                            <div class="muted">{!! nl2br(h($hearing['remarks'])) !!}</div>
                                        @endif
                                    </div>
                                @endforeach
                                @if (!empty($pastHearings))
                                    <div class="label" style="margin-top:6px">Previous Hearings</div>
                                    @foreach ($pastHearings as $hearing)
                                        <div class="list-item">
                                            <strong>{{ date('M d, Y - h:i A', strtotime($hearing['hearing_datetime'])) }}</strong>
                                            <div class="muted">{{ $hearing['status'] }} · {{ $hearing['venue'] }}</div>
                                        </div>
                                    @endforeach
                                @endif
                            </div>
                        </section>
                        @endif

                        @if (!$isReformationCoordinator)
                        <section class="panel case-content-section" id="case-updates" data-case-tab="updates">
                            <h2><i class="bi bi-journal-plus"></i> {!! $viewerRoleKey === 'coordinator' ? 'Investigation Updates' : 'Case Updates' !!}</h2> 
                            <div class="update-list">
                                <div class="update-item original">
                                    <div class="update-stage update-stage-original">Original Complaint</div>
                                    <div class="update-body">
                                        <strong>{{ $case['complaint_title'] ?? $case['case_classification'] }}</strong>
                                        <div class="muted">Submitted by {{ $case['complainant_name'] }} &middot; {{ date('M d, Y h:i A', strtotime($case['submitted_at'])) }}</div>
                                        @if (!empty($evidence))
                                        <div class="update-attachments">
                                            @foreach ($evidence as $file)
                                            <a class="btn btn-secondary" target="_blank" href="{{ $attachmentUrl }}?id={!! (int) $file['evidence_id'] !!}&amp;mode=view"><i class="bi bi-paperclip"></i> {{ $file['original_filename'] }}</a>
                                            @endforeach
                                        </div>
                                        @endif
                                        @if (!empty($evidenceLinks))
                                        <div class="update-attachments" style="display:grid;gap:4px"><x-evidence-links :links="$evidenceLinks" /></div>
                                        @endif
                                    </div>
                                </div>
                                @if (empty($updates))
                                <div class="muted">No case updates yet. Use "+ Add Case Update" to record additional
                                    internal information, evidence, or remarks.</div>
                                @endif
                                @foreach ($updates as $update)
                                @php $updateStageLabel = \App\Models\CaseUpdate::stageLabel($update['case_status_snapshot'] ?? $caseStatus); @endphp
                                <div class="update-item {!! $updateStageLabel === 'Case Update' ? 'case-stage' : 'closed-stage' !!}">
                                    <div class="update-stage {!! $updateStageLabel === 'Case Update' ? 'update-stage-case' : 'update-stage-closed' !!}">{{ $updateStageLabel }}</div>
                                    <div class="update-body">
                                        <div class="update-meta">
                                            <span class="update-type"><i class="bi bi-tag"></i> {{ $updateTypes[$update['update_type']] ?? $update['update_type'] }}</span>
                                            <span class="muted">{{ person_name($update['author_first_name'], $update['author_last_name']) }}                                                ({{ $update['author_role'] }}) &middot; {{ date('M d, Y h:i A', strtotime($update['created_at'])) }}</span>
                                        </div>
                                        <div class="value">{!! nl2br(h($update['details'])) !!}</div>
                                        @if (!empty($caseUpdateAttachments[(int) $update['update_id']]))
                                        <div class="update-attachments">
                                            @foreach ($caseUpdateAttachments[(int) $update['update_id']] as $attachment)
                                            <a class="btn btn-secondary" target="_blank" href="{{ $attachmentUrl }}?id={!! (int) $attachment['evidence_id'] !!}&amp;mode=view"><i class="bi bi-paperclip"></i> {{ $attachment['original_filename'] }}</a>
                                            @endforeach
                                        </div>
                                        @endif
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </section>
                        @endif

                        @php
$outcomeText = trim((string) ($case['outcome'] ?? ''));
                        $resolutionMeta = null;
                        if ($outcomeText !== '' && in_array($caseStatus, ['Resolved', 'For Reformation', 'Reformation in Progress', 'Awaiting Reformation Approval', 'Reformation Completed', 'Archived'], true)) {
                            foreach ($history as $historyItem) {
                                if (($historyItem['new_status'] ?? '') === 'Resolved') {
                                    $resolutionMeta = $historyItem;
                                    break;
                                }
                            }
                        }
@endphp
                        <div class="case-slot" id="case-outcome-slot" data-case-tab="updates">
                            @if ($outcomeText !== '' && in_array($caseStatus, ['Resolved', 'For Reformation', 'Reformation in Progress', 'Awaiting Reformation Approval', 'Reformation Completed', 'Archived'], true))
                            <section class="panel case-outcome-panel">
                                <h2><i class="bi bi-check2-circle"></i> Outcome / Resolution</h2>
                                @if ($resolutionMeta)
                                    <div class="case-outcome-meta">
                                        Resolved by
                                        {{ person_name($resolutionMeta['actor_first_name'], $resolutionMeta['actor_last_name']) }}                                        &middot; {{ date('M d, Y h:i A', strtotime($resolutionMeta['created_at'])) }}                                    </div>
                                @endif
                                <div class="case-outcome-text">{!! nl2br(h($outcomeText)) !!}</div>
                            </section>
                            @endif
                        </div>

                        <div class="case-slot" id="reformation-records-slot" data-case-tab="updates">
                            @if (!empty($latestRejectedReformationApproval))
                            <div class="alert alert-warning" style="margin-bottom:14px">
                                <strong><i class="bi bi-exclamation-triangle"></i> Returned for Revision by SDRU Head:</strong>
                                <div>{!! nl2br(h($latestRejectedReformationApproval['review_remarks'])) !!}</div>
                                <div class="muted" style="margin-top:4px">Please review the remarks, add or update reformation sessions / reports, and resubmit for approval.</div>
                            </div>
                            @endif

                            @php
$totalSessions = count($reformationRecords);
                            $attendedCount = count(array_filter($reformationRecords, fn($r) => ($r['attendance'] ?? '') === 'Attended'));
                            $absentCount = count(array_filter($reformationRecords, fn($r) => ($r['attendance'] ?? '') === 'Absent'));
                            $excusedCount = count(array_filter($reformationRecords, fn($r) => ($r['attendance'] ?? '') === 'Excused'));
                            $rescheduledCount = count(array_filter($reformationRecords, fn($r) => ($r['attendance'] ?? '') === 'Rescheduled'));
                            $reformationStartDate = !empty($reformationRecords) ? min(array_column($reformationRecords, 'progress_date')) : ($case['updated_at'] ?? $case['submitted_at'] ?? 'N/A');
                            $assignedReformationCoordName = trim((string)($case['reformation_coordinator_first_name'] ?? '')) !== '' 
                                ? person_name($case['reformation_coordinator_first_name'], $case['reformation_coordinator_last_name']) 
                                : 'Not Assigned';
                            $caseApprovalsList = \App\Models\CaseApproval::forCase($complaintId);
                            $latestApproval = $caseApprovalsList[0] ?? null;
@endphp

                            @php
                                $hasReformationCoordinator = (int) ($case['assigned_reformation_coordinator_account_id'] ?? 0) > 0;
                                // The coordinator's Reformation panel already lists each participant (status, sessions, report,
                                // forwarding) during the active reformation; the card below is shown only where that list is not.
                                $participantsInReformationPanel = empty($isViewOnlyStaff) && $isReformationCoordinator && $canManageCase
                                    && !empty($case['reformation_started_at']) && empty($case['reformation_completed_at'])
                                    && ($multiParticipantReformation
                                        ? $caseStatus === 'Reformation in Progress'
                                        : in_array($caseStatus, ['Reformation in Progress', \App\Models\CaseRecord::STATUS_AWAITING_REFORMATION_APPROVAL], true));
                            @endphp

                            <!-- Compact Reformation Overview -->
                            @if (!empty($reformationParticipants) && !$participantsInReformationPanel)
                            <section class="panel" id="reformation-participants">
                                <h2><i class="bi bi-people"></i> Reformation Participants</h2>
                                <div class="list">
                                    @foreach ($reformationParticipants as $participant)
                                    <div class="list-item">
                                        <strong>{{ $participant['full_name'] }}</strong> <span class="muted">· {{ ucfirst($participant['participant_role']) }}</span>
                                        <span class="badge-status {{ $participant['status'] === \App\Models\ReformationParticipant::STATUS_COMPLETED ? 'active' : 'inactive' }}" style="margin-left:6px">{{ \App\Models\ReformationParticipant::statusLabel($participant['status']) }}</span>
                                        <div class="muted">Assigned by {{ person_name($participant['assigned_by_first_name'] ?? '', $participant['assigned_by_last_name'] ?? '') ?: 'SDRU Head' }} on {{ date('M d, Y', strtotime($participant['assigned_at'])) }}@if (!empty($participant['completed_at'])) · completed {{ date('M d, Y', strtotime($participant['completed_at'])) }}@endif</div>
                                        @if (!empty($participant['outcome']))<div class="muted">Outcome: {{ $participant['outcome'] }}</div>@endif
                                    </div>
                                    @endforeach
                                </div>
                            </section>
                            @elseif (($case['reformation_decision'] ?? '') === 'none')
                            <section class="panel"><h2><i class="bi bi-check2-circle"></i> Reformation</h2><p class="muted">The SDRU head determined that no reformation is required. The case may proceed to archival.</p></section>
                            @endif
                            @if ($hasReformationCoordinator)
                            <section class="panel">
                                <div class="reformation-overview-head"><div><h2><i class="bi bi-activity"></i> Reformation Overview</h2><p>At-a-glance progress for this reformation program.</p></div></div>
                                <div class="reformation-metrics">
                                    <div class="reformation-metric">
                                        <span>Assigned Coordinator</span>
                                        <strong>{{ $assignedReformationCoordName }}</strong>
                                    </div>
                                    <div class="reformation-metric">
                                        <span>Start Date</span>
                                        <strong>{{ !empty($case['reformation_started_at']) ? date('M d, Y', strtotime($case['reformation_started_at'])) : 'Not started' }}</strong>
                                    </div>
                                    <div class="reformation-metric">
                                        <span>Status</span>
                                        <strong>{{ case_status_label($caseStatus) }}</strong>
                                    </div>
                                    <div class="reformation-metric">
                                        <span>Total Sessions</span>
                                        <strong>{!! (int) $totalSessions !!}</strong>
                                    </div>
                                    <div class="reformation-metric">
                                        <span>Final Report</span>
                                        <strong>{!! !empty($reformationReports) ? 'Uploaded' : 'Not Uploaded' !!}</strong>
                                    </div>
                                    @if ($latestApproval)
                                    <div class="reformation-metric">
                                        <span>Head Approval Status</span>
                                        <strong>{{ \App\Models\CaseApproval::statusLabel($latestApproval['status']) }}</strong>
                                    </div>
                                    @endif
                                </div>
                                <div class="reformation-attendance" aria-label="Session attendance summary">
                                    <span class="attendance-chip attended">Attended: {!! (int) $attendedCount !!}</span>
                                    <span class="attendance-chip absent">Absent: {!! (int) $absentCount !!}</span>
                                    <span class="attendance-chip excused">Excused: {!! (int) $excusedCount !!}</span>
                                    <span class="attendance-chip rescheduled">Rescheduled: {!! (int) $rescheduledCount !!}</span>
                                </div>
                            </section>
                            @endif
                        </div>
                    </div>

                    <aside>
                        @php $caseStatus = $case['status'] ?? $caseStatus;
                            // Head-approved reformation: read-only; only archiving remains (enforced in CaseController too).
                            $reformationLocked = $caseStatus === 'Reformation Completed'; @endphp
                        {{-- Case action controls are rendered only in the embedded workspace
                             consumed by Case Management's Actions menu.  Case Details itself
                             remains an information page. --}}
                        @if ($isViewOnlyStaff && $embeddedCaseActions)
                        <section class="panel case-content-section case-action-panel" id="case-actions" data-case-tab="updates">
                            <div class="case-action-header">
                                <div class="case-action-heading">
                                    <span class="case-action-heading-icon" aria-hidden="true"><i class="bi bi-sliders"></i></span>
                                    <h2>{!! $viewerRoleKey === 'coordinator' ? 'Discipline Actions' : 'Case Actions' !!}</h2>
                                </div>
                                <a class="btn case-chat-action" href="{{ route('messages.index') }}{!! $messageReceiver ? '?conversation_id=' . (int) ($messageReceiver['account_id'] ?? 0) : '' !!}"><i class="bi bi-chat-dots"></i> Chat</a>
                            </div>
                            <div class="case-action-body">
                            @if ($reformationLocked)
                            @include('partials.reformation-locked-actions', ['lockedCanArchive' => false])
                            @else
                            @if ($caseStatus === \App\Models\CaseRecord::STATUS_SUBMITTED
                                && !($isStaffAssisted && !$complainantAccount))
                            <div class="case-action-group">
                                <h3 class="case-action-label">Staff Review</h3>
                                <button type="button" class="btn btn-return" id="openReturnModal"><i class="bi bi-arrow-return-left"></i> Return for Revision</button>
                            </div>
                            @endif
                            <div class="case-action-group">
                                <h3 class="case-action-label">Case Classification</h3>
                                <form class="action-form" method="POST" action="{{ route('cases.show') }}?id={!! (int) $case['complaint_id'] !!}" data-ajax-target="{{ $caseRefreshTargets }}" data-ajax-reset="true">
                                    @darisCsrf
                                    <select name="classification" id="caseClassification" required {!! $caseLocked ? 'disabled title="This case is closed."' : '' !!}>
                                        <option value="">Select classification</option>
                                        @foreach ($classificationOptions as $classification)
                                        <option value="{{ $classification }}" {!! ($case['case_classification'] ?? '') === $classification ? 'selected' : '' !!}>{{ $classification }}</option>
                                        @endforeach
                                        <option value="Others">Others (specify)</option>
                                    </select>
                                    <x-forms.other-specify for="#caseClassification" values="Others" name="classification_other" input-id="caseClassificationOther" label="Case Classification" placeholder="e.g. Unauthorized use of university facilities" />
                                    <p class="muted" style="font-size:12px;margin:8px 0 0">{{ $classificationApprovalPending ? 'A classification update is waiting for Head SDRU approval.' : 'The SDRU Head must approve this classification before the case is updated.' }}</p>
                                    <button class="btn btn-assign" type="submit" name="case_action" value="classify" {!! $caseLocked ? 'disabled title="This case is closed."' : ($classificationApprovalPending ? 'disabled title="A classification update is already waiting for Head SDRU approval."' : '') !!} data-swal-action="classify" data-classification-approval="true" data-sicms-success-title="Case Classification Updated" data-sicms-processing-label="Updating Classification..."><i class="bi bi-pencil-square" aria-hidden="true"></i> Update Classification</button>
                                </form>
                            </div>

                            <div class="case-action-group">
                                <h3 class="case-action-label">Case Workflow</h3>
                                <button type="button" class="btn btn-assign" id="openUpdateModal" {!! in_array($caseStatus, ['Rejected', 'Escalated', 'Archived'], true) ? 'disabled title="This case is ' . strtolower($caseStatus) . ' and can no longer be updated."' : '' !!}><i class="bi bi-plus-circle"></i> Add Case Update</button>
                            </div>

                            {{-- Resolving, unresolving, escalating and archiving are done by the discipline coordinator (with Head approval) and the Head, not SDRU staff. --}}
                            @endif
                            </div>
                        </section>
                        @elseif ($isReformationCoordinator)
                        <section class="panel case-content-section reformation-action-panel" id="case-actions">
                            <div class="reformation-action-header">
                                <div>
                                    <h2>Reformation Actions</h2>
                                </div>
                                @if ($isReformationCoordinator && (int) $totalSessions > 0)
                                <a class="btn btn-primary" href="{{ route('cases.reformation_record', $embeddedReformation ? ['id' => (int) $complaintId, 'return' => parse_url(route('cases.index'), PHP_URL_PATH)] : ['id' => (int) $complaintId]) }}"@if ($embeddedReformation) target="_top"@endif><i class="bi bi-list-nested"></i> View All Sessions ({!! (int) $totalSessions !!})</a>
                                @endif
                            </div>
                            <div class="reformation-action-body">
                            @if (!$canManageCase)
                            <div class="reformation-action-state">
                                <i class="bi bi-lock-fill"></i>
                                <div><strong>View only</strong><span>This case is not assigned to you for reformation.</span></div>
                            </div>
                            @else
                            @php
$latestReportReview = \App\Models\CaseApproval::findLatestForCaseAction($complaintId, 'reformation_report_submit');
                            $latestClosureReview = \App\Models\CaseApproval::findLatestForCaseAction($complaintId, 'reformation_closure');
                            $reportReviewPending = ($latestReportReview['status'] ?? '') === 'Pending';
                            $reportReviewed = ($latestReportReview['status'] ?? '') === 'Approved';
                            $closurePending = ($latestClosureReview['status'] ?? '') === 'Pending';
                            $closureReturned = ($latestClosureReview['status'] ?? '') === 'Rejected';
                            $awaitingReformationApproval = $caseStatus === \App\Models\CaseRecord::STATUS_AWAITING_REFORMATION_APPROVAL;
                            $reformationCompleted = !empty($case['reformation_completed_at']);
                            $reformationPendingApproval = $reportReviewPending || $closurePending || $awaitingReformationApproval
                                || (($requesterApprovalState['actionable'] ?? false)
                                    && ($pendingApprovalForRequester['action_type'] ?? '') === 'reformation_completed');
                            $canStartReformation = $canManageCase
                                && in_array($caseStatus, ['For Reformation', 'Reformation in Progress'], true)
                                && !in_array($caseStatus, ['Rejected', 'Archived', 'Reformation Completed'], true)
                                && !$reformationPendingApproval;
                            $reformationStarted = !empty($case['reformation_started_at']);
                            $canPerformReformation = $canStartReformation && $reformationStarted && (!$reportReviewed || $closureReturned);
                            $hasReformationActivities = !empty($reformationRecords);
                            $hasReformationReport = !empty($reformationReports);
                            // Assigned -> Started -> Activities -> Report (forward it) -> Approved (Head) -> completed.
                            $reformationStageIndex = $reformationCompleted ? 5
                                : (($reportReviewPending || $closurePending || $awaitingReformationApproval) ? 4
                                : ($hasReformationReport ? 3
                                : ($hasReformationActivities ? 2
                                : ($reformationStarted ? 1 : 0))));
                            $recommendedTitle = ['Start Reformation', 'Record the First Activity', 'Complete the Reformation Report',
                                'Forward the Report to the SDRU Head', 'Awaiting SDRU Head Approval', 'Reformation Completed'][$reformationStageIndex];
                            $recommendedHelp = [
                                'Review the case and formally begin the assigned reformation process.',
                                'Continue the intervention and document attendance, progress, and next steps.',
                                'Upload the required final report after the activities are complete.',
                                'Forward the completed activity record and report to the SDRU Head for approval.',
                                'The report is awaiting SDRU Head approval. Actions are locked until the Head approves it or returns it for revision.',
                                'The SDRU Head approved the reformation. The case is archived automatically ' . \App\Models\CaseRecord::REFORMATION_AUTO_ARCHIVE_DAYS . ' days after approval.',
                            ][$reformationStageIndex];
                            // Two or more participants: each final report is forwarded and reviewed on its own (wording only).
                            if ($multiParticipantReformation && !$reformationCompleted && $reformationStageIndex >= 2) {
                                $guideStates = array_column(\App\Models\ReformationParticipant::reviewStates((int) $case['complaint_id']), 'state');
                                $guideApproved = count(array_keys($guideStates, 'Approved', true));
                                $guideAwaiting = count(array_keys($guideStates, 'Awaiting Approval', true));
                                $guideToForward = count($guideStates) - $guideApproved - $guideAwaiting;
                                $guideProgress = implode('; ', array_filter([
                                    $guideApproved ? $guideApproved . ' of ' . count($guideStates) . ' approved (no need to forward again)' : '',
                                    $guideAwaiting ? $guideAwaiting . ' awaiting SDRU Head review' : '',
                                ]));
                                if ($guideToForward === 0 && $guideAwaiting > 0) {
                                    $reformationStageIndex = 4;
                                    $recommendedTitle = 'Awaiting SDRU Head Review';
                                    $recommendedHelp = 'The remaining participants\' reports are with the SDRU Head for individual review. ' . ucfirst($guideProgress) . '.';
                                } elseif ($reformationStageIndex === 2) {
                                    $recommendedHelp = 'Upload each participant\'s final report once their reformation is completed.';
                                } else {
                                    $recommendedTitle = 'Forward Each Participant\'s Report';
                                    $recommendedHelp = 'Complete each participant\'s reformation requirements and forward their final report to the SDRU Head for individual review.'
                                        . ($guideProgress !== '' ? ' ' . ucfirst($guideProgress) . '.' : '');
                                }
                            }
                            // Communication lists only the people assigned to reformation (not everyone on the case).
                            // A reformation assigned before participants existed keeps the original behaviour.
                            $respondentChatAccountId = 0;
                            $respondentChatChoices = []; // assigned respondents: name + active DARIS account (0 when none)
                            if ($reformationParticipants) {
                                $chatAccountByRespondent = array_column($respondentAccounts, null, 'respondent_id');
                                foreach ($reformationParticipants as $chatParticipant) {
                                    if (($chatParticipant['participant_role'] ?? '') !== \App\Models\ReformationParticipant::RESPONDENT) continue;
                                    $chatAccount = $chatAccountByRespondent[(int) $chatParticipant['respondent_id']] ?? [];
                                    $respondentChatChoices[] = ['name' => $chatParticipant['full_name'],
                                        'account_id' => !empty($chatAccount['linked_account_id']) && ($chatAccount['account_status'] ?? '') === 'active' ? (int) $chatAccount['linked_account_id'] : 0];
                                }
                                $chattableRespondents = array_values(array_filter($respondentChatChoices, fn ($choice) => $choice['account_id'] > 0));
                                // One assigned respondent: chat directly. Two or more: the coordinator picks one (modal).
                                if (count($respondentChatChoices) === 1 && $chattableRespondents) $respondentChatAccountId = $chattableRespondents[0]['account_id'];
                                if (count($respondentChatChoices) < 2 || !$chattableRespondents) $respondentChatChoices = [];
                                $complainantChatAccountId = in_array(\App\Models\ReformationParticipant::COMPLAINANT, array_column($reformationParticipants, 'participant_role'), true)
                                    ? (int) ($case['submitted_by_account_id'] ?? 0) : 0;
                            } else {
                                foreach ($respondentAccounts as $respondentAccount) {
                                    if (!empty($respondentAccount['linked_account_id']) && ($respondentAccount['account_status'] ?? '') === 'active') {
                                        $respondentChatAccountId = (int) $respondentAccount['linked_account_id'];
                                        break;
                                    }
                                }
                                $complainantChatAccountId = (int) ($case['submitted_by_account_id'] ?? 0);
                            }
@endphp
                            <div class="reformation-progress" aria-label="Reformation progress">
                                @foreach (['Assigned', 'Started', 'Activities', 'Report', 'Approved'] as $stepIndex => $stepLabel)
                                <div class="reformation-step {!! $stepIndex < $reformationStageIndex ? 'done' : ($stepIndex === $reformationStageIndex ? 'active' : '') !!}">{{ $stepLabel }}</div>
                                @endforeach
                            </div>
                            <div class="recommended-action">
                                <span class="recommended-action-label">Recommended Next Action</span>
                                <strong>{{ $recommendedTitle }}</strong>
                                <p>{{ $recommendedHelp }}</p>
                            </div>
                            @if ($reformationPendingApproval || !empty($case['reformation_completed_at']))
                            <div class="reformation-action-state">
                                <i class="bi {!! $reformationPendingApproval ? 'bi-hourglass-split' : 'bi-patch-check-fill' !!}"></i>
                                <div>
                                    <strong>{!! $reformationPendingApproval ? 'Awaiting SDRU Head approval' : 'Reformation completed' !!}</strong>
                                    <span>{!! $reformationPendingApproval ? 'Actions are locked while the submission is under review.' : 'Completed on ' . h(date('M d, Y', strtotime($case['reformation_completed_at']))) !!}</span>
                                </div>
                            </div>
                            @endif

                            @if (!$reformationStarted && $canStartReformation && $isReformationCoordinator && (int) ($case['assigned_reformation_coordinator_account_id'] ?? 0) === (int) ($user['account_id'] ?? 0))
                            <form class="action-form reformation-submit-form" method="POST" action="{{ route('cases.show') }}?id={!! (int) $case['complaint_id'] !!}" data-ajax-target="{{ $caseRefreshTargets }}">
                                @darisCsrf
                                <button class="btn reformation-quick-action" type="submit" name="case_action" value="reformation_start" data-swal-confirm="Start reformation for this case?">
                                    <span class="action-icon"><i class="bi bi-play-fill"></i></span>
                                    <span class="action-copy"><strong>Start Reformation</strong><small>Confirm that you have reviewed the referral and are beginning the process.</small></span>
                                    <i class="bi bi-chevron-right"></i>
                                </button>
                            </form>
                            @else
                            @if (!$reformationCompleted || $hasReformationActivities || $hasReformationReport)
                            <div class="reformation-action-group" aria-label="Session actions">
                                <h3 class="reformation-group-title">Sessions</h3>
                                @unless ($reformationCompleted)
                                <p class="reformation-session-helper"><i class="bi bi-info-circle"></i>Use <strong>Add Reformation Session</strong> after each intervention or meeting to record the date, attendance, activity, progress, observations, and next scheduled step.</p>
                                @endunless
                                <div class="reformation-quick-actions">
                                    @unless ($reformationCompleted)
                                    <button type="button" class="btn reformation-quick-action" id="openReformationActivityModal"
                                        {!! $canPerformReformation ? '' : 'disabled title="' . ($reformationPendingApproval ? 'Reformation completion is pending SDRU Head approval.' : 'Reformation actions require an in-progress reformation case.') . '"' !!}>
                                        <span class="action-icon"><i class="bi bi-journal-plus"></i></span>
                                        <span class="action-copy"><strong>Add Reformation Session</strong><small>Record attendance, progress, notes, and the next schedule.</small></span>
                                        <i class="bi bi-chevron-right"></i>
                                    </button>
                                    @endunless
                                    @if ($hasReformationActivities || $hasReformationReport)
                                    @unless ($reformationCompleted)
                                    <button type="button" class="btn reformation-quick-action" id="openReformationReportModal"
                                        {!! $canPerformReformation ? '' : 'disabled title="' . ($reformationPendingApproval ? 'Reformation completion is pending SDRU Head approval.' : 'Reformation actions require an in-progress reformation case.') . '"' !!}>
                                        <span class="action-icon"><i class="bi bi-cloud-arrow-up"></i></span>
                                        <span class="action-copy"><strong>Upload Reformation Report</strong><small>Add the final or supporting report to the case record.</small></span>
                                        <i class="bi bi-chevron-right"></i>
                                    </button>
                                    @endunless
                                    @if (count($reformationParticipants) >= 2)
                                    {{-- Two or more assigned participants: choose whose session records go into the PDF. --}}
                                    <button type="button" class="btn reformation-quick-action reformation-quick-action-secondary" id="openReformationPdfModal">
                                        <span class="action-icon"><i class="bi bi-file-earmark-pdf"></i></span>
                                        <span class="action-copy"><strong>Download PDF / Print</strong><small>Open the reformation record as a printable PDF.</small></span>
                                        <i class="bi bi-box-arrow-up-right"></i>
                                    </button>
                                    @else
                                    {{-- One assigned participant: only their record (none: an older reformation, one list as before). --}}
                                    <a class="btn reformation-quick-action reformation-quick-action-secondary" target="_blank" rel="noopener" href="{{ route('cases.reformation_pdf') }}?id={!! (int)$complaintId !!}{!! count($reformationParticipants) === 1 ? '&amp;participant=' . (int) $reformationParticipants[0]['participant_id'] : '' !!}&amp;csrf_token={{ \App\Helpers\Security::csrfToken() }}">
                                        <span class="action-icon"><i class="bi bi-file-earmark-pdf"></i></span>
                                        <span class="action-copy"><strong>Download PDF / Print</strong><small>Open the reformation record as a printable PDF.</small></span>
                                        <i class="bi bi-box-arrow-up-right"></i>
                                    </a>
                                    @endif
                                    @endif
                                </div>
                            </div>
                            @endif

                            @if ($respondentChatAccountId > 0 || $respondentChatChoices || $complainantChatAccountId > 0)
                            <div class="reformation-action-group" aria-label="Case communication actions">
                                <h3 class="reformation-group-title">Communication</h3>
                                <div class="reformation-quick-actions reformation-chat-actions">
                                    @if ($respondentChatAccountId > 0)<a class="btn reformation-quick-action reformation-quick-action-secondary" href="{{ route('messages.index') }}?conversation_id={!! $respondentChatAccountId !!}"><span class="action-icon"><i class="bi bi-chat-dots"></i></span><span class="action-copy"><strong>Chat with Respondent</strong></span><i class="bi bi-chevron-right"></i></a>@endif
                                    @if ($respondentChatChoices)<button type="button" class="btn reformation-quick-action reformation-quick-action-secondary" id="openRespondentChatModal"><span class="action-icon"><i class="bi bi-chat-dots"></i></span><span class="action-copy"><strong>Chat with Respondent</strong><small>Choose which respondent to message.</small></span><i class="bi bi-chevron-right"></i></button>@endif
                                    @if ($complainantChatAccountId > 0)<a class="btn reformation-quick-action reformation-quick-action-secondary" href="{{ route('messages.index') }}?conversation_id={!! $complainantChatAccountId !!}"><span class="action-icon"><i class="bi bi-chat-dots"></i></span><span class="action-copy"><strong>Chat with Complainant</strong></span><i class="bi bi-chevron-right"></i></a>@endif
                                </div>
                            </div>
                            @endif
                            @endif

                            @php $participantsPending = $reformationStarted && empty($case['reformation_completed_at']) ? \App\Models\ReformationParticipant::incompleteError((int) $case['complaint_id']) : null; @endphp
                            @if ($multiParticipantReformation && $reformationStarted && !$reformationCompleted && $caseStatus === 'Reformation in Progress')
                            {{-- Two or more participants: each participant's final report is forwarded and approved on its own.
                                 The case is completed only when every participant's report is approved by the Head. --}}
                            @php $participantReviews = \App\Models\ReformationParticipant::reviewStates((int) $case['complaint_id']); @endphp
                            <div class="reformation-action-group" aria-label="Final reports and forwarding">
                            <h3 class="reformation-group-title">Final Report &amp; Forward</h3>
                            @foreach ($reformationParticipants as $fp)
                            @php
                                $fpId = (int) $fp['participant_id'];
                                $fpStatus = \App\Models\ReformationParticipant::statusLabel($fp['status'] ?? '');
                                $fpReview = $participantReviews[$fpId] ?? ['state' => 'Not Forwarded', 'approval' => null];
                                $fpReports = array_values(array_filter($reformationReports, fn ($r) => (int) ($r['participant_id'] ?? 0) === $fpId));
                                $fpSessions = count(array_filter($reformationRecords, fn ($r) => (int) ($r['participant_id'] ?? 0) === $fpId));
                                // Guidance follows the participant's own status (never the case status).
                                $fpNotStarted = ($fp['status'] ?? '') === \App\Models\ReformationParticipant::STATUS_PENDING;
                                $fpBlockers = [];
                                if ($fpNotStarted) $fpBlockers[] = 'reformation has not started';
                                elseif (($fp['status'] ?? '') !== \App\Models\ReformationParticipant::STATUS_COMPLETED) $fpBlockers[] = 'the participant completes their reformation (currently ' . $fpStatus . ')';
                                if (!$fpSessions && !$fpNotStarted) $fpBlockers[] = 'no session recorded';
                                if (!$fpReports) $fpBlockers[] = 'final report not uploaded';
                                $fpCanForward = !$fpBlockers && in_array($fpReview['state'], ['Not Forwarded', 'Returned'], true) && $canStartReformation;
                            @endphp
                            <div class="participant-forward" data-participant-forward="{{ $fpId }}">
                                <div class="participant-forward-head">
                                    <span><strong>{{ $fp['full_name'] }}</strong> <span class="muted">· {{ ucfirst($fp['participant_role']) }}</span></span>
                                    <span class="participant-status is-{{ strtolower($fpStatus) }}">{{ $fpStatus }}</span>
                                </div>
                                <div class="muted participant-forward-meta">{{ $fpSessions }} session{{ $fpSessions === 1 ? '' : 's' }} &middot; Final report: {{ $fpReports ? count($fpReports) . ' uploaded' : 'not uploaded' }}</div>
                                @if ($fpReview['state'] === 'Approved')
                                <div class="forward-state is-approved" role="status"><i class="bi bi-patch-check-fill" aria-hidden="true"></i> Approved by the SDRU Head{{ !empty($fpReview['approval']['reviewed_at']) ? ' on ' . date('M d, Y', strtotime($fpReview['approval']['reviewed_at'])) : '' }}</div>
                                @elseif ($fpReview['state'] === 'Awaiting Approval')
                                <div class="forward-awaiting" role="status"><i class="bi bi-hourglass-split" aria-hidden="true"></i> Awaiting Reformation Approval</div>
                                @else
                                @if ($fpReview['state'] === 'Returned')
                                <div class="forward-returned" role="status"><i class="bi bi-arrow-return-left" aria-hidden="true"></i> Returned for revision: {{ $fpReview['approval']['review_remarks'] ?? '' }}</div>
                                @endif
                                @if ($fpNotStarted)
                                <p class="muted reformation-pending-note" data-participants-pending>Reformation has not started yet. Add the participant's first session to begin.</p>
                                @elseif ($fpBlockers)
                                <p class="muted reformation-pending-note" data-participants-pending>Forward opens once: {{ implode('; ', $fpBlockers) }}.</p>
                                @endif
                                {{-- Forward appears once this participant has completed their sessions and their final report is uploaded. --}}
                                @if ($fpReports && ($fp['status'] ?? '') === \App\Models\ReformationParticipant::STATUS_COMPLETED)
                                <form class="action-form reformation-submit-form" method="POST" action="{{ route('cases.show') }}?id={!! (int) $case['complaint_id'] !!}" data-ajax-target="{{ $caseRefreshTargets }}">
                                    @darisCsrf
                                    <input type="hidden" name="participant_id" value="{{ $fpId }}">
                                    <button class="btn reformation-quick-action" type="submit" name="case_action" value="{{ \App\Models\ReformationParticipant::REPORT_REVIEW_ACTION }}" data-reformation-forward
                                        {!! $fpCanForward ? 'data-swal-confirm="Forward the final report of ' . e($fp['full_name']) . ' to the SDRU Head? Other participants are not affected."' : 'disabled title="' . e($fpBlockers ? 'Pending: ' . implode('; ', $fpBlockers) . '.' : 'Not available.') . '"' !!}>
                                        <span class="action-icon"><i class="bi bi-send-check"></i></span>
                                        <span class="action-copy"><strong>{{ $fpReview['state'] === 'Returned' ? 'Forward Revised Report' : 'Forward to Head' }}</strong><small>The Head approves or returns this participant's report only.</small></span>
                                        <i class="bi bi-chevron-right"></i>
                                    </button>
                                </form>
                                @endif
                                @endif
                            </div>
                            @endforeach
                            </div>
                            @endif
                            {{-- Forwarding the report is the last coordinator step: the Head's approval completes the reformation. --}}
                            @if (!$multiParticipantReformation && $reformationStarted && !$reformationCompleted && in_array($caseStatus, ['Reformation in Progress', \App\Models\CaseRecord::STATUS_AWAITING_REFORMATION_APPROVAL], true))
                            @php
                                $forwardAwaiting = $awaitingReformationApproval || $reportReviewPending || $closurePending;
                                $pendingParticipants = array_values(array_filter($reformationParticipants, fn ($p) => ($p['status'] ?? '') !== 'Completed'));
                                $forwardBlockers = [];
                                foreach ($pendingParticipants as $p) $forwardBlockers[] = $p['full_name'] . ' (' . ucfirst($p['participant_role']) . ') '
                                    . (($p['status'] ?? '') === \App\Models\ReformationParticipant::STATUS_PENDING ? 'has not started reformation yet' : 'has not completed reformation (currently ' . \App\Models\ReformationParticipant::statusLabel($p['status'] ?? '') . ')');
                                if (!$hasReformationActivities) $forwardBlockers[] = 'no reformation session has been recorded';
                                if (!$hasReformationReport) $forwardBlockers[] = 'the final Reformation Report has not been uploaded';
                                $canForwardReport = !$forwardAwaiting && !$forwardBlockers && $canStartReformation;
                            @endphp
                            <div class="reformation-action-group" aria-label="Head review">
                            <h3 class="reformation-group-title">Head Review</h3>
                            <ul class="forward-checklist" aria-label="Forwarding requirements">
                                @foreach ($reformationParticipants as $p)
                                @php $pStatus = \App\Models\ReformationParticipant::statusLabel($p['status'] ?? ''); @endphp
                                <li><span>{{ ucfirst($p['participant_role']) }} &ndash; {{ $p['full_name'] }}</span><span class="participant-status is-{{ strtolower($pStatus) }}">{{ $pStatus }}</span></li>
                                @endforeach
                                <li><span>Final Reformation Report</span><span class="participant-status {{ $hasReformationReport ? 'is-completed' : 'is-pending' }}">{{ $hasReformationReport ? 'Uploaded' : 'Not uploaded' }}</span></li>
                            </ul>
                            @if ($forwardAwaiting)
                            <div class="forward-awaiting" role="status"><i class="bi bi-hourglass-split" aria-hidden="true"></i> Awaiting Reformation Approval</div>
                            @else
                            @if ($forwardBlockers)
                            <p class="muted reformation-pending-note" data-participants-pending role="status">
                                <i class="bi bi-hourglass-split" aria-hidden="true"></i> Forward to Head opens once every requirement is met. Pending: {{ implode('; ', $forwardBlockers) }}.
                            </p>
                            @endif
                            {{-- Forward appears once every participant has completed their sessions and the final report is uploaded. --}}
                            @if ($hasReformationReport && !$pendingParticipants)
                            <form class="action-form reformation-submit-form" method="POST"
                                action="{{ route('cases.show') }}?id={!! (int) $case['complaint_id'] !!}" data-ajax-target="{{ $caseRefreshTargets }}">
                                @darisCsrf
                                <button class="btn reformation-quick-action" type="submit" name="case_action" value="reformation_report_submit" data-reformation-forward
                                    {!! $canForwardReport ? 'data-swal-confirm="Forward the Reformation Report to the SDRU Head? The case will be Awaiting Reformation Approval until the Head decides."' : 'disabled title="' . e($forwardBlockers ? 'Pending: ' . implode('; ', $forwardBlockers) . '.' : 'Forwarding requires an active reformation case without a pending review.') . '"' !!}>
                                    <span class="action-icon"><i class="bi bi-send-check"></i></span>
                                    <span class="action-copy"><strong>Forward Report to SDRU Head</strong><small>The Head approves it to complete the reformation, or returns it for revision.</small></span>
                                    <i class="bi bi-chevron-right"></i>
                                </button>
                            </form>
                            @endif
                            @endif
                            </div>
                            @endif

                            @if (!empty($reformationReports))
                            <div class="reformation-reports">
                                <div class="reformation-reports-title"><h3>Uploaded Reports</h3><span>{!! count($reformationReports) !!}</span></div>
                                @php
                                    // Two or more participants: one group per participant (+ earlier case-level reports); otherwise one list.
                                    $reportGroups = [['title' => null, 'reports' => $reformationReports]];
                                    if ($multiParticipantReformation) {
                                        $reportGroups = [];
                                        foreach ($reformationParticipants as $groupParticipant) {
                                            $groupStatus = \App\Models\ReformationParticipant::statusLabel($groupParticipant['status'] ?? '');
                                            $reportGroups[] = ['title' => ucfirst($groupParticipant['participant_role']) . ' – ' . $groupParticipant['full_name'], 'status' => $groupStatus,
                                                'reports' => array_values(array_filter($reformationReports, fn ($r) => (int) ($r['participant_id'] ?? 0) === (int) $groupParticipant['participant_id']))];
                                        }
                                        $caseLevelReports = array_values(array_filter($reformationReports, fn ($r) => empty($r['participant_id'])));
                                        if ($caseLevelReports) $reportGroups[] = ['title' => 'Case-level reports (uploaded before per-participant reports)', 'status' => null, 'reports' => $caseLevelReports];
                                    }
                                @endphp
                                @foreach ($reportGroups as $reportGroup)
                                @if ($reportGroup['title'])
                                <div class="reformation-report-group"><span>{{ $reportGroup['title'] }}</span>@if (!empty($reportGroup['status']))<span class="participant-status is-{{ strtolower($reportGroup['status']) }}">{{ $reportGroup['status'] }}</span>@endif</div>
                                @if (!$reportGroup['reports'])<p class="muted reformation-report-empty">No report uploaded yet.</p>@endif
                                @endif
                                @foreach ($reportGroup['reports'] as $report)
                                <div class="reformation-report-item">
                                    <i class="bi bi-file-earmark-text"></i>
                                    <div class="reformation-report-name">
                                        <strong>{{ $report['report_title'] }}</strong>
                                        <span>{{ $report['original_filename'] }} &middot; {{ date('M d, Y', strtotime($report['created_at'])) }}</span>
                                    </div>
                                    <div class="reformation-report-links">
                                        <a class="btn btn-secondary" title="View report" aria-label="View {{ $report['report_title'] }}" href="{{ route('cases.reformation_report') }}?id={!! (int) $report['report_id'] !!}&amp;mode=view"><i class="bi bi-eye"></i></a>
                                        <a class="btn btn-secondary" title="Download report" aria-label="Download {{ $report['report_title'] }}" href="{{ route('cases.reformation_report') }}?id={!! (int) $report['report_id'] !!}&amp;mode=download"><i class="bi bi-download"></i></a>
                                    </div>
                                </div>
                                @endforeach
                                @endforeach
                            </div>
                            @endif
                            @endif
                            </div>
                        </section>
                        @elseif (!$isReformationCoordinator && $embeddedCaseActions)
                        <section class="panel case-content-section case-action-panel" id="case-actions" data-case-tab="updates">
                            <div class="case-action-header">
                                <div class="case-action-heading">
                                    <span class="case-action-heading-icon" aria-hidden="true"><i class="bi bi-sliders"></i></span>
                                    <h2>{!! $viewerRoleKey === 'coordinator' ? 'Discipline Actions' : 'Case Actions' !!}</h2>
                                </div>
                                @if ($viewerRoleKey === 'coordinator' || $isHeadViewer)
                                <a class="btn case-chat-action" href="{{ route('messages.index') }}{!! $messageReceiver ? '?conversation_id=' . (int) ($messageReceiver['account_id'] ?? 0) : '' !!}"><i class="bi bi-chat-dots"></i> Chat</a>
                                @endif
                            </div>
                            <div class="case-action-body">
                            @if (!$canManageCase)
                            <p class="muted" style="margin-bottom:10px"><i class="bi bi-lock-fill"></i> This case is
                                not assigned to you, so its details and staff actions are unavailable.
                            </p>
                            @elseif ($reformationLocked)
                            @include('partials.reformation-locked-actions')
                            @else
                            @if ($caseLocked)<p class="muted" style="margin-bottom:10px"><i
                                    class="bi bi-lock-fill"></i> This case is closed. Only archiving remains available.
                            </p>@endif

                            @if (!$isHeadViewer || $caseStatus === \App\Models\CaseRecord::STATUS_SUBMITTED)
                            <div class="case-action-group">
                                <h3 class="case-action-label">{!! $viewerRoleKey === 'coordinator' ? 'Review' : 'Staff Review' !!}</h3>
                                <form class="action-form" method="POST"
                                    action="{{ route('cases.show') }}?id={!! (int) $case['complaint_id'] !!}" data-ajax-target="{{ $caseRefreshTargets }}">
                                    @darisCsrf
                                    <textarea name="remarks" aria-label="Official reason shown to the complainant" placeholder="Official reason for rejecting"></textarea>
                                    <button class="btn btn-reject" type="submit" name="case_action" value="reject"
                                        {!! $caseLocked ? 'disabled title="This case is closed."' : '' !!}                                        data-swal-confirm="Reject this complaint? This action changes its workflow status.">Reject</button>
                                </form>
                                <button type="button" class="btn btn-return" id="openReturnModal"
                                    {!! $caseLocked ? 'disabled title="This case is closed."' : ($isStaffAssisted && !$complainantAccount ? 'disabled title="Link the complainant\'s DARIS account first (Staff-Assisted Intake). The complainant makes the revisions."' : '') !!}><i class="bi bi-arrow-return-left"></i> Return for Revision</button>
                            </div>
                            @endif

                            @if (!$isHeadViewer || $caseStatus === \App\Models\CaseRecord::STATUS_SUBMITTED)
                            <div class="case-action-group">
                                <h3 class="case-action-label">{!! $viewerRoleKey === 'coordinator' ? 'Classification' : 'Case Classification' !!}</h3>
                                <form class="action-form" method="POST"
                                    action="{{ route('cases.show') }}?id={!! (int) $case['complaint_id'] !!}" data-ajax-target="{{ $caseRefreshTargets }}" data-ajax-reset="true">
                                    @darisCsrf
                                    <select name="classification" id="caseClassification" required
                                        {!! $caseLocked ? 'disabled title="This case is closed."' : '' !!}>
                                        <option value="">Select classification</option>
                                        @foreach ($classificationOptions as $classification)
                                        <option value="{{ $classification }}" {!! ($case['case_classification'] ?? '') === $classification ? 'selected' : '' !!}>{{ $classification }}</option>
                                        @endforeach
                                        <option value="Others">Others (specify)</option>
                                    </select>
                                    <x-forms.other-specify for="#caseClassification" values="Others" name="classification_other" input-id="caseClassificationOther" label="Case Classification" placeholder="e.g. Unauthorized use of university facilities" />
                                    @if (!$isHeadViewer)<p class="muted" style="font-size:12px;margin:8px 0 0">{{ $classificationApprovalPending ? 'A classification update is waiting for Head SDRU approval.' : 'The SDRU Head must approve this classification before the case is updated.' }}</p>@endif
                                    <button class="btn btn-primary" type="submit" name="case_action" value="classify"
                                        {!! $caseLocked ? 'disabled title="This case is closed."' : ((!$isHeadViewer && $classificationApprovalPending) ? 'disabled title="A classification update is already waiting for Head SDRU approval."' : '') !!} data-swal-action="classify" {!! $isHeadViewer ? '' : 'data-classification-approval="true"' !!} {!! $isHeadViewer ? '' : 'data-sicms-success-title="Case Classification Updated"' !!} data-sicms-processing-label="{{ $isHeadViewer ? 'Saving Classification...' : 'Updating Classification...' }}"><i class="bi bi-pencil-square" aria-hidden="true"></i> {{ $isHeadViewer ? 'Save Classification' : 'Update Classification' }}</button>
                                </form>
                            </div>
                            @endif

                            <div class="case-action-group">
                                <h3 class="case-action-label">{!! $viewerRoleKey === 'coordinator' ? 'Investigation' : 'Case Workflow' !!}</h3>
                                @if ($viewerRoleKey !== 'coordinator')
                                @if ((int) ($case['assigned_coordinator_account_id'] ?? 0) > 0)
                                <div class="reformation-assigned-note">
                                    <div class="muted"><i class="bi bi-person-check"></i> Discipline Coordinator</div>
                                    <strong>{{ person_name($case['coordinator_first_name'] ?? '', $case['coordinator_last_name'] ?? '') ?: 'Assigned' }}</strong>
                                </div>
                                @else
                                @if (!$isHeadViewer || in_array($caseStatus, [\App\Models\CaseRecord::STATUS_SUBMITTED, \App\Models\CaseRecord::STATUS_VERIFIED], true))
                                <button type="button" class="btn btn-primary" id="openAssignModal"
                                    {!! $caseLocked ? 'disabled title="This case is closed."' : '' !!}><i class="bi bi-person-plus"></i> Assign to Discipline Coordinator</button>
                                @endif
                                @endif
                                @if ($isHeadViewer)
                                @if ((int) ($case['assigned_reformation_coordinator_account_id'] ?? 0) > 0)
                                <div class="reformation-assigned-note">
                                    <div class="muted"><i class="bi bi-person-check"></i> Reformation Coordinator</div>
                                    <strong>{{ person_name($case['reformation_coordinator_first_name'] ?? '', $case['reformation_coordinator_last_name'] ?? '') ?: 'Assigned' }}</strong>
                                    <span class="badge-status active">{{ $caseStatus }}</span>
                                </div>
                                @elseif ($caseStatus === 'Resolved')
                                <button type="button" class="btn btn-primary" id="openAssignReformationModal"><i class="bi bi-arrow-repeat"></i> Assign to Reformation Coordinator</button>
                                @else
                                <button type="button" class="btn btn-primary" disabled title="A case must be resolved first."><i class="bi bi-arrow-repeat"></i> Assign to Reformation Coordinator</button>
                                @endif
                                @endif
                                @endif
                                @if ($viewerRoleKey === 'coordinator' && $caseStatus === \App\Models\CaseRecord::STATUS_VERIFIED)
                                {{-- Verified: the assigned coordinator starts the investigation before updates/forwarding are available. --}}
                                <form class="action-form" method="POST"
                                    action="{{ route('cases.show') }}?id={!! (int) $case['complaint_id'] !!}" data-ajax-target="{{ $caseRefreshTargets }}">
                                    @darisCsrf
                                    <button class="btn btn-primary" type="submit" name="case_action" value="start_investigation" id="startInvestigationButton"
                                        data-swal-confirm="Start the investigation for this case? Its status will change to Under Investigation."
                                        data-sicms-processing-label="Starting Investigation..."><i class="bi bi-play-fill"></i> Start Investigation</button>
                                </form>
                                @else
                                <button type="button" class="btn btn-primary" id="openUpdateModal"
                                    {!! in_array($caseStatus, ['Rejected', 'Escalated', 'Archived'], true) ? 'disabled title="This case is ' . strtolower($caseStatus) . ' and can no longer be updated."' : '' !!}><i class="bi bi-plus-circle"></i> Add Case Update</button>
                                <button type="button"
                                class="btn btn-primary"
                                id="openForwardModal"
                                style="width:100%"
                                {!! !$canForwardToRespondents ? 'disabled title="Forwarding is available only to the assigned Discipline Coordinator while this case is Under Investigation and a respondent has verified an active Student account."' : '' !!}>
                                <i class="bi bi-send"></i> Forward
                            </button>
                                @endif
                            </div>

                            <div class="case-action-group">
                                <h3 class="case-action-label">{!! $viewerRoleKey === 'coordinator' ? 'Decision' : 'Case Outcome' !!}</h3>
                                <div class="button-row two">
                                    <form class="action-form" method="POST"
                                        action="{{ route('cases.show') }}?id={!! (int) $case['complaint_id'] !!}" data-ajax-target="{{ $caseRefreshTargets }}">
                                        @darisCsrf
                                        <div class="outcome-field">
                                            <label class="case-modal-label" for="caseOutcome">Resolution outcome / reason</label>
                                            <textarea name="outcome" id="caseOutcome" required placeholder="Explain why this case is being resolved and record the final outcome."></textarea>
                                        </div>
                                        <button class="btn btn-resolve" type="submit" name="case_action" value="{!! $caseStatus === 'Resolved' ? 'reopen' : 'resolve' !!}"
                                            {!! ($caseStatus === 'Under Investigation') ? 'data-swal-confirm="Mark this case as resolved?"' : (($caseStatus === 'Resolved') ? 'data-swal-confirm="Unresolve this case? Its status will return to Under Investigation."' : 'disabled title="Available once the case is Under Investigation."') !!}><i class="bi {!! $caseStatus === 'Resolved' ? 'bi-arrow-counterclockwise' : 'bi-check-lg' !!}"></i> {!! $caseStatus === 'Resolved' ? 'Unresolve Case' : 'Mark as Resolved' !!}</button>
                                    </form>
                                    <form class="action-form" method="POST"
                                        action="{{ route('cases.show') }}?id={!! (int) $case['complaint_id'] !!}" data-ajax-target="{{ $caseRefreshTargets }}">
                                        @darisCsrf
                                        @if ($caseStatus === 'Archived')
                                            <button class="btn btn-archive" type="submit" name="case_action" value="unarchive"
                                                data-swal-confirm="Unarchive this case? Its previous status will be restored."><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Unarchive Case</button>
                                        @else
                                            <button class="btn btn-archive" type="submit" name="case_action" value="archive"
                                                {!! in_array($caseStatus, ['Resolved', 'For Reformation', 'Reformation in Progress', 'Reformation Completed', 'Escalated', 'Rejected'], true) ? 'data-swal-confirm="Archive this case? It will be moved to Archived Cases."' : 'disabled title="Available once the case is Resolved, Escalated, or Rejected."' !!}><i class="bi bi-archive" aria-hidden="true"></i> Archive Case</button>
                                        @endif
                                    </form>
                                </div>
                                <form class="action-form" method="POST"
                                    action="{{ route('cases.show') }}?id={!! (int) $case['complaint_id'] !!}" data-ajax-target="{{ $caseRefreshTargets }}">
                                    @darisCsrf
                                    <label class="case-modal-label" for="escalationRemarks">Reason for escalation</label>
                                    <textarea name="remarks" id="escalationRemarks" required placeholder="Explain why this case is being escalated."></textarea>
                                    <button class="btn btn-escalate" type="submit" name="case_action" value="{!! $caseStatus === 'Escalated' ? 'withdraw_escalation' : 'escalate' !!}"
                                        {!! ($caseStatus === 'Under Investigation') ? 'data-swal-confirm="Mark this case as escalated? All case actions will be locked except archiving."' : (($caseStatus === 'Escalated') ? 'data-swal-confirm="Withdraw the escalation? The case will return to Under Investigation."' : 'disabled title="Available once the case is Under Investigation."') !!}><i class="bi {!! $caseStatus === 'Escalated' ? 'bi-arrow-counterclockwise' : 'bi-arrow-up-circle' !!}"></i> {!! $caseStatus === 'Escalated' ? 'Withdraw Escalation' : 'Mark as Escalated' !!}</button>
                                </form>
                            </div>
                            @endif
                            </div>
                        </section>
                        @endif

                        <section class="panel case-content-section" id="case-timeline" data-case-tab="timeline" {!! ($hasTimeline || (in_array($viewerRoleKey, ['sdr-staff', 'sdru-staff'], true) && in_array($caseStatus, ['Rejected', 'Escalated'], true))) ? '' : 'hidden' !!}>
                            <details class="timeline-disclosure" open>
                                <summary><span>Timeline</span><span class="timeline-toggle-label hide-timeline">Hide timeline</span><span class="timeline-toggle-label show-timeline">Show timeline</span></summary>
                                <div class="timeline-content">
                            @if ($canViewVersions && $versionCount > 0)
                                <a class="btn btn-secondary" style="margin:-4px 0 10px" href="{{ route('cases.versions') }}?id={!! (int) $case['complaint_id'] !!}"><i class="bi bi-clock-history"></i> View Previous Versions ({{ $versionCount }})</a>
                            @endif
                            <div class="timeline-scroll">
                            @if (!$hasTimeline)
                                <p class="muted">No additional status history is available.</p>
                            @endif
                            @foreach ($timelineItems as $item)
                            <div class="timeline-item">
                                <strong>{{ timeline_title($item['action'] ?? '') }}</strong>
                                <div class="muted">{{ timeline_date_range($item['created_at'], $item['oldest_at'] ?? null) }}</div>
                                @if (($item['action'] ?? '') === 'Counter-Statement Submitted')
                                    <div class="value">{!! (int) $item['count'] !!} submission{!! (int) $item['count'] === 1 ? '' : 's' !!}@if (!empty($item['actors'])) · {{ implode(' · ', $item['actors']) }}@endif</div>
                                @elseif (($item['action'] ?? '') === 'Assigned Reformation Coordinator')
                                    <div class="value">{{ person_name($item['reformation_coordinator_first_name'] ?? '', $item['reformation_coordinator_last_name'] ?? '') }}</div>
                                @elseif (in_array(($item['action'] ?? ''), ['Assigned Coordinator', 'Forwarded to Respondent'], true))
                                    <div class="value">Coordinator: {{ person_name($item['coordinator_first_name'] ?? '', $item['coordinator_last_name'] ?? '') }} · {{ timeline_person($item) }}</div>
                                @elseif (($item['action'] ?? '') === 'Resolved Case')
                                    <div class="value">Outcome: {{ trim((string) ($case['outcome'] ?? '')) ?: 'Done' }} · {{ timeline_person($item) }}</div>
                                @else
                                    <div class="value">{{ timeline_person($item) }}</div>
                                @endif
                                @if (!empty($item['official_remarks']))
                                    <div class="muted" style="margin-top:4px"><strong>Official remarks:</strong> {!! nl2br(e($item['official_remarks'])) !!}</div>
                                @endif
                            </div>
                            @endforeach
                            </div>
                                </div>
                            </details>
                        </section>
                    </aside>
                </div>
                @if (!$embeddedReformation && !$embeddedCaseActions)
                <p class="case-tab-empty" data-case-tab-empty role="status" hidden>No details are available for this view.</p>
                @endif
            </main>
        </div>
    </div>

    @if ($isHeadViewer)
    <script>
    (() => {
        const sectionMeta = @json($headRecordMeta);
        const recentWindow = 7 * 24 * 60 * 60 * 1000;
        const isRecent = value => value && (Date.now() - new Date(String(value).replace(' ', 'T')).getTime()) <= recentWindow;
        const formatRecordDate = value => {
            if (!value) return 'No records yet';
            const date = new Date(String(value).replace(' ', 'T'));
            return Number.isNaN(date.getTime()) ? String(value) : new Intl.DateTimeFormat('en-US', {
                month: 'short', day: '2-digit', year: 'numeric'
            }).format(date);
        };

        const decorateRecordSection = (id, openByDefault = false) => {
            const host = document.getElementById(id);
            if (!host) return;
            const panel = host.matches('.panel') ? host : host.querySelector('.panel');
            if (!panel || panel.dataset.headEnhanced === 'true') return;
            const heading = panel.querySelector(':scope > h2, :scope > div > h2');
            if (!heading) return;
            const meta = sectionMeta[id] || { count: 0, latest: null };
            panel.dataset.headEnhanced = 'true';
            panel.classList.add('head-collapsible');
            if (!openByDefault && !isRecent(meta.latest)) panel.classList.add('is-collapsed');
            heading.classList.add('head-record-heading');
            const headingCopy = document.createElement('span');
            headingCopy.className = 'head-record-heading-copy';
            while (heading.firstChild) headingCopy.appendChild(heading.firstChild);
            heading.appendChild(headingCopy);
            const details = document.createElement('span');
            details.className = 'head-record-meta';
            details.textContent = `${Number(meta.count || 0)} record${Number(meta.count || 0) === 1 ? '' : 's'} · ${formatRecordDate(meta.latest)}`;
            heading.appendChild(details);
            if (isRecent(meta.latest)) {
                const badge = document.createElement('span');
                badge.className = 'head-update-badge';
                badge.textContent = 'Updated';
                heading.appendChild(badge);
                panel.querySelector('.update-item, .list-item, .timeline-item')?.classList.add('head-recent-record');
            }
            const toggle = document.createElement('button');
            toggle.className = 'head-section-toggle';
            toggle.type = 'button';
            toggle.setAttribute('aria-label', `Toggle ${heading.textContent.trim()}`);
            toggle.setAttribute('aria-expanded', String(!panel.classList.contains('is-collapsed')));
            toggle.innerHTML = '<i class="bi bi-chevron-down" aria-hidden="true"></i>';
            toggle.addEventListener('click', event => {
                event.stopPropagation();
                panel.classList.toggle('is-collapsed');
                toggle.setAttribute('aria-expanded', String(!panel.classList.contains('is-collapsed')));
            });
            heading.appendChild(toggle);
        };

        const enhanceHeadCaseDetails = () => {
            const grid = document.querySelector('.head-case-details .case-detail-view > .grid');
            const main = grid?.firstElementChild;
            const sidebar = grid?.querySelector(':scope > aside');
            if (!grid || !main || !sidebar) return;

            const complaintHeading = document.querySelector('#complaint-details > h2');
            if (complaintHeading) complaintHeading.childNodes[0].nodeValue = 'Complaint Information';
            const respondentHeading = document.querySelector('#respondents > h2');
            if (respondentHeading) respondentHeading.childNodes[0].nodeValue = 'Respondents';
            const witnessHeading = document.querySelector('#witnesses > h2');
            if (witnessHeading) witnessHeading.childNodes[0].nodeValue = 'Witnesses';

            const complaint = document.getElementById('complaint-details');
            const respondents = document.getElementById('respondents');
            const witnesses = document.getElementById('witnesses');
            let partiesLayout = main.querySelector('.head-parties-layout');
            if (!partiesLayout && complaint) {
                partiesLayout = document.createElement('div');
                partiesLayout.className = 'head-parties-layout';
                complaint.before(partiesLayout);
            }
            if (partiesLayout) {
                if (complaint && complaint.parentElement !== partiesLayout) partiesLayout.appendChild(complaint);
                if (respondents && respondents.parentElement !== partiesLayout) partiesLayout.appendChild(respondents);
                if (witnesses && witnesses.parentElement !== partiesLayout) partiesLayout.appendChild(witnesses);
            }

            const evidence = document.getElementById('case-evidence');
            if (evidence && evidence.parentElement !== sidebar) sidebar.appendChild(evidence);

            const firstProgressSection = document.getElementById('counter-statements')
                || document.getElementById('hearings')
                || document.getElementById('case-updates')
                || document.getElementById('reformation-records-slot');
            if (firstProgressSection && !main.querySelector('.head-progress-title')) {
                const title = document.createElement('div');
                title.className = 'head-group-title head-progress-title';
                title.dataset.caseTab = 'updates';
                firstProgressSection.before(title);
            }

            const timeline = document.getElementById('case-timeline');
            const timelineTitle = timeline?.querySelector('.timeline-disclosure > summary > span:first-child');
            if (timelineTitle) timelineTitle.textContent = 'Case Timeline · Recent Activity';
            if (timeline && timeline.querySelectorAll('.timeline-item').length > 6 && !timeline.querySelector('.head-view-all')) {
                const viewAll = document.createElement('button');
                viewAll.className = 'head-view-all';
                viewAll.type = 'button';
                viewAll.textContent = 'View all activity';
                viewAll.addEventListener('click', () => {
                    timeline.classList.toggle('is-showing-all');
                    viewAll.textContent = timeline.classList.contains('is-showing-all') ? 'Show recent only' : 'View all activity';
                });
                timeline.querySelector('.timeline-content')?.appendChild(viewAll);
            }

            if (evidence) {
                const evidenceCount = evidence.querySelectorAll('.list-item').length;
                const hasEvidenceLinks = Boolean(evidence.querySelector('.evidence-links-heading'));
                if ((evidenceCount > 3 || hasEvidenceLinks) && !evidence.querySelector('.head-view-all')) {
                    const viewAllAttachments = document.createElement('button');
                    viewAllAttachments.className = 'head-view-all';
                    viewAllAttachments.type = 'button';
                    viewAllAttachments.textContent = 'View all attachments';
                    viewAllAttachments.addEventListener('click', () => {
                        evidence.classList.toggle('is-showing-all');
                        viewAllAttachments.textContent = evidence.classList.contains('is-showing-all')
                            ? 'Show recent only'
                            : 'View all attachments';
                    });
                    evidence.appendChild(viewAllAttachments);
                }
            }

            const actions = document.getElementById('case-actions');
            const actionHeader = actions?.querySelector('.case-action-header');
            if (actions && actionHeader && actions.dataset.headActionToggle !== 'true') {
                actions.dataset.headActionToggle = 'true';
                actionHeader.setAttribute('role', 'button');
                actionHeader.setAttribute('tabindex', '0');
                actionHeader.setAttribute('aria-expanded', 'false');
                const toggleActions = event => {
                    if (event?.target?.closest('a, button, input, select, textarea')) return;
                    actions.classList.toggle('is-actions-open');
                    actionHeader.setAttribute('aria-expanded', String(actions.classList.contains('is-actions-open')));
                };
                actionHeader.addEventListener('click', toggleActions);
                actionHeader.addEventListener('keydown', event => {
                    if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); toggleActions(event); }
                });
            }

            decorateRecordSection('case-updates', true);
            decorateRecordSection('hearings');
            decorateRecordSection('reformation-records-slot');
            decorateRecordSection('case-evidence');
            decorateRecordSection('counter-statements');
        };

        enhanceHeadCaseDetails();
        document.addEventListener('daris:ajax-success', enhanceHeadCaseDetails);
    })();
    </script>
    @endif

    <div class="case-modal-overlay" id="returnModalOverlay">
        <div class="case-modal" role="dialog" aria-modal="true" aria-labelledby="returnModalTitle">
            <div class="case-modal-header">
                <div>
                    <h3 id="returnModalTitle"><i class="bi bi-arrow-return-left"></i> Return for Revision</h3>
                    <p>Explain the correction and select every section the student may update.</p>
                </div>
                <button class="case-modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
            </div>
            <form class="action-form revision-form" method="POST"
                action="{{ route('cases.show') }}?id={!! (int) $case['complaint_id'] !!}" data-ajax-target="{{ $caseRefreshTargets }}" data-ajax-reset="true" data-ajax-close="#returnModalOverlay">
                @darisCsrf
                <div class="case-modal-body">
                    <label class="case-modal-label" for="revisionInstructions">Official remarks to the complainant <span class="muted"></span></label>
                    <textarea id="revisionInstructions" name="remarks" placeholder="Explain what the complainant needs to correct before resubmitting"
                        required></textarea>
                    <div class="revision-fields" id="revisionAreas">
                        @foreach ($revisionFieldLabels as $field => $label)
                        <label class="revision-field"><input type="checkbox" name="revision_fields[]"
                                value="{{ $field }}"> <span>{{ $label }}</span></label>
                        @endforeach
                    </div>
                </div>
                <div class="case-modal-actions">
                    <button type="button" class="btn btn-secondary" data-close-modal>Cancel</button>
                    <button class="btn btn-return" type="submit" name="case_action" value="return"
                        data-swal-confirm="Return this complaint with the selected revision requirements?">Return for Revision</button>
                </div>
            </form>
        </div>
    </div>

    @if ($canIdentifyWitness)
    <div class="case-modal-overlay" id="identifyWitnessModalOverlay" hidden>
        <div class="case-modal" role="dialog" aria-modal="true" aria-labelledby="identifyWitnessTitle">
            <div class="case-modal-header">
                <div>
                    <h3 id="identifyWitnessTitle"><i class="bi bi-person-check"></i> Identify Witness</h3>
                    <p>Record who the unidentified witness is. Their original identifying description stays on the record.</p>
                </div>
                <button class="case-modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
            </div>
            <form method="POST" action="{{ route('cases.show') }}?id={!! (int) $case['complaint_id'] !!}" data-no-ajax="true">
                @darisCsrf
                <input type="hidden" name="witness_id" id="identifyWitnessId" value="">
                <div class="case-modal-body">
                    <div class="identify-witness-description" id="identifyWitnessDescription" hidden></div>
                    <div class="case-update-respondent-grid">
                        <select name="witness_type" id="identifyWitnessType" required aria-label="Witness type">
                            <option value="">Witness Type *</option>
                            @foreach (\App\Services\ComplaintIntake::PERSON_TYPES as $typeOption)<option value="{{ $typeOption }}">{{ $typeOption }}</option>@endforeach
                        </select>
                        <x-forms.other-specify for="#identifyWitnessType" values="Other" name="witness_type_other" input-id="identifyWitnessTypeOther" label="Witness Type" placeholder="e.g. Contractor, visitor from another school" />
                        <input name="witness_name" placeholder="Full Name *" required aria-label="Witness full name">
                        <x-forms.sex-select name="witness_gender" id="identifyWitnessSex" placeholder="Sex (Optional)" aria-label="Witness sex" />
                        <input name="witness_age" type="number" min="1" max="120" placeholder="Age (Optional)" aria-label="Witness age">
                        <input name="witness_student_no" placeholder="Student Number, e.g. 23-2639 (Optional)" data-identify-types="Student" aria-label="Witness student number" {!! \App\Helpers\StudentNumber::inputAttributes('', false) !!}>
                        <input name="witness_course" placeholder="Course / Program (Optional)" data-identify-types="Student" aria-label="Witness course">
                        <x-forms.year-section-input name="witness_section" data-identify-types="Student" aria-label="Witness year and section (optional)" />
                        <input name="witness_employee_no" placeholder="Employee Number (Optional)" data-identify-types="Employee" aria-label="Witness employee number" {!! \App\Helpers\EmployeeNumber::inputAttributes() !!}>
                        <input name="witness_contact" placeholder="Contact Number (Optional)" aria-label="Witness contact number">
                        <input name="witness_email" type="email" placeholder="Email (Optional)" aria-label="Witness email">
                    </div>
                </div>
                <div class="case-modal-actions">
                    <button type="button" class="btn btn-secondary" data-close-modal>Cancel</button>
                    <button class="btn btn-assign" type="submit" name="case_action" value="identify_witness" data-confirm="Record this witness's identity? The original identifying description will be kept.">Save Identity</button>
                </div>
            </form>
        </div>
    </div>
    @endif

    <div class="case-modal-overlay" id="assignModalOverlay">
        <div class="case-modal" role="dialog" aria-modal="true" aria-labelledby="assignModalTitle">
            <div class="case-modal-header">
                <div>
                    <h3 id="assignModalTitle"><i class="bi bi-person-plus"></i> Assign to Discipline Coordinator</h3>
                    <p>Assign a discipline coordinator to handle this case.</p>
                </div>
                <button class="case-modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
            </div>
            <form class="action-form" method="POST"
                action="{{ route('cases.show') }}?id={!! (int) $case['complaint_id'] !!}" data-ajax-target="{{ $caseRefreshTargets }}" data-ajax-reset="true" data-ajax-close="#assignModalOverlay">
                @darisCsrf
                <div class="case-modal-body">
                    <label class="case-modal-label" for="coordinatorSelect">Discipline Coordinator</label>
                    <select id="coordinatorSelect" name="coordinator_account_id" required>
                        <option value="">Select discipline coordinator</option>
                        @foreach ($coordinators as $coordinator)
                        <option value="{!! (int) $coordinator['account_id'] !!}"
                            {!! ((int) $case['assigned_coordinator_account_id'] === (int) $coordinator['account_id']) ? 'selected' : '' !!}>
                            {{ trim($coordinator['first_name'] . ' ' . $coordinator['last_name']) }}                            ({{ $coordinator['role'] }})
                        </option>
                        @endforeach
                    </select>
                    <label class="case-modal-label" for="assignRemarks">Assignment remarks</label>
                    <textarea id="assignRemarks" name="remarks" placeholder="Assignment remarks"></textarea>
                </div>
                <div class="case-modal-actions">
                    <button type="button" class="btn btn-secondary" data-close-modal>Cancel</button>
                    <button class="btn btn-assign" type="submit" name="case_action"
                        value="assign" data-swal-confirm="Assign this discipline coordinator to the case?">Assign to Discipline Coordinator</button>
                </div>
            </form>
        </div>
    </div>

    <div class="case-modal-overlay" id="assignReformationModalOverlay">
        <div class="case-modal" role="dialog" aria-modal="true" aria-labelledby="assignReformationModalTitle">
            <div class="case-modal-header">
                <div>
                    <h3 id="assignReformationModalTitle"><i class="bi bi-arrow-repeat"></i> Assign to Reformation Coordinator</h3>
                    <p>Assign this resolved case for reformation work.</p>
                </div>
                <button class="case-modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
            </div>
            <form class="action-form" method="POST" action="{{ route('cases.show') }}?id={!! (int) $case['complaint_id'] !!}" data-ajax-target="{{ $caseRefreshTargets }}" data-ajax-reset="true" data-ajax-close="#assignReformationModalOverlay">
                @darisCsrf
                <div class="case-modal-body">
                    <fieldset class="reformation-who" id="reformationWho" style="border:0;margin:0 0 6px;padding:0;min-width:0">
                        <legend class="case-modal-label">Who needs reformation, based on the approved resolution? <span class="required">*</span></legend>
                        <label class="revision-field"><input type="radio" name="reformation_needed" value="complainant" {{ $reformationCandidates['complainant']['name'] === '' ? 'disabled' : '' }}> <span>Complainant</span></label>
                        <label class="revision-field"><input type="radio" name="reformation_needed" value="respondent" {{ !$reformationCandidates['respondents'] ? 'disabled' : '' }}> <span>Respondent(s)</span></label>
                        <label class="revision-field"><input type="radio" name="reformation_needed" value="both" {{ $reformationCandidates['complainant']['name'] === '' || !$reformationCandidates['respondents'] ? 'disabled' : '' }}> <span>Both</span></label>
                    </fieldset>
                    <div class="reformation-people" data-reformation-complainant hidden>
                        <div class="case-modal-label">Complainant</div>
                        <label class="revision-field"><input type="checkbox" checked disabled> <span>{{ $reformationCandidates['complainant']['name'] }}</span></label>
                    </div>
                    <div class="reformation-people" data-reformation-respondents hidden>
                        <div class="case-modal-label">Respondent(s) who need reformation <span class="muted">(select one or more)</span></div>
                        @foreach ($reformationCandidates['respondents'] as $candidate)
                            <label class="revision-field"><input type="checkbox" name="reformation_respondents[]" value="{{ (int) $candidate['respondent_id'] }}"> <span>{{ $candidate['full_name'] }}</span></label>
                        @endforeach
                        @if (!$reformationCandidates['respondents'])<p class="muted">No identified respondents on this case.</p>@endif
                    </div>
                    <div data-reformation-coordinator>
                    <label class="case-modal-label" for="reformationCoordinatorSelect">Reformation Coordinator</label>
                    <select id="reformationCoordinatorSelect" name="reformation_coordinator_account_id" required>
                        <option value="">Select reformation coordinator</option>
                        @foreach ($reformationCoordinators as $coordinator)
                        <option value="{!! (int) $coordinator['account_id'] !!}" {!! ((int) ($case['assigned_reformation_coordinator_account_id'] ?? 0) === (int) $coordinator['account_id']) ? 'selected' : '' !!}>
                            {{ trim($coordinator['first_name'] . ' ' . $coordinator['last_name']) }}                        </option>
                        @endforeach
                    </select>
                    </div>
                    <label class="case-modal-label" for="reformationAssignRemarks">Assignment remarks</label>
                    <textarea id="reformationAssignRemarks" name="remarks" placeholder="Assignment remarks"></textarea>
                </div>
                <div class="case-modal-actions">
                    <button type="button" class="btn btn-secondary" data-close-modal>Cancel</button>
                    <button class="btn btn-assign" type="submit" name="case_action" value="assign_reformation" data-swal-confirm="Save this reformation decision for the case?">Save Reformation Decision</button>
                </div>
            </form>
        </div>
    </div>

    <div class="case-modal-overlay" id="reformationActivityModalOverlay">
        <div class="case-modal session-modal" role="dialog" aria-modal="true" aria-labelledby="reformationActivityModalTitle">
            <div class="case-modal-header">
                <div>
                    <h3 id="reformationActivityModalTitle"><i class="bi bi-journal-text"></i> Add Reformation Session</h3>
                    <p>Record what happened after each intervention or meeting.</p>
                </div>
                <button class="case-modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
            </div>
             <form class="action-form" method="POST" action="{{ route('cases.show') }}?id={!! (int) $case['complaint_id'] !!}" enctype="multipart/form-data" data-sicms-validate data-ajax-target="{{ $caseRefreshTargets }}" data-ajax-reset="true" data-ajax-close="#reformationActivityModalOverlay">
                 @darisCsrf
                 <div class="case-modal-body">
                     @php
                         // Same participant status as everywhere else; Completed participants stay listed but cannot get a new session.
                         $sessionReviewStates = $reformationParticipants ? \App\Models\ReformationParticipant::reviewStates((int) $case['complaint_id']) : [];
                         $sessionChoices = array_map(fn ($p) => $p + ['accepts_sessions' => \App\Models\ReformationParticipant::acceptsSessions($p, $sessionReviewStates[(int) $p['participant_id']]['state'] ?? '')], $reformationParticipants);
                         $noSessionParticipant = $sessionChoices && !array_filter(array_column($sessionChoices, 'accepts_sessions'));
                     @endphp
                     {{-- Row 1: who and what. Row 2: when, attendance, progress (+ next session). Rows 3–4: notes and files, full width. --}}
                     <div class="session-row">
                     @if (!empty($reformationParticipants))
                     <div class="session-field">
                     <label class="case-modal-label" for="reformationParticipant">Participant</label>
                     <select id="reformationParticipant" name="participant_id" required @disabled($noSessionParticipant)>
                         <option value="">Select the participant this session is for</option>
                         @foreach ($sessionChoices as $participant)
                         <option value="{{ (int) $participant['participant_id'] }}" @disabled(!$participant['accepts_sessions'])>{{ $participant['full_name'] }} ({{ ucfirst($participant['participant_role']) }}) — {{ \App\Models\ReformationParticipant::statusLabel($participant['status']) }}{{ $participant['accepts_sessions'] ? '' : ' (no new sessions)' }}</option>
                         @endforeach
                     </select>
                     @if ($noSessionParticipant)
                     <p class="muted session-field-note" role="status">All assigned participants have completed their reformation.</p>
                     @endif
                     </div>
                     @endif
                     <div class="session-field">
                     <label class="case-modal-label" for="reformationActivityNameSelect">Activity / Intervention Type</label>
                     <select id="reformationActivityNameSelect" class="form-control" onchange="if(this.value==='Other'){document.getElementById('reformationActivityNameInput').hidden=false;document.getElementById('reformationActivityNameInput').required=true;document.getElementById('reformationActivityNameInput').value='';}else{document.getElementById('reformationActivityNameInput').hidden=true;document.getElementById('reformationActivityNameInput').required=false;document.getElementById('reformationActivityNameInput').value=this.value;}">
                         <option value="">Select intervention type</option>
                         <option value="Counseling Session">Counseling Session</option>
                         <option value="Behavioral Check-in">Behavioral Check-in</option>
                         <option value="Community Service">Community Service</option>
                         <option value="Follow-up Meeting">Follow-up Meeting</option>
                         <option value="Guidance Session">Guidance Session</option>
                         <option value="Other">Other (specify)</option>
                     </select>
                     <input id="reformationActivityNameInput" type="text" name="activity_name" required placeholder="Specify activity or intervention type" maxlength="120" hidden>
                     </div>
                     </div>

                     <div class="session-row">
                     <div class="session-field">
                     <label class="case-modal-label" for="progressDate">Session Date</label>
                     <input id="progressDate" type="date" name="progress_date" value="{{ date('Y-m-d') }}" required>
                     </div>
                     <div class="session-field">
                     <label class="case-modal-label" for="attendanceSelect">Attendance</label>
                     <select id="attendanceSelect" name="attendance" required>
                         <option value="Attended">Attended</option>
                         <option value="Absent">Absent</option>
                         <option value="Excused">Excused</option>
                         <option value="Rescheduled">Rescheduled</option>
                     </select>
                     </div>
                     <div class="session-field">
                     <label class="case-modal-label" for="progressStatus">Progress Status</label>
                     <select id="progressStatus" name="progress_status" required>
                         <option value="">Select progress status</option>
                         <option value="Pending">Pending</option>
                         <option value="Ongoing">Ongoing</option>
                         <option value="Completed">Completed</option>
                     </select>
                     </div>
                     {{-- Only when another session is needed (Pending/Ongoing); hidden, cleared and disabled (not submitted) otherwise. --}}
                     <div class="session-field" id="nextSessionFields" data-next-session-statuses="Pending,Ongoing" hidden>
                         <label class="case-modal-label" for="nextSessionDate">Next Session (optional)</label>
                         <input id="nextSessionDate" type="date" name="next_session_date" disabled>
                     </div>
                     </div>

                     <div class="session-field">
                     <label class="case-modal-label" for="progressRemarks">Session Notes / What Happened</label>
                     <textarea id="progressRemarks" name="remarks" rows="3" required placeholder="Observations, participation, agreements, recommendations, or next steps."></textarea>
                     </div>

                     <div class="session-field session-upload">
                     <x-forms.upload-input id="progressAttachments" name="progress_attachments[]" label="Supporting Attachments (optional)" :multiple="true" />
                     </div>
                 </div>
                 <div class="case-modal-actions">
                     <button type="button" class="btn btn-secondary" data-close-modal><i class="bi bi-x-lg" aria-hidden="true"></i> Cancel</button>
                      <button class="btn btn-assign" type="submit" name="case_action" value="reformation_activity" data-direct-case-action data-swal-confirm="Record this reformation session?" data-sicms-processing-label="Saving Reformation Session..." data-sicms-processing-modal="true" {!! !empty($noSessionParticipant) ? 'disabled title="All assigned participants have completed their reformation."' : '' !!}><i class="bi bi-journal-check" aria-hidden="true"></i> Record Session</button>
                 </div>
            </form>
        </div>
    </div>

    {{-- Outside every panel on purpose: a hovered .panel is transformed, which would trap this fixed overlay. --}}
    <div class="case-modal-overlay" id="reformationPdfModalOverlay">
        @if (count($reformationParticipants) >= 2)
        @php $pdfCompletedCount = count(array_filter($reformationParticipants, fn ($p) => ($p['status'] ?? '') === 'Completed')); @endphp
        <div class="case-modal" role="dialog" aria-modal="true" aria-labelledby="reformationPdfModalTitle">
                <div class="case-modal-header">
                    <div>
                        <h3 id="reformationPdfModalTitle"><i class="bi bi-file-earmark-pdf"></i> Download Reformation PDF</h3>
                        <p>Choose whose session records to include. Records of a participant who is not yet Completed are marked as an interim record.</p>
                    </div>
                    <button class="case-modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
                </div>
                <form method="GET" action="{{ route('cases.reformation_pdf') }}" target="_blank" rel="noopener">
                    <input type="hidden" name="id" value="{!! (int) $complaintId !!}">
                    <input type="hidden" name="csrf_token" value="{{ \App\Helpers\Security::csrfToken() }}">
                    <div class="case-modal-body">
                        <fieldset class="pdf-participant-choices">
                            <legend class="case-modal-label">Participant</legend>
                            <label class="pdf-participant-choice">
                                <input type="radio" name="participant" value="all" checked>
                                <span class="pdf-participant-name"><strong>All Participants</strong><small>Separate section for each participant</small></span>
                                <span class="participant-status {{ $pdfCompletedCount === count($reformationParticipants) ? 'is-completed' : 'is-ongoing' }}">{{ $pdfCompletedCount }} of {{ count($reformationParticipants) }} Completed</span>
                            </label>
                            @foreach ($reformationParticipants as $pdfParticipant)
                            @php $pdfStatus = \App\Models\ReformationParticipant::statusLabel($pdfParticipant['status'] ?? ''); @endphp
                            <label class="pdf-participant-choice">
                                <input type="radio" name="participant" value="{{ (int) $pdfParticipant['participant_id'] }}">
                                <span class="pdf-participant-name"><strong>{{ $pdfParticipant['full_name'] }}</strong><small>{{ ucfirst($pdfParticipant['participant_role']) }}</small></span>
                                <span class="participant-status is-{{ strtolower($pdfStatus) }}">{{ $pdfStatus }}</span>
                            </label>
                            @endforeach
                        </fieldset>
                    </div>
                    <div class="case-modal-actions">
                        <button type="button" class="btn btn-secondary" data-close-modal>Cancel</button>
                        <button class="btn btn-assign" type="submit"><i class="bi bi-file-earmark-pdf"></i> Open PDF</button>
                    </div>
                </form>
            </div>
        @endif
    </div>

    {{-- Chat with Respondent when two or more respondents are assigned to reformation: pick one (never the first by default). --}}
    @if (!empty($respondentChatChoices))
    <div class="case-modal-overlay" id="respondentChatModalOverlay">
        <div class="case-modal" role="dialog" aria-modal="true" aria-labelledby="respondentChatModalTitle">
            <div class="case-modal-header">
                <div>
                    <h3 id="respondentChatModalTitle"><i class="bi bi-chat-dots"></i> Select Respondent</h3>
                    <p>Choose which respondent in this reformation to message.</p>
                </div>
                <button class="case-modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
            </div>
            <div class="case-modal-body">
                <div class="pdf-participant-choices">
                    @foreach ($respondentChatChoices as $chatChoice)
                        @if ($chatChoice['account_id'] > 0)
                        <a class="pdf-participant-choice" href="{{ route('messages.index') }}?conversation_id={!! (int) $chatChoice['account_id'] !!}" style="text-decoration:none;color:inherit">
                            <span class="pdf-participant-name"><strong>{{ $chatChoice['name'] }}</strong><small>Respondent</small></span>
                            <i class="bi bi-chevron-right" aria-hidden="true"></i>
                        </a>
                        @else
                        <div class="pdf-participant-choice" aria-disabled="true" style="opacity:.6;cursor:not-allowed">
                            <span class="pdf-participant-name"><strong>{{ $chatChoice['name'] }}</strong><small>Respondent &middot; No active DARIS account to message</small></span>
                        </div>
                        @endif
                    @endforeach
                </div>
            </div>
            <div class="case-modal-actions">
                <button type="button" class="btn btn-secondary" data-close-modal>Cancel</button>
            </div>
        </div>
    </div>
    @endif

    <div class="case-modal-overlay" id="reformationReportModalOverlay">
        <div class="case-modal" role="dialog" aria-modal="true" aria-labelledby="reformationReportModalTitle">
            <div class="case-modal-header">
                <div>
                    <h3 id="reformationReportModalTitle"><i class="bi bi-upload"></i> Upload Reformation Report</h3>
                    <p>Attach the final reformation report for this case.</p>
                </div>
                <button class="case-modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
            </div>
             <form class="action-form" method="POST" action="{{ route('cases.show') }}?id={!! (int) $case['complaint_id'] !!}" enctype="multipart/form-data" data-sicms-validate data-ajax-target="{{ $caseRefreshTargets }}" data-ajax-reset="true" data-ajax-close="#reformationReportModalOverlay">
                 @darisCsrf
                 <div class="case-modal-body">
                    @if ($reformationParticipants)
                    {{-- Only the people assigned to reformation; a single participant is preselected. --}}
                    @php $reportsByParticipant = array_count_values(array_map('intval', array_filter(array_column($reformationReports, 'participant_id')))); @endphp
                    <fieldset class="pdf-participant-choices">
                        <legend class="case-modal-label">Report for <span class="required">*</span></legend>
                        @foreach ($reformationParticipants as $reportParticipant)
                        @php $reportStatus = \App\Models\ReformationParticipant::statusLabel($reportParticipant['status'] ?? ''); $reportCount = $reportsByParticipant[(int) $reportParticipant['participant_id']] ?? 0; @endphp
                        <label class="pdf-participant-choice">
                            <input type="radio" name="participant_id" value="{{ (int) $reportParticipant['participant_id'] }}" required{!! count($reformationParticipants) === 1 ? ' checked' : '' !!}>
                            <span class="pdf-participant-name"><strong>{{ $reportParticipant['full_name'] }}</strong><small>{{ ucfirst($reportParticipant['participant_role']) }}{{ $reportCount ? ' · ' . $reportCount . ' report' . ($reportCount === 1 ? '' : 's') . ' uploaded' : '' }}</small></span>
                            <span class="participant-status is-{{ strtolower($reportStatus) }}">{{ $reportStatus }}</span>
                        </label>
                        @endforeach
                        <p class="muted" style="font-size:12px;margin:2px 0 0">Uploading a report does not mark the participant Completed; record a Completed session for that.</p>
                    </fieldset>
                    @endif
                     <label class="case-modal-label" for="reformationReportTitle">Report Title</label>
                    <input id="reformationReportTitle" type="text" name="report_title" maxlength="120" value="Reformation Report" required>
                    <x-forms.upload-input id="reformationReportFile" name="reformation_report_file" label="Reformation Report File" :required="true" />
                </div>
                <div class="case-modal-actions">
                    <button type="button" class="btn btn-secondary" data-close-modal>Cancel</button>
                     <button class="btn btn-assign" type="submit" name="case_action" value="reformation_report_upload" data-direct-case-action data-swal-confirm="Upload this reformation report?" data-sicms-processing-label="Uploading Reformation Report..." data-sicms-processing-modal="true">Upload Report</button>
                </div>
            </form>
        </div>
    </div>

    <div class="case-modal-overlay" id="updateModalOverlay">
        <div class="case-modal" role="dialog" aria-modal="true" aria-labelledby="updateModalTitle">
            <div class="case-modal-header">
                <div>
                    <h3 id="updateModalTitle"><i class="bi bi-plus-circle"></i> Add Case Update</h3>
                    <p>Internal SDRU record. The original complaint and the case status will remain unchanged.</p>
                </div>
                <button class="case-modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
            </div>
            <form class="action-form" method="POST"
                action="{{ route('cases.show') }}?id={!! (int) $case['complaint_id'] !!}" enctype="multipart/form-data" data-sicms-validate
                data-ajax-target="{{ $caseRefreshTargets }}" data-ajax-reset="true" data-ajax-close="#updateModalOverlay">
                @darisCsrf
                <div class="case-modal-body">
                    <label class="case-modal-label" for="caseUpdateType">Update Type</label>
                    <select id="caseUpdateType" name="update_type" required>
                        <option value="">Select update type</option>
                        @foreach ($updateTypes as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <div id="caseUpdateTypeOtherWrap" hidden>
                        <label class="case-modal-label" for="caseUpdateTypeOther">Specify Update Type <span class="required">*</span></label>
                        <input id="caseUpdateTypeOther" name="update_type_other" type="text" maxlength="100" placeholder="Specify the update type" disabled>
                    </div>
                    <div id="respondentUpdateFields" hidden>
                    @if (!empty($respondents))
                    <div class="respondent-update-field">
                        <label for="respondentId"><i class="bi bi-person-check"></i> Respondent to update <span class="required">*</span></label>
                        <select id="respondentId" name="respondent_id">
                            <option value="">Select respondent</option>
                            @foreach ($respondents as $respondent)
                            <option value="{!! (int) $respondent['respondent_id'] !!}" data-respondent="{{ json_encode([
                            'respondent_id' => (int) $respondent['respondent_id'],
                            'respondent_type' => (string) ($respondent['respondent_type'] ?? ''),
                            'respondent_type_other' => (string) ($respondent['respondent_type_other'] ?? ''),
                            'full_name' => (string) ($respondent['full_name'] ?? ''),
                            'age' => (string) ($respondent['age'] ?? ''),
                            'gender' => (string) ($respondent['gender'] ?? ''),
                            'student_no' => (string) ($respondent['student_no'] ?? ''),
                            'employee_no' => (string) ($respondent['employee_no'] ?? ''),
                            'college' => (string) ($respondent['college'] ?? ''),
                            'course_year' => (string) ($respondent['course_year'] ?? ''),
                            'position' => (string) ($respondent['position'] ?? ''),
                            'office_department' => (string) ($respondent['office_department'] ?? ''),
                            'affiliation' => (string) ($respondent['affiliation'] ?? ''),
                            'contact_info' => (string) ($respondent['contact_info'] ?? ''),
                            'email' => (string) ($respondent['email'] ?? ''),
                            'address' => (string) ($respondent['address'] ?? ''),
                            'details' => (string) ($respondent['details'] ?? ''),
                            ], $jsonEncodeFlags) }}">{{ person_display_name($respondent) }} ({{ ($respondent['identity_status'] ?? 'known') === 'unknown' ? 'identity not known; enter their details to identify them' : $respondent['respondent_type'] }})</option>
                            @endforeach
                        </select>
                    </div>
                    @endif
                    <div class="respondent-update-form">
                        <input type="hidden" name="respondent_linked_account_id" value="">
                        <section class="respondent-update-section">
                            <h4 class="respondent-update-section-title"><i class="bi bi-person-vcard"></i> Basic Information</h4>
                            <div class="case-update-respondent-grid">
                                <div class="respondent-update-field"><label for="updateRespondentType">Respondent type <span class="required">*</span></label><select id="updateRespondentType" name="respondent_type"><option value="">Select type</option><option>Student</option><option>Employee</option><option>Private Individual</option><option>Other</option></select></div>
                                <div class="respondent-update-field"><label for="updateRespondentName">Full name <span class="required">*</span></label><input id="updateRespondentName" name="respondent_name" placeholder="Enter full name"></div>
                                <div class="respondent-update-field"><label for="updateRespondentAge">Age <span class="muted">Optional</span></label><input id="updateRespondentAge" name="respondent_age" type="number" min="1" max="120" placeholder="Enter age"></div>
                                <div class="respondent-update-field"><label>Sex <span class="muted">Optional</span></label><x-forms.sex-select name="respondent_gender" placeholder="Select sex" aria-label="Respondent sex" /></div>
                                <div class="respondent-update-field is-wide"><x-forms.other-specify for="[name=respondent_type]" values="Other" name="respondent_type_other" input-id="updateRespondentTypeOther" label="Specify respondent type" placeholder="e.g. Contractor, visitor from another school" /></div>
                            </div>
                        </section>
                        <section class="respondent-update-section">
                            <h4 class="respondent-update-section-title"><i class="bi bi-telephone"></i> Contact Information</h4>
                            <div class="case-update-respondent-grid">
                                <div class="respondent-update-field"><label for="updateRespondentEmail">Email address <span class="muted">Optional</span></label><input id="updateRespondentEmail" name="respondent_email" type="email" placeholder="name@example.com"></div>
                                <div class="respondent-update-field"><label for="updateRespondentContact">Contact number <span class="muted">Optional</span></label><input id="updateRespondentContact" name="respondent_contact" placeholder="Enter contact number"></div>
                                <div class="respondent-update-field"><label for="updateRespondentAddress">Address <span class="muted">Optional</span></label><input id="updateRespondentAddress" name="respondent_address" placeholder="Enter address"></div>
                            </div>
                        </section>
                        <section class="respondent-update-section">
                            <h4 class="respondent-update-section-title"><i class="bi bi-person-workspace"></i> <span data-respondent-info-title>Student / Employee Information</span></h4>
                            <div class="case-update-respondent-grid">
                                <div class="respondent-update-field update-respondent-field" data-update-respondent-types="Student"><label for="updateRespondentStudentNo">Student number</label><div class="student-number-row"><input id="updateRespondentStudentNo" name="respondent_student_no" placeholder="e.g. 23-2639" maxlength="50"><button type="button" class="btn btn-secondary btn-find-student" data-find-student>Find</button></div></div>
                                <div class="respondent-update-field update-respondent-field" data-update-respondent-types="Employee"><label for="updateRespondentEmployeeNo">Employee number <span class="required">*</span></label><input id="updateRespondentEmployeeNo" name="respondent_employee_no" placeholder="e.g. 2019-0123" maxlength="50"></div>
                                <div class="student-account-results" data-update-respondent-types="Student" data-student-results></div>
                                <div class="respondent-update-field update-respondent-field" data-update-respondent-types="Student"><label for="updateRespondentCollege">College <span class="muted">Optional</span></label><select id="updateRespondentCollege" name="respondent_college" data-respondent-college data-searchable data-search-placeholder="Search CLSU colleges"><option value="">Select college</option>@foreach (\App\Helpers\Colleges::all() as $collegeOption)<option value="{{ $collegeOption }}">{{ $collegeOption }}</option>@endforeach</select></div>
                                <div class="respondent-update-field update-respondent-field" data-update-respondent-types="Student"><label for="updateRespondentCourse">Course / program <span class="muted">Optional</span></label><select id="updateRespondentCourse" name="respondent_course" data-respondent-course data-searchable data-search-placeholder="Search programs" data-programs-by-college="{{ json_encode(\App\Helpers\Courses::byCollege(), $jsonEncodeFlags) }}"><option value="">Select a college first</option></select></div>
                                <div class="respondent-update-field update-respondent-field" data-update-respondent-types="Student"><label>Year and section <span class="muted">Optional</span></label><x-forms.year-section-input name="respondent_section" aria-label="Respondent year and section (optional)" /></div>
                                <div class="respondent-update-field update-respondent-field" data-update-respondent-types="Employee"><label for="updateRespondentPosition">Position <span class="muted">Optional</span></label><input id="updateRespondentPosition" name="respondent_position" placeholder="Position"></div>
                                <div class="respondent-update-field update-respondent-field" data-update-respondent-types="Employee"><label for="updateRespondentDepartment">College / office / department <span class="muted">Optional</span></label><x-forms.affiliation-select id="updateRespondentDepartment" name="respondent_department" :value="''" /></div>
                                <div class="respondent-update-field update-respondent-field" data-update-respondent-types="Private Individual,Other"><label for="updateRespondentAffiliation">Affiliation <span class="muted">Optional</span></label><input id="updateRespondentAffiliation" name="respondent_affiliation" placeholder="Organization or affiliation"></div>
                                <div class="respondent-update-field is-wide"><label for="updateRespondentDetails">Other details <span class="muted">Optional</span></label><textarea id="updateRespondentDetails" name="respondent_details" rows="2" placeholder="Add any relevant details"></textarea></div>
                            </div>
                        </section>
                    </div>
                    </div>
                    <div id="standardCaseUpdateFields">
                    <label class="case-modal-label" for="caseUpdateDetails">Details / Remarks</label>
                    <textarea id="caseUpdateDetails" name="details" required
                        placeholder="Enter additional details, evidence notes, clarifications, investigation remarks, or administrative information for this case."></textarea>
                    </div>
                    <div id="caseUpdateAttachmentWrap">
                        <section class="respondent-update-section">
                            <h4 class="respondent-update-section-title"><i class="bi bi-paperclip"></i> Supporting Evidence <span class="muted">Optional</span></h4>
                            <x-forms.upload-input id="caseUpdateAttachments" name="attachments[]" label="Supporting files" :multiple="true" />
                        </section>
                    </div>
                </div>
                <div class="case-modal-actions">
                    <button type="button" class="btn btn-secondary" data-close-modal><i class="bi bi-x-lg" aria-hidden="true"></i> Cancel</button>
                    <button class="btn btn-assign" type="submit" name="case_action" value="case_update" data-direct-case-action data-swal-confirm="Add this case update?" data-sicms-processing-label="Saving Case Update..." data-sicms-processing-modal="true"
                        id="submitCaseUpdate"><i class="bi bi-check2-circle"></i> <span id="submitCaseUpdateLabel">Add Case Update</span></button>
                </div>
            </form>
        </div>
    </div>

    @if ($canManageRespondentAccounts && !$isReformationCoordinator && $caseStatus !== 'Rejected')
    <div class="case-modal-overlay" id="createRespondentAccountModalOverlay" hidden>
        <div class="case-modal" role="dialog" aria-modal="true" aria-labelledby="createRespondentAccountTitle">
            <div class="case-modal-header">
                <div>
                    <h3 id="createRespondentAccountTitle"><i class="bi bi-envelope-plus"></i> Send Respondent Invitation</h3>
                    <p>Send a case-specific invitation to <strong data-create-account-name></strong>.</p>
                </div>
                <button class="case-modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
            </div>
            <form class="action-form" method="POST" action="{{ route('cases.show') }}?id={!! (int) $case['complaint_id'] !!}"
                data-ajax-target="{{ $caseRefreshTargets }}" data-ajax-reset="true" data-ajax-close="#createRespondentAccountModalOverlay">
                @darisCsrf
                <input type="hidden" name="respondent_id" id="createAccountRespondentId" value="">
                <div class="case-modal-body">
                    <label class="case-modal-label" for="createAccountEmail">Email Address *</label>
                    <input type="email" id="createAccountEmail" name="account_email" maxlength="190" autocomplete="off" required placeholder="respondent@example.com">
                    <div class="create-account-note">
                        <i class="bi bi-info-circle"></i>
                        Sending this invitation does not create an account or grant case access. The student must open the link and sign in or register
                        with this email within {{ \App\Models\CaseRecord::INVITATION_VALID_HOURS }} hours.
                    </div>
                </div>
                <div class="case-modal-actions">
                    <button type="button" class="btn btn-secondary" data-close-modal>Cancel</button>
                    <button class="btn btn-primary" type="submit" name="case_action" value="create_respondent_account"
                        data-sicms-success-title="Invitation Sent"
                        data-swal-confirm="A secure case-specific invitation will be emailed to this address. No account will be created.">
                        <i class="bi bi-send"></i> Send Invitation
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    @if ($canManageRespondentAccounts && !$isReformationCoordinator && $caseStatus !== 'Rejected')
    <div class="case-modal-overlay" id="linkRespondentAccountModalOverlay" hidden>
        <div class="case-modal" role="dialog" aria-modal="true" aria-labelledby="linkRespondentAccountTitle">
            <div class="case-modal-header">
                <div>
                    <h3 id="linkRespondentAccountTitle"><i class="bi bi-envelope-plus"></i> Invite Existing Account</h3>
                    <p>Send an invitation to the existing Student account for <strong data-link-account-name></strong>.</p>
                </div>
                <button class="case-modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
            </div>
            <form class="action-form" method="POST" action="{{ route('cases.show') }}?id={!! (int) $case['complaint_id'] !!}"
                data-ajax-target="{{ $caseRefreshTargets }}" data-ajax-reset="true" data-ajax-close="#linkRespondentAccountModalOverlay">
                @darisCsrf
                <input type="hidden" name="respondent_id" id="linkAccountRespondentId" value="">
                <div class="case-modal-body">
                    <label class="case-modal-label" for="linkAccountSearch">Account Email or Full Name *</label>
                    <input type="text" id="linkAccountSearch" name="account_search" maxlength="190" autocomplete="off" required
                        placeholder="e.g. juan.delacruz@clsu2.edu.ph">
                    <div class="create-account-note">
                        <i class="bi bi-info-circle"></i>
                        Only an <strong>active Student account</strong> whose email matches this respondent's recorded email
                        (<span data-link-account-email>none recorded</span>) can receive the invitation. This does not link the account; the student must open the invitation and verify it. The case can be viewed only after you use
                        <strong>Forward Case Information to Respondent</strong>.
                    </div>
                </div>
                <div class="case-modal-actions">
                    <button type="button" class="btn btn-secondary" data-close-modal>Cancel</button>
                    <button class="btn btn-primary" type="submit" name="case_action" value="link_respondent_account"
                        data-sicms-success-title="Invitation Sent"
                        data-swal-confirm="A case-specific invitation will be sent. The account is linked only after the student verifies it.">
                        <i class="bi bi-envelope-plus"></i> Send Invitation
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    @if ($canForwardToRespondents)
    <div class="case-modal-overlay" id="forwardModalOverlay">
        <div class="case-modal forward-modal" role="dialog" aria-modal="true" aria-labelledby="forwardModalTitle">
            <div class="case-modal-header">
                <div>
                    <h3 id="forwardModalTitle"><i class="bi bi-send"></i> Forward Case Information to Respondent</h3>
                    <p class="forward-intro"><strong>Respondent Access</strong><br>Respondents can only view the information selected below. <strong>Evidence and witnesses are never shown to respondents.</strong></p>
                </div>
                <button class="case-modal-close" type="button" data-close-modal aria-label="Close">&times;</button>
            </div>
            <form class="action-form" method="POST" action="{{ route('cases.show') }}?id={!! (int) $case['complaint_id'] !!}" data-ajax-target="{{ $caseRefreshTargets }}" data-ajax-reset="true" data-ajax-close="#forwardModalOverlay">
                @darisCsrf
                <input type="hidden" name="case_action" value="forward_to_respondents">
                <div class="case-modal-body">
                    <section class="forward-section" style="border-top:0;margin-top:0;padding-top:0">
                    <h4 class="forward-section-title">Respondent(s)</h4>
                    <p class="forward-section-copy">Select Student accounts that have already verified their case-specific invitation.</p>
                    <div class="forward-respondent-list">
                    @foreach ($linkedForwardAccounts as $ra)
                    <label class="forward-respondent-card">
                        <input type="checkbox" name="respondent_ids[]" value="{!! (int) $ra['linked_account_id'] !!}" checked>
                        <span>
                            <strong>{{ strtoupper($ra['full_name']) }}</strong>
                            <span class="forward-respondent-meta">@if (!empty($ra['student_no'])){{ $ra['student_no'] }} &middot; @endif<a href="mailto:{{ $ra['account_email'] }}">{{ $ra['account_email'] }}</a></span>
                            <span class="forward-respondent-meta"><em>Linked &amp; Active</em></span>
                        </span>
                    </label>
                    @endforeach
                    </div>
                    @if (count($linkedForwardAccounts) === 1)
                    <p class="forward-note">This verified respondent will receive the case.</p>
                    @else
                    <p class="forward-note">Only selected respondent(s) will receive the case.</p>
                    @endif
                    </section>

                    <section class="forward-section">
                    <h4 class="forward-section-title">Information They Can View</h4>
                    <div class="forward-permission-list">
                    <label class="forward-permission-card">
                        <input type="checkbox" name="respondent_visibility[]" value="incident" {!! !empty($visibility['incident']) ? 'checked' : '' !!}>
                        <span><strong>Incident Details</strong><span class="forward-permission-copy">Incident date, time, and location</span></span>
                    </label>
                    <label class="forward-permission-card">
                        <input type="checkbox" name="respondent_visibility[]" value="hearings" {!! !empty($visibility['hearings']) ? 'checked' : '' !!}>
                        <span><strong>Scheduled Hearings</strong></span>
                    </label>
                    <label class="forward-permission-card">
                        <input type="checkbox" name="respondent_visibility[]" value="final_information" {!! !empty($visibility['final_information']) ? 'checked' : '' !!}>
                        <span><strong>Final Information</strong><span class="forward-permission-copy">Outcome, action taken, and remarks</span></span>
                    </label>
                    </div>
                    </section>

                    <section class="forward-section">
                    <h4 class="forward-section-title">Always Included</h4>
                    <div class="forward-always-card">
                        <span><strong>Complaint Details (Narrative)</strong><span class="forward-always-copy">Included as the basis of the respondent&rsquo;s counter-statement.</span></span>
                    </div>
                    </section>

                    <div class="forward-notice"><strong><i class="bi bi-send"></i> Delivery</strong><br>{!! empty($linkedForwardAccounts)
                        ? 'The selected respondent(s) will receive a <strong>Gmail</strong> notice. Without a DARIS account they cannot open the case in the system or file a counter-statement.'
                        : 'Linked respondent(s) will receive the case through <strong>Gmail</strong> and an <strong>in-app notification in DARIS</strong>. Email-only recipients, if selected, get a Gmail notice only.' !!}</div>
                    @if ($released)
                    <div class="forward-notice"><strong><i class="bi bi-arrow-repeat"></i> Re-forwarding</strong><br>Re-forwarding the case will update the respondent&rsquo;s permitted information based on the selections above.</div>
                    @endif
                </div>
                <div class="case-modal-actions">
                    <button type="button" class="btn btn-secondary" data-close-modal>Cancel</button>
                    <button class="btn btn-assign" type="submit" data-sicms-processing-label="{!! $released ? 'Updating release...' : 'Forwarding case...' !!}" data-swal-confirm="{!! $released ? 'Update and re-forward the permitted case information to the selected respondent(s)?' : 'Forward the permitted case information to the selected respondent(s)? They will be notified by email and in-app.' !!}"><i class="bi bi-send"></i> {!! $released ? 'Re-Forward' : 'Forward to Respondent' !!}</button>
                </div>
            </form>
        </div>
    </div>
    @endif

    @if ($embeddedReformation || $embeddedCaseActions)
    <script>
        document.querySelectorAll('form[action*="cases/show"]').forEach(form => {
            const action = new URL(form.action, window.location.href);
            action.searchParams.set('{!! $embeddedReformation ? 'embed_reformation' : 'embed_case_actions' !!}', '1');
            form.action = action.toString();
        });
        @if ($embeddedCaseActions)
        document.querySelectorAll('#case-intake form[action]').forEach(form => {
            const action = new URL(form.action, window.location.href);
            action.searchParams.set('embed_case_actions', '1');
            form.action = action.toString();
        });
        @endif
        @if ($embeddedCaseActions)
        document.addEventListener('daris:ajax-success', event => {
            const detail = event.detail || {};
            window.parent.postMessage({
                type: 'daris:staff-case-action-success',
                caseId: {!! (int) ($case['complaint_id'] ?? 0) !!},
                title: detail.title || 'Changes Saved',
                message: detail.message || 'The case has been updated.'
            }, window.location.origin);
        });
        @endif
    </script>
    @endif
    @if ($embeddedCaseActions && ($intakeMessage || $intakeError || $newClaimCode !== ''))
    <script>
        window.addEventListener('load', () => window.parent.postMessage({
            type: 'daris:staff-case-action-success',
            caseId: {!! (int) ($case['complaint_id'] ?? 0) !!}
        }, window.location.origin));
    </script>
    @endif
    <script>
    (() => {
        const nav = document.querySelector('[data-case-tab-nav]');
        if (!nav) return;

        const buttons = Array.from(nav.querySelectorAll('[data-case-tab-target]'));
        const grid = document.querySelector('.case-detail-view > .grid');
        const emptyState = document.querySelector('[data-case-tab-empty]');
        let activeTab = 'overview';

        const collectEntries = () => Array.from(document.querySelectorAll('[data-case-tab]')).map((element) => {
            const card = element.matches('.panel, .status-banner')
                ? element
                : element.querySelector('.panel, .status-banner');
            if (element.dataset.caseTabUnavailable === undefined) {
                element.dataset.caseTabUnavailable = String(element.hidden || (card && card.hidden));
            }
            return {
                element,
                card,
                tab: element.dataset.caseTab,
                unavailable: element.dataset.caseTabUnavailable === 'true'
            };
        });

        const selectTab = (tab, focusButton = false) => {
            activeTab = tab;
            const entries = collectEntries();
            let visibleCards = 0;

            entries.forEach((entry) => {
                const visible = entry.tab === tab && !entry.unavailable;
                entry.element.hidden = !visible;
                if (visible && entry.card) visibleCards++;
            });

            buttons.forEach((button) => {
                const selected = button.dataset.caseTabTarget === tab;
                button.classList.toggle('active', selected);
                button.setAttribute('aria-pressed', String(selected));
                if (selected && focusButton) button.focus();
            });

            if (grid) {
                let visibleColumns = 0;
                Array.from(grid.children).forEach((column) => {
                    const hasVisibleCard = entries.some((entry) => entry.card
                        && !entry.unavailable
                        && entry.tab === tab
                        && column.contains(entry.element));
                    column.hidden = !hasVisibleCard;
                    if (hasVisibleCard) visibleColumns++;
                });
                grid.classList.toggle('case-grid-single-column', visibleColumns === 1);
                grid.hidden = visibleColumns === 0;
            }

            if (emptyState) emptyState.hidden = visibleCards > 0;
        };

        buttons.forEach((button, index) => {
            button.addEventListener('click', () => selectTab(button.dataset.caseTabTarget));
            button.addEventListener('keydown', (event) => {
                if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
                event.preventDefault();
                const next = event.key === 'Home' ? 0
                    : event.key === 'End' ? buttons.length - 1
                    : (index + (event.key === 'ArrowRight' ? 1 : buttons.length - 1)) % buttons.length;
                selectTab(buttons[next].dataset.caseTabTarget, true);
            });
        });

        selectTab(activeTab);
        document.addEventListener('daris:ajax-success', () => selectTab(activeTab));
    })();

    const caseRespondents = {!! json_encode(array_values(array_map(function ($respondent) {
        return [
            'respondent_id' => (int) $respondent['respondent_id'],
            'respondent_type' => (string) ($respondent['respondent_type'] ?? ''),
            'respondent_type_other' => (string) ($respondent['respondent_type_other'] ?? ''),
            'full_name' => (string) ($respondent['full_name'] ?? ''),
            'age' => (string) ($respondent['age'] ?? ''),
            'gender' => (string) ($respondent['gender'] ?? ''),
            'student_no' => (string) ($respondent['student_no'] ?? ''),
            'employee_no' => (string) ($respondent['employee_no'] ?? ''),
            'college' => (string) ($respondent['college'] ?? ''),
            'course_year' => (string) ($respondent['course_year'] ?? ''),
            'position' => (string) ($respondent['position'] ?? ''),
            'office_department' => (string) ($respondent['office_department'] ?? ''),
            'affiliation' => (string) ($respondent['affiliation'] ?? ''),
            'contact_info' => (string) ($respondent['contact_info'] ?? ''),
            'email' => (string) ($respondent['email'] ?? ''),
            'address' => (string) ($respondent['address'] ?? ''),
            'details' => (string) ($respondent['details'] ?? ''),
        ];
    }, $respondents)), $jsonEncodeFlags) !!};

    (() => {
        const archivedUrl = {!! json_encode(route('archived_cases.index'), $jsonEncodeFlags) !!};

        let updateType = document.getElementById('caseUpdateType');
        let updateTypeOtherWrap = document.getElementById('caseUpdateTypeOtherWrap');
        let updateTypeOther = document.getElementById('caseUpdateTypeOther');
        let respondentFields = document.getElementById('respondentUpdateFields');
        let standardFields = document.getElementById('standardCaseUpdateFields');
        let respondentId = document.getElementById('respondentId');
        let respondentType = document.querySelector('[name="respondent_type"]');
        let detailsField = document.getElementById('caseUpdateDetails');
        let respondentCollege = document.querySelector('[data-respondent-college]');
        let respondentCourse = document.querySelector('[data-respondent-course]');
        let respondentInfoTitle = document.querySelector('[data-respondent-info-title]');
        const syncRespondentPrograms = (selectedCourse = '') => {
            if (!respondentCourse) return;
            let programsByCollege = {};
            try { programsByCollege = JSON.parse(respondentCourse.dataset.programsByCollege || '{}'); } catch (error) {}
            const courses = programsByCollege[respondentCollege?.value || ''] || [];
            respondentCourse.replaceChildren(new Option(courses.length ? 'Select course / program' : 'Select a college first', ''));
            courses.forEach(course => respondentCourse.add(new Option(course, course, false, course === selectedCourse)));
            if (selectedCourse && !courses.includes(selectedCourse)) {
                // Keep an existing stored value selectable while it is being reviewed.
                respondentCourse.add(new Option(selectedCourse, selectedCourse, true, true));
            }
            respondentCourse.disabled = !courses.length && !selectedCourse;
        };
        const syncRespondentTypeFields = () => {
            const selectedType = respondentType?.value || '';
            if (respondentInfoTitle) {
                respondentInfoTitle.textContent = selectedType === 'Student'
                    ? 'Student Information'
                    : (selectedType === 'Employee' ? 'Employee Information' : 'Student / Employee Information');
            }
            document.querySelectorAll('[data-update-respondent-types]').forEach(field => {
                const allowedTypes = field.dataset.updateRespondentTypes.split(',');
                field.hidden = !allowedTypes.includes(selectedType);
                const input = field.querySelector('input');
                if (input && field.hidden) input.value = '';
            });
            // "Specify Respondent Type" follows the type, including when filled from a stored respondent.
            window.DARISOtherSpecify?.syncAll(document.getElementById('updateModalOverlay') || document);
        };
        respondentType?.addEventListener('change', syncRespondentTypeFields);
        respondentCollege?.addEventListener('change', () => syncRespondentPrograms());
        syncRespondentTypeFields();
        syncRespondentPrograms(respondentCourse?.value || '');
        const syncUpdateFields = () => {
            const isRespondentUpdate = updateType?.value === 'additional_details';
            const isOtherUpdate = updateType?.value === 'other';
            document.getElementById('updateModalOverlay')?.classList.toggle('is-respondent-update', isRespondentUpdate);
            if (updateTypeOtherWrap) updateTypeOtherWrap.hidden = !isOtherUpdate;
            if (updateTypeOther) {
                updateTypeOther.disabled = !isOtherUpdate;
                updateTypeOther.required = isOtherUpdate;
                if (!isOtherUpdate) updateTypeOther.value = '';
            }
            if (respondentFields) respondentFields.hidden = !isRespondentUpdate;
            if (standardFields) standardFields.hidden = isRespondentUpdate;
            if (respondentId) respondentId.required = isRespondentUpdate;
            if (detailsField) detailsField.required = !isRespondentUpdate;
            const submitButton = document.getElementById('submitCaseUpdate');
            const submitLabel = document.getElementById('submitCaseUpdateLabel');
            if (submitButton && submitLabel) {
                submitLabel.textContent = isRespondentUpdate ? 'Save Changes' : 'Add Case Update';
                submitButton.dataset.swalConfirm = isRespondentUpdate
                    ? {!! json_encode('Update this respondent\'s details? They will be applied immediately.', $jsonEncodeFlags) !!}
                    : {!! json_encode(in_array($viewerRoleKey, ['head-of-sdru', 'sdru-head'], true)
                        ? 'Add this case update? It will be recorded immediately.'
                        : 'Submit this case update for head approval?', $jsonEncodeFlags) !!};
            }
        };
        updateType?.addEventListener('change', syncUpdateFields);
        syncUpdateFields();

        const respondentFieldMap = {
            respondent_name: 'full_name',
            respondent_type_other: 'respondent_type_other',
            respondent_age: 'age',
            respondent_gender: 'gender',
            respondent_student_no: 'student_no',
            respondent_employee_no: 'employee_no',
            respondent_college: 'college',
            respondent_position: 'position',
            respondent_department: 'office_department',
            respondent_affiliation: 'affiliation',
            respondent_contact: 'contact_info',
            respondent_email: 'email',
            respondent_address: 'address',
            respondent_details: 'details'
        };
        const setRespondentField = (name, value) => {
            const field = document.querySelector('[name="' + name + '"]');
            if (field) field.value = value ?? '';
        };
        const splitCourseYear = value => {
            const parts = String(value || '').split('|').map(part => part.trim());
            return { course: parts[0] || '', section: parts[1] || '' };
        };
        const clearRespondentFields = () => {
            if (respondentType) respondentType.value = '';
            syncRespondentTypeFields();
            Object.keys(respondentFieldMap).forEach(name => setRespondentField(name, ''));
            syncRespondentPrograms();
            setRespondentField('respondent_section', '');
        let linkedAccountField = document.querySelector('[name="respondent_linked_account_id"]');
            if (linkedAccountField) linkedAccountField.value = '';
            const studentResults = document.querySelector('[data-student-results]');
            if (studentResults) studentResults.innerHTML = '';
        };
        const fillRespondentFields = () => {
            const selectedId = respondentId ? parseInt(respondentId.value, 10) : 0;
            const selectedOption = respondentId?.selectedOptions?.[0];
            let data = selectedId ? caseRespondents.find(r => r.respondent_id === selectedId) : null;
            if (!data && selectedOption?.dataset.respondent) {
                try {
                    data = JSON.parse(selectedOption.dataset.respondent);
                } catch (error) {}
            }
            if (!data) {
                clearRespondentFields();
                return;
            }
            if (respondentType) respondentType.value = data.respondent_type;
            syncRespondentTypeFields();
            Object.entries(respondentFieldMap).forEach(([name, key]) => setRespondentField(name, data[key]));
            const { course, section } = splitCourseYear(data.course_year);
            syncRespondentPrograms(course);
            setRespondentField('respondent_section', section);
        };
        respondentId?.addEventListener('change', () => {
            if (linkedAccountField) linkedAccountField.value = '';
            if (studentResultsBox) studentResultsBox.innerHTML = '';
            fillRespondentFields();
        });
        fillRespondentFields();

        const studentLookupUrl = {!! json_encode(route('api.student_lookup'), $jsonEncodeFlags) !!};
        let studentLookupBtn = document.querySelector('[data-find-student]');
        let studentResultsBox = document.querySelector('[data-student-results]');
        let studentNumberField = document.querySelector('[name="respondent_student_no"]');
        let linkedAccountField = document.querySelector('[name="respondent_linked_account_id"]');

        const renderStudentResults = accounts => {
            if (!studentResultsBox) return;
            studentResultsBox.innerHTML = '';
            if (!accounts.length) {
                const empty = document.createElement('div');
                empty.className = 'find-hint';
                empty.textContent = 'No student account found for this Student Number.';
                studentResultsBox.appendChild(empty);
                return;
            }
            accounts.forEach(account => {
                const card = document.createElement('div');
                card.className = 'find-student-card';

                const meta = document.createElement('div');
                meta.className = 'find-student-meta';
                const name = document.createElement('strong');
                name.textContent = account.full_name || 'Unnamed Student';
                const sub = document.createElement('span');
                sub.textContent = [account.student_number, account.college, account.course].filter(Boolean).join(' · ');
                meta.appendChild(name);
                meta.appendChild(sub);

                const select = document.createElement('button');
                select.type = 'button';
                select.className = 'btn btn-secondary btn-find-student';
                select.textContent = 'Select Student';
                select.addEventListener('click', () => {
                    setRespondentField('respondent_name', account.full_name || '');
                    setRespondentField('respondent_student_no', account.student_number);
                    setRespondentField('respondent_college', account.college);
                    syncRespondentPrograms(account.course);
                    setRespondentField('respondent_section', account.section);
                    setRespondentField('respondent_contact', account.phone_number);
                    setRespondentField('respondent_email', account.email);
                    setRespondentField('respondent_address', account.address);
                    if (account.gender === 'Male' || account.gender === 'Female') {
                        setRespondentField('respondent_gender', account.gender);
                    }
                    if (Number.isFinite(account.age) && account.age > 0) {
                        setRespondentField('respondent_age', String(account.age));
                    }
                    if (linkedAccountField) linkedAccountField.value = String(account.account_id);
                    if (studentResultsBox) {
                        studentResultsBox.innerHTML = '';
                        const selected = document.createElement('div');
                        selected.className = 'find-hint';
                        selected.textContent = 'Selected student account: ' + (account.full_name || '') + ' (' + account.student_number + '). The fields remain editable.';
                        studentResultsBox.appendChild(selected);
                    }
                });

                card.appendChild(meta);
                card.appendChild(select);
                studentResultsBox.appendChild(card);
            });
        };

        studentNumberField?.addEventListener('input', () => {
            if (linkedAccountField) linkedAccountField.value = '';
            if (studentResultsBox) studentResultsBox.innerHTML = '';
        });

        studentLookupBtn?.addEventListener('click', async () => {
            const query = (studentNumberField?.value || '').trim();
            if (!studentResultsBox) return;
            studentResultsBox.innerHTML = '';
            if (!query) {
                const hint = document.createElement('div');
                hint.className = 'find-hint';
                hint.textContent = 'Enter a student number to search first.';
                studentResultsBox.appendChild(hint);
                return;
            }
            if (linkedAccountField) linkedAccountField.value = '';
            const hint = document.createElement('div');
            hint.className = 'find-hint';
            hint.textContent = 'Searching…';
            studentResultsBox.appendChild(hint);
            try {
                const response = await fetch(studentLookupUrl + '?student_number=' + encodeURIComponent(query), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                const data = await response.json();
                if (!data.success) throw new Error(data.message || 'Search failed.');
                renderStudentResults(data.accounts || []);
            } catch (error) {
                studentResultsBox.innerHTML = '';
                const failed = document.createElement('div');
                failed.className = 'find-hint';
                failed.textContent = error.message || 'Unable to search for student accounts.';
                studentResultsBox.appendChild(failed);
            }
        });

        respondentType?.addEventListener('change', () => {
            if (linkedAccountField) linkedAccountField.value = '';
            if (studentResultsBox) studentResultsBox.innerHTML = '';
        });

        document.getElementById('updateModalOverlay')?.setAttribute('data-case-update-bound', 'true');

        const bindCaseUpdateModal = () => {
            const modal = document.getElementById('updateModalOverlay');
            if (!modal || modal.dataset.caseUpdateBound === 'true') return;
            modal.dataset.caseUpdateBound = 'true';
            updateType = document.getElementById('caseUpdateType');
            updateTypeOtherWrap = document.getElementById('caseUpdateTypeOtherWrap');
            updateTypeOther = document.getElementById('caseUpdateTypeOther');
            respondentFields = document.getElementById('respondentUpdateFields');
            standardFields = document.getElementById('standardCaseUpdateFields');
            respondentId = document.getElementById('respondentId');
            respondentType = modal.querySelector('[name="respondent_type"]');
            detailsField = document.getElementById('caseUpdateDetails');
            respondentCollege = modal.querySelector('[data-respondent-college]');
            respondentCourse = modal.querySelector('[data-respondent-course]');
            respondentInfoTitle = modal.querySelector('[data-respondent-info-title]');
            studentLookupBtn = modal.querySelector('[data-find-student]');
            studentResultsBox = modal.querySelector('[data-student-results]');
            studentNumberField = modal.querySelector('[name="respondent_student_no"]');
            linkedAccountField = modal.querySelector('[name="respondent_linked_account_id"]');

            updateType?.addEventListener('change', syncUpdateFields);
            respondentType?.addEventListener('change', syncRespondentTypeFields);
            respondentCollege?.addEventListener('change', () => syncRespondentPrograms());
            respondentId?.addEventListener('change', () => {
                if (linkedAccountField) linkedAccountField.value = '';
                if (studentResultsBox) studentResultsBox.innerHTML = '';
                fillRespondentFields();
            });
            studentNumberField?.addEventListener('input', () => {
                if (linkedAccountField) linkedAccountField.value = '';
                if (studentResultsBox) studentResultsBox.innerHTML = '';
            });
            syncRespondentPrograms(respondentCourse?.value || '');
            studentLookupBtn?.addEventListener('click', async () => {
                const query = (studentNumberField?.value || '').trim();
                if (!studentResultsBox) return;
                studentResultsBox.innerHTML = '';
                if (!query) {
                    const hint = document.createElement('div');
                    hint.className = 'find-hint';
                    hint.textContent = 'Enter a student number to search first.';
                    studentResultsBox.appendChild(hint);
                    return;
                }
                if (linkedAccountField) linkedAccountField.value = '';
                const hint = document.createElement('div');
                hint.className = 'find-hint';
                hint.textContent = 'Searching…';
                studentResultsBox.appendChild(hint);
                try {
                    const response = await fetch(studentLookupUrl + '?student_number=' + encodeURIComponent(query), {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    const data = await response.json();
                    if (!data.success) throw new Error(data.message || 'Search failed.');
                    renderStudentResults(data.accounts || []);
                } catch (error) {
                    studentResultsBox.innerHTML = '';
                    const failed = document.createElement('div');
                    failed.className = 'find-hint';
                    failed.textContent = error.message || 'Unable to search for student accounts.';
                    studentResultsBox.appendChild(failed);
                }
            });
            syncRespondentTypeFields();
            syncUpdateFields();
            fillRespondentFields();
        };
        document.addEventListener('daris:ajax-success', bindCaseUpdateModal);

        document.addEventListener('click', event => {
            const button = event.target.closest('[data-direct-case-action]');
            if (!button) return;
            const form = button.form;
            const action = button.value;
            const required = Array.from(form?.querySelectorAll('[required]') || []);
            const missing = required.find(control => !control.checkValidity());
            if (!missing) return;
            event.preventDefault();
            event.stopImmediatePropagation();
            let title = 'Required Information Missing';
            let text = 'Please complete the required information before saving.';
            if (action === 'reformation_report_upload' && missing.type === 'file') {
                title = 'Report Required';
                text = 'Please select a reformation report to upload.';
            } else if (action === 'case_update') {
                title = 'Update Required';
                text = missing.name === 'details' ? 'Please enter the case update before saving.' : 'Please select the case update type before saving.';
            } else if (action === 'reformation_activity') {
                title = 'Reformation Information Required';
                text = 'Please complete the activity, progress status, and observations before saving.';
            }
            window.DARISAlert?.toast('warning', title, text);
            missing.scrollIntoView?.({ behavior: 'smooth', block: 'center' });
            window.setTimeout(() => missing.focus?.(), 180);
        });

        document.addEventListener('click', event => {
            const button = event.target.closest('[data-swal-confirm], [data-swal-action]');
            if (!button) return;
            event.preventDefault();
            // The clicked button's own action first: one form can hold several case_action buttons (e.g. Resolve and Archive/Unarchive).
            const action = button.dataset.swalAction || (button.name === 'case_action' ? button.value : '') || button.form?.querySelector('[name="case_action"]')?.value || button.value || '';
            const caseNumber = {!! json_encode((string) ($case['case_number'] ?? 'this case'), $jsonEncodeFlags) !!};
            const selectedCoordinator = button.form?.querySelector('select[name="coordinator_account_id"], select[name="reformation_coordinator_account_id"]')?.selectedOptions?.[0]?.textContent?.trim();
            const actionCopy = {
                reject: ['Reject this complaint?', 'The complaint will be rejected and the complainant will be notified.'],
                return: ['Return complaint for revision?', 'The complainant will be notified and asked to revise the selected information.'],
                assign: ['Assign this case' + (selectedCoordinator ? ` to ${selectedCoordinator}` : '') + '?', 'The selected discipline coordinator will become responsible for handling ' + caseNumber + '.'],
                assign_reformation: ['Assign this Reformation Coordinator?', 'The selected coordinator will become responsible for the reformation stage of ' + caseNumber + '.'],
                classify: ['Save this case classification?', 'The selected classification will be recorded for ' + caseNumber + '.'],
                resolve: ['Resolve this case?', caseNumber + ' will be marked as resolved.'],
                reopen: ['Reopen this case?', caseNumber + ' will return to Under Investigation.'],
                archive: ['Archive this case?', caseNumber + ' will be moved to Archived Cases.'],
                unarchive: ['Restore this case?', caseNumber + ' will return to active cases with its previous status.'],
                escalate: ['Escalate this case?', caseNumber + ' will be marked as escalated and most case actions will be locked.'],
                withdraw_escalation: ['Withdraw this escalation?', caseNumber + ' will return to Under Investigation.'],
                reformation_completed: ['Submit reformation for approval?', 'The completed reformation activities and report will be submitted to the SDRU head for review and approval.'],
                start_investigation: ['Start Investigation?', 'The case status will change to Under Investigation, and Add Case Update and Forward will become available.'],
                reformation_start: ['Start Reformation?', 'This confirms that you reviewed the referral and are beginning the reformation process.'],
                reformation_report_submit: ['Forward Reformation Report?', 'The report is sent to the SDRU Head for approval and the case becomes Awaiting Reformation Approval.'],
                reformation_closure: ['Request Case Closure?', 'The SDRU Head must approve this final closure request before reformation is completed.'],
                forward_counter_statement: ['Forward Counter-Statement?', 'The permitted counter-statement information will be shared with the complainant.'],
                request_counter_revision: ['Return Counter-Statement for Revision?', 'The respondent will be asked to revise the submitted counter-statement.'],
                proceed_counter_statement: ['Continue Investigation?', 'Continue the investigation using the submitted counter-statement?'],
                resend_respondent_invite: ['Resend Invitation?', button.dataset.swalConfirm],
                link_respondent_account: ['Send Invitation?', 'A case-specific invitation will be sent to the Student account matching '
                    + (button.form?.querySelector('[name="account_search"]')?.value.trim() || 'your search')
                    + '. It is linked only after the student opens the link and verifies the invited email.'],
                create_respondent_account: ['Send Case Invitation?', 'A secure invitation will be sent to '
                    + (button.form?.querySelector('[name="account_email"]')?.value.trim() || 'this respondent')
                    + '. No account will be created. The link is valid for {{ \App\Models\CaseRecord::INVITATION_VALID_HOURS }} hours.'],
                reformation_activity: ['Record this reformation session?', 'The session details, attendance, and notes will be added to the reformation record.'],
                reformation_report_upload: ['Upload Reformation Report?', 'The selected report will become part of the case record.'],
                case_update: ['Add this Case Update?', 'The update will be added without changing the current case status.'],
                forward_to_respondents: ['Forward Case to Respondent?', 'The selected case information will be shared with the selected respondent recipients.'],
            };
            const classificationNeedsApproval = action === 'classify' && button.dataset.classificationApproval === 'true';
            const copy = classificationNeedsApproval
                ? ['Submit this classification for Head approval?', 'The case classification will not change until the SDRU Head approves this request.']
                : actionCopy[action];
            const topNotice = (icon, title, text, focusTarget) => {
                const options = { toast: true, position: 'top', icon, title, text, timer: 5200, timerProgressBar: true, showConfirmButton: false, showCloseButton: true, backdrop: false };
                (window.DARISAlert?.toast(icon, title, text) || Swal.fire(options));
                if (focusTarget) {
                    focusTarget.scrollIntoView?.({ behavior: 'smooth', block: 'center' });
                    window.setTimeout(() => focusTarget.focus?.(), 180);
                }
            };

            if (action === 'classify') {
                const classification = button.form?.querySelector('[name="classification"]');
                const other = button.form?.querySelector('[name="classification_other"]');
                if (!classification?.value) {
                    topNotice('warning', 'Classification Required', 'Please select a classification before saving.', classification);
                    return;
                }
                if (classification.value === 'Others' && !other?.value.trim()) {
                    topNotice('warning', 'Classification Required', 'Please specify the case classification before saving.', other);
                    return;
                }
                button.dataset.sicmsProcessingModal = 'true';
            }

            // On the full case page, collect the required decision detail in a
            // focused dialog before continuing with the normal confirmation and
            // Head-approval request. The coordinator Actions menu already opens
            // the complete original form, so it keeps its existing popup.
            if (!button.form?.dataset.coordinatorTableActionForm && action === 'resolve') {
                const outcome = button.form?.querySelector('[name="outcome"]');
                if (outcome && !outcome.value.trim()) {
                    (window.DARISAlert?.fire({
                        icon: 'question',
                        title: 'Resolve Case',
                        input: 'textarea',
                        inputLabel: 'Resolution outcome / reason',
                        inputPlaceholder: 'Explain why this case is being resolved and record the final outcome.',
                        inputAttributes: { 'aria-label': 'Resolution outcome or reason' },
                        showCancelButton: true,
                        confirmButtonText: 'Continue',
                        cancelButtonText: 'Cancel',
                        reverseButtons: true,
                        allowOutsideClick: false,
                        inputValidator: value => value.trim() ? undefined : 'Please provide the resolution outcome or reason.'
                    }) || Swal.fire({ input: 'textarea' })).then(result => {
                        if (!result.isConfirmed) return;
                        outcome.value = result.value.trim();
                        button.click();
                    });
                    return;
                }
            }

            if (!button.form?.dataset.coordinatorTableActionForm && action === 'escalate') {
                const remarks = button.form?.querySelector('[name="remarks"]');
                if (remarks && !remarks.value.trim()) {
                    (window.DARISAlert?.fire({
                        icon: 'warning',
                        title: 'Escalate Case',
                        input: 'textarea',
                        inputLabel: 'Reason for escalation',
                        inputPlaceholder: 'Explain why this case is being escalated.',
                        inputAttributes: { 'aria-label': 'Reason for escalation' },
                        showCancelButton: true,
                        confirmButtonText: 'Continue',
                        cancelButtonText: 'Cancel',
                        reverseButtons: true,
                        allowOutsideClick: false,
                        inputValidator: value => value.trim() ? undefined : 'Please provide the reason for escalation.'
                    }) || Swal.fire({ input: 'textarea' })).then(result => {
                        if (!result.isConfirmed) return;
                        remarks.value = result.value.trim();
                        button.click();
                    });
                    return;
                }
            }

            // Returning / rejecting an approval request requires review remarks
            // (enforced by the server too): flag the note field inline instead
            // of submitting. The error clears as soon as the note is typed.
            if (action === 'approval_decision') {
                const reviewRemarks = button.form?.querySelector('[name="review_remarks"]');
                const remarksError = button.form?.querySelector('.approval-remarks-error');
                const clearRemarksError = () => {
                    reviewRemarks?.classList.remove('is-invalid');
                    reviewRemarks?.removeAttribute('aria-invalid');
                    if (remarksError) remarksError.hidden = true;
                };
                clearRemarksError();
                if (button.value === 'reject' && reviewRemarks && !reviewRemarks.value.trim()) {
                    reviewRemarks.classList.add('is-invalid');
                    reviewRemarks.setAttribute('aria-invalid', 'true');
                    if (remarksError) remarksError.hidden = false;
                    if (!reviewRemarks.dataset.remarksWired) {
                        reviewRemarks.dataset.remarksWired = 'true';
                        reviewRemarks.addEventListener('input', () => {
                            if (reviewRemarks.value.trim()) clearRemarksError();
                        });
                    }
                    reviewRemarks.scrollIntoView?.({ behavior: 'smooth', block: 'center' });
                    window.setTimeout(() => reviewRemarks.focus(), 180);
                    return;
                }
            }

            if (action === 'return') {
                const selectedAreas = button.form?.querySelectorAll('[name="revision_fields[]"]:checked') || [];
                const instructions = button.form?.querySelector('[name="remarks"]');
                if (!selectedAreas.length) {
                    topNotice('warning', 'Select Revision Area', 'Please select at least one part of the complaint that needs revision.', button.form?.querySelector('[name="revision_fields[]"]'));
                    return;
                }
                if (!instructions?.value.trim()) {
                    topNotice('warning', 'Revision Instructions Required', 'Please explain what the complainant needs to revise.', instructions);
                    return;
                }
            }

            if (action === 'assign' || action === 'assign_reformation') {
                const coordinator = button.form?.querySelector('select[name="coordinator_account_id"], select[name="reformation_coordinator_account_id"]');
                if (!coordinator?.value) {
                    topNotice('warning', 'Coordinator Required', 'Please select a coordinator before assigning this case.', coordinator);
                    return;
                }
            }
            if (action === 'resolve') {
                const outcome = button.form?.querySelector('[name="outcome"]');
                if (!outcome?.value.trim()) {
                    topNotice('warning', 'Case Outcome Required', 'Please record the case outcome before marking the case as resolved.', outcome);
                    return;
                }
            }
            if (action === 'forward_to_respondents') {
                const linkedRecipients = button.form?.querySelectorAll('[name="respondent_ids[]"]:checked') || [];
                if (!linkedRecipients.length) {
                    topNotice('warning', 'Verified Student Required', 'Only students who have verified their case invitation can receive case information.', linkedRecipients[0]);
                    return;
                }
            }
            const firstMissingRequired = Array.from(button.form?.querySelectorAll('[required]') || [])
                .find(control => !control.checkValidity());
            if (firstMissingRequired) {
                const label = button.form?.querySelector(`label[for="${firstMissingRequired.id}"]`)?.textContent?.replace('*', '').trim();
                topNotice('warning', 'Required Information Missing', `Please complete ${label || 'the required information'} before continuing.`, firstMissingRequired);
                return;
            }
            let config = {
                icon: 'question',
                title: copy?.[0] || button.dataset.confirmTitle || 'Confirm this action?',
                text: copy?.[1] || button.dataset.swalConfirm,
                showCancelButton: true,
                confirmButtonText: button.dataset.confirmButton || 'Continue',
                cancelButtonText: 'Cancel',
                reverseButtons: true,
                allowOutsideClick: false
            };

            if (action === 'reject') {
                const remarksField = button.form?.querySelector('[name="remarks"]');
                const remarks = (remarksField?.value || '').trim();
                if (!remarks) {
                    topNotice('warning', 'Reason Required', 'Please provide a reason for rejecting this complaint.', remarksField);
                    return;
                }
                config.title = 'Reject Complaint?';
                config.text = 'Are you sure you want to reject this complaint? The complainant will receive the reason you provided.';
                config.icon = 'warning';
                config.confirmButtonText = 'Yes, Reject Complaint';
                config.confirmButtonColor = '#c0392b';
            } else if (action === 'approval_decision') {
                const approving = button.value === 'approve';
                config.icon = approving ? 'question' : 'warning';
                config.confirmButtonText = button.dataset.confirmButton || (approving ? 'Yes, Approve Action' : 'Yes, Return Action');
                if (!approving) {
                    config.customClass = {
                        confirmButton: 'dar-is-swal-button dar-is-swal-danger'
                    };
                }
            } else if (action === 'archive') {
                config.icon = 'warning';
                config.confirmButtonText = 'Yes, archive';
                config.confirmButtonColor = '#9a6b00';
            } else if (action === 'unarchive') {
                config.icon = 'warning';
                config.confirmButtonText = 'Yes, unarchive';
                config.confirmButtonColor = '#9a6b00';
            } else if (action === 'reopen') {
                config.icon = 'warning';
                config.confirmButtonText = 'Yes, unresolve';
            } else if (action === 'return') {
                config.icon = 'warning';
                config.title = 'Return Complaint for Revision?';
                config.text = 'Are you sure you want to return this complaint to the complainant for revision? The revision instructions will be included.';
                config.confirmButtonText = 'Yes, Return for Revision';
                config.confirmButtonColor = '#b8860b';
            } else if (action === 'assign') {
                config.confirmButtonText = 'Yes, assign';
            } else if (action === 'classify') {
                config.confirmButtonText = classificationNeedsApproval ? 'Submit for approval' : 'Yes, save';
            } else if (action === 'resolve') {
                config.confirmButtonText = 'Yes, resolve';
                config.confirmButtonColor = '#157000';
            } else if (action === 'escalate') {
                const escalateRemarksField = button.form?.querySelector('[name="remarks"]');
                const escalateRemarks = (escalateRemarksField?.value || '').trim();
                if (!escalateRemarks) {
                    topNotice('warning', 'Escalation Reason Required', 'Please provide the reason for escalating this case.', escalateRemarksField);
                    return;
                }
                config.icon = 'warning';
                config.confirmButtonText = 'Yes, escalate';
                config.confirmButtonColor = '#c2410c';
            } else if (action === 'withdraw_escalation') {
                config.icon = 'warning';
                config.confirmButtonText = 'Yes, withdraw';
            }

            (window.DARISAlert?.fire(config) || Swal.fire(config)).then(result => {
                if (!result.isConfirmed) return;

                if (action === 'archive') {
                    const originalButtonHtml = button.innerHTML;
                    button.disabled = true;
                    button.setAttribute('aria-busy', 'true');
                    button.innerHTML = '<span class="sicms-processing-spinner" aria-hidden="true"></span> Archiving case...';
                    window.DARISAlert?.processing('Archiving Case...');
                    const fd = new FormData(button.form);
                    if (button.name) fd.set(button.name, button.value);
                    fetch(button.form.action, {
                        method: 'POST',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        body: fd,
                        credentials: 'same-origin'
                    })
                        .then(async response => {
                            const contentType = response.headers.get('content-type') || '';
                            if (contentType.includes('application/json')) {
                                const data = await response.json();
                                if (data && data.success) {
                                    window.DARISAlert?.closeProcessing?.();
                                    window.DARISAlert?.toast('success', 'Case Archived', `Case ${data.case_number || caseNumber} has been archived successfully.`);
                                    window.setTimeout(() => { window.location.href = archivedUrl; }, 1300);
                                    return;
                                }
                                const errors = Array.isArray(data?.errors) ? data.errors.join(' ') : (data?.message || 'Please try again.');
                                throw new Error(errors);
                            }

                            if (!response.ok) throw new Error('The case action could not be completed.');
                            const html = await response.text();
                            const parsed = new DOMParser().parseFromString(html, 'text/html');
                            const flash = parsed.querySelector('.alert-success, .alert-error, .alert-danger');
                            if (flash?.matches('.alert-error, .alert-danger')) {
                                throw new Error(flash.textContent.trim() || 'The case action could not be completed.');
                            }
                            if (flash) {
                                window.location.reload();
                                return;
                            }
                            throw new Error('The case action returned an unexpected response.');
                        })
                        .catch(error => {
                            window.DARISAlert?.closeProcessing?.();
                            window.DARISAlert?.toast('error', 'Unable to Archive Case', error.message || 'The case was not archived. Please try again.', { timer: 7000 });
                            button.disabled = false;
                            button.removeAttribute('aria-busy');
                            button.innerHTML = originalButtonHtml;
                        });
                } else {
                    const processingLabels = {
                        approval_decision: 'Processing approval...',
                        reject: 'Rejecting complaint...', return: 'Returning complaint...', assign: 'Assigning coordinator...',
                        assign_reformation: 'Assigning coordinator...', classify: 'Updating classification...', resolve: 'Resolving case...',
                        reopen: 'Reopening case...', archive: 'Archiving case...', unarchive: 'Restoring case...',
                        escalate: 'Escalating case...', withdraw_escalation: 'Withdrawing escalation...',
                        reformation_completed: 'Submitting for approval...', forward_counter_statement: 'Forwarding statement...',
                        start_investigation: 'Starting investigation...', reformation_start: 'Starting reformation...', reformation_report_submit: 'Forwarding report...', reformation_closure: 'Requesting closure...',
                        request_counter_revision: 'Returning statement...', proceed_counter_statement: 'Continuing Investigation...',
                        reformation_activity: 'Recording reformation session...', reformation_report_upload: 'Uploading report...',
                        case_update: 'Saving case update...', forward_to_respondents: 'Forwarding case...',
                        resend_respondent_invite: 'Sending invitation...', create_respondent_account: 'Sending invitation...', link_respondent_account: 'Sending invitation...'
                    };
                    if (!button.dataset.sicmsProcessingLabel) button.dataset.sicmsProcessingLabel = processingLabels[action] || 'Processing...';
                    button.dataset.sicmsProcessingModal = 'true';
                    button.form.requestSubmit(button);
                }
            });
        });

        document.addEventListener('keydown', event => {
            if (event.key !== 'Enter' || event.defaultPrevented) return;
            const control = event.target;
            if (control instanceof HTMLTextAreaElement) return;
            const form = control instanceof HTMLFormElement ? control : control.closest('form');
            const submitter = control.closest('button[type="submit"], input[type="submit"]')
                || form?.querySelector('button[type="submit"][data-swal-confirm], input[type="submit"][data-swal-confirm]');
            if (!submitter?.dataset.swalConfirm) return;
            event.preventDefault();
            submitter.click();
        });

        const modalOverlays = {
            openReturnModal: 'returnModalOverlay',
            openAssignModal: 'assignModalOverlay',
            openAssignReformationModal: 'assignReformationModalOverlay',
            openReformationActivityModal: 'reformationActivityModalOverlay',
            openReformationReportModal: 'reformationReportModalOverlay',
            openReformationPdfModal: 'reformationPdfModalOverlay',
            openRespondentChatModal: 'respondentChatModalOverlay',
            openUpdateModal: 'updateModalOverlay',
            openForwardModal: 'forwardModalOverlay',
        };

        // Add Reformation Session: show "Schedule Next Session" only while another session is needed.
        const syncNextSessionFields = () => {
            const fields = document.getElementById('nextSessionFields');
            const status = document.getElementById('progressStatus');
            const input = document.getElementById('nextSessionDate');
            if (!fields || !status || !input) return;
            const needed = (fields.dataset.nextSessionStatuses || '').split(',').includes(status.value);
            fields.hidden = !needed;
            input.disabled = !needed;
            if (!needed) input.value = '';
        };
        document.addEventListener('change', event => { if (event.target?.id === 'progressStatus') syncNextSessionFields(); });
        document.addEventListener('reset', event => { if (event.target?.contains?.(document.getElementById('progressStatus'))) setTimeout(syncNextSessionFields); }, true);
        syncNextSessionFields();

        const setModalOpen = (overlayId, open) => {
            const overlay = document.getElementById(overlayId);
            if (!overlay) return;
            if (open && overlayId === 'reformationActivityModalOverlay') syncNextSessionFields();
            const wasOpen = overlay.classList.contains('open');
            overlay.classList.toggle('open', open);
            overlay.hidden = !open;
            if (wasOpen && !open && document.body.classList.contains('case-actions-workspace-embed')) {
                window.parent.postMessage({ type: 'daris:staff-case-action-dismiss' }, window.location.origin);
            }
            if (wasOpen && !open && document.body.classList.contains('reformation-workspace-embed')) {
                window.parent.postMessage({ type: 'daris:reformation-action-dismiss' }, window.location.origin);
            }
        };

        document.addEventListener('click', event => {
            const opener = event.target.closest('[id]');
            if (!opener || !modalOverlays[opener.id] || opener.disabled) return;
            setModalOpen(modalOverlays[opener.id], true);
        });

        document.addEventListener('click', event => {
            const opener = event.target.closest('[data-create-respondent-account]');
            if (!opener) return;
            const overlay = document.getElementById('createRespondentAccountModalOverlay');
            if (!overlay) return;
            const form = overlay.querySelector('form');
            form.reset();
            form.querySelector('#createAccountRespondentId').value = opener.dataset.respondentId || '';
            form.querySelector('#createAccountEmail').value = opener.dataset.email || '';
            overlay.querySelector('[data-create-account-name]').textContent = opener.dataset.fullName || 'this respondent';
            setModalOpen(overlay.id, true);
            window.setTimeout(() => form.querySelector('#createAccountEmail')?.focus(), 60);
        });

        document.addEventListener('click', event => {
            const opener = event.target.closest('[data-link-respondent-account]');
            if (!opener) return;
            const overlay = document.getElementById('linkRespondentAccountModalOverlay');
            if (!overlay) return;
            const form = overlay.querySelector('form');
            form.reset();
            form.querySelector('#linkAccountRespondentId').value = opener.dataset.respondentId || '';
            form.querySelector('#linkAccountSearch').value = opener.dataset.email || '';
            overlay.querySelector('[data-link-account-name]').textContent = opener.dataset.fullName || 'this respondent';
            overlay.querySelector('[data-link-account-email]').textContent = opener.dataset.email || 'none recorded';
            setModalOpen(overlay.id, true);
            window.setTimeout(() => form.querySelector('#linkAccountSearch')?.focus(), 60);
        });

        document.addEventListener('click', event => {
            const opener = event.target.closest('[data-identify-witness]');
            if (!opener) return;
            const overlay = document.getElementById('identifyWitnessModalOverlay');
            if (!overlay) return;
            const form = overlay.querySelector('form');
            form.reset();
            form.querySelector('#identifyWitnessId').value = opener.dataset.identifyWitness || '';
            const description = opener.closest('.list-item')?.querySelector('.person-identity-text');
            const descriptionBox = overlay.querySelector('#identifyWitnessDescription');
            descriptionBox.textContent = description ? 'Identifying description: ' + description.textContent.trim() : '';
            descriptionBox.hidden = !description;
            syncIdentifyWitnessType();
            setModalOpen(overlay.id, true);
        });

        function syncIdentifyWitnessType() {
            const overlay = document.getElementById('identifyWitnessModalOverlay');
            if (!overlay) return;
            const type = overlay.querySelector('#identifyWitnessType').value;
            overlay.querySelectorAll('[data-identify-types]').forEach(control => {
                const visible = control.dataset.identifyTypes.split(',').includes(type);
                control.hidden = !visible;
                control.disabled = !visible;
            });
        }
        document.getElementById('identifyWitnessType')?.addEventListener('change', syncIdentifyWitnessType);

        document.addEventListener('click', event => {
            const closer = event.target.closest('[data-close-modal]');
            if (!closer) return;
            const overlay = closer.closest('.case-modal-overlay');
            if (overlay) setModalOpen(overlay.id, false);
        });

        document.addEventListener('mousedown', event => {
            const overlay = event.target.closest('.case-modal-overlay');
            if (overlay && event.target === overlay) setModalOpen(overlay.id, false);
        });

        document.addEventListener('keydown', event => {
            if (event.key !== 'Escape') return;
            document.querySelectorAll('.case-modal-overlay.open').forEach(overlay => setModalOpen(overlay.id, false));
        });

        @if ($message)
        document.addEventListener('DOMContentLoaded', () => {
            const message = {!! json_encode((string) $message, $jsonEncodeFlags) !!};
            const messageKey = message.toLowerCase();
            const classificationAwaitingApproval = message === 'Case classification updated successfully! The changes are now awaiting approval from the Head of SDRU.';
            const approvalCompleted = message === 'Approved action executed successfully.';
            const approvalReturned = message === 'Approval request rejected. No case action was executed.'
                || message.startsWith('Reformation Report returned for revision.');
            const title = approvalCompleted ? 'Status Updated'
                : approvalReturned ? 'Action Returned'
                : classificationAwaitingApproval ? 'Case Classification Updated'
                : messageKey.includes('classification') ? 'Classification Saved'
                : messageKey.includes('rejected') ? 'Complaint Rejected'
                : messageKey.includes('revision') ? 'Returned for Revision'
                : messageKey.includes('assigned') ? 'Coordinator Assigned'
                : messageKey.includes('forward') ? 'Case Information Forwarded'
                : messageKey.includes('resolved') ? 'Case Resolved'
                : messageKey.includes('reopened') ? 'Case Reopened'
                : messageKey.includes('archiv') ? 'Case Record Updated'
                : messageKey.includes('report') ? 'Report Saved'
                : 'Case Updated';
            const detail = approvalCompleted
                ? {!! json_encode('The action was approved successfully. The case is now ' . case_status_label($caseStatus) . '.', $jsonEncodeFlags) !!}
                : approvalReturned ? 'The requested action was not approved and has been returned with your feedback.'
                : classificationAwaitingApproval ? message
                : messageKey.includes('classification')
                ? {!! json_encode('Classification has been set to “' . (string) ($case['case_classification'] ?? '') . '”.', $jsonEncodeFlags) !!}                : messageKey.includes('rejected') ? 'The complaint has been rejected successfully.'
                : messageKey.includes('revision') ? 'The complaint has been returned with the revision instructions.'
                : message;
            (window.DARISAlert?.toast('success', title, detail) || Swal.fire({ toast: true, position: 'top', icon: 'success', title, text: detail, timer: 4800, showConfirmButton: false, showCloseButton: true, backdrop: false }));
        }, { once: true });
        @elseif (!empty($errors))
        document.addEventListener('DOMContentLoaded', () => {
            const text = {!! json_encode(implode(' ', array_map('strval', $errors)), $jsonEncodeFlags) !!};
            (window.DARISAlert?.toast('error', 'Unable to Update Case', text, { timer: 7000 }) || Swal.fire({ toast: true, position: 'top', icon: 'error', title: 'Unable to Update Case', text, timer: 7000, showConfirmButton: false, showCloseButton: true, backdrop: false }));
        }, { once: true });
        @endif

        const syncClassification = () => {
            const caseClassification = document.getElementById('caseClassification');
            const caseClassificationOther = document.getElementById('caseClassificationOther');
            if (!caseClassification || !caseClassificationOther) return;
            const isOthers = caseClassification.value === 'Others';
            caseClassificationOther.hidden = false;
            const caseClassificationOtherField = caseClassificationOther.closest('[data-other-specify-field]');
            if (caseClassificationOtherField) caseClassificationOtherField.hidden = !isOthers || caseClassification.disabled;
            caseClassificationOther.disabled = caseClassification.disabled || !isOthers;
            caseClassificationOther.required = isOthers && !caseClassification.disabled;
        };

        document.addEventListener('change', event => {
            if (event.target.id === 'caseClassification') syncClassification();
        });
        document.addEventListener('daris:ajax-success', syncClassification);
        syncClassification();
    })();

    const statusSlugs = {
        'Submitted': 'pending-verification',
        'Pending Verification': 'pending-verification',
        'Verified': 'verified',
        'Under Investigation': 'under-investigation',
        'Returned for Revision': 'returned',
        'Rejected': 'rejected',
        'Rejected Complaint': 'rejected',
        'Resolved': 'resolved',
        'For Reformation': 'for-reformation',
        'Reformation in Progress': 'reformation-in-progress',
        'Awaiting Reformation Approval': 'awaiting-reformation-approval',
        'Reformation Completed': 'reformation-completed',
        'Escalated': 'escalated',
        'Archived': 'archived'
    };
    const statusIcons = {
        'Submitted': 'bi-hourglass-split',
        'Pending Verification': 'bi-hourglass-split',
        'Verified': 'bi-patch-check',
        'Under Investigation': 'bi-search',
        'Returned for Revision': 'bi-arrow-return-left',
        'Rejected': 'bi-x-circle',
        'Rejected Complaint': 'bi-x-circle',
        'Resolved': 'bi-check2-circle',
        'For Reformation': 'bi-hourglass-split',
        'Reformation in Progress': 'bi-arrow-repeat',
        'Awaiting Reformation Approval': 'bi-hourglass-split',
        'Reformation Completed': 'bi-patch-check',
        'Escalated': 'bi-arrow-up-circle',
        'Archived': 'bi-archive'
    };
    let statusPollTimer = null;

    const formatDbTime = raw => {
        const match = String(raw || '').match(/^(\d{4})-(\d{2})-(\d{2}) (\d{2}):(\d{2}):(\d{2})$/);
        if (!match) return '';
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        const year = match[1];
        const month = months[Number(match[2]) - 1];
        const day = Number(match[3]);
        let hour = Number(match[4]);
        const minute = match[5];
        const suffix = hour >= 12 ? 'PM' : 'AM';
        hour = hour % 12 || 12;
        return month + ' ' + String(day).padStart(2, '0') + ', ' + year + ' ' + String(hour).padStart(2, '0') + ':' + minute + ' ' + suffix;
    };

    const getStatusNodes = () => ({
        banner: document.getElementById('caseStatusBanner'),
        pill: document.getElementById('caseStatusPill'),
        updated: document.getElementById('caseStatusUpdated')
    });

    const applyStatus = (newStatus, updatedAt, statusLabel) => {
        const nodes = getStatusNodes();
        if (!nodes.banner || !nodes.pill) return;
        const slug = statusSlugs[newStatus] || 'under-investigation';
        nodes.pill.textContent = statusLabel || newStatus;
        const statusClass = newStatus === 'Submitted' ? 'pending-verification' : String(newStatus).toLowerCase().replace(/\s+/g, '-');
        nodes.pill.className = 'status-pill status-' + statusClass;
        nodes.banner.dataset.status = slug;
        const icon = nodes.banner.querySelector('.status-banner-badge i');
        if (icon && statusIcons[newStatus]) icon.className = 'bi ' + statusIcons[newStatus];
        if (updatedAt && nodes.updated) {
            const formatted = formatDbTime(updatedAt);
            if (formatted) nodes.updated.textContent = 'Updated ' + formatted;
        }
    };

    const pollStatus = async () => {
        const nodes = getStatusNodes();
        if (!nodes.banner || !nodes.pill) return;
        const endpoint = nodes.banner.dataset.statusEndpoint;
        const caseId = nodes.banner.dataset.caseId;
        if (!endpoint || !caseId) return;
        try {
            const response = await fetch(endpoint + '?id=' + encodeURIComponent(caseId), { credentials: 'same-origin' });
            if (!response.ok) return;
            const data = await response.json();
            if (!data.success) return;

            const newStatus = String(data.status || '').trim();
            const newLabel = String(data.status_label || newStatus).trim();
            if (newStatus && newLabel !== nodes.pill.textContent.trim()) {
                applyStatus(newStatus, data.updated_at, newLabel);
                nodes.banner.classList.remove('flash');
                void nodes.banner.offsetWidth;
                nodes.banner.classList.add('flash');
            } else if (newStatus) {
                applyStatus(newStatus, data.updated_at, newLabel);
            }
        } catch (error) {}
    };

    const initializeStatusPolling = () => {
        if (statusPollTimer) window.clearInterval(statusPollTimer);
        const nodes = getStatusNodes();
        if (!nodes.banner || !nodes.pill) return;
        statusPollTimer = window.setInterval(pollStatus, 5000);
    };

    document.addEventListener('daris:ajax-success', initializeStatusPolling);
    initializeStatusPolling();
    </script>
<script>
(() => {
    const who = document.getElementById('reformationWho');
    if (!who) return;
    const modal = who.closest('form');
    const sync = () => {
        const choice = modal.querySelector('input[name="reformation_needed"]:checked')?.value || '';
        const showComplainant = choice === 'complainant' || choice === 'both';
        const showRespondents = choice === 'respondent' || choice === 'both';
        modal.querySelector('[data-reformation-complainant]').hidden = !showComplainant;
        modal.querySelector('[data-reformation-respondents]').hidden = !showRespondents;
        modal.querySelectorAll('[name="reformation_respondents[]"]').forEach((box) => { box.disabled = !showRespondents; });
        const coordinator = modal.querySelector('[data-reformation-coordinator]');
        coordinator.hidden = choice === 'none';
        coordinator.querySelectorAll('select').forEach((select) => { select.disabled = choice === 'none'; select.required = choice !== 'none'; });
    };
    who.addEventListener('change', sync);
    modal.addEventListener('submit', (event) => {
        const choice = modal.querySelector('input[name="reformation_needed"]:checked')?.value || '';
        if ((choice === 'respondent' || choice === 'both') && !modal.querySelector('[name="reformation_respondents[]"]:checked')) {
            event.preventDefault();
            event.stopImmediatePropagation();
            window.DARISAlert?.toast?.('warning', 'Select respondents', 'Select at least one respondent who needs reformation.');
        }
    }, true);
    sync();
})();
</script>
@unless ($readOnlyDetails)
<script>
document.addEventListener('DOMContentLoaded', () => {
    const focus = new URLSearchParams(window.location.search).get('focus');
    if (!focus) return;
    const modalTriggers = { assign: 'openAssignModal', update: 'openUpdateModal', return: 'openReturnModal' };
    const trigger = modalTriggers[focus] ? document.getElementById(modalTriggers[focus]) : null;
    if (trigger && !trigger.disabled) {
        trigger.click();
        return;
    }
    const targets = {
        approval: '#case-approval-slot',
        classification: '#caseClassification',
        investigation: '[name="case_action"][value="start_investigation"]',
        investigation_progress: '#case-updates',
        overview: '#case-overview',
        resolution: '#case-outcome-slot',
        history: '#case-timeline',
        resolve: '[name="case_action"][value="resolve"]',
        escalate: '[name="case_action"][value="escalate"]',
        reject: '[name="case_action"][value="reject"]',
        archive: '[name="case_action"][value="archive"]',
        unarchive: '[name="case_action"][value="unarchive"]',
        reformation: '#openAssignReformationModal',
        reformation_progress: '#reformation-records-slot'
    };
    const target = document.querySelector(targets[focus] || '#case-actions');
    target?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    target?.focus?.({ preventScroll: true });
});
</script>
@endunless
</body>

</html>
