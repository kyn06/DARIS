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

        return view('audit_logs.index', [
            'user' => $user,
            'isSysAd' => $isSysAd,
            'filters' => $filters,
            'logs' => AuditLog::listLogs($filters, self::PER_PAGE),
            'approvals' => $isSysAd ? [] : CaseApproval::pendingForHead(),
            'options' => AuditLog::filterOptions(),
            'pagination' => $pagination,
            'filterError' => $filterError,
            'auditEndpoint' => route('audit_logs.index'),
        ]);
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
