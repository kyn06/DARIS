<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track My Cases | DARIS</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261006b">
    <link rel="stylesheet" href="{{ asset('css/system.css') }}?v=20261018a">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v=20261016d">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { align-items: stretch; background: var(--bg-page, #f5f7f4); color: var(--text-primary, #172017); display: block; justify-content: flex-start; padding: 0; }
        .track-wrap { max-width: 100%; margin: 0 auto; padding: 24px; }
        .track-intro { align-items: center; display: flex; justify-content: space-between; gap: 16px; margin-bottom: 20px; }
        .track-intro h1 { color: var(--text-primary, #172017); font-size: 24px; margin: 0 0 4px; }
        .track-intro p { color: var(--text-muted, #637060); font-size: 13px; margin: 0; }
        .summary-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin-bottom: 18px; }
        .summary-card { align-items: center; background: var(--surface-primary, #fff); border: 1px solid var(--border-primary, #dce5da); border-radius: 8px; display: flex; gap: 12px; min-height: 88px; padding: 16px; box-shadow: var(--sicms-shadow, 0 4px 14px rgba(18,60,27,.06)); }
        .summary-icon { align-items: center; background: var(--surface-accent, #eaf5e8); border-radius: 8px; color: var(--accent, #167322); display: flex; font-size: 20px; height: 42px; justify-content: center; width: 42px; }
        .summary-label { color: var(--text-muted, #637060); font-size: 12px; font-weight: 700; }
        .summary-value { color: var(--text-primary, #172017); font-size: 24px; font-weight: 800; line-height: 1.1; margin-top: 3px; }
        .filter-panel { background: var(--surface-primary, #fff); border: 1px solid var(--border-primary, #dce5da); border-radius: 8px; display: grid; grid-template-columns: minmax(220px, 1fr) 190px 150px auto; gap: 12px; padding: 16px; margin-bottom: 18px; }
        .filter-actions { align-items: end; display: flex; gap: 8px; }
        .table-panel { background: var(--surface-primary, #fff); border: 1px solid var(--border-primary, #dce5da); border-radius: 8px; overflow: hidden; box-shadow: var(--sicms-shadow, 0 4px 14px rgba(18,60,27,.06)); }
        .table-scroll { overflow-x: auto; }
        .cases-table { border-collapse: collapse; min-width: 900px; width: 100%; }
        .cases-table th { background: var(--bg-sidebar, #123c1b); color: #fff; font-size: 12px; padding: 13px 14px; text-align: left; }
        .cases-table td { border-bottom: 1px solid var(--divider, #e6ece4); color: var(--text-primary, #263225); font-size: 13px; padding: 14px; vertical-align: middle; }
        .cases-table tbody tr:hover { background: var(--hover-bg, #f8fbf7); }
        .case-link { color: var(--accent, #146d20); font-weight: 800; text-decoration: none; }
        .status-pill { border-radius: 999px; display: inline-flex; font-size: 11px; font-weight: 800; padding: 6px 9px; white-space: nowrap; }
        .status-verified, .status-under-investigation { background: var(--status-info-bg, #e7f0ff); color: var(--status-info-text, #275ca8); }
        .status-pending-verification { background: var(--status-warning-bg, #fff5d8); color: var(--status-warning-text, #825e00); }
        .status-returned-for-revision { background: var(--status-warning-bg, #fff5d8); color: var(--status-warning-text, #825e00); }
        .status-resolved { background: var(--status-success-bg, #e5f6e3); color: var(--status-success-text, #157000); }
        .status-for-reformation, .status-reformation-in-progress, .status-awaiting-reformation-approval { background: var(--status-warning-bg, #fff4d6); color: var(--status-warning-text, #8a5a00); }
        .status-reformation-completed { background: var(--status-success-bg, #e1f6ef); color: var(--status-success-text, #087f5b); }
        .status-escalated { background: var(--status-warning-bg, #fdeee3); color: var(--status-warning-text, #c2410c); }
        .status-rejected { background: var(--status-danger-bg, #fff0ef); color: var(--status-danger-text, #a92c23); }
        .status-archived { background: var(--status-muted-bg, #edf0ed); color: var(--status-muted-text, #59635a); }
        .row-actions { display: flex; flex-wrap: wrap; gap: 7px; }
        .row-actions .btn { padding: 7px 10px; font-size: 12px; }
        .empty-state { padding: 52px 20px; text-align: center; }
        .empty-state i { color: var(--text-muted, #8eaa8a); font-size: 38px; }
        .empty-state h2 { color: var(--text-primary, #243123); font-size: 18px; margin: 10px 0 5px; }
        .empty-state p { color: var(--text-muted, #657164); font-size: 13px; margin: 0 0 16px; }
        .pagination { align-items: center; display: flex; justify-content: space-between; padding: 13px 16px; }
        .pagination-info { color: var(--text-muted, #657164); font-size: 12px; }
        .pagination-buttons { display: flex; gap: 5px; }
        .pagination-buttons button { min-width: 34px; }
        .loading { opacity: .55; pointer-events: none; }
        @media (max-width: 900px) { .summary-grid { grid-template-columns: repeat(2, 1fr); } .filter-panel { grid-template-columns: 1fr 1fr; } .filter-panel .field:first-child { grid-column: 1 / -1; } }
        @media (max-width: 560px) { .track-wrap { padding: 16px; } .track-intro { align-items: flex-start; flex-direction: column; } .summary-grid, .filter-panel { grid-template-columns: 1fr; } .filter-panel .field:first-child { grid-column: auto; } .filter-actions { align-items: stretch; } }        .sdru-remarks-line { color: var(--text-muted, #5f6f5c); font-size: 12px; line-height: 1.4; margin-top: 4px; max-width: 320px; overflow-wrap: anywhere; }
    </style>
</head>
<body>
<div class="dashboard-shell">
    @include('layouts.sidebar')
    <div class="app-content">
        @include('layouts.topbar', ['pageTitle' => 'Track My Cases'])
        <main class="track-wrap">
            @if ($successMessage)<div class="alert alert-success" role="status">{{ $successMessage }}</div>@endif
            <header class="track-intro">
                <div><h1>My Complaints</h1><p>Monitor the current status of complaints you have submitted.</p></div>
                <div class="row-actions">
                    <a class="btn btn-secondary" href="{{ route('complaints.link') }}" title="Track a complaint you filed in person, by letter, or by email at the SDRU office"><i class="bi bi-link-45deg"></i> Link a Complaint</a>
                    <a class="btn btn-primary" href="{{ route('complaints.create') }}"><i class="bi bi-plus-lg"></i> Submit Complaint</a>
                </div>
            </header>

            <section class="summary-grid" aria-label="Complaint summary">
                @foreach ([['total','Total Complaints','bi-folder2-open'],['submitted','Complaint Submitted','bi-send-check'],['verified','Verified','bi-patch-check'],['under_investigation','Under Investigation','bi-search'],['returned_for_revision','Returned for Revision','bi-pencil-square'],['resolved','Resolved','bi-check2-circle']] as [$key,$label,$icon])
                    <article class="summary-card"><span class="summary-icon"><i class="bi {{ $icon }}"></i></span><div><div class="summary-label">{{ $label }}</div><div class="summary-value" data-summary="{{ $key }}">{{ (int) $summary[$key] }}</div></div></article>
                @endforeach
            </section>

            <form class="filter-panel" id="caseFilters">
                <div class="field"><label for="search">Search complaints</label><div class="sicms-search"><i class="bi bi-search sicms-search-icon" aria-hidden="true"></i><input id="search" name="search" type="search" autocomplete="off" placeholder="Case number or classification"></div></div>
                <div class="field"><label for="status">Status</label><select id="status" name="status"><option value="">All Statuses</option>@foreach ($statuses as $status)<option value="{{ $status }}">{{ case_status_label($status, true) }}</option>@endforeach</select></div>
                <div class="field"><label for="year">Year</label><select id="year" name="year"><option value="">All Years</option>@foreach ($years as $year)<option value="{{ $year }}">{{ $year }}</option>@endforeach</select></div>
                <div class="filter-actions"><button class="btn btn-secondary" id="resetFilters" type="button"><i class="bi bi-arrow-counterclockwise"></i> Reset</button></div>
            </form>

            <section class="table-panel" id="caseResults" aria-live="polite">
                <div class="table-scroll"><table class="cases-table"><thead><tr><th>Case Number</th><th>Complainant Type</th><th>Classification</th><th>Date Submitted</th><th>Current Status</th><th>Last Updated</th><th>Actions</th></tr></thead><tbody id="caseRows"></tbody></table></div>
                <div class="empty-state" id="emptyState" hidden><i class="bi bi-folder2-open"></i><h2>No complaints found.</h2><p id="emptyMessage">You have not submitted any complaints yet. Click Submit Complaint to file your first complaint.</p><a class="btn btn-primary" href="{{ route('complaints.create') }}">Submit Complaint</a></div>
                <div class="pagination" id="pagination"><span class="pagination-info" id="paginationInfo"></span><div class="pagination-buttons" id="paginationButtons"></div></div>
            </section>

            @if (!empty($forwardedCases))
            <section class="table-panel" id="involvedCases" aria-label="Cases involving me">
                <div style="display:flex;align-items:center;gap:10px;padding:14px 16px 0">
                    <hr style="flex:1;border:none;border-top:1px solid #dce5da">
                    <h2 style="font-size:15px;color:#123c1b;margin:0;white-space:nowrap"><i class="bi bi-shield-shaded"></i> Cases Involving Me</h2>
                    <hr style="flex:1;border:none;border-top:1px solid #dce5da">
                </div>
                <p style="font-size:12px;padding:6px 16px 0;margin:0;color:#637060">Cases linked to your Student account through a verified invitation. Case details are available after the SDRU releases them.</p>
                <div class="table-scroll"><table class="cases-table"><thead><tr><th>Case Number</th><th>Classification</th><th>Date Filed</th><th>Current Status</th><th>Actions</th></tr></thead><tbody>
                    @foreach ($forwardedCases as $involvedCase)
                    <tr>
                        <td>@if (!empty($involvedCase['respondent_released_at']))<a class="case-link" href="{{ route('student.involved_case_show') }}?id={{ (int) $involvedCase['complaint_id'] }}">{{ $involvedCase['case_number'] }}</a>@else<strong>{{ $involvedCase['case_number'] }}</strong>@endif</td>
                        <td>@if (!empty($involvedCase['respondent_released_at'])){{ $involvedCase['case_classification'] }}@else<span class="muted">Awaiting release</span>@endif</td>
                        <td>{{ date('M d, Y', strtotime($involvedCase['submitted_at'])) }}</td>
                        <td><span class="status-pill status-{{ status_class($involvedCase['status']) }}">{{ case_status_label($involvedCase['status'], true) }}</span></td>
                        <td><div class="row-actions">@if (!empty($involvedCase['respondent_released_at']))<a class="btn btn-primary" href="{{ route('student.involved_case_show') }}?id={{ (int) $involvedCase['complaint_id'] }}"><i class="bi bi-eye"></i> Open Case</a>@else<span class="muted">Awaiting SDRU release</span>@endif</div></td>
                    </tr>
                    @endforeach
                </tbody></table></div>
            </section>
            @endif
        </main>
    </div>
    @php
$profileGateMode = 'auto';
    $blurTarget = '.app-content';
    $profileGateSettingsUrl = route('settings.index');
@endphp
@include('layouts.profile-gate')
</div>
<script>
    const initialCases = {!! json_encode(array_map('case_payload', $filteredCases), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!};
    const MY_CASES_URL = {!! json_encode(route('complaints.my_cases')) !!};
    const CASE_DETAILS_URL = {!! json_encode(route('complaints.case_details')) !!};
    const REVISION_URL = {!! json_encode(route('complaints.revise')) !!};
    const form = document.getElementById('caseFilters');
    const results = document.getElementById('caseResults');
    const rows = document.getElementById('caseRows');
    const emptyState = document.getElementById('emptyState');
    const pagination = document.getElementById('pagination');
    const paginationInfo = document.getElementById('paginationInfo');
    const paginationButtons = document.getElementById('paginationButtons');
    const perPage = 10;
    let cases = initialCases;
    let currentPage = 1;
    let debounceTimer;
    let caseRequest;

    const escapeHtml = value => String(value).replace(/[&<>'"]/g, character => ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[character]));
    const statusClass = status => status.toLowerCase().replaceAll(' ', '-');

    function render() {
        const totalPages = Math.max(1, Math.ceil(cases.length / perPage));
        currentPage = Math.min(currentPage, totalPages);
        const pageCases = cases.slice((currentPage - 1) * perPage, currentPage * perPage);
        rows.innerHTML = pageCases.map(item => `<tr><td><a class="case-link" href="${CASE_DETAILS_URL}?id=${item.id}">${escapeHtml(item.case_number)}</a></td><td>${escapeHtml(item.complainant_type)}</td><td>${escapeHtml(item.classification)}</td><td>${escapeHtml(item.submitted)}</td><td><span class="status-pill status-${escapeHtml(item.status_class || statusClass(item.status))}">${escapeHtml(item.status_label || item.status)}</span>${item.sdru_remarks ? `<div class="sdru-remarks-line"><strong>SDRU remarks:</strong> ${escapeHtml(item.sdru_remarks)}</div>` : ''}</td><td>${escapeHtml(item.updated)}</td><td><div class="row-actions">${item.status === 'Returned for Revision' ? '<a class="btn btn-secondary" href="' + REVISION_URL + '?id=' + item.id + '"><i class="bi bi-pencil-square"></i> Revise Complaint</a>' : ''}<a class="btn btn-primary" href="${CASE_DETAILS_URL}?id=${item.id}"><i class="bi bi-eye"></i> View Details</a></div></td></tr>`).join('');
        emptyState.hidden = cases.length > 0;
        const filtersActive = Boolean(document.getElementById('search').value || document.getElementById('status').value || document.getElementById('year').value);
        document.getElementById('emptyMessage').textContent = filtersActive
            ? 'No complaints match your current search or filters.'
            : 'You have not submitted any complaints yet. Click Submit Complaint to file your first complaint.';
        document.querySelector('.table-scroll').hidden = cases.length === 0;
        pagination.hidden = cases.length === 0;
        paginationInfo.textContent = cases.length ? `Page ${currentPage} of ${totalPages} Â· ${cases.length} complaint${cases.length === 1 ? '' : 's'}` : '';
        paginationButtons.replaceChildren();
        for (let page = 1; page <= totalPages; page++) {
            const button = document.createElement('button'); button.type = 'button'; button.className = `btn ${page === currentPage ? 'btn-primary' : 'btn-secondary'}`; button.textContent = page;
            button.addEventListener('click', () => { currentPage = page; render(); }); paginationButtons.appendChild(button);
        }
    }

    async function loadCases() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(async () => {
            results.classList.add('loading');
            try {
                caseRequest?.abort();
                caseRequest = new AbortController();
                const query = new URLSearchParams(new FormData(form)); query.set('ajax', '1');
                const response = await fetch(`${MY_CASES_URL}?${query}`, {headers: {'X-Requested-With': 'XMLHttpRequest'}, signal: caseRequest.signal});
                if (!response.ok) throw new Error('Unable to load complaints.');
                const data = await response.json(); cases = data.cases; currentPage = 1;
                Object.entries(data.summary).forEach(([key, value]) => { const target = document.querySelector(`[data-summary="${key}"]`); if (target) target.textContent = value; });
                render();
            } catch (error) { if (error.name !== 'AbortError') console.error(error); }
            finally { results.classList.remove('loading'); }
        }, 350);
    }

    form.addEventListener('input', loadCases);
    form.addEventListener('change', loadCases);
    document.getElementById('resetFilters').addEventListener('click', () => { [...form.elements].forEach(control => { if (control.name) control.value = ''; }); loadCases(); });
    [...form.elements].forEach(control => { if (control.name) control.value = ''; });
    history.replaceState(null, '', MY_CASES_URL);
    loadCases();
</script>
</body>
</html>
