<?php

namespace App\Http\Controllers;

use App\Helpers\Security;
use App\Http\Controllers\Concerns\HandlesLegacyRequest;
use App\Models\AuditLog;
use App\Models\Report;
use App\Services\SicmsReportPdf;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Throwable;

class ReportController extends Controller
{
    use HandlesLegacyRequest;

    private $allowedRoles = ['admin', 'sdr-staff', 'sdru-staff', 'coordinator', 'reformation-coordinator', 'head-of-sdru', 'sdru-head'];
    private const PDF_COLUMNS = [
        'case_number' => 'Case Number',
        'student_name' => 'Student Name',
        'gender' => 'Sex',
        'classification' => 'Classification',
        'status' => 'Status',
        'coordinator' => 'Coordinator',
        'college' => 'College',
        'submitted_date' => 'Submitted Date',
    ];

    // ---- HTTP entry points ---------------------------------------------------------

    /** Reports & analytics (analytics/yearly modes, ?ajax=1 JSON, ?export=excel|pdf|print). */
    public function index(Request $request)
    {
        return $this->render($request);
    }

    /** The discipline coordinator's own-case report (legacy reports/coordinator.php); same page, own-case data. */
    public function coordinator(Request $request)
    {
        $request->query->set('coordinator_report', '1');
        return $this->render($request);
    }

    private function render(Request $request)
    {
        $this->bootLegacyRequest($request);
        $this->authenticate();
        $viewData = $this->reportData();

        // As in the legacy view, print mode comes from the query string (the data array always carries isPrint = false).
        return view('reports.index', ['isPrint' => ($this->get['export'] ?? '') === 'print'] + $viewData + [
            'summary' => [],
            'charts' => [],
            'rows' => [],
            'yearly' => [],
            'mode' => 'analytics',
            'errors' => [],
            'sexRange' => '',
        ]);
    }

    /** Ends the request with a file download built from echoed output (legacy header() + echo + exit). */
    private function downloadExit(string $body, string $contentType, string $filename): never
    {
        throw new HttpResponseException(response($body, 200, [
            'Content-Type' => $contentType,
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]));
    }

    /** FPDF Output('D') equivalent. */
    private function pdfExit(SicmsReportPdf $pdf, string $filename): never
    {
        throw new HttpResponseException(response($pdf->Output('S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
            'Pragma' => 'public',
        ]));
    }

    // ---- Ported from the original controller -------------------------------------

    private function reportData() {
        $filters = Report::normalizeFilters($this->get);
        $roleKey = strtolower(str_replace(['_', ' '], '-', $this->user['role'] ?? ''));
        $isCoordinatorReport = ($this->get['coordinator_report'] ?? '') === '1';
        if ($isCoordinatorReport) {
            if ($roleKey !== 'coordinator') {
                $this->deny(403, 'This report is available only to discipline coordinators.');
            }
            $filters['coordinator'] = (int) $this->user['account_id'];
        }
        if ($roleKey === 'reformation-coordinator') {
            $filters['report_scope'] = 'reformation';
        }
        $errors = Report::validateFilters($this->get, $filters);
        $isAjax = ($this->get['ajax'] ?? '') === '1';
        // Dashboard Analytics is the single reports interface for every authorized role.
        // Ignore legacy ?report=yearly links without changing shared report queries or exports.
        $mode = 'analytics';

        if ($errors && $isAjax) {
            $this->jsonExit(['success' => false, 'errors' => $errors], 422);
        }

        if ($errors && !empty($this->get['export'])) {
            $this->deny(422, htmlspecialchars(implode(' ', $errors), ENT_QUOTES, 'UTF-8'));
        }

        if ($mode === 'yearly') {
            $data = Report::getYearlyData($filters, !$isAjax);

            if ($isAjax) {
                $this->jsonYearly($filters, $data);
            }

            if (!empty($this->get['export'])) {
                if (!Security::validateCsrfToken($this->get['csrf_token'] ?? '')) {
                    $this->deny(403, 'Your session expired or this report page is outdated. Refresh the page and try the export again.');
                }

                $this->exportYearly($this->get['export'], $filters, $data);
            }

            return [
                'user' => $this->user,
                'filters' => $filters,
                'mode' => 'yearly',
                'yearly' => $data['yearly'],
                'options' => $data['options'] ?? [],
                'isPrint' => ($this->get['export'] ?? '') === 'print',
                'errors' => $errors,
            ];
        }

        $data = Report::getDashboardData($filters, !$isAjax);

        if ($isAjax) {
            $this->json($filters, $data);
        }

        if (!empty($this->get['export'])) {
            if (!Security::validateCsrfToken($this->get['csrf_token'] ?? '')) {
                $this->deny(403, 'Your session expired or this report page is outdated. Refresh the page and try the export again.');
            }

            $columns = $this->selectedPdfColumns($this->get);
            if (($this->get['export'] ?? '') === 'pdf' && !$columns) {
                $this->deny(422, 'Select at least one column to include in the report.');
            }
            $this->export($this->get['export'], $filters, $data, $columns);
        }

        return [
            'user' => $this->user,
            'filters' => $filters,
            'mode' => 'analytics',
            'summary' => $data['summary'],
            'charts' => [
                'casesByMonth' => $data['casesByMonth'],
                'casesByYear' => $data['casesByYear'],
                'casesByClassification' => $data['casesByClassification'],
                'casesByStatus' => $data['casesByStatus'],
                'casesByCollege' => $data['casesByCollege'],
                'casesByCoordinator' => $data['casesByCoordinator'],
                'hearingsByMonth' => $data['hearingsByMonth'],
                'sexComplainants' => $data['casesBySex'],
                'sexRespondents' => $data['respondentsBySex'],
            ],
            'sexRange' => $this->sexDisaggregatedRange($filters, $data['rows']),
            'rows' => $data['rows'],
            'options' => $data['options'],
            'isPrint' => false,
            'errors' => $errors,
        ];
    }

    private function exportYearly($type, array $filters, array $data) {
        if ($type === 'excel') {
            AuditLog::record($this->user, 'Report Generation', 'Generated Excel yearly report.');
            $this->exportExcelYearly($filters, $data);
        }

        if ($type === 'pdf') {
            AuditLog::record($this->user, 'Report Generation', 'Generated PDF yearly report.');
            $this->exportPdfYearly($filters, $data);
        }

        if ($type === 'print') {
            AuditLog::record($this->user, 'Report Generation', 'Opened printable yearly report.');
            return;
        }
    }

    private function export($type, array $filters, array $data, array $columns = []) {
        if ($type === 'excel') {
            AuditLog::record($this->user, 'Report Generation', 'Generated Excel report.');
            $this->exportExcel($filters, $data);
        }

        if ($type === 'pdf') {
            AuditLog::record($this->user, 'Report Generation', 'Generated PDF report.');
            $this->exportPdf($filters, $data, $columns ?: array_keys(self::PDF_COLUMNS));
        }

        if ($type === 'print') {
            AuditLog::record($this->user, 'Report Generation', 'Opened printable report.');
            return;
        }
    }

    private function json(array $filters, array $data) {
        try {
            $payload = [
                'success' => true,
                'mode' => 'analytics',
                'filters' => $filters,
                'summary' => $data['summary'],
                'sexRange' => $this->sexDisaggregatedRange($filters, $data['rows']),
                'charts' => [
                    'casesByMonth' => $this->chartPayload($data['casesByMonth']),
                    'casesByYear' => $this->chartPayload($data['casesByYear']),
                    'casesByClassification' => $this->chartPayload($data['casesByClassification']),
                    'casesByStatus' => $this->chartPayload($data['casesByStatus']),
                    'casesByCollege' => $this->chartPayload($data['casesByCollege']),
                    'casesByCoordinator' => $this->chartPayload($data['casesByCoordinator']),
                    'hearingsByMonth' => $this->chartPayload($data['hearingsByMonth']),
                    'sexComplainants' => $this->chartPayload($data['casesBySex']),
                    'sexRespondents' => $this->chartPayload($data['respondentsBySex']),
                ],
                'rows' => $data['rows'],
            ];
            json_encode($payload, JSON_THROW_ON_ERROR);
        } catch (Throwable $exception) {
            $this->jsonExit(['success' => false, 'message' => 'Unable to generate report data.']);
        }

        $this->jsonExit($payload);
    }

    private function jsonYearly(array $filters, array $data) {
        try {
            $payload = [
                'success' => true,
                'mode' => 'yearly',
                'filters' => $filters,
                'yearly' => $data['yearly'],
            ];
            json_encode($payload, JSON_THROW_ON_ERROR);
        } catch (Throwable $exception) {
            $this->jsonExit(['success' => false, 'message' => 'Unable to generate yearly report data.'], 500);
        }

        $this->jsonExit($payload);
    }

    private function chartPayload(array $rows) {
        return [
            'labels' => array_column($rows, 'label'),
            'values' => array_map('intval', array_column($rows, 'total')),
        ];
    }

    private function exportExcel(array $filters, array $data) {
        $filename = 'daris-report-' . date('Y-m-d') . '.xls';
        ob_start();

        echo '<html><head><meta charset="UTF-8"><style>table{border-collapse:collapse}th{background:#123c1b;color:#fff;font-weight:bold}th,td{border:1px solid #b8c7b5;padding:7px;white-space:nowrap}.title{font-size:18px;font-weight:bold}.meta{color:#536052}</style></head><body><table>';
        echo '<tr><td class="title" colspan="9">DARIS Case Report</td></tr>';
        echo '<tr><td class="meta" colspan="9">Generated by ' . $this->html($this->displayName()) . ' on ' . $this->html(date('F d, Y h:i A')) . '</td></tr>';
        echo '<tr><td class="meta" colspan="9">Filters: ' . $this->html(implode('; ', $this->filterSummary($filters, $data['options'] ?? [])) ?: 'All records') . '</td></tr><tr></tr>';
        echo '<tr><th>Case Number</th><th>Complainant</th><th>Complainant Type</th><th>Sex</th><th>Classification</th><th>Status</th><th>Coordinator</th><th>College</th><th>Date Submitted</th></tr>';

        foreach ($data['rows'] as $row) {
            echo '<tr>';
            foreach ([$row['case_number'], $row['complainant_name'], other_label($row['complainant_type'] ?? 'Student', $row['complainant_type_other'] ?? null), $row['complainant_gender'] ?: 'Not provided', $row['case_classification'], case_status_label($row['status']), trim($row['coordinator_name']) ?: 'Unassigned', $row['complainant_college'], $row['submitted_at']] as $value) {
                echo '<td>' . $this->html($this->excelCell($value)) . '</td>';
            }
            echo '</tr>';
        }

        echo '</table></body></html>';

        $this->downloadExit(ob_get_clean(), 'application/vnd.ms-excel; charset=utf-8', $filename);
    }

    private function exportPdf(array $filters, array $data, array $columns) {
        $pdf = new SicmsReportPdf(
            public_path('assets/clsulogo.png'),
            $this->displayName(),
            $this->displayRole()
        );
        $pdf->AddPage();
        $pdf->reportHeading($this->allFilterValues($filters, $data['options'] ?? []));
        $pdf->executiveSummary($data['summary']);

        $chart = fn(string $key) => chart_payload($data[$key] ?? []);
        $hasCharts = array_filter(['casesByStatus', 'casesByClassification', 'casesByCollege', 'casesByMonth'],
            fn($key) => array_sum($chart($key)['values']) > 0);
        if ($hasCharts) {
            $pdf->sectionTitle('Charts');
            foreach (['casesByStatus' => 'Cases by Status', 'casesByClassification' => 'Cases by Classification', 'casesByCollege' => 'Cases by College'] as $key => $title) {
                $payload = $chart($key);
                $pdf->horizontalBarChart($title, $payload['labels'], $payload['values']);
            }
            $monthly = $chart('casesByMonth');
            $pdf->barChart('Cases by Month', $monthly['labels'], $monthly['values']);
        }

        $pdf->sectionTitle('Case Report');

        if (empty($data['rows'])) {
            $pdf->SetFont('Helvetica', '', 9);
            $pdf->Cell(0, 10, 'No records found for the selected filters.', 1, 1, 'C');
        } else {
            $pdf->setCaseColumns(array_intersect_key(self::PDF_COLUMNS, array_flip($columns)));
            $pdf->caseTableHeader();
            foreach ($data['rows'] as $row) {
                $values = [
                    'case_number' => $row['case_number'],
                    'student_name' => $row['complainant_name'] . ' (' . other_label($row['complainant_type'] ?? 'Student', $row['complainant_type_other'] ?? null) . ')',
                    'gender' => $row['complainant_gender'] ?: 'Not provided',
                    'classification' => $row['case_classification'],
                    'status' => case_status_label($row['status']),
                    'coordinator' => trim($row['coordinator_name']) ?: 'Unassigned',
                    'college' => $row['complainant_college'],
                    'submitted_date' => date('Y-m-d', strtotime($row['submitted_at'])),
                ];
                $pdf->caseRow(array_map(static fn($column) => $values[$column], $columns));
            }
        }

        $pdf->finalSignature();
        $this->pdfExit($pdf, 'daris-report-' . date('Y-m-d') . '.pdf');
    }

    private function selectedPdfColumns(array $input): array {
        if (!array_key_exists('pdf_columns', $input)) {
            return array_keys(self::PDF_COLUMNS);
        }

        $submitted = $input['pdf_columns'];
        if (!is_array($submitted)) {
            return [];
        }

        $valid = array_unique(array_filter($submitted, static fn($column) => is_string($column) && array_key_exists($column, self::PDF_COLUMNS)));
        return array_keys(array_intersect_key(self::PDF_COLUMNS, array_flip($valid)));
    }

    private function exportExcelYearly(array $filters, array $data) {
        $yearly = $data['yearly'];
        $filename = 'daris-yearly-report-' . date('Y-m-d') . '.xls';
        ob_start();

        echo '<html><head><meta charset="UTF-8"><style>table{border-collapse:collapse}th{background:#123c1b;color:#fff;font-weight:bold}th,td{border:1px solid #b8c7b5;padding:7px;white-space:nowrap}.title{font-size:18px;font-weight:bold}.meta{color:#536052}.sub{font-size:13px;font-weight:bold;color:#123c1b}</style></head><body>';

        echo '<table>';
        echo '<tr><td class="title">YEARLY CASES REPORT</td></tr>';
        echo '<tr><td class="meta">Generated by ' . $this->html($this->displayName()) . ' on ' . $this->html(date('F d, Y h:i A')) . '</td></tr>';
        echo '<tr><td class="meta">Year: ' . $this->html(!empty($filters['year']) ? $filters['year'] : 'All Years') . ' | Filters: ' . $this->html(implode('; ', $this->filterSummary($filters, $data['options'] ?? [])) ?: 'All records') . '</td></tr>';
        echo '</table><br>';

        $this->excelSection('1. Summary', [
            ['Total Cases', $yearly['summary']['total_cases'] ?? 0],
            ['Pending', $yearly['summary']['pending_cases'] ?? 0],
            ['Ongoing', $yearly['summary']['ongoing_cases'] ?? 0],
            ['Resolved', $yearly['summary']['resolved_cases'] ?? 0],
            ['Archived', $yearly['summary']['archived_cases'] ?? 0],
            ['Rejected', $yearly['summary']['rejected_cases'] ?? 0],
        ], ['Metric', 'Count']);

        $this->excelSection(
            '2. Yearly Case Trend',
            array_map(fn($index) => [$yearly['trend']['labels'][$index], $yearly['trend']['values'][$index]], array_keys($yearly['trend']['labels'] ?: [])),
            ['Year', 'Total Cases']
        );

        $this->excelPivotSection('3. Case Status Breakdown', $yearly['statusByYear']);
        $this->excelPivotSection('4. Case Classification Breakdown', $yearly['classificationByYear']);

        if (!empty($yearly['monthly'])) {
            $monthlyRows = array_map(fn($month) => [$month['month'], $month['total']], $yearly['monthly']);
            $monthlyRows[] = ['Total', array_sum(array_column($yearly['monthly'], 'total'))];
            $this->excelSection(
                '5. Monthly Case Breakdown (' . (int) $filters['year'] . ')',
                $monthlyRows,
                ['Month', 'Cases']
            );
        }

        $comparison = $yearly['comparison'] ?? [];
        if (!empty($comparison['has_previous'])) {
            $this->excelSection('6. Year-over-Year Comparison', [
                [$comparison['current_year'] . ' Total Cases', $comparison['current_total']],
                [$comparison['previous_year'] . ' Total Cases', $comparison['previous_total']],
                [ucfirst($comparison['direction']), (($comparison['difference'] > 0 ? '+' : '') . $comparison['difference']) . ' cases'],
                ['Percentage Change', number_format($comparison['percent'], 2) . '%'],
            ], ['Metric', 'Value']);
        }

        echo '</body></html>';
        $this->downloadExit(ob_get_clean(), 'application/vnd.ms-excel; charset=utf-8', $filename);
    }

    private function excelPivotSection($title, array $pivot) {
        $headers = array_merge(['Year'], $pivot['columns'] ?? [], ['Total']);
        $rows = [];

        foreach (($pivot['rows'] ?? []) as $row) {
            $line = [$row['year']];
            foreach (($pivot['columns'] ?? []) as $column) {
                $line[] = $row['values'][$column] ?? 0;
            }
            $line[] = $row['total'];
            $rows[] = $line;
        }

        $totalLine = ['Total'];
        foreach (($pivot['columns'] ?? []) as $column) {
            $totalLine[] = $pivot['grand'][$column] ?? 0;
        }
        $totalLine[] = $pivot['grand_total'] ?? 0;
        $rows[] = $totalLine;

        $this->excelSection($title, $rows, $headers);
    }

    private function excelSection($title, array $rows, array $headers = []) {
        echo '<table><tr><td class="sub">' . $this->html($title) . '</td></tr></table>';
        echo '<table>';
        if (!empty($headers)) {
            echo '<tr>';
            foreach ($headers as $header) {
                echo '<th>' . $this->html($header) . '</th>';
            }
            echo '</tr>';
        }
        foreach ($rows as $row) {
            echo '<tr>';
            foreach ($row as $cell) {
                echo '<td>' . $this->html($this->excelCell($cell)) . '</td>';
            }
            echo '</tr>';
        }
        echo '</table><br>';
    }

    private function exportPdfYearly(array $filters, array $data) {
        $yearly = $data['yearly'];
        $pdf = new SicmsReportPdf(
            public_path('assets/clsulogo.png'),
            $this->displayName(),
            $this->displayRole()
        );
        $pdf->AddPage();
        $pdf->yearlyHeading(!empty($filters['year']) ? (string) $filters['year'] : 'All Years');
        $pdf->yearlySummaryBlock($yearly['summary']);

        $section = 2;
        $pdf->sectionTitle(($section++) . '. Yearly Case Trend');
        $trendLabels = array_map('strval', $yearly['trend']['labels']);
        $trendValues = array_map('intval', $yearly['trend']['values']);
        $trendRows = [];
        foreach ($trendLabels as $index => $label) {
            $trendRows[] = [$label, (string) ($trendValues[$index] ?? 0)];
        }
        if (empty($trendRows)) {
            $trendRows[] = ['No data', '0'];
        }
        $pdf->barChart('Cases by Year', $trendLabels, $trendValues);
        $pdf->renderStatsTable(['Year', 'Total Cases'], $pdf->fitWidths(['Year', 'Total Cases'], $trendRows), $trendRows, ['Total', (string) array_sum($trendValues)]);

        $pdf->sectionTitle(($section++) . '. Case Status Breakdown');
        $this->pdfPivotChart($pdf, 'Cases by Status', $yearly['statusByYear']);
        $this->pdfPivotTable($pdf, $yearly['statusByYear']);

        $pdf->sectionTitle(($section++) . '. Case Classification Breakdown');
        $this->pdfPivotChart($pdf, 'Cases by Classification', $yearly['classificationByYear']);
        $this->pdfPivotTable($pdf, $yearly['classificationByYear']);

        if (!empty($yearly['monthly'])) {
            $pdf->sectionTitle(($section++) . '. Monthly Case Breakdown (' . (int) $filters['year'] . ')');
            $monthlyRows = array_map(fn($month) => [$month['month'], (string) $month['total']], $yearly['monthly']);
            $monthlyTotal = array_sum(array_column($yearly['monthly'], 'total'));
            $pdf->barChart('Cases by Month', array_column($yearly['monthly'], 'month'), array_column($yearly['monthly'], 'total'));
            $pdf->renderStatsTable(['Month', 'Cases'], $pdf->fitWidths(['Month', 'Cases'], $monthlyRows), $monthlyRows, ['Total', (string) $monthlyTotal]);
        }

        $pdf->sectionTitle(($section++) . '. Year-over-Year Comparison');
        $comparison = $yearly['comparison'] ?? [];
        if (empty($comparison['has_previous'])) {
            $pdf->SetFont('Helvetica', '', 9);
            $pdf->Cell(0, 10, 'No previous year data available for comparison.', 1, 1, 'C');
        } else {
            $comparisonRows = [
                [$comparison['current_year'] . ' Total Cases', (string) $comparison['current_total']],
                [$comparison['previous_year'] . ' Total Cases', (string) $comparison['previous_total']],
                [ucfirst($comparison['direction']), (($comparison['difference'] > 0 ? '+' : '') . $comparison['difference']) . ' cases'],
                ['Percentage Change', number_format($comparison['percent'], 2) . '%'],
            ];
            $pdf->renderStatsTable(['Metric', 'Value'], [90, 183], $comparisonRows);
        }
        $pdf->finalSignature();
        $this->pdfExit($pdf, 'daris-yearly-report-' . date('Y-m-d') . '.pdf');
    }

    /** Totals of a year pivot (all selected years) as a horizontal bar chart; zero rows are left out. */
    private function pdfPivotChart(SicmsReportPdf $pdf, string $title, array $pivot) {
        $labels = $pivot['columns'] ?? [];
        $values = array_map(fn($column) => (int) ($pivot['grand'][$column] ?? 0), $labels);
        $pdf->horizontalBarChart($title, $labels, $values);
    }

    private function pdfPivotTable(SicmsReportPdf $pdf, array $pivot) {
        $columns = array_merge(['Year'], $pivot['columns'] ?? [], ['Total']);
        $rows = [];

        foreach (($pivot['rows'] ?? []) as $row) {
            $line = [(string) $row['year']];
            foreach (($pivot['columns'] ?? []) as $column) {
                $line[] = (string) ($row['values'][$column] ?? 0);
            }
            $line[] = (string) $row['total'];
            $rows[] = $line;
        }

        if (empty($rows)) {
            $pdf->renderStatsTable(['Year', 'Total'], $pdf->columnWidths(2), [['No data', '0']], ['Total', '0']);
            return;
        }

        $grand = ['Total'];
        foreach (($pivot['columns'] ?? []) as $column) {
            $grand[] = (string) ($pivot['grand'][$column] ?? 0);
        }
        $grand[] = (string) $pivot['grand_total'];

        $pdf->renderStatsTable($columns, $pdf->fitWidths($columns, array_merge($rows, [$grand])), $rows, $grand);
    }

    private function filterSummary(array $filters, array $options) {
        $labels = ['date_from' => 'Date From', 'date_to' => 'Date To', 'month' => 'Month', 'year' => 'Year', 'status' => 'Status', 'classification' => 'Classification', 'college' => 'College', 'case_source' => 'Case Source'];
        $summary = [];

        foreach ($labels as $key => $label) {
            if (($filters[$key] ?? '') === '' || ($filters[$key] ?? 0) === 0) continue;
            $value = $key === 'month' ? date('F', mktime(0, 0, 0, (int) $filters[$key], 1)) : $filters[$key];
            $summary[] = $label . ': ' . $value;
        }

        if (!empty($filters['coordinator'])) {
            $name = 'Account #' . (int) $filters['coordinator'];
            foreach ($options['coordinators'] ?? [] as $coordinator) {
                if ((int) $coordinator['account_id'] === (int) $filters['coordinator']) {
                    $name = trim($coordinator['first_name'] . ' ' . $coordinator['last_name']);
                    break;
                }
            }
            $summary[] = 'Coordinator: ' . $name;
        }

        return $summary;
    }

    private function allFilterValues(array $filters, array $options) {
        $values = [
            'Date From' => $filters['date_from'] ?: 'All',
            'Date To' => $filters['date_to'] ?: 'All',
            'Month' => !empty($filters['month']) ? date('F', mktime(0, 0, 0, (int) $filters['month'], 1)) : 'All',
            'Year' => !empty($filters['year']) ? (string) $filters['year'] : 'All',
            'Status' => !empty($filters['status']) ? case_status_label($filters['status']) : 'All',
            'Classification' => $filters['classification'] ?: 'All',
            'Case Source' => !empty($filters['case_source']) ? $filters['case_source'] : 'All',
            'Coordinator' => 'All',
            'College' => $filters['college'] ?: 'All',
        ];

        if (!empty($filters['coordinator'])) {
            $values['Coordinator'] = 'Account #' . (int) $filters['coordinator'];
            foreach ($options['coordinators'] ?? [] as $coordinator) {
                if ((int) $coordinator['account_id'] === (int) $filters['coordinator']) {
                    $values['Coordinator'] = trim($coordinator['first_name'] . ' ' . $coordinator['last_name']);
                    break;
                }
            }
        }

        return $values;
    }

    private function displayName() {
        return trim(($this->user['first_name'] ?? '') . ' ' . ($this->user['last_name'] ?? '')) ?: ($this->user['email'] ?? 'User');
    }

    private function displayRole() {
        $role = trim((string) ($this->user['role'] ?? 'Authorized User'));
        return ucwords(str_replace(['-', '_'], ' ', $role));
    }

    private function html($value) {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    private function excelCell($value) {
        $value = str_replace(["\t", "\r", "\n"], ' ', (string) $value);
        return preg_match('/^[=+\-@]/', $value) ? "'" . $value : $value;
    }

    private function sexDisaggregatedRange(array $filters, array $rows) {
        if (!empty($filters['year'])) {
            return (string) (int) $filters['year'];
        }

        $years = [];

        foreach ($rows as $row) {
            if (!empty($row['submitted_at'])) $years[] = (int) substr($row['submitted_at'], 0, 4);
        }

        $from = !empty($filters['date_from']) ? (int) substr($filters['date_from'], 0, 4) : ($years ? min($years) : 0);
        $to = !empty($filters['date_to']) ? (int) substr($filters['date_to'], 0, 4) : ($years ? max($years) : 0);

        if ($from === 0 || $to === 0) {
            return (string) date('Y');
        }

        return $from === $to ? (string) $from : $from . '–' . $to;
    }

    private function authenticate() {
        // Signed-in, active account: enforced by the auth/active middleware.
        $roleKey = strtolower(str_replace(['_', ' '], '-', $this->user['role']));

        if (!in_array($roleKey, $this->allowedRoles, true)) {
            $this->deny(403, 'Access denied. Admin or SDRU staff account required.');
        }
    }
}
