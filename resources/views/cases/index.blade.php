<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Case Management | DARIS</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261006b">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v=20261016d">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/system.css') }}?v=20261016d">
    <link rel="stylesheet" href="{{ asset('css/cases.css') }}?v=20261016j">
    <style>
    .case-section-nav { align-items: center; background: var(--bg-page, #f5f7f4); display: flex; gap: 8px; overflow-x: auto; padding: 0 0 16px; position: sticky; top: 0; z-index: 5; margin-top: 10px; }
    .case-section-nav a,
    .case-section-nav button { flex: 0 0 auto; }
    .case-section-nav a,
    .case-section-nav button { background: var(--surface-primary, #fff); border: 1px solid var(--border-primary, #dce5da); border-radius: 999px; color: var(--text-secondary, #123c1b); font-size: 12px; padding: 7px 10px; text-decoration: none; white-space: nowrap; }
    .case-section-nav a:hover,
    .case-section-nav button:hover { background: rgba(26, 157, 0, 0.08); }
    .case-section-nav .status-filter { cursor: pointer; }
    .case-section-nav .status-filter.is-active { background: var(--accent, #1A9D00); border-color: var(--accent, #1A9D00); color: #fff; font-weight: 700; }
    .case-list-section { min-width: 0; scroll-margin-top: 58px; }
    .case-list-section > table { max-width: 100%; }
    .case-list-section td { overflow-wrap: anywhere; }
    .head-table-action-overlay { align-items: center; background: rgba(15, 30, 18, .52); display: flex; inset: 0; justify-content: center; padding: 16px; position: fixed; z-index: 2100; }
    .head-table-action-overlay[hidden] { display: none; }
    .head-table-action-dialog { background: var(--surface-primary, #fff); border: 1px solid var(--border-primary, #dce5da); border-radius: 12px; box-shadow: 0 20px 55px rgba(12, 40, 18, .24); max-height: min(90vh, 680px); max-width: 520px; overflow-y: auto; padding: 20px; width: 100%; }
    .head-table-action-header { align-items: flex-start; display: flex; gap: 12px; justify-content: space-between; margin-bottom: 14px; }
    .head-table-action-header h2 { color: var(--text-primary, #172017); font-size: 18px; margin: 0; }
    .head-table-action-header p { color: var(--text-muted, #667264); font-size: 13px; margin: 5px 0 0; }
    .head-table-action-close { background: transparent; border: 0; color: var(--text-muted, #667264); cursor: pointer; font-size: 24px; line-height: 1; padding: 0 2px; }
    .head-table-action-fields { display: grid; gap: 12px; }
    .head-table-action-fields label,
    .head-table-action-fields legend { color: var(--text-primary, #172017); font-size: 13px; font-weight: 700; }
    .head-table-action-fields input:not([type="checkbox"]):not([type="radio"]),
    .head-table-action-fields select,
    .head-table-action-fields textarea { background: var(--surface-primary, #fff); border: 1px solid var(--border-primary, #cbd7c9); border-radius: 7px; box-sizing: border-box; color: var(--text-primary, #172017); display: block; font: inherit; margin-top: 5px; padding: 9px 10px; width: 100%; }
    .head-table-action-fields textarea { min-height: 86px; resize: vertical; }
    .head-table-action-fields input:focus-visible,
    .head-table-action-fields select:focus-visible,
    .head-table-action-fields textarea:focus-visible,
    .head-table-action-fields button:focus-visible { outline: 3px solid rgba(26, 157, 0, .28); outline-offset: 2px; }
    .head-table-action-fields .revision-field { align-items: center; display: flex; gap: 8px; margin: 7px 0; }
    .head-table-action-fields .muted { color: var(--text-muted, #667264); font-size: 12px; line-height: 1.45; margin: 0; }
    .head-table-action-fields .revision-field span { font-size: 13px; font-weight: 500; }
    .head-table-action-actions { display: flex; gap: 8px; justify-content: flex-end; margin-top: 18px; }
    .head-table-action-actions .btn { min-height: 36px; }
    @media (max-width: 520px) { .head-table-action-dialog { padding: 16px; } .head-table-action-actions { flex-direction: column-reverse; } .head-table-action-actions .btn { width: 100%; } }
    .source-badge { background: var(--surface-secondary, #f2f6f1); border: 1px solid var(--border-primary, #dce5da); border-radius: 999px; color: var(--text-secondary, #123c1b); display: inline-block; font-size: 11.5px; padding: 3px 9px; white-space: nowrap; }
    .source-badge[data-source="staff-assisted"] { background: #fff4d6; border-color: #f1d9a0; color: #7a5200; }
    html[data-theme="dark"] .source-badge[data-source="staff-assisted"] { background: rgba(255, 196, 64, .14); border-color: rgba(255, 196, 64, .35); color: #ffd47a; }
    #caseFilters {
        align-items: center;
        background: none;
        border: none;
        box-shadow: none;
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        justify-content: flex-end;
        padding: 0;
        position: relative;
        width: 100%;
    }

    .status-filter {
        background: none;
        border: 0;
        cursor: pointer;
        font: inherit;
        padding: 0;
    }

    .status-filter:focus-visible {
        text-decoration: underline;
    }

    mark.search-match {
        background: #fff19a;
        border-radius: 2px;
        color: inherit;
        padding: 0 1px;
    }

    .filters-toggle-btn {
        align-items: center;
        background: var(--surface-primary, #fff);
        border: 1px solid var(--border-primary, #bfd0bc);
        border-radius: 6px;
        color: var(--text-primary, #172017);
        cursor: pointer;
        display: inline-flex;
        font: inherit;
        font-size: 13px;
        font-weight: 700;
        gap: 7px;
        padding: 7px 13px;
        transition: background-color .15s ease, border-color .15s ease, color .15s ease;
    }

    .filters-toggle-btn:hover {
        border-color: var(--accent, #1A9D00);
        color: var(--text-secondary, #123c1b);
    }

    .filters-count {
        align-items: center;
        background: rgba(26, 157, 0, 0.08);
        border-radius: 999px;
        color: var(--accent, #1a8c2b);
        display: inline-flex;
        font-size: 11px;
        justify-content: center;
        min-width: 20px;
        padding: 0 6px;
        height: 20px;
    }

    .filters-count[hidden] {
        display: none;
    }

    #caseFilters.is-active .filters-toggle-btn,
    #caseFilters.is-active .filters-toggle-btn:hover {
        background: var(--sicms-green-600);
        border-color: var(--sicms-green-600);
        color: #fff;
    }

    #caseFilters.is-active .filters-count {
        background: #fff;
    }

    .filters-popover {
        background: var(--surface-primary, #fff);
        border: 1px solid rgba(191, 208, 188, .75);
        border-radius: 14px;
        box-shadow: var(--sicms-shadow, 0 18px 45px rgba(15, 40, 21, .22));
        display: none;
        left: auto;
        padding: 12px 14px;
        position: absolute;
        right: 0;
        top: calc(100% + 10px);
        width: min(620px, calc(100vw - 56px));
        z-index: 500;
    }

    .filters-popover.open {
        animation: sicmsFilterPop .18s ease-out;
        display: block;
    }

    @keyframes sicmsFilterPop {
        from {
            opacity: 0;
            transform: translateY(-6px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    #caseFilters .filter-grid {
        gap: 9px;
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    #caseFilters .filter-grid .field input,
    #caseFilters .filter-grid .field select {
        font-size: 13px;
        min-height: 0;
        padding: 7px 10px;
    }

    #caseFilters .filter-grid .field label {
        font-size: 11.5px;
    }

    #caseFilters .filter-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        justify-content: flex-end;
        margin-top: 12px;
    }

    .filter-popover-title {
        align-items: center;
        color: var(--sicms-green-900);
        display: flex;
        font-size: 13.5px;
        font-weight: 800;
        gap: 8px;
        margin-bottom: 8px;
    }

    .filter-popover-title i {
        color: #167a22;
    }

    .filter-group-title {
        align-items: center;
        border-bottom: 1px solid #edf3ec;
        color: var(--sicms-green-900);
        display: flex;
        font-size: 11px;
        font-weight: 800;
        gap: 6px;
        grid-column: 1 / -1;
        letter-spacing: .05em;
        padding-bottom: 5px;
        text-transform: uppercase;
    }

    .filter-group-title i {
        color: #167a22;
        font-size: 12px;
    }

    #caseFilterStatus {
        color: #7c8b78;
        font-size: 12px;
        margin-right: auto;
    }

    @media (max-width: 640px) {
        .filters-popover {
            width: calc(100vw - 32px);
        }

        #caseFilters .filter-grid {
            grid-template-columns: 1fr;
        }
    }
    </style>
</head>

<body data-student-lookup-url="{{ route('api.student_lookup') }}">
    <div class="dashboard-shell">
        @include('layouts.sidebar')
        <div class="case-shell app-content">
            @include('layouts.topbar', ['pageTitle' => 'Case Management'])

        <main class="case-wrap">
            <section class="filter-panel">
                <form id="caseFilters" method="GET" action="{{ route('cases.index') }}" data-sicms-validate data-sicms-datefrom="date_from" data-sicms-dateto="date_to">
    <div class="sicms-search sicms-search-grow">
        <i class="bi bi-search sicms-search-icon" aria-hidden="true"></i>
        <input id="caseSearch" name="search" type="search" placeholder="Search number, name, status, classification, or date..." value="{{ $filters['search'] }}">
    </div>
                    <button type="button" class="filters-toggle-btn" id="caseFiltersToggle" aria-expanded="false" aria-controls="caseFiltersPanel">
                        <i class="bi bi-funnel"></i> Filters
                        <span class="filters-count" id="caseFiltersCount" hidden></span>
                    </button>
                    <div class="filters-popover" id="caseFiltersPanel">
                        <div class="filter-popover-title"><i class="bi bi-sliders"></i> Case Filters</div>
                        <div class="filter-grid">
                            <div class="filter-group-title"><i class="bi bi-calendar-range"></i> Date</div>
                            <div class="field">
                                <label for="date_from">Date From</label>
                                <input id="date_from" type="date" name="date_from" value="{{ $filters['date_from'] }}">
                            </div>
                            <div class="field">
                                <label for="date_to">Date To</label>
                                <input id="date_to" type="date" name="date_to" value="{{ $filters['date_to'] }}">
                            </div>
                            <div class="field">
                                <label for="month">Month</label>
                                <select id="month" name="month">
                                    <option value="">All months</option>
                                    @for ($m = 1; $m <= 12; $m++)
                                        <option value="{!! $m !!}" {!! (int) ($filters['month'] ?? 0) === $m ? 'selected' : '' !!}>{!! date('F', mktime(0, 0, 0, $m, 1)) !!}</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="field">
                                <label for="year">Year</label>
                                <input id="year" type="number" name="year" min="2000" max="2100" value="{{ $filters['year'] }}" placeholder="{{ date('Y') }}">
                            </div>

                            <div class="filter-group-title"><i class="bi bi-briefcase"></i> Case</div>
                            <div class="field">
                                <label for="status">Status</label>
                                <select id="status" name="status">
                                    <option value="">All statuses</option>
                                    @foreach ($statuses as $status)
                                        <option value="{{ $status }}" {!! $filters['status'] === $status ? 'selected' : '' !!}>{{ case_status_label($status) }}</option>
                                    @endforeach
                                    <option value="Archived" {!! $filters['status'] === 'Archived' ? 'selected' : '' !!}>Archived</option>
                                </select>
                            </div>
                            <div class="field">
                                <label for="classification">Classification</label>
                                <select id="classification" name="classification">
                                    <option value="">All classifications</option>
                                    @foreach ($classifications as $classification)
                                        <option value="{{ $classification }}" {!! $filters['classification'] === $classification ? 'selected' : '' !!}>{{ $classification }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field">
                                <label for="case_source">Case Source</label>
                                <select id="case_source" name="case_source">
                                    <option value="">All case sources</option>
                                    <option value="online" {!! ($filters['case_source'] ?? '') === 'online' ? 'selected' : '' !!}>Online</option>
                                    <option value="staff_assisted" {!! ($filters['case_source'] ?? '') === 'staff_assisted' ? 'selected' : '' !!}>Staff-Assisted</option>
                                    <option value="migrated" {!! in_array($filters['case_source'] ?? '', ['migrated', 'legacy'], true) ? 'selected' : '' !!}>Migrated</option>
                                </select>
                            </div>

                            <div class="filter-group-title"><i class="bi bi-person-check"></i> Personnel</div>
                            <div class="field">
                                <label for="coordinator">Discipline Coordinator</label>
                                <select id="coordinator" name="coordinator">
                                    <option value="">All Discipline Coordinators</option>
                                    @foreach ($coordinators as $coordinator)
                                        <option value="{!! (int) $coordinator['account_id'] !!}" {!! (int) $filters['coordinator'] === (int) $coordinator['account_id'] ? 'selected' : '' !!}>{{ trim($coordinator['first_name'] . ' ' . $coordinator['last_name']) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="filter-actions">
                            <span id="caseFilterStatus" class="muted" role="status" aria-live="polite"></span>
                            <a class="btn btn-secondary" id="resetCaseFilters" href="{{ route('cases.index') }}"><i class="bi bi-arrow-counterclockwise"></i> Reset Filters</a>
                            <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Apply Filters</button>
                        </div>
                    </div>
                </form>
                @if ($filterError)
                    <div class="filter-error" role="alert">{{ $filterError }}</div>
                @endif
            </section>
            <nav class="case-section-nav" aria-label="Case management sections">
                @if ($viewerRoleKey === 'reformation-coordinator')
                    <button class="status-filter" type="button" data-status="" title="Show all reformation cases">All Cases</button>
                    @foreach (['For Reformation', 'Reformation in Progress', 'Awaiting Reformation Approval', 'Reformation Completed'] as $status)
                        <button class="status-filter" type="button" data-status="{{ $status }}" title="Filter by {{ $status }}">{{ $status }}</button>
                    @endforeach
                    <button class="status-filter" type="button" data-case-source="migrated" data-migrated-filter {!! empty($migratedCases) ? 'hidden' : '' !!} title="Show migrated cases only">Migrated Cases</button>
                    <button class="status-filter" type="button" data-status="Archived" title="Filter by Archived">Archived Cases</button>
                @else
                <button class="status-filter" type="button" data-status="" title="Show all active cases">All Cases</button>
                @foreach ($statuses as $status)
                    <button class="status-filter" type="button" data-status="{{ $status }}" title="Filter by {{ case_status_label($status) }}">{{ case_status_label($status) }}</button>
                @endforeach
                <button class="status-filter" type="button" data-case-source="migrated" data-migrated-filter {!! empty($migratedCases) ? 'hidden' : '' !!} title="Show migrated cases only">Migrated Cases</button>
                <button class="status-filter" type="button" data-status="Archived" title="Filter by Archived">Archived Cases</button>
                @endif
            </nav>
            @if (!$migratedView && in_array($viewerRoleKey, ['coordinator', 'reformation-coordinator'], true))
            <section class="table-panel case-list-section" id="assigned-cases">
                    <div class="table-heading table-heading-row">
                        <h2><i class="bi {!! $filters['status'] === 'Archived' ? 'bi-archive' : 'bi-folder-check' !!}" id="assignedTableIcon" data-default-icon="bi-folder-check"></i> <span id="assignedTableHeading" data-default-label="{!! $viewerRoleKey === 'reformation-coordinator' ? 'My Reformation Cases' : 'Assigned Cases' !!}">{!! $filters['status'] === 'Archived' ? 'My Archived Cases' : ($viewerRoleKey === 'reformation-coordinator' ? 'My Reformation Cases' : 'Assigned Cases') !!}</span></h2>
                    </div>
                    <div class="empty-state" id="assignedEmptyState" {!! empty($assignedCases) ? '' : 'hidden' !!}>{!! $filters['status'] === 'Archived' ? 'No archived cases found.' : 'No cases are assigned to you.' !!}</div>
                    <table id="assignedCaseTable" data-legacy-show-url="{{ route('legacy_cases.show') }}" {!! empty($assignedCases) ? 'hidden' : '' !!}>
                        <thead>
                            <tr>
                                <th>Case Number</th>
                                <th>Complainant Name</th>
                                <th>Respondent</th>
                                <th>Classification</th>
                                <th>Source</th>
                                <th>Status</th>
                                <th>Date Submitted</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="assignedCaseTableBody">
                            @foreach ($assignedCases as $case)
                                <tr>
                                    <td>
                                        <a class="case-link" href="{{ case_show_url($case) }}">
                                            {{ $case['case_number'] }}                                        </a>
                                    </td>
                                    <td>{{ $case['complainant_name'] }}</td>
                                    <td>{{ respondents_label($case) }}</td>
                                    <td>{{ $case['case_classification'] }}</td>
                                    <td><span class="source-badge" data-source="{{ source_slug($case) }}">{{ case_source_label($case) }}</span></td>
                                    <td><button class="status status-filter" type="button" data-status="{{ $case['status'] }}" title="Filter by this status">{{ case_status_label($case['status']) }}</button></td>
                                    <td>{{ case_display_date($case) }}</td>
                                    <td class="case-actions-cell">
                                        @include('cases.partials.table-actions', ['case' => $case, 'detailsUrl' => case_show_url($case, true)])
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
            </section>
            @endif

            @if (!$migratedView && !in_array($viewerRoleKey, ['coordinator', 'reformation-coordinator'], true))
            <section class="table-panel case-list-section" id="online-cases">
                    <div class="table-heading table-heading-row">
                        <h2><i class="bi {!! $filters['status'] === 'Archived' ? 'bi-archive' : 'bi-globe2' !!}" id="caseTableIcon"></i> <span id="caseTableHeading">{!! $filters['status'] === 'Archived' ? 'Archived Cases' : 'Complaint Cases' !!}</span></h2>
                        @if ($canEncodeComplaint)
                            <a class="btn btn-primary" href="{{ route('cases.encode') }}" title="Encode a new complaint received at the SDRU office (walk-in, letter, email, referral)"><i class="bi bi-pencil-square"></i> Encode Complaint</a>
                        @endif
                    </div>
                    <div class="empty-state" id="caseEmptyState" {!! empty($cases) ? '' : 'hidden' !!}>{!! $filters['status'] === 'Archived' ? 'No archived cases found.' : 'No complaint cases found.' !!}</div>
                    <table id="caseTable" data-legacy-show-url="{{ route('legacy_cases.show') }}" {!! empty($cases) ? 'hidden' : '' !!}>
                        <thead>
                            <tr>
                                <th>Case Number</th>
                                <th>Complainant Name</th>
                                <th>Respondent</th>
                                <th>Classification</th>
                                <th>Source</th>
                                <th>Status</th>
                                <th>Date Submitted</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="caseTableBody">
                            @foreach ($cases as $case)
                                <tr>
                                    <td>
                                        <a class="case-link" href="{{ case_show_url($case) }}">
                                            {{ $case['case_number'] }}                                        </a>
                                    </td>
                                    <td>{{ $case['complainant_name'] }}</td>
                                    <td>{{ respondents_label($case) }}</td>
                                    <td>{{ $case['case_classification'] }}</td>
                                    <td><span class="source-badge" data-source="{{ source_slug($case) }}">{{ case_source_label($case) }}</span></td>
                                    <td><button class="status status-filter" type="button" data-status="{{ $case['status'] }}" title="Filter by this status">{{ case_status_label($case['status']) }}</button></td>
                                    <td>{{ case_display_date($case) }}</td>
                                    <td class="case-actions-cell">
                                        @include('cases.partials.table-actions', ['case' => $case, 'detailsUrl' => case_show_url($case, true)])
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
            </section>
            @endif

            @if ($canEditMigrated)
            <div class="migrated-empty-actions" id="migratedEmptyActions" {!! !empty($migratedCases) || $filters['status'] === 'Archived' ? 'hidden' : '' !!}>
                @if ($migratedDraft)
                    <a class="btn btn-primary" href="{{ route('legacy_cases.create') }}"><i class="bi bi-pencil-square"></i> Continue Migrated Draft</a>
                @else
                    <a class="btn btn-primary" href="{{ route('legacy_cases.create') }}"><i class="bi bi-plus-lg"></i> Digitize Migrated Case</a>
                @endif
            </div>
            @endif
            <section class="table-panel case-list-section" id="migrated-cases" {!! empty($migratedCases) || $filters['status'] === 'Archived' ? 'hidden' : '' !!}><div class="table-heading table-heading-row">
                    <h2><i class="bi bi-archive"></i> Migrated Cases</h2>
                    @if ($canEditMigrated)
                        <a class="btn btn-primary" href="{{ route('legacy_cases.create') }}"><i class="bi bi-plus-lg"></i> Digitize Migrated Case</a>
                    @endif
                </div>
                @php if ($migratedDraft): $draftData = $migratedDraft['data'] ?? []; @endphp
                    <div class="alert alert-info" style="display:flex;align-items:center;justify-content:space-between;gap:16px;margin:12px 0">
                        <div>
                            <strong><span class="status">Draft</span> {{ $draftData['case_number'] ?? 'Untitled migrated case' }}</strong>
                            <div class="muted">Last saved {{ date('M d, Y h:i A', strtotime($migratedDraft['updated_at'])) }}</div>
                        </div>
                        <a class="btn btn-primary" href="{{ route('legacy_cases.create') }}">Continue Draft</a>
                    </div>
                @endif
                <div class="empty-state" id="migratedEmptyState" {!! empty($migratedCases) ? '' : 'hidden' !!}>No migrated cases found.</div>
                <table id="migratedCaseTable" data-legacy-show-url="{{ route('legacy_cases.show') }}" {!! empty($migratedCases) ? 'hidden' : '' !!}>
                    <thead>
                        <tr>
                            <th>Original Case No.</th>
                            <th>Complainant</th>
                            <th>Classification</th>
                            <th>Original Case Date</th>
                            <th>Historical Status</th>
                            <th>Migration Review</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="migratedCaseTableBody">
                        @foreach ($migratedCases as $case)
                            <tr>
                                <td>
                                    <a class="case-link" href="{{ route('legacy_cases.show') }}?id={!! (int) $case['complaint_id'] !!}">
                                        {{ $case['case_number'] }}                                    </a>
                                </td>
                                <td>{{ $case['complainant_name'] }}</td>
                                <td>{{ $case['case_classification'] }}</td>
                                <td>{{ date('M d, Y', strtotime($case['original_case_date'] ?: $case['submitted_at'])) }}</td>
                                <td><button class="status status-filter" type="button" data-status="{{ $case['status'] }}" title="Filter by this status">{{ case_status_label($case['status']) }}</button></td>
                                <td>@if (!empty($case['migration_review_status']))<span class="status">{{ $case['migration_review_status'] }}</span>@elseâ€”@endif</td>
                                <td class="case-actions-cell">
                                    @include('cases.partials.table-actions', ['case' => $case, 'detailsUrl' => case_show_url($case, true)])
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>

            @if ($filters['status'] !== 'Archived' && !$migratedView)
            <section class="table-panel case-list-section" id="archived-cases">
                <div class="table-heading table-heading-row">
                    <h2><i class="bi bi-archive-fill"></i> Archived Cases</h2>
                </div>
                <div class="empty-state" id="archivedEmptyState" {!! empty($archivedCases) ? '' : 'hidden' !!}>No archived cases found.</div>
                <table id="archivedCaseTable" data-legacy-show-url="{{ route('legacy_cases.show') }}" {!! empty($archivedCases) ? 'hidden' : '' !!}>
                    <thead>
                        <tr>
                            <th>Case Number</th>
                            <th>Complainant Name</th>
                            <th>Respondent</th>
                            <th>Classification</th>
                            <th>Source</th>
                            <th>Status</th>
                            <th>Date Submitted</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="archivedCaseTableBody">
                        @foreach ($archivedCases as $case)
                            <tr>
                                <td>
                                    <a class="case-link" href="{{ case_show_url($case) }}">
                                        {{ $case['case_number'] }}                                    </a>
                                </td>
                                <td>{{ $case['complainant_name'] }}</td>
                                <td>{{ respondents_label($case) }}</td>
                                <td>{{ $case['case_classification'] }}</td>
                                <td><span class="source-badge" data-source="{{ source_slug($case) }}">{{ case_source_label($case) }}</span></td>
                                <td><span class="status">{{ case_status_label($case['status']) }}</span></td>
                                <td>{{ case_display_date($case) }}</td>
                                <td class="case-actions-cell">
                                    @include('cases.partials.table-actions', ['case' => $case, 'detailsUrl' => case_show_url($case, true)])
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
            @endif
        </main>
        </div>
    </div>
    @if (in_array($viewerRoleKey, ['head-of-sdru', 'sdru-head'], true))
    <div class="head-table-action-overlay" id="headTableActionOverlay" hidden>
        <section class="head-table-action-dialog" role="dialog" aria-modal="true" aria-labelledby="headTableActionTitle">
            <div class="head-table-action-header">
                <div>
                    <h2 id="headTableActionTitle">Case Action</h2>
                    <p id="headTableActionDescription"></p>
                </div>
                <button class="head-table-action-close" type="button" aria-label="Close dialog" data-close-head-action>&times;</button>
            </div>
            <form id="headTableActionForm" method="POST" action="{{ route('cases.show') }}">
                @darisCsrf
                <input type="hidden" name="_case_table_action" value="1" {{ $viewerRoleKey === 'coordinator' ? '' : 'disabled' }}>
                <input type="hidden" name="_head_table_action" value="1" {{ in_array($viewerRoleKey, ['head-of-sdru', 'sdru-head'], true) ? '' : 'disabled' }}>
                <input type="hidden" name="case_action" value="">
                <div class="head-table-action-fields" id="headTableActionFields"></div>
                <div class="head-table-action-actions">
                    <button class="btn btn-secondary" type="button" data-close-head-action>Cancel</button>
                    <button class="btn btn-primary" type="submit" id="headTableActionSubmit">Confirm</button>
                </div>
            </form>
        </section>
    </div>
    @endif
    @if (in_array($viewerRoleKey, ['head-of-sdru', 'sdru-head'], true))
    <template id="headActionClassificationFields">
        <label>Case classification
            <select name="classification" required>
                <option value="">Select classification</option>
                @foreach ($classifications as $classification)
                    <option value="{{ $classification }}">{{ $classification }}</option>
                @endforeach
                <option value="Others">Others (specify)</option>
            </select>
        </label>
        <label data-classification-other hidden>Specify classification
            <input type="text" name="classification_other" maxlength="100" placeholder="Enter the classification">
        </label>
    </template>
    <template id="headActionAssignmentFields">
        <label>Discipline Coordinator
            <select name="coordinator_account_id" required>
                <option value="">Select discipline coordinator</option>
                @foreach ($coordinators as $coordinator)
                    <option value="{{ (int) $coordinator['account_id'] }}">{{ trim($coordinator['first_name'] . ' ' . $coordinator['last_name']) }}</option>
                @endforeach
            </select>
        </label>
        <label>Assignment remarks <span class="muted">(optional)</span><textarea name="remarks" placeholder="Optional assignment remarks"></textarea></label>
    </template>
    <template id="headActionRejectFields">
        <label>Reason for rejection<textarea name="remarks" required placeholder="Explain why this complaint is being rejected"></textarea></label>
    </template>
    <template id="headActionReturnFields">
        <label>Revision instructions<textarea name="remarks" required placeholder="Explain what the complainant needs to revise"></textarea></label>
        <fieldset style="border:0;margin:0;padding:0">
            <legend>Information to revise <span class="muted">(select at least one)</span></legend>
            @foreach ($revisionFieldLabels as $field => $label)
                <label class="revision-field"><input type="checkbox" name="revision_fields[]" value="{{ $field }}"> <span>{{ $label }}</span></label>
            @endforeach
        </fieldset>
    </template>
    <template id="headActionReformationFields">
        <fieldset data-reformation-choice style="border:0;margin:0;padding:0">
            <legend>Who needs reformation? <span class="required">*</span></legend>
            <div data-reformation-options></div>
        </fieldset>
        <div data-reformation-respondents hidden></div>
        <label>Reformation Coordinator
            <select name="reformation_coordinator_account_id" required>
                <option value="">Select reformation coordinator</option>
                @foreach ($reformationCoordinators as $coordinator)
                    <option value="{{ (int) $coordinator['account_id'] }}">{{ trim($coordinator['first_name'] . ' ' . $coordinator['last_name']) }}</option>
                @endforeach
            </select>
        </label>
        <label>Assignment remarks <span class="muted">(optional)</span><textarea name="remarks" placeholder="Optional assignment remarks"></textarea></label>
    </template>
    @endif
    <dialog class="reformation-workspace-dialog" id="reformationWorkspaceDialog" aria-labelledby="reformationWorkspaceTitle">
        <div class="reformation-workspace-dialog-header">
            <h2 id="reformationWorkspaceTitle">Reformation Actions</h2>
            <button type="button" class="reformation-workspace-dialog-close" data-close-reformation-workspace aria-label="Close Reformation Actions">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>
        <iframe title="Reformation Actions workspace" loading="eager"></iframe>
    </dialog>
    <script>
    (() => {
        const dialog = document.getElementById('reformationWorkspaceDialog');
        const frame = dialog?.querySelector('iframe');
        if (!dialog || !frame) return;

        document.addEventListener('click', (event) => {
            if (!(event.target instanceof Element)) return;
            const action = event.target.closest('[data-reformation-workspace]');
            if (action) {
                event.preventDefault();
                window.location.assign(action.href);
                return;
            }

            if (event.target.closest('[data-close-reformation-workspace]')) {
                dialog.close();
            }
        });

        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) dialog.close();
        });
        dialog.addEventListener('cancel', (event) => {
            event.preventDefault();
            dialog.close();
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && dialog.open) {
                event.preventDefault();
                dialog.close();
            }
        }, true);
        dialog.addEventListener('close', () => {
            frame.src = 'about:blank';
            dialog.classList.remove('reformation-action-host');
        });
    })();

    @if (in_array($viewerRoleKey, ['head-of-sdru', 'sdru-head'], true))
    (() => {
        const overlay = document.getElementById('headTableActionOverlay');
        const form = document.getElementById('headTableActionForm');
        const fields = document.getElementById('headTableActionFields');
        const title = document.getElementById('headTableActionTitle');
        const description = document.getElementById('headTableActionDescription');
        const submit = document.getElementById('headTableActionSubmit');
        if (!overlay || !form || !fields || !title || !description || !submit) return;

        const actionCopy = {
            reject: ['Reject Complaint', 'Reject this complaint? The complainant will be notified.'],
            return: ['Return for Revision', 'Return this complaint for the selected revisions?'],
            classify: ['Update Classification', 'Save the updated case classification?'],
            assign: ['Verify & Assign Coordinator', 'Verify this complaint and assign the selected Discipline Coordinator?'],
            archive: ['Archive Case', 'Archive this case?'],
            reopen: ['Unresolve Case', 'Return this case to Under Investigation?'],
            assign_reformation: ['Assign Reformation Coordinator', 'Assign this resolved case to the selected Reformation Coordinator?']
        };
        const modalTemplates = {
            reject: 'headActionRejectFields',
            return: 'headActionReturnFields',
            classify: 'headActionClassificationFields',
            assign: 'headActionAssignmentFields',
            assign_reformation: 'headActionReformationFields'
        };
        const close = () => {
            overlay.hidden = true;
            fields.replaceChildren();
            form.reset();
        };
        const field = (tag, text) => {
            const element = document.createElement(tag);
            element.textContent = text;
            return element;
        };

        document.addEventListener('click', (event) => {
            if (!(event.target instanceof Element)) return;
            const actionButton = event.target.closest('[data-head-case-action]');
            if (actionButton) {
                const action = actionButton.dataset.headCaseAction;
                const copy = actionCopy[action];
                if (!copy) return;

                submit.disabled = false;
                form.action = `{{ route('cases.show') }}?id=${encodeURIComponent(actionButton.dataset.caseId || '')}`;
                form.elements.namedItem('case_action').value = action;
                fields.replaceChildren();
                title.textContent = copy[0];
                description.textContent = `Case ${actionButton.dataset.caseNumber || ''}`;
                submit.textContent = copy[0];

                const templateId = modalTemplates[action];
                if (templateId) {
                    const template = document.getElementById(templateId);
                    if (!template) throw new Error(`Missing case action form: ${templateId}`);
                    fields.append(template.content.cloneNode(true));
                    if (action === 'assign_reformation') {
                        let candidates;
                        try {
                            candidates = JSON.parse(actionButton.dataset.reformationCandidates || '{}');
                        } catch {
                            throw new Error('Unable to load reformation participants for this case.');
                        }
                        const options = fields.querySelector('[data-reformation-options]');
                        const complainant = candidates.complainant || {};
                        const respondents = Array.isArray(candidates.respondents) ? candidates.respondents : [];
                        const choices = [];
                        if (complainant.name) choices.push(['complainant', 'Complainant']);
                        if (respondents.length) choices.push(['respondent', 'Respondent(s)']);
                        if (complainant.name && respondents.length) choices.push(['both', 'Both']);
                        choices.forEach(([value, label], index) => {
                            const choice = document.createElement('label');
                            choice.className = 'revision-field';
                            const radio = document.createElement('input');
                            radio.type = 'radio';
                            radio.name = 'reformation_needed';
                            radio.value = value;
                            radio.required = index === 0;
                            choice.append(radio, field('span', label));
                            options.append(choice);
                        });
                        if (!choices.length) {
                            options.append(field('p', 'No eligible reformation participants are available for this case.'));
                            submit.disabled = true;
                        }
                        const respondentChoices = fields.querySelector('[data-reformation-respondents]');
                        respondentChoices.append(field('div', 'Respondents who need reformation (select one or more)'));
                        respondents.forEach((person) => {
                            const choice = document.createElement('label');
                            choice.className = 'revision-field';
                            const checkbox = document.createElement('input');
                            checkbox.type = 'checkbox';
                            checkbox.name = 'reformation_respondents[]';
                            checkbox.value = String(person.respondent_id);
                            choice.append(checkbox, field('span', person.full_name || 'Respondent'));
                            respondentChoices.append(choice);
                        });
                    }
                    if (action === 'classify') {
                        const classification = fields.querySelector('[name="classification"]');
                        const other = fields.querySelector('[data-classification-other]');
                        const otherInput = fields.querySelector('[name="classification_other"]');
                        classification.addEventListener('change', () => {
                            const isOther = classification.value === 'Others';
                            other.hidden = !isOther;
                            otherInput.required = isOther;
                            if (!isOther) otherInput.value = '';
                        });
                    }
                }

                if (templateId) {
                    overlay.hidden = false;
                    fields.querySelector('textarea, select, input')?.focus();
                } else {
                    form.requestSubmit();
                }
                return;
            }

            if (event.target.closest('[data-close-head-action]')) close();
            if (event.target === overlay) close();
        });

        document.addEventListener('change', (event) => {
            if (!(event.target instanceof HTMLInputElement) || event.target.name !== 'reformation_needed') return;
            const respondentFields = fields.querySelector('[data-reformation-respondents]');
            if (!respondentFields) return;
            const needsRespondents = ['respondent', 'both'].includes(event.target.value);
            respondentFields.hidden = !needsRespondents;
            respondentFields.querySelectorAll('input[type="checkbox"]').forEach((checkbox) => {
                checkbox.required = needsRespondents && checkbox === respondentFields.querySelector('input[type="checkbox"]');
            });
        });

        overlay.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                close();
            }
        });

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const action = form.elements.namedItem('case_action').value;
            if (!form.reportValidity()) return;
            if (action === 'return' && !form.querySelector('[name="revision_fields[]"]:checked')) {
                window.DARISAlert?.toast('warning', 'Select Revision Areas', 'Choose at least one part of the complaint to return.');
                return;
            }
            const reformationChoice = form.querySelector('[name="reformation_needed"]:checked')?.value || '';
            if (['respondent', 'both'].includes(reformationChoice) && !form.querySelector('[name="reformation_respondents[]"]:checked')) {
                window.DARISAlert?.toast('warning', 'Select Respondents', 'Select at least one respondent who needs reformation.');
                return;
            }
            const copy = actionCopy[action];
            if (!copy || !await window.DARISAlert?.confirm({ title: copy[0], text: copy[1], confirmText: copy[0], icon: 'warning' })) return;

            submit.disabled = true;
            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                const result = await response.json().catch(() => null);
                if (!response.ok || !result?.success) {
                    throw new Error(result?.message || 'The case action could not be completed.');
                }
                close();
                await window.DARISCaseTableRefresh?.();
                window.DARISAlert?.toast('success', copy[0], result.message || 'The case was updated.');
            } catch (error) {
                window.DARISAlert?.toast('error', 'Unable to Complete Action', error.message || 'Please try again.');
            } finally {
                submit.disabled = false;
            }
        });
    })();
    @endif

    (() => {
        const caseActionLabel = {!! json_encode($caseActionLabel, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
            const form = document.getElementById('caseFilters');
            const table = document.getElementById('caseTable');
            const tableBody = document.getElementById('caseTableBody');
            const emptyState = document.getElementById('caseEmptyState');
            const assignedTable = document.getElementById('assignedCaseTable');
            const assignedBody = document.getElementById('assignedCaseTableBody');
            const assignedEmptyState = document.getElementById('assignedEmptyState');
            const caseTableHeading = document.getElementById('caseTableHeading');
            const caseTableIcon = document.getElementById('caseTableIcon');
            const assignedTableHeading = document.getElementById('assignedTableHeading');
            const assignedTableIcon = document.getElementById('assignedTableIcon');
            const legacyCaseUrl = (table && table.dataset.legacyShowUrl)
                || (assignedTable && assignedTable.dataset.legacyShowUrl)
                || '';
            const migratedTable = document.getElementById('migratedCaseTable');
            const migratedSection = document.getElementById('migrated-cases');
            const archivedTable = document.getElementById('archivedCaseTable');
            const archivedBody = document.getElementById('archivedCaseTableBody');
            const archivedEmptyState = document.getElementById('archivedEmptyState');
            const archivedSection = document.getElementById('archived-cases');
            const onlineSection = document.getElementById('online-cases');
            const assignedSection = document.getElementById('assigned-cases');
            const legacyShowUrl = (migratedTable && migratedTable.dataset.legacyShowUrl) || legacyCaseUrl;
            const migratedBody = document.getElementById('migratedCaseTableBody');
            const migratedEmptyState = document.getElementById('migratedEmptyState');
            const migratedEmptyActions = document.getElementById('migratedEmptyActions');
            const filterStatus = document.getElementById('caseFilterStatus');
            const resetFilters = document.getElementById('resetCaseFilters');
            const filtersToggle = document.getElementById('caseFiltersToggle');
            const filtersPanel = document.getElementById('caseFiltersPanel');
            const filtersCount = document.getElementById('caseFiltersCount');
            const textInputs = [form.elements.date_from, form.elements.date_to, form.elements.year, form.elements.search];
            const selects = [form.elements.month, form.elements.status, form.elements.classification, form.elements.case_source, form.elements.coordinator];
            let debounceTimer;
            let activeRequest;

            const formatDate = (value) => {
                const date = new Date(String(value).replace(' ', 'T'));
                if (Number.isNaN(date.getTime())) return value || '';
                return new Intl.DateTimeFormat('en-US', {
                    month: 'short', day: '2-digit', year: 'numeric',
                    hour: '2-digit', minute: '2-digit'
                }).format(date);
            };

            const formatDateShort = (value) => {
                const date = new Date(String(value).replace(' ', 'T'));
                if (Number.isNaN(date.getTime())) return value || '';
                return new Intl.DateTimeFormat('en-US', {
                    month: 'short', day: '2-digit', year: 'numeric'
                }).format(date);
            };

            /* Migrated records may only carry an original case date, so the
             * best available date is rendered instead of an empty value. */
            const caseDate = (item) => {
                const value = String(item.effective_date || item.original_case_date || item.submitted_at || '').trim();
                if (!value) return 'â€”';
                return value.includes(':') ? formatDate(value) : formatDateShort(value);
            };

            const isMigratedCase = (item) => String(item.case_source || '').toLowerCase() === 'legacy';

            const caseUrl = (item) => isMigratedCase(item)
                ? `${legacyCaseUrl}?id=${encodeURIComponent(item.complaint_id)}`
                : `{{ route('cases.show') }}?id=${encodeURIComponent(item.complaint_id)}`;

            const buildRowActions = (item) => {
                if (typeof item.actions_html !== 'string') {
                    throw new Error('The server did not provide rendered case actions.');
                }

                const template = document.createElement('template');
                template.innerHTML = item.actions_html.trim();
                const wrapper = template.content.firstElementChild;
                if (template.content.childElementCount !== 1
                    || !(wrapper instanceof HTMLElement)
                    || !wrapper.matches('.case-row-actions')) {
                    throw new Error('The server returned invalid case action markup.');
                }

                return wrapper;
            };

            const archivedFilterActive = () => String(form.elements.status?.value || '') === 'Archived';

            const migratedViewActive = () => String(form.elements.case_source?.value || '') === 'migrated';

            /* Migrated Cases is a view of this page: it keeps only the migrated
             * table on screen and steps the other sections aside. */
            const updateSectionVisibility = () => {
                const migratedView = migratedViewActive();
                const archived = archivedFilterActive();

                if (onlineSection) onlineSection.hidden = migratedView;
                if (assignedSection) assignedSection.hidden = migratedView;
                const hasMigratedCases = Boolean(migratedBody && migratedBody.children.length);
                if (migratedSection) migratedSection.hidden = archived || !hasMigratedCases;
                if (migratedEmptyActions) migratedEmptyActions.hidden = archived || hasMigratedCases;
                document.querySelectorAll('[data-migrated-filter]').forEach((button) => {
                    button.hidden = !hasMigratedCases;
                });
                if (archivedSection) archivedSection.hidden = archived || migratedView;
            };

            const updateTableHeadings = () => {
                const archived = archivedFilterActive();

                if (caseTableHeading) caseTableHeading.textContent = archived ? 'Archived Cases' : 'Complaint Cases';
                if (caseTableIcon) caseTableIcon.className = `bi ${archived ? 'bi-archive' : 'bi-globe2'}`;
                if (assignedTableHeading) {
                    assignedTableHeading.textContent = archived
                        ? 'My Archived Cases'
                        : (assignedTableHeading.dataset.defaultLabel || assignedTableHeading.textContent);
                }
                if (assignedTableIcon) {
                    assignedTableIcon.className = `bi ${archived ? 'bi-archive' : (assignedTableIcon.dataset.defaultIcon || 'bi-folder-check')}`;
                }
            };

            const respondentsLabel = (item) => {
                const names = String(item.respondent_names || '')
                    .split(',')
                    .map((name) => name.trim())
                    .filter(Boolean);

                if (names.length === 0) return 'Not provided';
                if (names.length === 1) return names[0];

                const surnames = names.map((fullName) => {
                    if (fullName.startsWith('Unidentified ')) return 'Unidentified';
                    const parts = fullName.trim().split(/\s+/).filter(Boolean);
                    return parts.length ? parts[parts.length - 1] : fullName.trim();
                });

                return surnames.join(', ');
            };

            const appendHighlightedText = (node, value) => {
                const text = String(value ?? '');
                const term = String(form.elements.search?.value ?? '').trim();
                if (!term) {
                    node.textContent = text;
                    return;
                }
                const lowerText = text.toLocaleLowerCase();
                const lowerTerm = term.toLocaleLowerCase();
                let cursor = 0;
                let index;
                while ((index = lowerText.indexOf(lowerTerm, cursor)) !== -1) {
                    node.append(document.createTextNode(text.slice(cursor, index)));
                    const mark = document.createElement('mark');
                    mark.className = 'search-match';
                    mark.textContent = text.slice(index, index + term.length);
                    node.append(mark);
                    cursor = index + term.length;
                }
                node.append(document.createTextNode(text.slice(cursor)));
            };

            const appendCell = (row, text) => {
                const cell = document.createElement('td');
                appendHighlightedText(cell, text);
                row.appendChild(cell);
                return cell;
            };

            const appendStatusCell = (row, value, label) => {
                const cell = document.createElement('td');
                const status = document.createElement('button');
                status.className = 'status status-filter';
                status.type = 'button';
                status.dataset.status = value ?? '';
                status.title = 'Filter by this status';
                appendHighlightedText(status, label || value);
                cell.appendChild(status);
                row.appendChild(cell);
            };

            /* Mirrors case_source_label() / source_slug() in app/Support/helpers.php. */
            const appendSourceCell = (row, item) => {
                const source = String(item.case_source || '');
                let label = 'Online';
                let slug = 'online';
                if (source.toLowerCase() === 'legacy') {
                    label = 'Migrated';
                    slug = 'legacy';
                } else if (source === 'Staff-Assisted') {
                    let channel = String(item.intake_channel || '').trim();
                    if (channel === 'Other' && String(item.intake_channel_other || '').trim()) channel = String(item.intake_channel_other).trim();
                    label = channel ? `Staff-Assisted Â· ${channel}` : 'Staff-Assisted';
                    slug = 'staff-assisted';
                }
                const cell = document.createElement('td');
                const badge = document.createElement('span');
                badge.className = 'source-badge';
                badge.dataset.source = slug;
                appendHighlightedText(badge, label);
                cell.appendChild(badge);
                row.appendChild(cell);
            };

            const appendBadgeCell = (row, value) => {
                const cell = document.createElement('td');
                if (value) {
                    const badge = document.createElement('span');
                    badge.className = 'status';
                    appendHighlightedText(badge, value);
                    cell.appendChild(badge);
                } else {
                    cell.textContent = 'â€”';
                }
                row.appendChild(cell);
            };

            const renderCases = (cases) => {
                if (!table || !tableBody || !emptyState) return;
                tableBody.replaceChildren();

                cases.forEach((item) => {
                    const row = document.createElement('tr');
                    const numberCell = document.createElement('td');
                    const link = document.createElement('a');
                    link.className = 'case-link';
                    link.href = caseUrl(item);
                    appendHighlightedText(link, item.case_number);
                    numberCell.appendChild(link);
                    row.appendChild(numberCell);
                    appendCell(row, item.complainant_name);
                    appendCell(row, respondentsLabel(item));
                    appendCell(row, item.case_classification);
                    appendSourceCell(row, item);
                    appendStatusCell(row, item.status, item.status_label);
                    appendCell(row, caseDate(item));
                    const actionsCell = document.createElement('td');
                    actionsCell.className = 'case-actions-cell';
                    actionsCell.appendChild(buildRowActions(item));
                    row.appendChild(actionsCell);
                    tableBody.appendChild(row);
                });

                const hasCases = cases.length > 0;
                table.hidden = !hasCases;
                emptyState.hidden = hasCases;
                emptyState.textContent = archivedFilterActive()
                    ? 'No archived cases found.'
                    : 'No complaint cases found.';
            };

            const renderAssigned = (cases) => {
                if (!assignedBody) return;
                assignedBody.replaceChildren();

                cases.forEach((item) => {
                    const row = document.createElement('tr');
                    const numberCell = document.createElement('td');
                    const link = document.createElement('a');
                    link.className = 'case-link';
                    link.href = caseUrl(item);
                    appendHighlightedText(link, item.case_number);
                    numberCell.appendChild(link);
                    row.appendChild(numberCell);
                    appendCell(row, item.complainant_name);
                    appendCell(row, respondentsLabel(item));
                    appendCell(row, item.case_classification);
                    appendSourceCell(row, item);
                    appendStatusCell(row, item.status, item.status_label);
                    appendCell(row, caseDate(item));
                    const actionsCell = document.createElement('td');
                    actionsCell.className = 'case-actions-cell';
                    actionsCell.appendChild(buildRowActions(item));
                    row.appendChild(actionsCell);
                    assignedBody.appendChild(row);
                });

                const hasCases = cases.length > 0;
                assignedTable.hidden = !hasCases;
                assignedEmptyState.hidden = hasCases;
                assignedEmptyState.textContent = archivedFilterActive()
                    ? 'No archived cases found.'
                    : 'No cases are assigned to you.';
            };

            const renderMigrated = (cases) => {
                if (!migratedTable || !migratedBody || !migratedEmptyState) return;
                migratedBody.replaceChildren();

                // Archived migrated cases are listed in the main case table, so
                // the separate migrated table stays out of the way.
                if (archivedFilterActive()) {
                    if (migratedSection) migratedSection.hidden = true;
                    migratedTable.hidden = true;
                    migratedEmptyState.hidden = true;
                    return;
                }

                cases.forEach((item) => {
                    const row = document.createElement('tr');
                    const numberCell = document.createElement('td');
                    const link = document.createElement('a');
                    link.className = 'case-link';
                    link.href = `${legacyShowUrl}?id=${encodeURIComponent(item.complaint_id)}`;
                    appendHighlightedText(link, item.case_number);
                    numberCell.appendChild(link);
                    row.appendChild(numberCell);
                    appendCell(row, item.complainant_name);
                    appendCell(row, item.case_classification);
                    appendCell(row, formatDateShort(item.original_case_date || item.submitted_at));
                    appendStatusCell(row, item.status, item.status_label);
                    appendBadgeCell(row, item.migration_review_status);
                    const actionsCell = document.createElement('td');
                    actionsCell.className = 'case-actions-cell';
                    actionsCell.appendChild(buildRowActions(item));
                    row.appendChild(actionsCell);
                    migratedBody.appendChild(row);
                });

                const hasCases = cases.length > 0;
                migratedTable.hidden = !hasCases;
                migratedEmptyState.hidden = hasCases;
                if (migratedSection) migratedSection.hidden = archivedFilterActive() || !hasCases;
            };

            const renderArchived = (cases) => {
                if (!archivedTable || !archivedBody || !archivedEmptyState) return;
                archivedBody.replaceChildren();

                cases.forEach((item) => {
                    const row = document.createElement('tr');
                    const numberCell = document.createElement('td');
                    const link = document.createElement('a');
                    link.className = 'case-link';
                    link.href = caseUrl(item);
                    appendHighlightedText(link, item.case_number);
                    numberCell.appendChild(link);
                    row.appendChild(numberCell);
                    appendCell(row, item.complainant_name);
                    appendCell(row, respondentsLabel(item));
                    appendCell(row, item.case_classification);
                    appendSourceCell(row, item);
                    appendStatusCell(row, item.status, item.status_label);
                    appendCell(row, caseDate(item));
                    const actionsCell = document.createElement('td');
                    actionsCell.appendChild(buildRowActions(item));
                    row.appendChild(actionsCell);
                    archivedBody.appendChild(row);
                });

                const hasCases = cases.length > 0;
                archivedTable.hidden = !hasCases;
                archivedEmptyState.hidden = hasCases;
            };

            const updateCases = async () => {
                updateStatusFilterButtons();
                if (window.SICMSValidation && !SICMSValidation.run(form)) {
                    filterStatus.textContent = '';
                    return;
                }
                activeRequest?.abort();
                activeRequest = new AbortController();
                const params = new URLSearchParams(new FormData(form));
                params.set('ajax', '1');
                const requestUrl = `${form.action}?${params.toString()}`;
                form.setAttribute('aria-busy', 'true');
                filterStatus.textContent = 'Updating cases...';

                try {
                    const response = await fetch(requestUrl, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        signal: activeRequest.signal
                    });
                    const data = await response.json();
                    if (!response.ok || !data.success) throw new Error(data.message || 'Search failed.');
                    renderCases(data.cases);
                    renderMigrated(data.migratedCases || []);
                    renderArchived(data.archivedCases || []);
                    renderAssigned(data.assignedCases || []);
                    document.dispatchEvent(new CustomEvent('daris:ajax-success'));
                    updateTableHeadings();
                    updateSectionVisibility();
                    params.delete('ajax');
                    const query = params.toString();
                    history.replaceState(null, '', query ? `${form.action}?${query}` : form.action);
                    filterStatus.textContent = data.filterError ? String(data.filterError) : 'Cases updated.';
                } catch (error) {
                    if (error.name !== 'AbortError') {
                        if (table) table.hidden = true;
                        if (emptyState) {
                            emptyState.hidden = false;
                            emptyState.textContent = 'Unable to filter cases. Please try again.';
                        }
                        filterStatus.textContent = 'Unable to filter cases. Please try again.';
                        if (assignedTable) assignedTable.hidden = true;
                        if (assignedEmptyState) {
                            assignedEmptyState.hidden = false;
                            assignedEmptyState.textContent = 'Unable to filter cases. Please try again.';
                        }
                        if (migratedTable) migratedTable.hidden = true;
                        if (migratedEmptyState) {
                            migratedEmptyState.hidden = false;
                            migratedEmptyState.textContent = 'Unable to filter cases. Please try again.';
                        }
                        if (archivedTable) archivedTable.hidden = true;
                        if (archivedEmptyState) {
                            archivedEmptyState.hidden = false;
                            archivedEmptyState.textContent = 'Unable to filter cases. Please try again.';
                        }
                    }
                } finally {
                    form.removeAttribute('aria-busy');
                    updateCaseFilterButton();
                }
            };
            window.DARISCaseTableRefresh = updateCases;

            const debounceSearch = () => {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(updateCases, 400);
            };

            const closeCaseFilters = () => {
                if (!filtersPanel || !filtersToggle) return;
                filtersPanel.classList.remove('open');
                filtersToggle.setAttribute('aria-expanded', 'false');
            };

            const updateCaseFilterButton = () => {
                const activeCount = [...new FormData(form).entries()]
                    .filter(([name, value]) => name !== 'search' && String(value).trim() !== '')
                    .length;
                form.classList.toggle('is-active', activeCount > 0);
                if (filtersCount) {
                    filtersCount.hidden = activeCount === 0;
                    filtersCount.textContent = activeCount;
                }
            };

            const updateStatusFilterButtons = () => {
                const selectedStatus = String(form.elements.status?.value || '');
                const selectedSource = String(form.elements.case_source?.value || '');
                const migratedView = selectedSource === 'migrated';
                document.querySelectorAll('.case-section-nav .status-filter').forEach((button) => {
                    const isSourceButton = Boolean(button.dataset.caseSource);
                    const isActive = isSourceButton
                        ? selectedSource === button.dataset.caseSource
                        : (!migratedView && (button.dataset.status || '') === selectedStatus);
                    button.classList.toggle('is-active', isActive);
                    button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                });
            };

            filtersToggle.addEventListener('click', (event) => {
                event.stopPropagation();
                const isOpen = filtersPanel.classList.toggle('open');
                filtersToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            });
            document.addEventListener('click', (event) => {
                if (!filtersPanel.classList.contains('open')) return;
                if (!filtersPanel.contains(event.target)) closeCaseFilters();
            });
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') closeCaseFilters();
            });
            window.addEventListener('pageshow', updateCaseFilterButton);
            updateCaseFilterButton();
            updateStatusFilterButtons();
            updateTableHeadings();
            updateSectionVisibility();

            document.querySelectorAll('#caseTableBody td, #assignedCaseTableBody td, #migratedCaseTableBody td, #archivedCaseTableBody td').forEach((cell) => {
                if (cell.querySelector('.case-row-actions')) return;
                const target = cell.querySelector('.case-link, .status-filter, .source-badge') || cell;
                const value = target.textContent;
                target.replaceChildren();
                appendHighlightedText(target, value);
            });

            document.addEventListener('click', (event) => {
                const statusFilter = event.target.closest('.status-filter');
                if (!statusFilter || !form.elements.status) return;
                if (statusFilter.dataset.caseSource) {
                    // Migrated Cases is a view: it shows every migrated case.
                    const source = statusFilter.dataset.caseSource;
                    form.elements.case_source.value = form.elements.case_source.value === source ? '' : source;
                    form.elements.status.value = '';
                } else {
                    form.elements.status.value = statusFilter.dataset.status || '';
                    form.elements.case_source.value = '';
                }
                clearTimeout(debounceTimer);
                updateCases();
            });

            textInputs.forEach((input) => input.addEventListener('input', debounceSearch));
            selects.forEach((select) => select.addEventListener('change', updateCases));
            form.addEventListener('submit', (event) => {
                event.preventDefault();
                clearTimeout(debounceTimer);
                updateCases();
            });
            resetFilters.addEventListener('click', (event) => {
                event.preventDefault();
                clearTimeout(debounceTimer);
                form.reset();
                const controls = [...form.elements].filter((control) => control.name);
                controls.forEach((control) => control.value = '');
                updateCases();
            });
        })();
    </script>
    @if ($viewerRoleKey === 'coordinator')
    <script src="{{ asset('js/coordinator-case-actions.js') }}?v=20261016a"></script>
    @endif
    @if ($viewerRoleKey === 'reformation-coordinator')
    <script src="{{ asset('js/reformation-case-actions.js') }}?v=20261016b"></script>
    @endif
    @if (in_array($viewerRoleKey, ['sdr-staff', 'sdru-staff'], true))
    <script src="{{ asset('js/staff-case-actions.js') }}?v=20261016b"></script>
    @endif
</body>

</html>
