<?php

namespace App\Http\Controllers;

use App\Helpers\Security;
use App\Models\AuditLog;
use App\Models\CaseApproval;
use App\Models\CaseRecord;
use App\Models\ReformationRecord;
use App\Models\ReformationReport;
use App\Services\ReformationProgressPdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Reformation Progress and Completion Report (PDF) for the assigned
 * Reformation Coordinator, or the SDRU Head once a reformation report or
 * closure has been submitted for review. Linked from the case page with the
 * session CSRF token in the query string.
 */
class ReformationController extends Controller
{
    public function pdf(Request $request): Response
    {
        if (!Security::validateCsrfToken((string) $request->query('csrf_token', ''))) {
            return response('Invalid or expired report link. Refresh the Reformation Record page and try again.', 403);
        }

        $user = $request->user()->getAttributes();
        $complaintId = (int) $request->query('id', 0);
        $case = $complaintId > 0 ? CaseRecord::findCase($complaintId) : null;
        if (!$case) {
            return response('Reformation case not found.', 404);
        }

        $role = Security::normalizeRole($user['role'] ?? '');
        $assignedCoordinator = $role === 'reformation-coordinator'
            && (int) ($case['assigned_reformation_coordinator_account_id'] ?? 0) === (int) $user['account_id'];
        $headCanReview = false;
        if (in_array($role, ['head-of-sdru', 'sdru-head'], true)) {
            foreach (CaseApproval::forCase($complaintId) as $approval) {
                if (in_array($approval['action_type'] ?? '', ['reformation_report_submit', 'reformation_closure', 'reformation_completed'], true)
                    && in_array($approval['status'] ?? '', ['Pending', 'Approved', 'Rejected'], true)) {
                    $headCanReview = true;
                    break;
                }
            }
        }
        if (!$assignedCoordinator && !$headCanReview && $role !== 'admin') {
            return response('You are not authorized to generate this Reformation report.', 403);
        }

        $records = ReformationRecord::forCase($complaintId);
        usort($records, static function ($a, $b) {
            $dateA = strtotime($a['progress_date'] ?? $a['created_at'] ?? '0');
            $dateB = strtotime($b['progress_date'] ?? $b['created_at'] ?? '0');
            if ($dateA === $dateB) {
                return ((int) ($a['reformation_record_id'] ?? 0)) <=> ((int) ($b['reformation_record_id'] ?? 0));
            }
            return $dateA <=> $dateB;
        });

        $reports = ReformationReport::forCase($complaintId);
        $approvals = CaseApproval::forCase($complaintId);
        $respondents = CaseRecord::getRespondents($complaintId);
        $coordinatorName = trim(($case['reformation_coordinator_first_name'] ?? '') . ' ' . ($case['reformation_coordinator_last_name'] ?? '')) ?: 'Not Assigned';
        $respondentNames = implode(', ', array_filter(array_map(static fn ($row) => trim((string) ($row['full_name'] ?? '')), $respondents))) ?: 'None Recorded';

        $counts = ['total' => count($records), 'attended' => 0, 'absent' => 0, 'excused' => 0, 'rescheduled' => 0];
        foreach ($records as $record) {
            $key = strtolower((string) ($record['attendance'] ?? ''));
            if (array_key_exists($key, $counts)) $counts[$key]++;
        }

        $generatedBy = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?: ($user['email'] ?? 'Authorized User');
        $generatedRole = ucwords(str_replace('-', ' ', $role));
        $pdf = new ReformationProgressPdf(public_path('assets/clsulogo.png'), $generatedBy, $generatedRole);
        $pdf->AddPage();
        $pdf->titleBlock();
        $pdf->sectionTitle('1. Case Information');
        $pdf->keyValues([
            'Case Number' => $case['case_number'] ?? 'N/A',
            'Classification' => $case['case_classification'] ?? 'N/A',
            'Respondent(s)' => $respondentNames,
            'Reformation Status' => $case['status'] ?? 'N/A',
            'Assigned Coordinator' => $coordinatorName,
            'Date Referred' => !empty($case['reformation_referred_at']) ? date('M d, Y', strtotime($case['reformation_referred_at'])) : 'N/A',
            'Reformation Start Date' => !empty($case['reformation_started_at']) ? date('M d, Y', strtotime($case['reformation_started_at'])) : 'Not Started',
            'Completion Date' => !empty($case['reformation_completed_at']) ? date('M d, Y', strtotime($case['reformation_completed_at'])) : 'Not Completed',
        ]);
        $pdf->sectionTitle('2. Reformation Summary');
        $pdf->summary($counts);
        $pdf->sectionTitle('3. Complete Session History');
        if (!$records) {
            $pdf->SetFont('Helvetica', 'I', 8);
            $pdf->Cell(0, 8, 'No Reformation sessions have been recorded.', 1, 1, 'C');
        } else {
            foreach (array_values($records) as $index => $record) {
                $pdf->session($record, $index + 1);
            }
        }
        $pdf->sectionTitle('4. Reformation Report');
        $pdf->reportRows($reports);
        $pdf->Ln(4);
        $pdf->sectionTitle('5. SDRU Head Verification / Approval');
        $pdf->reviewRows($approvals);
        $pdf->signatureBlock();
        $pdf->generationInfo();

        AuditLog::record($user, 'Reformation PDF Generated', 'Generated Reformation Progress and Completion Report for ' . ($case['case_number'] ?? ('case #' . $complaintId)) . '.');
        $filename = 'reformation-' . preg_replace('/[^A-Za-z0-9_-]/', '-', (string) ($case['case_number'] ?? $complaintId)) . '.pdf';
        $disposition = $request->query('download') === '1' ? 'attachment' : 'inline';

        return response($pdf->Output('S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition . '; filename="' . $filename . '"',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
            'Pragma' => 'public',
        ]);
    }
}
