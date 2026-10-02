<?php

namespace App\Http\Controllers\Concerns;

use App\Helpers\Courses;
use App\Models\AuditLog;
use App\Models\CaseRecord;
use App\Models\Complaint;
use App\Models\Notification;
use App\Services\ComplaintIntake;
use App\Services\FileUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\View\View;
use Throwable;

/**
 * The "Revise a returned complaint" page and submission, shared by the
 * complainant portal and by SDRU staff revising a staff-assisted complaint
 * on the complainant's behalf. Callers resolve and authorise the case first.
 */
trait RevisesComplaints
{
    protected function revisionPage(array $user, array $case, array $revision): View
    {
        $complaintId = (int) $case['complaint_id'];
        $old = session('revision_old', []);
        $respondents = CaseRecord::getRespondents($complaintId);
        $witnesses = CaseRecord::getWitnesses($complaintId);

        if (!empty($old['respondent_name']) && is_array($old['respondent_name'])) {
            $respondents = [];
            foreach ($old['respondent_name'] as $index => $name) {
                $course = Courses::canonical($old['respondent_course'][$index] ?? '');
                $section = trim((string) ($old['respondent_section'][$index] ?? ''));
                $respondents[] = [
                    'respondent_type' => $old['respondent_type'][$index] ?? 'Student',
                    'full_name' => $name,
                    'age' => $old['respondent_age'][$index] ?? '',
                    'gender' => $old['respondent_gender'][$index] ?? '',
                    'student_no' => $old['respondent_student_no'][$index] ?? '',
                    'college' => $old['respondent_college'][$index] ?? '',
                    'course' => $course,
                    'section' => $section,
                    'course_year' => Courses::combine($course, $section),
                    'employee_no' => $old['respondent_employee_no'][$index] ?? '',
                    'position' => $old['respondent_position'][$index] ?? '',
                    'office_department' => $old['respondent_department'][$index] ?? '',
                    'affiliation' => $old['respondent_affiliation'][$index] ?? '',
                    'contact_info' => $old['respondent_contact'][$index] ?? '',
                    'email' => $old['respondent_email'][$index] ?? '',
                    'address' => $old['respondent_address'][$index] ?? '',
                    'details' => $old['respondent_details'][$index] ?? '',
                ];
            }
        }

        if (!empty($old['witness_name']) && is_array($old['witness_name'])) {
            $witnesses = [];
            foreach ($old['witness_name'] as $index => $name) {
                $course = Courses::canonical($old['witness_course'][$index] ?? '');
                $section = trim((string) ($old['witness_section'][$index] ?? ''));
                $witnesses[] = [
                    'person_type' => $old['witness_type'][$index] ?? 'Student',
                    'full_name' => $name,
                    'age' => $old['witness_age'][$index] ?? '',
                    'gender' => $old['witness_gender'][$index] ?? '',
                    'student_no' => $old['witness_student_no'][$index] ?? '',
                    'college' => $old['witness_college'][$index] ?? '',
                    'course' => $course,
                    'section' => $section,
                    'course_year' => Courses::combine($course, $section),
                    'employee_no' => $old['witness_employee_no'][$index] ?? '',
                    'position' => $old['witness_position'][$index] ?? '',
                    'office_department' => $old['witness_department'][$index] ?? '',
                    'affiliation' => $old['witness_affiliation'][$index] ?? '',
                    'contact_info' => $old['witness_contact'][$index] ?? '',
                    'email' => $old['witness_email'][$index] ?? '',
                    'address' => $old['witness_address'][$index] ?? '',
                    'statement' => $old['witness_statement'][$index] ?? '',
                ];
            }
        }

        $oldIncident = !empty($old['incident_datetime']) ? strtotime($old['incident_datetime']) : strtotime($case['incident_datetime'] ?? '');

        return view('complaints.revise', [
            'user' => $user,
            'case' => $case,
            'revision' => $revision,
            'respondents' => $respondents,
            'witnesses' => $witnesses,
            'evidence' => $this->studentVisibleEvidence($complaintId),
            'errors' => session('revision_errors', []),
            'fieldErrors' => session('revision_field_errors', []),
            'old' => $old,
            'allowed' => $this->allowedRevisionFields($revision),
            'oldIncident' => $oldIncident,
            'oldDate' => $oldIncident ? date('Y-m-d', $oldIncident) : '',
            'oldTime' => $oldIncident ? date('H:i', $oldIncident) : '',
        ]);
    }

    /**
     * Validates and applies a posted revision. Returns a redirect back to the
     * form ($revisePath) on failure, or null once the revision is committed.
     */
    protected function applyRevision(Request $request, array $user, array $case, array $revision, string $revisePath, bool $byStaff = false): ?RedirectResponse
    {
        $complaintId = (int) $case['complaint_id'];
        $post = $request->except(['csrf_token', '_token']);
        $allowed = $this->allowedRevisionFields($revision);
        $back = fn () => redirect()->to($revisePath . '?id=' . $complaintId);
        $errors = [];
        $fieldErrors = [];

        if (empty($post['revision_confirmation'])) $errors[] = 'Please confirm that you completed all requested revisions.';
        foreach (['complaint_details', 'incident_date', 'incident_time', 'incident_location'] as $fieldName) {
            if (in_array($fieldName, $allowed, true) && trim((string) ($post[$fieldName] ?? '')) === '') {
                $fieldErrors[$fieldName] = ucwords(str_replace('_', ' ', $fieldName)) . ' is required.';
            }
        }

        $respondents = null;
        $witnesses = null;
        if (in_array('respondents', $allowed, true)) {
            if (!empty($post['respondent_unknown'])) {
                $respondents = [];
            } else {
                $respondents = ComplaintIntake::normalizeRespondents($post);
                if (!$respondents) $errors[] = 'At least one respondent is required.';
                $errors = array_merge($errors, ComplaintIntake::validateRespondents($post));
            }
        }
        if (in_array('witnesses', $allowed, true)) {
            if (!empty($post['witness_none'])) {
                $witnesses = [];
            } else {
                $witnesses = ComplaintIntake::normalizeWitnesses($post);
                if (!$witnesses) $errors[] = 'At least one witness is required.';
                $errors = array_merge($errors, ComplaintIntake::validateWitnesses($post));
            }
        }

        $newFiles = array_values(array_filter(FileUploadService::normalizeUploadedFiles($request->file('evidence')),
            fn (UploadedFile $file) => $file->getClientOriginalName() !== ''));
        if (in_array('evidence', $allowed, true) && $newFiles) {
            $errors = array_merge($errors, ComplaintIntake::validateEvidenceFiles($newFiles));
        }
        if (in_array('evidence', $allowed, true)) {
            $existingIds = array_map('intval', array_column(CaseRecord::getEvidence($complaintId), 'evidence_id'));
            $removeIds = array_intersect($existingIds, array_map('intval', (array) ($post['remove_evidence'] ?? [])));
            if (count($existingIds) - count($removeIds) + count($newFiles) < 1) $errors[] = 'At least one supporting evidence file must remain.';
        }

        if ($errors) {
            return $back()->with('revision_errors', $errors)->with('revision_field_errors', $fieldErrors)->with('revision_old', $post);
        }

        $updates = [];
        foreach (['complaint_details', 'incident_location'] as $field) {
            if (in_array($field, $allowed, true)) $updates[$field] = trim((string) $post[$field]);
        }
        if (in_array('incident_date', $allowed, true) || in_array('incident_time', $allowed, true)) {
            $existing = strtotime($case['incident_datetime']);
            $date = in_array('incident_date', $allowed, true) ? $post['incident_date'] : date('Y-m-d', $existing);
            $time = in_array('incident_time', $allowed, true) ? $post['incident_time'] : date('H:i', $existing);
            $timestamp = strtotime($date . ' ' . $time);
            if (!$timestamp) {
                return $back()->with('revision_errors', ['Please provide a valid incident date and time.'])->with('revision_old', $post);
            }
            if ($timestamp > time()) {
                return $back()->with('revision_errors', [])->with('revision_field_errors', ['incident_date' => 'Incident date cannot be in the future.'])->with('revision_old', $post);
            }
            $updates['incident_datetime'] = date('Y-m-d H:i:s', $timestamp);
        }

        $savedFiles = [];
        try {
            if (in_array('evidence', $allowed, true) && $newFiles) $savedFiles = ComplaintIntake::saveEvidenceFiles($newFiles);
            $removeIds = in_array('evidence', $allowed, true) ? array_map('intval', (array) ($post['remove_evidence'] ?? [])) : [];
            $removedPaths = Complaint::submitRevision($complaintId, (int) $user['account_id'], $updates, $respondents, $witnesses, $savedFiles, $removeIds, $byStaff);
            foreach ($removedPaths as $path) {
                FileUploadService::deleteStoredFile((string) $path);
            }

            try {
                $recipientIds = array_unique(array_filter([(int) ($revision['created_by_account_id'] ?? 0), (int) ($case['assigned_coordinator_account_id'] ?? 0)],
                    fn ($recipientId) => $recipientId > 0 && $recipientId !== (int) $user['account_id']));
                foreach ($recipientIds as $recipientId) {
                    Notification::createForUser($recipientId, 'complaint_revised', 'Revised Complaint Submitted',
                        $case['case_number'] . ' was revised and submitted for verification.', 'cases/show.php?id=' . $complaintId);
                }
                AuditLog::record($user, 'Complaint Revision', ($byStaff ? 'Submitted revisions on behalf of the complainant for ' : 'Submitted revisions for ')
                    . $case['case_number'] . '. Fields: ' . implode(', ', $allowed) . '.');
            } catch (Throwable) {
                // The committed revision remains valid if a secondary notification fails.
            }

            return null;
        } catch (Throwable) {
            FileUploadService::removeSavedFiles($savedFiles);
            return $back()->with('revision_errors', ['Unable to submit the revised complaint. Please try again.'])->with('revision_old', $post);
        }
    }

    /** The latest revision request, or null when its instructions are incomplete. */
    protected function revisionRequest(int $complaintId): ?array
    {
        $revision = CaseRecord::getLatestRevisionRequest($complaintId);

        return $revision && !empty($revision['revision_fields']) ? $revision : null;
    }

    protected function allowedRevisionFields(array $revision): array
    {
        return array_values(array_intersect(
            ['complaint_details', 'incident_date', 'incident_time', 'incident_location', 'respondents', 'witnesses', 'evidence'],
            (array) ($revision['revision_fields'] ?? [])
        ));
    }

    protected function studentVisibleEvidence(int $complaintId): array
    {
        return array_values(array_filter(CaseRecord::getEvidence($complaintId), fn ($file) => empty($file['counter_statement_id'])));
    }
}
