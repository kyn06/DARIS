<?php

namespace App\Http\Controllers\Concerns;

use App\Helpers\Courses;
use App\Helpers\EvidenceLinks;
use App\Models\AuditLog;
use App\Models\CaseRecord;
use App\Models\Complaint;
use App\Models\EvidenceLink;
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
        // After a failed submit the posted form is shown again; otherwise the stored people.
        $peopleOld = isset($old['respondent_identity']) || isset($old['respondent_name']) || isset($old['witness_mode'])
            ? $old
            : self::peopleAsFormInput($respondents, $witnesses);

        $oldIncident = !empty($old['incident_datetime']) ? strtotime($old['incident_datetime']) : strtotime($case['incident_datetime'] ?? '');

        return view('complaints.revise', [
            'user' => $user,
            'case' => $case,
            'revision' => $revision,
            'respondents' => $respondents,
            'witnesses' => $witnesses,
            'peopleOld' => $peopleOld,
            'storedPeople' => ['respondent' => array_column($respondents, null, 'respondent_id'), 'witness' => array_column($witnesses, null, 'witness_id')],
            'evidence' => $this->studentVisibleEvidence($complaintId),
            'evidenceLinks' => EvidenceLink::forComplaint($complaintId),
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
        // Typed input only: uploaded files are read separately and cannot be kept in the session.
        $post = array_diff_key($request->input(), array_flip(['csrf_token', '_token']));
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

        // Respondents/witnesses are only replaced when that section was returned for
        // revision; unknown persons are kept as rows (never as "delete everyone").
        $respondents = null;
        $witnesses = null;
        if (in_array('respondents', $allowed, true)) {
            $respondents = ComplaintIntake::normalizeRespondents($post);
            $errors = array_merge($errors, ComplaintIntake::validateRespondents($post));
        }
        if (in_array('witnesses', $allowed, true)) {
            $witnesses = ComplaintIntake::normalizeWitnesses($post);
            $errors = array_merge($errors, ComplaintIntake::validateWitnesses($post));
        }
        $errors = array_merge($errors, Complaint::protectedPeopleRemovals($complaintId, $respondents, $witnesses));

        $newFiles = array_values(array_filter(FileUploadService::normalizeUploadedFiles($request->file('evidence')),
            fn (UploadedFile $file) => $file->getClientOriginalName() !== ''));
        $newLinks = [];
        $removeLinkIds = [];
        if (in_array('evidence', $allowed, true) && $newFiles) {
            $errors = array_merge($errors, ComplaintIntake::validateEvidenceFiles($newFiles));
        }
        if (in_array('evidence', $allowed, true)) {
            $links = EvidenceLinks::fromInput($post['evidence_links'] ?? []);
            $errors = array_merge($errors, $links['errors']);
            $existingLinks = EvidenceLink::forComplaint($complaintId);
            $existingLinkUrls = array_map('strtolower', array_column($existingLinks, 'url'));
            $newLinks = array_values(array_filter($links['urls'], fn ($url) => !in_array(strtolower($url), $existingLinkUrls, true)));
            $removeLinkIds = array_values(array_intersect(array_map('intval', array_column($existingLinks, 'link_id')), array_map('intval', (array) ($post['remove_evidence_link'] ?? []))));

            $existingIds = array_map('intval', array_column($this->studentVisibleEvidence($complaintId), 'evidence_id'));
            $removeIds = array_intersect($existingIds, array_map('intval', (array) ($post['remove_evidence'] ?? [])));
            $remaining = count($existingIds) - count($removeIds) + count($newFiles) + count($existingLinks) - count($removeLinkIds) + count($newLinks);
            if ($remaining < 1) $errors[] = 'At least one supporting evidence file or link must remain.';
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
            // Only the complaint's own evidence can be removed here (never a counter-statement's files).
            $removeIds = in_array('evidence', $allowed, true)
                ? array_values(array_intersect(array_map('intval', array_column($this->studentVisibleEvidence($complaintId), 'evidence_id')), array_map('intval', (array) ($post['remove_evidence'] ?? []))))
                : [];
            $removedPaths = Complaint::submitRevision($complaintId, (int) $user['account_id'], $updates, $respondents, $witnesses, $savedFiles, $removeIds, $byStaff,
                $newLinks, $removeLinkIds);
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

    /** Stored respondents/witnesses in the shape the shared person partials read (as if posted). */
    public static function peopleAsFormInput(array $respondents, array $witnesses): array
    {
        $input = [];
        foreach (['respondent' => $respondents, 'witness' => $witnesses] as $prefix => $rows) {
            foreach (array_values($rows) as $index => $row) {
                $unknown = ($row['identity_status'] ?? 'known') === 'unknown';
                $program = Courses::split($row['course_year'] ?? '');
                $values = [
                    'id' => $row[$prefix . '_id'] ?? '',
                    'identity' => $unknown ? 'unknown' : 'known',
                    'description' => $row['identifying_description'] ?? '',
                    'observed_sex' => $unknown ? ($row['gender'] ?? '') : '',
                    'type' => $unknown ? '' : ($row[$prefix === 'witness' ? 'person_type' : 'respondent_type'] ?? ''),
                    'type_other' => $row[$prefix === 'witness' ? 'person_type_other' : 'respondent_type_other'] ?? '',
                    'name' => $row['full_name'] ?? '',
                    'age' => $row['age'] ?? '',
                    // An unknown person's observed sex pre-fills Sex if they are identified on the form.
                    'gender' => $row['gender'] ?? '',
                    'student_no' => $row['student_no'] ?? '',
                    'college' => $row['college'] ?? '',
                    'course' => $program['course'],
                    'section' => $program['section'],
                    'employee_no' => $row['employee_no'] ?? '',
                    'position' => $row['position'] ?? '',
                    'department' => $row['office_department'] ?? '',
                    'affiliation' => $row['affiliation'] ?? '',
                    'contact' => $row['contact_info'] ?? '',
                    'email' => $row['email'] ?? '',
                    'address' => $row['address'] ?? '',
                    $prefix === 'witness' ? 'statement' : 'details' => $row[$prefix === 'witness' ? 'statement' : 'details'] ?? '',
                ];
                foreach ($values as $field => $value) {
                    $input[$prefix . '_' . $field][$index] = (string) $value;
                }
            }
        }
        $input['witness_mode'] = !$witnesses ? 'none'
            : (count(array_filter($witnesses, fn ($row) => ($row['identity_status'] ?? 'known') !== 'unknown')) === 0 ? 'unknown' : 'known');

        return $input;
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
