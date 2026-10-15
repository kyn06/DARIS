<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Archived Cases | DARIS</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=20261006b">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v=20261006a">
    <link rel="stylesheet" href="{{ asset('css/cases.css') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/system.css') }}?v=20261013b">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>
    <div class="dashboard-shell">
        @include('layouts.sidebar')
        <div class="case-shell app-content">
            @include('layouts.topbar', ['pageTitle' => 'Archived Cases'])

        <main class="case-wrap">
            @if (!empty($message))
                <div class="alert alert-success">{{ $message }}</div>
            @endif
            @if (!empty($errors))
                <div class="alert alert-danger">
                    @foreach ($errors as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif
            <section class="filter-panel">
                <form id="caseFilters" method="GET" action="{{ route('archived_cases.index') }}">
                    <div class="filter-grid">
                        <div class="field">
                            <label for="case_number">Case Number</label>
                            <input id="case_number" name="case_number" value="{{ $filters['case_number'] }}">
                        </div>
                        <div class="field">
                            <label for="student_name">Student Name</label>
                            <input id="student_name" name="student_name" value="{{ $filters['student_name'] }}">
                        </div>
                    </div>
                    <div class="filter-actions">
                        <button class="btn btn-secondary" id="clearFilters" type="button">Clear</button>
                        <button class="btn btn-primary" type="submit">Apply Filters</button>
                    </div>
                </form>
            </section>

            <section class="table-panel">
                    <div class="empty-state" id="caseEmptyState" {!! empty($cases) ? '' : 'hidden' !!}>No archived cases found.</div>
                    <table id="caseTable" {!! empty($cases) ? 'hidden' : '' !!}>
                        <thead>
                            <tr>
                                <th>Case Number</th>
                                <th>Complainant Name</th>
                                <th>Classification</th>
                                <th>Status</th>
                                <th>Date Archived</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="caseTableBody">
                            @foreach ($cases as $case)
                                <tr>
                                    <td>
                                        <a class="case-link" href="{{ route('cases.show') }}?id={!! (int) $case['complaint_id'] !!}">
                                            {{ $case['case_number'] }}                                        </a>
                                    </td>
                                    <td>{{ $case['complainant_name'] }}</td>
                                    <td>{{ $case['case_classification'] }}</td>
                                    <td><span class="status">{{ $case['status'] }}</span></td>
                                    <td>{{ date('M d, Y h:i A', strtotime($case['updated_at'])) }}</td>
                                    <td>
                                        <div class="row-actions">
                                            <a class="btn btn-primary" href="{{ route('cases.show') }}?id={!! (int) $case['complaint_id'] !!}"><i class="bi bi-eye"></i> View Details</a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
            </section>
        </main>
        </div>
    </div>
    <script>
        (() => {
            const CSRF_TOKEN = {!! json_encode(\App\Helpers\Security::csrfToken(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
            const form = document.getElementById('caseFilters');
            const table = document.getElementById('caseTable');
            const tableBody = document.getElementById('caseTableBody');
            const emptyState = document.getElementById('caseEmptyState');
            const clearButton = document.getElementById('clearFilters');
            const textInputs = [form.elements.case_number, form.elements.student_name];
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

            const appendCell = (row, text) => {
                const cell = document.createElement('td');
                cell.textContent = text ?? '';
                row.appendChild(cell);
                return cell;
            };

            const renderCases = (cases) => {
                tableBody.replaceChildren();

                cases.forEach((item) => {
                    const row = document.createElement('tr');
                    const numberCell = document.createElement('td');
                    const link = document.createElement('a');
                    link.className = 'case-link';
                    link.href = `{{ route('cases.show') }}?id=${encodeURIComponent(item.complaint_id)}`;
                    link.textContent = item.case_number;
                    numberCell.appendChild(link);
                    row.appendChild(numberCell);
                    appendCell(row, item.complainant_name);
                    appendCell(row, item.case_classification);
                    const statusCell = document.createElement('td');
                    const status = document.createElement('span');
                    status.className = 'status';
                    status.textContent = item.status;
                    statusCell.appendChild(status);
                    row.appendChild(statusCell);
                    appendCell(row, formatDate(item.updated_at));
                    const actionsCell = document.createElement('td');
                    const actionsDiv = document.createElement('div');
                    actionsDiv.className = 'row-actions';
                    const viewLink = document.createElement('a');
                    viewLink.className = 'btn btn-primary';
                    viewLink.href = `{{ route('cases.show') }}?id=${encodeURIComponent(item.complaint_id)}`;
                    viewLink.innerHTML = '<i class="bi bi-eye"></i> View Details';
                    actionsDiv.appendChild(viewLink);

                    const unarchiveForm = document.createElement('form');
                    unarchiveForm.method = 'POST';
                    unarchiveForm.action = `{{ route('cases.show') }}?id=${encodeURIComponent(item.complaint_id)}`;
                    const csrfInput = document.createElement('input');
                    csrfInput.type = 'hidden';
                    csrfInput.name = 'csrf_token';
                    csrfInput.value = CSRF_TOKEN;
                    unarchiveForm.appendChild(csrfInput);
                    const remarksInput = document.createElement('input');
                    remarksInput.type = 'hidden';
                    remarksInput.name = 'remarks';
                    remarksInput.value = 'Case restored from the archive.';
                    unarchiveForm.appendChild(remarksInput);
                    const actionButton = document.createElement('button');
                    actionButton.className = 'btn btn-secondary';
                    actionButton.type = 'submit';
                    actionButton.name = 'case_action';
                    actionButton.value = 'unarchive';
                    actionButton.dataset.swalConfirm = 'Return this case to active cases? Its previous status will be restored.';
                    actionButton.innerHTML = '<i class="bi bi-arrow-up-square"></i> Unarchive';
                    unarchiveForm.appendChild(actionButton);
                    actionsDiv.appendChild(unarchiveForm);
                    actionsCell.appendChild(actionsDiv);
                    row.appendChild(actionsCell);
                    tableBody.appendChild(row);
                });

                const hasCases = cases.length > 0;
                table.hidden = !hasCases;
                emptyState.hidden = hasCases;
                emptyState.textContent = 'No archived cases found.';
            };

            const updateCases = async () => {
                activeRequest?.abort();
                activeRequest = new AbortController();
                const params = new URLSearchParams(new FormData(form));
                params.set('ajax', '1');
                const requestUrl = `${form.action}?${params.toString()}`;
                form.setAttribute('aria-busy', 'true');

                try {
                    const response = await fetch(requestUrl, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        signal: activeRequest.signal
                    });
                    const data = await response.json();
                    if (!response.ok || !data.success) throw new Error(data.message || 'Search failed.');
                    renderCases(data.cases);
                    params.delete('ajax');
                    const query = params.toString();
                    history.replaceState(null, '', query ? `${form.action}?${query}` : form.action);
                } catch (error) {
                    if (error.name !== 'AbortError') {
                        table.hidden = true;
                        emptyState.hidden = false;
                        emptyState.textContent = 'Unable to filter archived cases. Please try again.';
                    }
                } finally {
                    form.removeAttribute('aria-busy');
                }
            };

            const debounceSearch = () => {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(updateCases, 400);
            };

            textInputs.forEach((input) => input.addEventListener('input', debounceSearch));
            form.addEventListener('submit', (event) => {
                event.preventDefault();
                clearTimeout(debounceTimer);
                updateCases();
            });
            clearButton.addEventListener('click', () => {
                clearTimeout(debounceTimer);
                textInputs.forEach((control) => control.value = '');
                updateCases();
            });

            document.addEventListener('click', (event) => {
                const button = event.target.closest('[data-swal-confirm]');
                if (!button) return;
                event.preventDefault();
                const caseNumber = button.closest('tr')?.querySelector('td')?.textContent?.trim() || 'This case';
                const options = {
                    icon: 'question',
                    title: 'Restore this case?',
                    text: `${caseNumber} will return to active cases with its previous status.`,
                    showCancelButton: true,
                    confirmButtonText: 'Restore Case',
                    cancelButtonText: 'Cancel',
                    reverseButtons: true,
                    allowOutsideClick: false
                };
                (window.DARISAlert?.fire(options) || Swal.fire(options)).then((result) => {
                    if (result.isConfirmed) {
                        button.form.requestSubmit(button);
                    }
                });
            });
        })();
    </script>
</body>

</html>
