<?php

namespace App\Http\Controllers;

use App\Helpers\Security;
use App\Models\AuditLog;
use App\Models\CaseApproval;
use App\Models\CaseRecord;
use App\Models\ReformationParticipant;
use App\Models\ReformationRecord;
use App\Services\ReformationProgressPdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Reformation Progress and Completion Report (PDF) for the assigned
 * Reformation Coordinator, or the SDRU Head once a reformation report or
 * closure has been submitted for review. Linked from the case page with the
 * session CSRF token in the query string. ?participant=all (default) or the id
 * of one participant of this case limits it to that person's session records.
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
        $headParticipantIds = []; // participants whose own final report was forwarded to the Head
        if (in_array($role, ['head-of-sdru', 'sdru-head'], true)) {
            foreach (CaseApproval::forCase($complaintId) as $approval) {
                if (!in_array($approval['status'] ?? '', ['Pending', 'Approved', 'Rejected'], true)) continue;
                if (in_array($approval['action_type'] ?? '', ['reformation_report_submit', 'reformation_closure', 'reformation_completed'], true)) {
                    $headCanReview = true;
                }
                if (($approval['action_type'] ?? '') === ReformationParticipant::REPORT_REVIEW_ACTION && !empty($approval['participant_id'])) {
                    $headParticipantIds[] = (int) $approval['participant_id'];
                }
            }
            // A participant-level review gives access to that participant's record only.
            $requested = (string) $request->query('participant', 'all');
            if (!$headCanReview && $headParticipantIds && ctype_digit($requested) && in_array((int) $requested, $headParticipantIds, true)) {
                $headCanReview = true;
            }
        }
        if (!$assignedCoordinator && !$headCanReview && $role !== 'admin') {
            return response('You are not authorized to generate this Reformation report.', 403);
        }

        // Whose records to include: "all" (default) or one participant of THIS case, filtered here by participant id.
        // Only the people assigned to reformation are included (never the whole case by default); a reformation
        // assigned before participants existed keeps the original one-list report.
        $participants = ReformationParticipant::forCase($complaintId);
        $selection = $participants ? (string) $request->query('participant', 'all') : 'all';
        $selected = $participants;
        if ($selection !== 'all') {
            $selected = ctype_digit($selection)
                ? array_values(array_filter($participants, static fn ($p) => (int) $p['participant_id'] === (int) $selection))
                : [];
            if (!$selected) {
                return response('That participant is not part of this reformation case.', 404);
            }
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
        $recordsFor = static fn (int $participantId) => array_values(array_filter($records, static fn ($r) => (int) ($r['participant_id'] ?? 0) === $participantId));
        // Sessions recorded before participants existed are not linked to anyone; they appear only under "All Participants".
        $unlinkedRecords = array_values(array_filter($records, static fn ($r) => empty($r['participant_id'])));
        $includedRecords = ($participants && $selection !== 'all') ? $recordsFor((int) $selected[0]['participant_id']) : $records;

        $respondents = CaseRecord::getRespondents($complaintId);
        $coordinatorName = trim(($case['reformation_coordinator_first_name'] ?? '') . ' ' . ($case['reformation_coordinator_last_name'] ?? '')) ?: 'Not Assigned';
        $respondentNames = implode(', ', array_filter(array_map(static fn ($row) => trim((string) ($row['full_name'] ?? '')), $respondents))) ?: 'None Recorded';

        $counts = ['total' => count($includedRecords), 'attended' => 0, 'absent' => 0, 'excused' => 0, 'rescheduled' => 0];
        foreach ($includedRecords as $record) {
            $key = strtolower((string) ($record['attendance'] ?? ''));
            if (array_key_exists($key, $counts)) $counts[$key]++;
        }

        $label = static fn (array $p) => $p['full_name'] . ' (' . ucfirst((string) $p['participant_role']) . ')';
        $completedCount = count(array_filter($selected, static fn ($p) => ($p['status'] ?? '') === 'Completed'));
        $allCompleted = $selected && $completedCount === count($selected);
        $scope = !$participants ? 'All Sessions' : ($selection === 'all' ? 'All Participants' : $label($selected[0]));
        $participantStatus = !$participants ? 'N/A' : ($selection === 'all'
            ? $completedCount . ' of ' . count($selected) . ' Completed'
            : ReformationParticipant::statusLabel($selected[0]['status'] ?? ''));

        $generatedBy = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?: ($user['email'] ?? 'Authorized User');
        $generatedRole = ucwords(str_replace('-', ' ', $role));
        $pdf = new ReformationProgressPdf(public_path('assets/clsulogo.png'), $generatedBy, $generatedRole);
        $pdf->AddPage();
        $pdf->titleBlock();
        if ($participants && $selection !== 'all') {
            $pdf->notice('PARTICIPANT RECORD: ' . $label($selected[0]) . ' - Status: ' . ReformationParticipant::statusLabel($selected[0]['status'] ?? '')
                . '. Only this participant\'s sessions are included.', false);
        }
        if ($participants && !$allCompleted) {
            $pdf->notice('INTERIM RECORD - Reformation is not yet completed for ' . ($selection === 'all' ? 'every participant' : $selected[0]['full_name'])
                . '. This document lists the sessions recorded so far and is not a final reformation report.', true);
        }
        if ($participants && $selection !== 'all') {
            // One participant: shared case details plus that person's own identity, status, sessions and dates
            // (their status, not the case status: a participant can be Completed while the case is still in progress).
            $person = $selected[0];
            $firstSession = $includedRecords[0]['progress_date'] ?? $includedRecords[0]['created_at'] ?? null;
            $pdf->sectionTitle('1. Case & Participant Information');
            $pdf->keyValues([
                'Case Number' => $case['case_number'] ?? 'N/A',
                'Classification' => $case['case_classification'] ?? 'N/A',
                'Reformation Participant' => $label($person),
                'Reformation Status' => ReformationParticipant::statusLabel($person['status'] ?? ''),
                'Assigned Coordinator' => $coordinatorName,
                'Sessions Recorded' => (string) count($includedRecords),
                'Reformation Start Date' => $firstSession ? date('M d, Y', strtotime($firstSession)) : 'No sessions yet',
                'Completion Date' => ($person['status'] ?? '') === 'Completed' && !empty($person['completed_at'])
                    ? date('M d, Y', strtotime($person['completed_at'])) : 'Not Completed',
                'Date Assigned' => !empty($person['assigned_at']) ? date('M d, Y', strtotime($person['assigned_at'])) : 'N/A',
            ]);
        } else {
            $pdf->sectionTitle('1. Case Information');
            $pdf->keyValues([
                'Case Number' => $case['case_number'] ?? 'N/A',
                'Classification' => $case['case_classification'] ?? 'N/A',
                // The people assigned to reformation, with their role, one per line (an older reformation without
                // participants has no such list and keeps the case's respondents).
                ...($participants
                    ? ['Reformation Participant(s)' => implode("\n", array_map($label, $selected))]
                    : ['Respondent(s)' => $respondentNames]),
                'Reformation Status' => $case['status'] ?? 'N/A',
                'Assigned Coordinator' => $coordinatorName,
                'Date Referred' => !empty($case['reformation_referred_at']) ? date('M d, Y', strtotime($case['reformation_referred_at'])) : 'N/A',
                'Reformation Start Date' => !empty($case['reformation_started_at']) ? date('M d, Y', strtotime($case['reformation_started_at'])) : 'Not Started',
                'Completion Date' => !empty($case['reformation_completed_at']) ? date('M d, Y', strtotime($case['reformation_completed_at'])) : 'Not Completed',
                'Report Scope' => $scope,
                'Participant Status' => $participantStatus,
            ]);
        }
        $pdf->sectionTitle('2. Reformation Summary');
        $pdf->summary($counts);
        $pdf->sectionTitle('3. Complete Session History');

        if (!$participants) {
            // An older reformation without participants: one list, as before.
            if (!$records) $pdf->emptyRow('No Reformation sessions have been recorded.');
            foreach ($records as $index => $record) $pdf->session($record, $index + 1);
        } else {
            foreach ($selected as $participant) {
                $statusLabel = ReformationParticipant::statusLabel($participant['status'] ?? '');
                $pdf->participantHeading($label($participant), $statusLabel);
                if (($participant['status'] ?? '') !== 'Completed') {
                    $pdf->notice('Current status: ' . $statusLabel . '. Reformation is still in progress for this participant; the sessions below are not a final record.', true);
                }
                $own = $recordsFor((int) $participant['participant_id']);
                $attendance = array_count_values(array_map(static fn ($r) => (string) ($r['attendance'] ?? 'Attended'), $own));
                $pdf->attendanceLine(count($own), $attendance);
                if (!$own) $pdf->emptyRow('No sessions have been recorded for this participant yet.');
                foreach ($own as $index => $record) $pdf->session($record, $index + 1);
                if (($participant['status'] ?? '') === 'Completed') {
                    $pdf->outcome((string) ($participant['outcome'] ?: 'Completed')
                        . (!empty($participant['completed_at']) ? ' (completed ' . date('M d, Y', strtotime($participant['completed_at'])) . ')' : ''));
                }
            }
            if ($selection === 'all' && $unlinkedRecords) {
                $pdf->participantHeading('Sessions not linked to a participant', 'Recorded earlier');
                foreach ($unlinkedRecords as $index => $record) $pdf->session($record, $index + 1);
            }
        }
        $pdf->signatureBlock();
        $pdf->generationInfo();

        AuditLog::record($user, 'Reformation PDF Generated', 'Generated Reformation Progress and Completion Report for ' . ($case['case_number'] ?? ('case #' . $complaintId)) . ' (' . $scope . ').');
        $filename = 'reformation-' . preg_replace('/[^A-Za-z0-9_-]/', '-', (string) ($case['case_number'] ?? $complaintId))
            . ($participants && $selection !== 'all' ? '-' . preg_replace('/[^a-z0-9_-]+/', '-', strtolower($selected[0]['participant_role'] . '-' . $selected[0]['full_name'])) : '') . '.pdf';
        $disposition = $request->query('download') === '1' ? 'attachment' : 'inline';

        return response($pdf->Output('S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition . '; filename="' . $filename . '"',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
            'Pragma' => 'public',
        ]);
    }
}
