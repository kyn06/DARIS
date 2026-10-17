<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Archived Cases | DARIS</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261006b">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v=20261016d">
    <link rel="stylesheet" href="{{ asset('css/cases.css') }}?v=20261016j">
    <link rel="stylesheet" href="{{ asset('css/system.css') }}?v=20261018a">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        #archiveFilters {
            align-items: center;
            background: none;
            border: 0;
            box-shadow: none;
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            padding: 0;
            position: relative;
            width: 100%;
        }

        #archiveFilters .filters-toggle-btn {
            align-items: center;
            background: var(--surface-primary, #fff);
            border: 1px solid var(--border-primary, #bfd0bc);
            border-radius: 6px;
            color: var(--text-primary, #172017);
            cursor: pointer;
            display: inline-flex;
            flex: 0 0 auto;
            font: inherit;
            font-size: 13px;
            font-weight: 700;
            gap: 7px;
            padding: 7px 13px;
        }

        #archiveFilters .filters-toggle-btn:hover {
            border-color: var(--accent, #1a9d00);
            color: var(--text-secondary, #123c1b);
        }

        #archiveFilters .filters-count {
            align-items: center;
            background: rgba(26, 157, 0, .08);
            border-radius: 999px;
            color: var(--accent, #1a8c2b);
            display: inline-flex;
            font-size: 11px;
            height: 20px;
            justify-content: center;
            min-width: 20px;
            padding: 0 6px;
        }

        #archiveFilters .filters-count[hidden] { display: none; }

        #archiveFilters.is-active .filters-toggle-btn,
        #archiveFilters.is-active .filters-toggle-btn:hover {
            background: var(--sicms-green-600);
            border-color: var(--sicms-green-600);
            color: #fff;
        }

        #archiveFilters.is-active .filters-count { background: #fff; }

        #archiveFilters .filters-popover {
            background: var(--surface-primary, #fff);
            border: 1px solid rgba(191, 208, 188, .75);
            border-radius: 14px;
            box-shadow: var(--sicms-shadow, 0 18px 45px rgba(15, 40, 21, .22));
            display: none;
            padding: 12px 14px;
            position: absolute;
            right: 0;
            top: calc(100% + 10px);
            width: min(620px, calc(100vw - 56px));
            z-index: 500;
        }

        #archiveFilters .filters-popover.open { display: block; }

        #archiveFilters .filter-popover-title {
            color: var(--text-primary, #172017);
            font-size: 13px;
            font-weight: 800;
            margin-bottom: 10px;
        }

        #archiveFilters .filter-grid {
            gap: 9px;
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        #archiveFilters .filter-grid .field { min-width: 0; }

        #archiveFilters .filter-grid .field input,
        #archiveFilters .filter-grid .field select {
            box-sizing: border-box;
            font-size: 13px;
            min-height: 0;
            min-width: 0;
            padding: 7px 10px;
            width: 100%;
        }

        #archiveFilters .filter-grid .field label { font-size: 11.5px; }

        #archiveFilters .filter-actions {
            align-items: center;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            justify-content: flex-end;
            margin-top: 12px;
        }

        #archiveFilters .filter-actions .btn {
            font-size: 12px;
            padding: 7px 11px;
        }

        .archive-heading {
            align-items: center;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: space-between;
            margin-bottom: 14px;
        }

        .archive-heading h1 { font-size: 21px; margin: 0; }
        .archive-heading .btn { font-size: 12px; padding: 8px 12px; white-space: nowrap; }
        .archive-results-heading { margin-bottom: 8px; }
        .archive-results-heading h2 { font-size: 16px; }
        .archive-results-count { color: var(--text-muted, #637060); font-size: 12px; }
        .archive-table-wrap { max-width: 100%; overflow-x: auto; }
        .archive-table { min-width: 1120px; table-layout: fixed; width: 100%; }
        .archive-table th,
        .archive-table td { font-size: 12px; padding: 9px 8px; vertical-align: middle; }
        .archive-table th { line-height: 1.3; overflow-wrap: normal; white-space: normal; }
        .archive-table th a { color: inherit; display: inline-block; text-decoration: none; }
        .archive-table th a:hover { text-decoration: underline; }
        .archive-table td { overflow-wrap: anywhere; }
        .archive-table td:first-child { min-width: 0; }
        .archive-case-number {
            display: block;
            font-weight: 700;
            max-width: 100%;
            overflow-wrap: anywhere;
            word-break: break-word;
        }
        .archive-cell-text {
            display: -webkit-box;
            -webkit-box-orient: vertical;
            -webkit-line-clamp: 2;
            line-clamp: 2;
            overflow: hidden;
            overflow-wrap: anywhere;
        }
        .archive-table .source-badge,
        .archive-table .status { font-size: 10.5px; padding: 3px 7px; }
        .archive-actions { display: inline-flex; white-space: nowrap; }
        .archive-actions .btn { font-size: 11px; min-height: 32px; padding: 6px 8px !important; }
        .archive-empty { color: var(--text-muted, #637060); padding: 32px 16px !important; text-align: center; }
        .archive-empty i { color: var(--text-muted, #8eaa8a); display: block; font-size: 24px; margin-bottom: 7px; }
        .archive-pagination {
            align-items: center;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: space-between;
            margin-top: 12px;
        }
        .archive-pagination p { color: var(--text-muted, #637060); font-size: 12px; margin: 0; }

        @media (max-width: 640px) {
            #archiveFilters { align-items: stretch; flex-wrap: wrap; }
            #archiveFilters .sicms-search-grow { flex-basis: 100%; }
            #archiveFilters .filters-popover { left: 0; right: auto; width: calc(100vw - 52px); }
            #archiveFilters .filter-grid { grid-template-columns: 1fr; }
            .archive-heading { align-items: flex-start; }
            .archive-heading .btn { margin-left: auto; }
        }
    </style>
</head>

<body>
    <div class="dashboard-shell">
        @include('layouts.sidebar')
        <div class="case-shell app-content">
            @include('layouts.topbar', ['pageTitle' => 'Archived Cases'])
            <main class="case-wrap archive-page">
                <header class="archive-heading">
                    <h1><i class="bi bi-archive" aria-hidden="true"></i> Archived Cases</h1>
                    <a class="btn btn-secondary" href="{{ route('cases.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to Active Case Management</a>
                </header>

                @if (!empty($message))
                    <div class="alert alert-success" role="status">{{ $message }}</div>
                @endif
                @if (!empty($errors))
                    <div class="alert alert-danger" role="alert">
                        @foreach ($errors as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <section class="filter-panel" aria-label="Archived case filters">
                    <form method="GET" action="{{ route('archived_cases.index') }}" id="archiveFilters" data-sicms-validate data-sicms-datefrom="date_from" data-sicms-dateto="date_to">
                        <div class="sicms-search sicms-search-grow">
                            <i class="bi bi-search sicms-search-icon" aria-hidden="true"></i>
                            <input id="archiveSearch" name="search" type="search" maxlength="255" value="{{ $filters['search'] }}" placeholder="Search case number, complainant, or respondent...">
                        </div>
                        <button type="button" class="filters-toggle-btn" id="archiveFiltersToggle" aria-expanded="false" aria-controls="archiveFiltersPanel">
                            <i class="bi bi-funnel" aria-hidden="true"></i> Filters
                            <span class="filters-count" id="archiveFiltersCount" hidden></span>
                        </button>
                        <div class="filters-popover" id="archiveFiltersPanel">
                            <div class="filter-popover-title"><i class="bi bi-sliders" aria-hidden="true"></i> Archived Case Filters</div>
                            <div class="filter-grid">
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
                                    <label for="case_source">Source</label>
                                    <select id="case_source" name="case_source">
                                        <option value="">All sources</option>
                                        <option value="online" {!! $filters['case_source'] === 'online' ? 'selected' : '' !!}>Online Submission</option>
                                        <option value="staff_assisted" {!! $filters['case_source'] === 'staff_assisted' ? 'selected' : '' !!}>Staff-Assisted</option>
                                        <option value="migrated" {!! in_array($filters['case_source'], ['migrated', 'legacy'], true) ? 'selected' : '' !!}>Migrated</option>
                                    </select>
                                </div>
                                <div class="field">
                                    <label for="date_from">Archived from</label>
                                    <input id="date_from" type="date" name="date_from" value="{{ $filters['date_from'] }}">
                                </div>
                                <div class="field">
                                    <label for="date_to">Archived to</label>
                                    <input id="date_to" type="date" name="date_to" value="{{ $filters['date_to'] }}">
                                </div>
                                <div class="field">
                                    <label for="sort">Sort by</label>
                                    <select id="sort" name="sort">
                                        <option value="archive_date" {!! $filters['sort'] === 'archive_date' ? 'selected' : '' !!}>Date archived</option>
                                        <option value="case_number" {!! $filters['sort'] === 'case_number' ? 'selected' : '' !!}>Case number</option>
                                        <option value="classification" {!! $filters['sort'] === 'classification' ? 'selected' : '' !!}>Classification</option>
                                    </select>
                                    <input type="hidden" name="direction" value="{{ $filters['direction'] }}">
                                </div>
                                <div class="field">
                                    <label for="per_page">Rows per page</label>
                                    <select id="per_page" name="per_page">
                                        @foreach ([10, 25, 50, 100] as $pageSize)
                                            <option value="{{ $pageSize }}" {!! $filters['per_page'] === $pageSize ? 'selected' : '' !!}>{{ $pageSize }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="filter-actions">
                                <a class="btn btn-secondary" href="{{ route('archived_cases.index') }}"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Clear Filters</a>
                                <button class="btn btn-primary" type="submit"><i class="bi bi-check2" aria-hidden="true"></i> Apply Filters</button>
                            </div>
                        </div>
                    </form>
                </section>

                <section class="table-panel archive-results" aria-labelledby="archivedResultsTitle">
                    <div class="table-heading-row archive-results-heading">
                        <h2 id="archivedResultsTitle"><i class="bi bi-archive" aria-hidden="true"></i> Archived records</h2>
                        <span class="archive-results-count">{{ number_format($cases->total()) }} {{ \Illuminate\Support\Str::plural('case', $cases->total()) }}</span>
                    </div>
                    <div class="archive-table-wrap">
                        <table class="archive-table">
                            <colgroup>
                                <col style="width: 13%">
                                <col style="width: 13%">
                                <col style="width: 16%">
                                <col style="width: 11%">
                                <col style="width: 9%">
                                <col style="width: 12%">
                                <col style="width: 12%">
                                <col style="width: 14%">
                            </colgroup>
                            <thead>
                                <tr>
                                    @php
                                        $sortLink = static function (string $column) use ($filters): string {
                                            $direction = $filters['sort'] === $column && $filters['direction'] === 'asc' ? 'desc' : 'asc';
                                            return request()->fullUrlWithQuery(['sort' => $column, 'direction' => $direction, 'page' => 1]);
                                        };
                                    @endphp
                                    <th scope="col"><a href="{{ $sortLink('case_number') }}">Case Number @if ($filters['sort'] === 'case_number')<i class="bi bi-arrow-{{ $filters['direction'] === 'asc' ? 'up' : 'down' }}"></i>@endif</a></th>
                                    <th scope="col">Complainant</th>
                                    <th scope="col">Respondent</th>
                                    <th scope="col"><a href="{{ $sortLink('classification') }}">Classification @if ($filters['sort'] === 'classification')<i class="bi bi-arrow-{{ $filters['direction'] === 'asc' ? 'up' : 'down' }}"></i>@endif</a></th>
                                    <th scope="col">Source</th>
                                    <th scope="col">Original Case<br>Status</th>
                                    <th scope="col">Date<br>Archived</th>
                                    <th scope="col">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($cases as $case)
                                    @php
                                        $complainant = trim((string) ($case['complainant_name'] ?? ''));
                                        $respondent = trim((string) ($case['respondent_names'] ?? ''));
                                        $originalStatus = trim((string) ($case['original_status'] ?? ''));
                                    @endphp
                                    <tr>
                                        <td><a class="case-link archive-case-number" href="{{ route('cases.show') }}?id={{ (int) $case['complaint_id'] }}&readonly=1">{{ $case['case_number'] }}</a></td>
                                        <td><span class="archive-cell-text" title="{{ $complainant ?: 'Not recorded' }}">{{ $complainant ?: 'Not recorded' }}</span></td>
                                        <td><span class="archive-cell-text" title="{{ $respondent ?: 'Not recorded' }}">{{ $respondent ?: 'Not recorded' }}</span></td>
                                        <td><span class="archive-cell-text" title="{{ $case['case_classification'] }}">{{ $case['case_classification'] }}</span></td>
                                        <td><span class="source-badge" data-source="{{ source_slug($case) }}">{{ case_source_label($case) }}</span></td>
                                        <td>
                                            @if ($originalStatus !== '')
                                                <span class="status status-{{ status_class($originalStatus) }}">{{ case_status_label($originalStatus) }}</span>
                                            @else
                                                <span class="archive-status-unavailable" title="No pre-archive status is recorded for this case.">Not recorded</span>
                                            @endif
                                        </td>
                                        <td>{{ !empty($case['archive_date']) ? date('M d, Y', strtotime($case['archive_date'])) : '—' }}                                        </td>
                                        <td class="case-actions-cell">
                                            <a class="btn case-view-details archive-actions" href="{{ route('cases.show') }}?id={{ (int) $case['complaint_id'] }}&readonly=1" aria-label="View details for {{ $case['case_number'] }}">
                                                <i class="bi bi-eye" aria-hidden="true"></i><span>View Details</span>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td class="archive-empty" colspan="8">
                                            <i class="bi bi-archive" aria-hidden="true"></i>
                                            <strong>No archived cases match these filters.</strong>
                                            <div>Adjust the search or filters, or clear them to view all archived records.</div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($cases->hasPages())
                        <nav class="archive-pagination" aria-label="Archived cases pagination">
                            <p>Showing {{ $cases->firstItem() }}–{{ $cases->lastItem() }} of {{ number_format($cases->total()) }} cases</p>
                            {{ $cases->links() }}
                        </nav>
                    @elseif ($cases->total() > 0)
                        <div class="archive-pagination"><p>Showing all {{ number_format($cases->total()) }} cases</p></div>
                    @endif
                </section>
            </main>
        </div>
    </div>
    <script>
        (() => {
            const form = document.getElementById('archiveFilters');
            const toggle = document.getElementById('archiveFiltersToggle');
            const panel = document.getElementById('archiveFiltersPanel');
            const count = document.getElementById('archiveFiltersCount');
            if (!form || !toggle || !panel || !count) return;

            const controls = [...panel.querySelectorAll('select, input:not([type="hidden"])')];
            const activeCount = controls.filter(control => control.value !== '').filter(control => {
                if (control.name === 'sort') return control.value !== 'archive_date';
                if (control.name === 'per_page') return control.value !== '25';
                return true;
            }).length;
            if (activeCount) {
                count.textContent = String(activeCount);
                count.hidden = false;
                form.classList.add('is-active');
            }

            const close = () => {
                panel.classList.remove('open');
                toggle.setAttribute('aria-expanded', 'false');
            };
            toggle.addEventListener('click', () => {
                const open = !panel.classList.contains('open');
                panel.classList.toggle('open', open);
                toggle.setAttribute('aria-expanded', String(open));
            });
            document.addEventListener('pointerdown', event => {
                if (!form.contains(event.target)) close();
            });
            document.addEventListener('keydown', event => {
                if (event.key === 'Escape') close();
            });
        })();

        document.addEventListener('submit', event => {
            const form = event.target.closest('form[data-swal-confirm]');
            if (!form || form.dataset.confirmed === 'true') return;
            event.preventDefault();
            const options = {
                icon: 'question',
                title: 'Restore this case?',
                text: form.dataset.swalConfirm,
                showCancelButton: true,
                confirmButtonText: 'Restore Case',
                cancelButtonText: 'Cancel',
                reverseButtons: true,
                allowOutsideClick: false
            };
            (window.DARISAlert?.fire(options) || Swal.fire(options)).then(result => {
                if (!result.isConfirmed) return;
                form.dataset.confirmed = 'true';
                form.requestSubmit(event.submitter);
            });
        });
    </script>
</body>

</html>
