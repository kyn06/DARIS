<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CaseApproval;
use App\Helpers\Security;
use App\Services\AuditLogPdf;
use App\Services\CaseApprovalWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Throwable;

/**
 * Audit logs: filterable activity trail and PDF export. The pending
 * coordinator-approval queue is only shown to the Head of SDRU.
 */
class AuditLogController extends Controller
{
    private const PER_PAGE = 10;

    public function index(Request $request): View|JsonResponse|Response
    {
        $user = $request->user()->getAttributes();
        $isSysAd = Security::normalizeRole($user['role'] ?? '') === 'sysad';

        if ($request->query('ajax') === '1') {
            return $this->search($request);
        }

        [$filters, $filterError, $pagination] = $this->filtered($request);

        if (!$isSysAd) {
            CaseApprovalWorkflow::reconcileHeadQueue($user);
        }

        if ($request->query('export') === 'pdf') {
            return $this->exportPdf($user, AuditLog::exportRows($filters), $filters, (array) $request->query('columns', []));
        }

        $auditEndpoint = $isSysAd ? route('logs.index') : route('audit_logs.index');

        return view('audit_logs.index', [
            'user' => $user,
            'isSysAd' => $isSysAd,
            'pageTitle' => $isSysAd ? 'Logs' : 'Audit Logs',
            'filters' => $filters,
            'logs' => AuditLog::listLogs($filters, self::PER_PAGE),
            'errorLogs' => $isSysAd ? $this->recentErrorLogs() : [],
            'approvals' => $isSysAd ? [] : CaseApproval::pendingForHead(),
            'options' => AuditLog::filterOptions(),
            'pagination' => $pagination,
            'filterError' => $filterError,
            'auditEndpoint' => $auditEndpoint,
        ]);
    }

    /** Read recent error entries from the configured Laravel log files. */
    private function recentErrorLogs(): array
    {
        $channel = (string) config('logging.default', 'stack');
        $channels = config('logging.channels', []);
        $channelConfig = $channels[$channel] ?? [];
        if (($channelConfig['driver'] ?? '') === 'stack') {
            $stackChannels = $channelConfig['channels'] ?? [];
            $channel = (string) (reset($stackChannels) ?: 'single');
            $channelConfig = $channels[$channel] ?? [];
        }

        if (!in_array($channelConfig['driver'] ?? '', ['single', 'daily'], true)) {
            return [];
        }

        $configuredPath = $channelConfig['path'] ?? storage_path('logs/laravel.log');
        $directory = dirname($configuredPath);
        $basename = basename($configuredPath);
        $files = [];

        if (is_file($configuredPath)) {
            $files[] = $configuredPath;
        }
        if (($channelConfig['driver'] ?? '') === 'daily') {
            $prefix = preg_replace('/\.log$/i', '', $basename);
            $files = array_merge($files, glob($directory . DIRECTORY_SEPARATOR . $prefix . '-*.log') ?: []);
        }

        $files = array_values(array_unique(array_filter($files, 'is_file')));
        usort($files, static fn (string $a, string $b): int => filemtime($b) <=> filemtime($a));
        $files = array_slice($files, 0, 7);
        $entries = [];
        $levelPattern = '/^\[(.*?)\]\s+\S+\.(ERROR|CRITICAL|ALERT|EMERGENCY):\s*(.*)$/i';

        foreach ($files as $path) {
            $contents = @file_get_contents($path);
            if (!is_string($contents) || $contents === '') {
                continue;
            }

            // Bound memory use when a log file grows large; recent events are at the end.
            $contents = substr($contents, -2_000_000);
            foreach (preg_split('/\r\n|\n|\r/', $contents) ?: [] as $line) {
                if (!preg_match($levelPattern, $line, $matches)) {
                    continue;
                }
                $entries[] = [
                    'timestamp' => $matches[1],
                    'level' => strtoupper($matches[2]),
                    'message' => mb_substr(trim($matches[3]), 0, 500),
                ];
            }
        }

        usort($entries, static fn (array $a, array $b): int => strcmp($b['timestamp'], $a['timestamp']));

        return array_slice($entries, 0, 50);
    }

    private function search(Request $request): JsonResponse
    {
        try {
            [$filters, $filterError, $pagination] = $this->filtered($request);

            return response()->json([
                'success' => true,
                'logs' => AuditLog::listLogs($filters, self::PER_PAGE),
                'filters' => $filters,
                'pagination' => $pagination,
                'filterError' => $filterError,
            ], 200, ['X-Content-Type-Options' => 'nosniff'], JSON_UNESCAPED_UNICODE);
        } catch (Throwable) {
            return response()->json(['success' => false, 'message' => 'Unable to load audit logs right now.'], 500);
        }
    }

    /** Filters (date range validated) plus pagination clamped to the last page. */
    private function filtered(Request $request): array
    {
        $filters = AuditLog::filters($request->query());
        $filterError = '';
        if ($filters['date_from'] !== '' && $filters['date_to'] !== '' && $filters['date_from'] > $filters['date_to']) {
            $filterError = 'The start date must be on or before the end date.';
            $filters['date_from'] = '';
            $filters['date_to'] = '';
        }

        $total = AuditLog::countLogs($filters);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $filters['page'] = min($filters['page'], $totalPages);

        return [$filters, $filterError, [
            'total' => $total,
            'perPage' => self::PER_PAGE,
            'currentPage' => $filters['page'],
            'totalPages' => $totalPages,
        ]];
    }

    private function exportPdf(array $user, array $rows, array $filters, array $selectedColumns): Response
    {
        AuditLog::record($user, 'Audit Log Export', 'Generated audit logs PDF export.');

        $generatedBy = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?: ($user['email'] ?? 'User');
        $pdf = new AuditLogPdf(public_path('assets/clsulogo.png'), $generatedBy, $selectedColumns);
        $pdf->AddPage();
        $pdf->reportHeading($filters);
        $pdf->tableHeader();
        foreach ($rows as $row) {
            $pdf->tableRow($row);
        }
        $pdf->recordCount(count($rows));

        $filename = 'daris-audit-logs-' . now()->format('Y-m-d') . '.pdf';

        return response($pdf->Output('S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}
