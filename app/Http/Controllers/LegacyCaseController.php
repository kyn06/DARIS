<?php

namespace App\Http\Controllers;

use App\Helpers\Affiliations;
use App\Helpers\Colleges;
use App\Helpers\Courses;
use App\Helpers\EmployeeNumber;
use App\Helpers\StudentNumber;
use App\Helpers\EvidenceLinks;
use App\Helpers\OtherOption;
use App\Helpers\Sex;
use App\Helpers\PersonName;
use App\Helpers\PhoneNumber;
use App\Http\Controllers\Concerns\HandlesLegacyRequest;
use App\Http\Controllers\Concerns\RemembersBackLink;
use App\Models\AuditLog;
use App\Models\CaseApproval;
use App\Models\CaseRecord;
use App\Models\EvidenceLink;
use App\Models\Hearing;
use App\Models\LegacyCase;
use App\Models\LegacyCaseDraft;
use App\Models\Notification;
use App\Services\FileUploadService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class LegacyCaseController extends Controller
{
    use HandlesLegacyRequest;
    use RemembersBackLink;

    private $classifications = [
        'Cyberbullying',
        'Physical Assault',
        'Intimidation, Threat and Harassment',
        'Forging, falsifying public documents, and misinterpretation of fact',
        'Sexual Harassment',
        'Bringing Intoxicating Beverages/Drinks within the University Premises',
        'Plagiarism',
        'Attempted Rape',
        'Consummated Rape',
        'Public Disturbance',
        'Hazing',
        'Other',
    ];


    // ---- HTTP entry points ---------------------------------------------------------

    /** GET redirects to Case Management (Migrated Cases view); POST runs the create/edit form actions. */
    public function index(Request $request)
    {
        $this->boot($request);
        if ($request->isMethod('POST')) {
            $this->handleAction();
        }

        return redirect()->route('cases.index');
    }

    public function create(Request $request): View
    {
        $this->boot($request);
        $viewData = $this->createPage();
        $this->clearFlash(); // shown once (legacy left create/edit errors in the session until the next details page)

        return view('legacy_cases.create', $viewData + [
            'complainantType' => ov($viewData['old'], 'complainant_type', 'Student'),
            'migratedSections' => $this->migratedSections(),
        ]);
    }

    public function edit(Request $request): View
    {
        $this->boot($request);
        $viewData = $this->editData((int) ($this->get['id'] ?? 0));
        $this->clearFlash();
        $case = $viewData['case'];
        $old = $viewData['old'];
        $classifications = $viewData['classifications'];
        $predefinedClassifications = array_values(array_filter($classifications, fn ($value) => $value !== 'Other'));
        $storedClassification = (string) ($old['case_classification'] ?? $case['case_classification'] ?? '');
        $classificationChoice = in_array($storedClassification, $predefinedClassifications, true) ? $storedClassification : 'Other';

        return view('legacy_cases.edit', $viewData + [
            'revisionFeedback' => $viewData['revisionFeedback'] ?? null,
            'isReturnedRevision' => ($case['migration_review_status'] ?? '') === 'Returned for Revision',
            'complainantType' => ov($old, 'complainant_type', $case['complainant_type'] ?? 'Student'),
            'predefinedClassifications' => $predefinedClassifications,
            'storedClassification' => $storedClassification,
            'classificationChoice' => $classificationChoice,
            'customClassificationValue' => $classificationChoice === 'Other' ? (string) ($old['custom_classification'] ?? $storedClassification) : '',
            'migratedSections' => $this->migratedSections(),
        ]);
    }

    /** Migrated case details; POST runs the approval decision / evidence actions. */
    public function show(Request $request): View
    {
        $this->boot($request);
        $complaintId = (int) ($this->get['id'] ?? 0);
        $viewData = $this->showData($complaintId);
        $this->clearFlash();
        [$backUrl, $backLabel] = $this->rememberedBackLink($request, 'legacy_case_back_url.' . $complaintId, '#/legacy-cases/(show|edit)(\.php)?$#');

        return view('legacy_cases.show', $viewData + [
            'caseBackUrl' => $backUrl,
            'caseBackLabel' => $backLabel,
            'readOnlyDetails' => $request->boolean('readonly'),
            'canApprove' => $viewData['canApprove'] ?? false,
            'creationApproval' => $viewData['creationApproval'] ?? null,
            'approvalNotice' => $viewData['approvalNotice'] ?? null,
            'awaitingApproval' => $viewData['awaitingApproval'] ?? false,
            'revisionFeedback' => $viewData['revisionFeedback'] ?? null,
        ]);
    }

    private function boot(Request $request): void
    {
        $this->bootLegacyRequest($request);
        $this->authenticate();
    }

    /* Course sections keyed by the year labels the migrated-case forms use. */
    private function migratedSections(): array
    {
        $sectionYearLabels = ['First Year' => '1st Year', 'Second Year' => '2nd Year', 'Third Year' => '3rd Year', 'Fourth Year' => '4th Year', 'Fifth Year' => '5th Year', 'Sixth Year' => '6th Year'];
        $migratedSections = [];
        foreach (Courses::sections() as $year => $sections) $migratedSections[$sectionYearLabels[$year] ?? $year] = $sections;
        return $migratedSections;
    }

    // ---- Ported from the original controller -------------------------------------

    private function createPage() {
        $this->requireCanAdd();
        return $this->formData();
    }

    private function showData($complaintId) {
        $complaintId = (int) $complaintId;
        $case = LegacyCase::findCase($complaintId);

        if (!$case) {
            $this->deny(404, 'Legacy case not found.');
        }

        if (!LegacyCase::canAccessCase($this->user, $case)) {
            $this->deny(403, 'Access denied. This migrated case is not assigned to your account.');
        }

        if (($this->request->method()) === 'POST') {
            if (($this->post['legacy_action'] ?? '') === 'approval_decision') {
                $this->handleApprovalDecision($complaintId);
            }
            $this->handleCaseAction($complaintId);
        }

        $creationApproval = $this->creationApproval($complaintId);

        return [
            'user' => $this->user,
            'case' => $case,
            'respondents' => CaseRecord::getRespondents($complaintId),
            'witnesses' => CaseRecord::getWitnesses($complaintId),
            'evidence' => CaseRecord::getEvidence($complaintId),
            'evidenceLinks' => EvidenceLink::forComplaint($complaintId),
            'hearings' => Hearing::forComplaint($complaintId),
            'coordinators' => [],
            'canEdit' => LegacyCase::canEdit($this->user),
            'canApprove' => LegacyCase::canApprove($this->user),
            'creationApproval' => $creationApproval,
            'awaitingApproval' => $this->awaitingApproval($complaintId),
            'revisionFeedback' => $this->revisionFeedback($creationApproval),
            'approvalNotice' => $this->takeApprovalNotice($complaintId),
            'statuses' => LegacyCase::selectableStatuses(),
            'classifications' => $this->classifications,
            'colleges' => Colleges::all(),
            'message' => session('legacy_case_message') ?? null,
            'errors' => session('legacy_case_errors') ?? [],
        ];
    }

    private function editData($complaintId) {
        $this->requireCanEdit();
        $complaintId = (int) $complaintId;
        $case = LegacyCase::findCase($complaintId);

        if (!$case) {
            $this->deny(404, 'Legacy case not found.');
        }

        if ($this->awaitingApproval($complaintId) && ($case['migration_review_status'] ?? '') !== LegacyCase::REVIEW_RETURNED) {
            session()->put('legacy_case_errors', ['This migrated case is pending Head of SDRU review and cannot be edited.']);
            $this->redirectTo(route('legacy_cases.show') . '?id=' . $complaintId);
        }

        $errors = session('legacy_case_errors') ?? [];
        session()->forget(['legacy_case_errors']);

        return [
            'user' => $this->user,
            'case' => $case,
            'respondents' => CaseRecord::getRespondents($complaintId),
            'witnesses' => CaseRecord::getWitnesses($complaintId),
            'evidence' => CaseRecord::getEvidence($complaintId),
            'evidenceLinks' => EvidenceLink::forComplaint($complaintId),
            'hearings' => Hearing::forComplaint($complaintId),
            'canEdit' => true,
            'statuses' => $this->editableStatuses($case),
            'classifications' => $this->classifications,
            'colleges' => Colleges::all(),
            'errors' => $errors,
            'old' => session('legacy_case_old') ?? [],
            'revisionFeedback' => $this->revisionFeedback($this->creationApproval($complaintId)),
        ];
    }

    public function clearFlash() {
        session()->forget(['legacy_case_message', 'legacy_case_errors', 'legacy_case_old', 'legacy_case_approval_notice']);
    }

    private function formData($complaintId = 0) {
        $draft = LegacyCaseDraft::forAccount((int) $this->user['account_id']);
        return [
            'user' => $this->user,
            'case' => null,
            'respondents' => [],
            'witnesses' => [],
            'evidence' => [],
            'hearings' => [],
            'canEdit' => true,
            'statuses' => LegacyCase::selectableStatuses(),
            'classifications' => $this->classifications,
            'colleges' => Colleges::all(),
            'errors' => session('legacy_case_errors') ?? [],
            'old' => session('legacy_case_old') ?? ($draft['data'] ?? []),
            'draft' => $draft,
        ];
    }

    // Signed-in, active account: enforced by the auth/active middleware.
    private function authenticate() {
        $this->ensureMigrationReviewSchema();

        if (!LegacyCase::canView($this->user)) {
            $this->deny(403, 'Access denied. You do not have permission to view legacy cases.');
        }
    }

    private function requireCanEdit() {
        if (!LegacyCase::canEdit($this->user)) {
            $this->deny(403, 'Access denied. Only SDRU staff can modify legacy cases.');
        }
    }

    private function requireCanAdd() {
        if (!LegacyCase::canAdd($this->user)) {
            $this->deny(403, 'Access denied. Only SDRU staff can add migrated cases.');
        }
    }

    private function filters(array $input) {
        return [
            'status' => substr(trim((string) ($input['status'] ?? '')), 0, 50),
            'classification' => substr(trim((string) ($input['classification'] ?? '')), 0, 100),
            'college' => substr(trim((string) ($input['college'] ?? '')), 0, 255),
            'year' => preg_match('/^\d{4}$/', (string) ($input['year'] ?? '')) ? (int) $input['year'] : '',
            'case_number' => substr(trim((string) ($input['case_number'] ?? '')), 0, 100),
            'complainant_name' => substr(trim((string) ($input['complainant_name'] ?? '')), 0, 255),
        ];
    }

    private function handleAction() {
        $action = $this->post['legacy_action'] ?? '';

        if ($action === 'create') {
            $this->requireCanAdd();
            $this->store();
            return;
        }

        if ($action === 'autosave_draft') {
            $this->requireCanAdd();
            $this->autoSaveDraft();
            return;
        }

        if ($action === 'autosave_revision') {
            $this->requireCanEdit();
            $this->autoSaveRevision();
            return;
        }

        $this->requireCanEdit();

        switch ($action) {
            case 'update':
                $this->update();
                break;
            default:
                session()->put('legacy_case_errors', ['Unknown legacy case action.']);
                $this->redirectTo(route('legacy_cases.index'));
        }
    }

    // Keeps the system-managed approval state visible on the edit form without
    // letting staff pick it themselves.
    private function editableStatuses(?array $case) {
        $statuses = LegacyCase::selectableStatuses();
        $current = trim((string) ($case['status'] ?? ''));
        if ($current !== '' && !in_array($current, $statuses, true)) {
            array_unshift($statuses, $current);
        }
        return $statuses;
    }

    // The migration_review_status column itself is created by migration 2026_10_02_000002 (legacy added it at runtime).
    private function ensureMigrationReviewSchema(): void {
        // Preserve the historical status from the approval request for records
        // created while status was also used as the migration-review state.
        foreach (DB::select("SELECT complaint_id, status FROM complaints WHERE case_source = 'Legacy' AND migration_review_status IS NULL") as $row) {
            $complaintId = (int) $row->complaint_id;
            $approval = $this->creationApproval($complaintId);
            if (!$approval) continue;
            $approvalStatus = (string) ($approval['status'] ?? '');
            $reviewStatus = $approvalStatus === CaseApproval::STATUS_APPROVED ? LegacyCase::REVIEW_APPROVED
                : ($approvalStatus === CaseApproval::STATUS_REJECTED ? LegacyCase::REVIEW_RETURNED : LegacyCase::REVIEW_PENDING);
            $payload = json_decode((string) ($approval['payload'] ?? ''), true) ?: [];
            $historicalStatus = (string) ($payload['historical_status'] ?? $payload['requested_status'] ?? 'Under Investigation');
            if (!in_array($historicalStatus, LegacyCase::statuses(), true)) $historicalStatus = 'Under Investigation';
            DB::update('UPDATE complaints SET status = ?, migration_review_status = ? WHERE complaint_id = ?', [$historicalStatus, $reviewStatus, $complaintId]);
        }
    }

    private function revisionFeedback(?array $approval): ?array {
        if (!$approval || ($approval['status'] ?? '') !== CaseApproval::STATUS_REJECTED) return null;
        $remarks = trim((string) ($approval['review_remarks'] ?? ''));
        $sections = [];
        $instructions = $remarks;
        if (preg_match('/^Sections:\s*(.+?)\RInstructions:\s*(.*)$/s', $remarks, $matches)) {
            $sections = array_values(array_filter(array_map('trim', explode(',', $matches[1]))));
            $instructions = trim($matches[2]);
        }
        return ['sections' => $sections, 'instructions' => $instructions];
    }

    private function setMigrationReviewStatus(int $complaintId, string $status): void {
        $allowed = [LegacyCase::REVIEW_PENDING, LegacyCase::REVIEW_RETURNED, LegacyCase::REVIEW_APPROVED];
        if (!in_array($status, $allowed, true)) return;
        DB::update("UPDATE complaints SET migration_review_status = ?, updated_at = NOW() WHERE complaint_id = ? AND case_source = 'Legacy'", [$status, $complaintId]);
    }

    // The approval confirmation is transient: it is read and cleared on the very
    // next render so the page does not keep showing it permanently.
    private function takeApprovalNotice($complaintId) {
        $notice = session('legacy_case_approval_notice') ?? null;
        session()->forget(['legacy_case_approval_notice']);

        if (!is_array($notice) || (int) ($notice['complaint_id'] ?? 0) !== (int) $complaintId) {
            return null;
        }

        return $notice;
    }

    private function creationApproval($complaintId) {
        $rows = CaseApproval::forCase($complaintId);
        foreach ($rows as $row) {
            if (($row['action_type'] ?? '') === LegacyCase::CREATE_ACTION) return $row;
        }
        return null;
    }

    private function isCreationApproved($complaintId) {
        foreach (CaseApproval::forCase($complaintId) as $row) {
            if (($row['action_type'] ?? '') === LegacyCase::CREATE_ACTION
                && ($row['status'] ?? '') === CaseApproval::STATUS_APPROVED) {
                return true;
            }
        }
        return false;
    }

    /**
     * Only cases that actually went through the approval gate are held back.
     * Migrated cases digitized before the gate existed carry no approval record
     * and are already active.
     */
    private function awaitingApproval($complaintId) {
        if ($this->isCreationApproved($complaintId)) {
            return false;
        }

        return $this->creationApproval($complaintId) !== null;
    }

    private function requestCreationApproval(array $created) {
        $complaintId = (int) $created['complaint_id'];
        $historicalStatus = (string) ($created['historical_status'] ?? $created['requested_status'] ?? 'Under Investigation');

        $approval = CaseApproval::createForCase(
            $complaintId,
            (int) $this->user['account_id'],
            LegacyCase::CREATE_ACTION,
            'Create Migrated Case: ' . ($created['case_number'] ?? ('Case #' . $complaintId)),
            [
                'case_action' => LegacyCase::CREATE_ACTION,
                'details' => 'Migrated case ' . ($created['case_number'] ?? ('#' . $complaintId))
                    . ' (' . ($created['case_classification'] ?? 'Unclassified') . ')'
                    . ' for ' . ($created['complainant_name'] ?? 'the complainant')
                    . ' was digitized by staff and is awaiting SDRU head approval.',
                'historical_status' => $historicalStatus,
            ]
        );

        $approvalId = (int) ($approval['approval_id'] ?? 0);
        $link = 'legacy-cases/show.php?id=' . $complaintId . ($approvalId > 0 ? '&approval_id=' . $approvalId : '');

        Notification::createForHeads(
            'case_action_approval_needed',
            'Migrated Case Approval Needed',
            'Staff digitized migrated case ' . ($created['case_number'] ?? ('#' . $complaintId)) . ' and is waiting for your approval.',
            $link
        );

        session()->put('legacy_case_message', 'Migrated case ' . ($created['case_number'] ?? '')
            . ' was submitted and is pending SDRU head approval. It becomes active once approved.');
    }

    private function handleApprovalDecision($complaintId) {
        $complaintId = (int) $complaintId;

        if (!LegacyCase::canApprove($this->user)) {
            session()->put('legacy_case_errors', ['Only the SDRU head can approve a migrated case.']);
            $this->redirectTo(route('legacy_cases.show') . '?id=' . $complaintId);
        }

        $approvalId = (int) ($this->post['approval_id'] ?? 0);
        $decision = (string) ($this->post['approval_decision'] ?? '');
        $reviewRemarks = trim((string) ($this->post['review_remarks'] ?? ''));
        $revisionSections = array_values(array_intersect(
            ['Case Information', 'Complainant Information', 'Respondents', 'Witnesses', 'Incident Details', 'Classification', 'College / Program / Section', 'Hearings', 'Actions / Outcome', 'Attachments / Evidence', 'Other Information'],
            array_map('trim', (array) ($this->post['revision_sections'] ?? []))
        ));
        $redirect = route('legacy_cases.show') . '?id=' . $complaintId;

        if (!in_array($decision, ['approve', 'reject'], true)) {
            session()->put('legacy_case_errors', ['Choose whether to approve or reject this migrated case.']);
            $this->redirectTo($redirect);
        }

        if ($decision === 'reject' && (empty($revisionSections) || $reviewRemarks === '')) {
            session()->put('legacy_case_errors', ['Select at least one section that needs revision and provide revision instructions.']);
            $this->redirectTo($redirect);
        }

        if (!CaseApproval::lockForReview($approvalId)) {
            session()->put('legacy_case_errors', ['This request is currently being reviewed. Please try again.']);
            $this->redirectTo($redirect);
        }

        $approval = $approvalId > 0 ? CaseApproval::findForCase($approvalId, $complaintId) : null;
        if (!$approval || ($approval['action_type'] ?? '') !== LegacyCase::CREATE_ACTION) {
            session()->put('legacy_case_errors', ['This approval request is no longer available.']);
            $this->redirectTo($redirect);
        }

        if (($approval['status'] ?? '') !== CaseApproval::STATUS_PENDING) {
            session()->put('legacy_case_errors', ['This approval request has already been reviewed.']);
            $this->redirectTo($redirect);
        }

        $case = LegacyCase::findCase($complaintId);
        if (!$case) {
            session()->put('legacy_case_errors', ['Legacy case not found.']);
            $this->redirectTo(route('legacy_cases.index'));
        }

        $actorAccountId = (int) $this->user['account_id'];

        if ($decision === 'reject') {
            $storedFeedback = 'Sections: ' . implode(', ', $revisionSections) . "\nInstructions: " . $reviewRemarks;
            CaseApproval::decide($approvalId, $actorAccountId, CaseApproval::STATUS_REJECTED, $storedFeedback);
            $this->setMigrationReviewStatus($complaintId, LegacyCase::REVIEW_RETURNED);
            CaseRecord::recordCaseActivity(
                $complaintId,
                'Migrated Case Returned for Revision',
                'Returned sections: ' . implode(', ', $revisionSections) . '. Instructions: ' . $reviewRemarks,
                $actorAccountId
            );
            AuditLog::record($this->user, 'Legacy Case Review', 'Returned migrated case ' . $case['case_number'] . ' for revision.');
            Notification::createForUser(
                (int) ($approval['requested_by_account_id'] ?? 0),
                'case_action_rejected',
                'Migrated Case Returned for Revision',
                'Your migrated case ' . $case['case_number'] . ' was returned for revision. Update: ' . implode(', ', $revisionSections) . '. Instructions: ' . $reviewRemarks,
                'legacy-cases/edit.php?id=' . $complaintId
            );
            session()->put('legacy_case_message', 'Migrated case returned for revision. The staff member has been notified.');
            $this->redirectTo($redirect);
        }

        CaseApproval::decide($approvalId, $actorAccountId, CaseApproval::STATUS_APPROVED, $reviewRemarks ?: null);
        $this->setMigrationReviewStatus($complaintId, LegacyCase::REVIEW_APPROVED);
        session()->put('legacy_case_approval_notice', [
            'complaint_id' => $complaintId,
            'reviewed_at' => date('Y-m-d H:i:s'),
        ]);
        CaseRecord::recordCaseActivity($complaintId, 'Migrated Case Approved', 'Migration review approved by the Head of SDRU.', $actorAccountId);
        AuditLog::record($this->user, 'Legacy Case Approval', 'Approved migrated case ' . $case['case_number'] . '.');
        Notification::createForUser(
            (int) ($approval['requested_by_account_id'] ?? 0),
            'case_action_approved',
            'Migrated Case Approved',
            'Your migrated case ' . $case['case_number'] . ' was approved by the Head of SDRU.',
            'legacy-cases/show.php?id=' . $complaintId
        );
        session()->put('legacy_case_message', 'Migrated case approved successfully.');

        $this->redirectTo($redirect);
    }

    private function store() {
        $errors = $this->validateCase($this->post, $this->files);

        if ($errors) {
            session()->put('legacy_case_errors', $errors);
            session()->put('legacy_case_old', $this->post);
            $this->redirectTo(route('legacy_cases.create'));
        }

        $hasRespondents = $this->askYesNo('has_respondents');
        $hasWitnesses = $this->askYesNo('has_witnesses');
        $hasEvidence = $this->askYesNo('has_evidence');
        $hasHearings = $this->askYesNo('has_hearings');

        $savedFiles = $hasEvidence ? $this->collectUploads($this->files['evidence'] ?? []) : [];
        $evidenceRecords = [];
        foreach ($savedFiles as $file) {
            $evidenceRecords[] = [
                'original_filename' => $file['original_filename'],
                'stored_filename' => $file['stored_filename'],
                'file_path' => $file['file_path'],
                'mime_type' => $file['mime_type'],
                'file_size' => $file['file_size'],
                'doc_type' => $file['doc_type'],
            ];
        }

        $complaint = $this->caseInput($this->post, 'create');
        $complaint['submitted_at'] = date('Y-m-d H:i:s');
        $historicalStatus = $complaint['status'];
        $complaint['migration_review_status'] = LegacyCase::REVIEW_PENDING;

        try {
            $created = CaseRecord::createLegacyCase(
                $complaint,
                $hasRespondents ? $this->normalizeRespondents($this->post) : [],
                $hasWitnesses ? $this->normalizeWitnesses($this->post) : [],
                $evidenceRecords,
                $hasHearings ? $this->normalizeHearings($this->post) : [],
                (int) $this->user['account_id'],
                $hasEvidence ? EvidenceLinks::fromInput($this->post['evidence_links'] ?? [])['urls'] : []
            );

            $created['historical_status'] = $historicalStatus;
            $this->requestCreationApproval($created);
            LegacyCaseDraft::deleteForAccount((int) $this->user['account_id']);

            AuditLog::record($this->user, 'Legacy Case Created', 'Digitized legacy case ' . $created['case_number'] . ' and submitted it for head approval.');
            $this->redirectTo(route('legacy_cases.show') . '?id=' . (int) $created['complaint_id'] . '&submitted=1');
        } catch (HttpResponseException $earlyExit) {
            throw $earlyExit;
        } catch (Throwable $exception) {
            $this->removeSavedFiles($savedFiles);
            $message = str_contains((string) $exception->getMessage(), 'Duplicate entry')
                ? 'A case with the original case number "' . $complaint['case_number'] . '" already exists.'
                : 'Unable to create the legacy case. Please try again.';
            session()->put('legacy_case_errors', [$message]);
            session()->put('legacy_case_old', $this->post);
            $this->redirectTo(route('legacy_cases.create'));
        }
    }

    private function autoSaveDraft() {
        $payload = $this->post;
        unset($payload['csrf_token'], $payload['legacy_action'], $payload['draft_version']);
        $result = LegacyCaseDraft::saveDraft(
            (int) $this->user['account_id'],
            $payload,
            max(0, (int) ($this->post['draft_version'] ?? 0))
        );
        if (($result['status'] ?? '') === 'conflict') {
            // Legacy echoed this and fell through to the 500 below (two JSON bodies); return the conflict as intended.
            $this->jsonExit(['success' => false, 'conflict' => true, 'message' => 'A newer migrated-case draft exists. Refresh before continuing.'], 409);
        }
        if (($result['status'] ?? '') !== 'saved') {
            $this->jsonExit(['success' => false, 'message' => 'Unable to save the migrated-case draft.'], 500);
        }
        $draft = $result['draft'];
        $this->jsonExit([
            'success' => true,
            'version' => (int) $draft['version'],
            'updated_at' => $draft['updated_at'],
        ]);
    }

    private function autoSaveRevision() {
        $complaintId = (int) ($this->post['complaint_id'] ?? 0);
        $case = LegacyCase::findCase($complaintId);
        if (!$case || ($case['migration_review_status'] ?? '') !== LegacyCase::REVIEW_RETURNED) {
            $this->jsonExit(['success' => false, 'message' => 'This migrated case is not open for revision.'], 409);
        }
        try {
            $complaint = $this->caseInput($this->post, 'update');
            $complaint['migration_review_status'] = LegacyCase::REVIEW_RETURNED;
            $complaint['legacy_previous_status'] = $case['status'];
            $complaint['legacy_update_remarks'] = 'Revision auto-saved.';
            CaseRecord::updateLegacyCase(
                $complaintId,
                $complaint,
                $this->askYesNo('has_respondents', true) ? $this->normalizeRespondents($this->post) : [],
                $this->askYesNo('has_witnesses', true) ? $this->normalizeWitnesses($this->post) : [],
                [],
                [],
                $this->askYesNo('has_hearings', true) ? $this->normalizeHearings($this->post) : [],
                (int) $this->user['account_id'],
                false
            );
        } catch (HttpResponseException $earlyExit) {
            throw $earlyExit;
        } catch (Throwable $exception) {
            $this->jsonExit(['success' => false, 'message' => 'Unable to auto-save this revision.'], 500);
        }
        $this->jsonExit(['success' => true, 'updated_at' => date('Y-m-d H:i:s')]);
    }

    private function update() {
        $complaintId = (int) ($this->post['complaint_id'] ?? 0);
        $case = LegacyCase::findCase($complaintId);

        if (!$case) {
            session()->put('legacy_case_errors', ['Legacy case not found.']);
            $this->redirectTo(route('legacy_cases.edit') . '?id=' . $complaintId);
        }

        $errors = $this->validateCase($this->post, $this->files, true);

        if ($errors) {
            session()->put('legacy_case_errors', $errors);
            session()->put('legacy_case_old', $this->post);
            $this->redirectTo(route('legacy_cases.edit') . '?id=' . $complaintId);
        }

        $hasRespondents = $this->askYesNo('has_respondents', true);
        $hasWitnesses = $this->askYesNo('has_witnesses', true);
        $hasEvidence = $this->askYesNo('has_evidence', true);
        $hasHearings = $this->askYesNo('has_hearings', true);

        $savedFiles = $hasEvidence ? $this->collectUploads($this->files['evidence'] ?? []) : [];
        $evidenceRecords = [];
        foreach ($savedFiles as $file) {
            $evidenceRecords[] = [
                'original_filename' => $file['original_filename'],
                'stored_filename' => $file['stored_filename'],
                'file_path' => $file['file_path'],
                'mime_type' => $file['mime_type'],
                'file_size' => $file['file_size'],
                'doc_type' => $file['doc_type'],
            ];
        }

        $existingEvidenceIds = array_map('intval', array_map(fn($e) => $e['evidence_id'], CaseRecord::getEvidence($complaintId)));
        $removeIds = array_values(array_intersect($existingEvidenceIds, array_map('intval', (array) ($this->post['remove_evidence'] ?? []))));
        $existingLinkIds = array_map('intval', array_column(EvidenceLink::forComplaint($complaintId), 'link_id'));
        $removeLinkIds = array_values(array_intersect($existingLinkIds, array_map('intval', (array) ($this->post['remove_evidence_link'] ?? []))));
        $newLinks = $hasEvidence ? EvidenceLinks::fromInput($this->post['evidence_links'] ?? [])['urls'] : [];
        if (!$hasEvidence) {
            $removeIds = $existingEvidenceIds;
            $removeLinkIds = $existingLinkIds;
        }

        $complaint = $this->caseInput($this->post, 'update');
        $complaint['legacy_previous_status'] = $case['status'];
        $complaint['legacy_update_remarks'] = $this->post['update_remarks'] ?? '';

        // A case the head has not approved yet cannot become active by editing it;
        // the edit is resubmitted for approval instead.
        $resubmitForApproval = ($case['migration_review_status'] ?? '') === LegacyCase::REVIEW_RETURNED;
        if ($resubmitForApproval) {
            $complaint['migration_review_status'] = LegacyCase::REVIEW_PENDING;
        }

        try {
            $removedPaths = CaseRecord::updateLegacyCase(
                $complaintId,
                $complaint,
                $hasRespondents ? $this->normalizeRespondents($this->post) : [],
                $hasWitnesses ? $this->normalizeWitnesses($this->post) : [],
                $evidenceRecords,
                $removeIds,
                $hasHearings ? $this->normalizeHearings($this->post) : [],
                (int) $this->user['account_id'],
                true,
                $newLinks,
                $removeLinkIds
            );
            $this->removeSavedFiles(array_map(fn($path) => ['file_path' => $path], $removedPaths));

            if ($resubmitForApproval) {
                $pending = $this->creationApproval($complaintId);
                if ($pending && ($pending['status'] ?? '') === CaseApproval::STATUS_PENDING) {
                    CaseApproval::markSuperseded(
                        (int) $pending['approval_id'],
                        (int) $this->user['account_id'],
                        'resubmitted',
                        'The staff member edited and resubmitted the migrated case for approval.'
                    );
                }
                $refreshed = LegacyCase::findCase($complaintId) ?: $case;
                $refreshed['historical_status'] = $complaint['status'];
                $this->requestCreationApproval($refreshed);
            }

            AuditLog::record($this->user, 'Legacy Case Updated', 'Updated legacy case ' . $case['case_number'] . ($resubmitForApproval ? ' and resubmitted it for head approval.' : '.'));
            if (!$resubmitForApproval) {
                session()->put('legacy_case_message', 'Legacy case updated successfully.');
            }
            $this->redirectTo(route('legacy_cases.show') . '?id=' . $complaintId);
        } catch (HttpResponseException $earlyExit) {
            throw $earlyExit;
        } catch (Throwable $exception) {
            $this->removeSavedFiles($savedFiles);
            $message = str_contains((string) $exception->getMessage(), 'Duplicate entry')
                ? 'A case with the original case number "' . $complaint['case_number'] . '" already exists.'
                : 'Unable to update the legacy case. Please try again.';
            session()->put('legacy_case_errors', [$message]);
            session()->put('legacy_case_old', $this->post);
            $this->redirectTo(route('legacy_cases.edit') . '?id=' . $complaintId);
        }
    }

    private function handleCaseAction($complaintId) {
        $case = LegacyCase::findCase($complaintId);

        if (!$case) {
            session()->put('legacy_case_errors', ['Legacy case not found.']);
            $this->redirectTo(route('legacy_cases.index'));
        }

        $action = (string) ($this->post['legacy_action'] ?? '');

        $this->requireCanEdit();

        if ($this->awaitingApproval($complaintId)) {
            session()->put('legacy_case_errors', ['This migrated case is still awaiting SDRU head approval. It cannot be updated until it is approved.']);
            $this->redirectTo(route('legacy_cases.show') . '?id=' . $complaintId);
        }

        try {
            if ($action === 'add_evidence') {
                $this->addEvidence($complaintId, $case);
            } else {
                session()->put('legacy_case_errors', ['Invalid legacy case action.']);
            }
        } catch (HttpResponseException $earlyExit) {
            throw $earlyExit;
        } catch (Throwable $exception) {
            session()->put('legacy_case_errors', ['Unable to update legacy case. Please try again.']);
        }

        $this->redirectTo(route('legacy_cases.show') . '?id=' . $complaintId);
    }

    private function addEvidence($complaintId, $case) {
        $file = $this->files['evidence_single'] ?? null;
        $docType = in_array($this->post['doc_type'] ?? '', ['supporting', 'resolution'], true) ? $this->post['doc_type'] : null;

        if (!$file instanceof UploadedFile || $file->getClientOriginalName() === '' || $file->getError() !== UPLOAD_ERR_OK) {
            session()->put('legacy_case_errors', ['Please choose a file to upload.']);
            return;
        }

        if ($error = FileUploadService::fileError($file)) {
            session()->put('legacy_case_errors', [$error]);
            return;
        }
        $saved = $this->saveSingle($file, $docType);
        if ($saved === null) {
            session()->put('legacy_case_errors', ['The selected file could not be uploaded.']);
            return;
        }

        DB::insert(
            "INSERT INTO complaint_evidence (complaint_id, original_filename, stored_filename, file_path, mime_type, file_size, doc_type, uploaded_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            [$complaintId, $saved['original_filename'], $saved['stored_filename'], $saved['file_path'], $saved['mime_type'], $saved['file_size'], $saved['doc_type'], date('Y-m-d H:i:s')]
        );
        AuditLog::record($this->user, 'Legacy Evidence Uploaded', 'Uploaded ' . $saved['original_filename'] . ' for legacy case ' . $case['case_number'] . '.');
        session()->put('legacy_case_message', 'Document uploaded successfully.');
    }

    private function caseInput(array $post, string $mode) {
        $complainantType = in_array($post['complainant_type'] ?? '', ['Student', 'Employee', 'Private Individual', 'Others'], true) ? $post['complainant_type'] : 'Student';
        $isStudent = $complainantType === 'Student';
        $now = date('Y-m-d H:i:s');

        $classification = trim((string) ($post['case_classification'] ?? ''));
        if ($classification === 'Other') {
            $classification = trim((string) ($post['custom_classification'] ?? ''));
        }

        $input = [
            'case_number' => trim($post['case_number'] ?? ''),
            'complaint_title' => $classification,
            'submitted_by_account_id' => (int) $this->user['account_id'],
            'complainant_type' => $complainantType,
            'complainant_type_other' => OtherOption::specified($complainantType, $post['complainant_type_other'] ?? ''),
            'complainant_name' => PersonName::normalize($post['complainant_name'] ?? ''),
            'complainant_gender' => $this->genderOrNull($post['complainant_gender'] ?? ''),
            'complainant_relationship' => $complainantType === 'Private Individual' ? trim($post['complainant_relationship'] ?? '') : null,
            'complainant_employee_no' => $complainantType === 'Employee' ? trim($post['complainant_employee_no'] ?? '') : null,
            'complainant_department' => $complainantType === 'Employee' ? trim($post['complainant_department'] ?? '') : null,
            'complainant_position' => $complainantType === 'Employee' ? trim($post['complainant_position'] ?? '') : null,
            'complainant_affiliation' => $complainantType === 'Others' ? trim($post['complainant_affiliation'] ?? '') : null,
            'complainant_purpose' => $complainantType === 'Others' ? trim($post['complainant_purpose'] ?? '') : null,
            'complainant_student_no' => $isStudent ? trim($post['complainant_student_no'] ?? '') : null,
            'complainant_email' => trim($post['complainant_email'] ?? '') ?: null,
            'complainant_contact' => PhoneNumber::normalize($post['complainant_contact'] ?? '') ?: null,
            'complainant_college' => $isStudent ? trim($post['complainant_college'] ?? '') : null,
            'complainant_course' => $isStudent ? trim($post['complainant_course'] ?? '') : null,
            'complainant_year_level' => $isStudent ? Courses::yearLevel(trim($post['complainant_section'] ?? '')) : '',
            'complainant_section' => $isStudent ? Courses::normalizeSection($post['complainant_section'] ?? '') : null,
            'complainant_course_year' => $isStudent ? trim($post['complainant_course_year'] ?? '') : null,
            'case_classification' => $classification,
            'incident_datetime' => $this->datetimeValue($post['incident_datetime'] ?? ''),
            'incident_location' => trim($post['incident_location'] ?? '') ?: null,
            'complaint_details' => trim($post['complaint_details'] ?? '') ?: null,
            'status' => in_array($post['status'] ?? '', LegacyCase::statuses(), true) ? $post['status'] : 'Under Investigation',
            'original_case_date' => $this->dateValue($post['original_case_date'] ?? '') ?: date('Y-m-d'),
            'legacy_outcome' => trim($post['legacy_outcome'] ?? '') ?: null,
            'action_taken' => trim($post['action_taken'] ?? '') ?: null,
            'resolution_date' => $this->dateValue($post['resolution_date'] ?? '') ?: null,
            'remarks_notes' => trim($post['remarks_notes'] ?? '') ?: null,
            'legacy_entry_source' => trim($post['legacy_entry_source'] ?? '') ?: null,
        ];

        if ($mode === 'create') {
            $input['created_at'] = $now;
        }

        return $input;
    }

    private function validateCase(array $post, array $files, $isEdit = false) {
        $errors = [];

        $required = [
            'case_number' => 'Original case number is required.',
            'case_classification' => 'Case classification is required.',
            'complainant_name' => 'Complainant name is required.',
        ];
        foreach ($required as $field => $message) {
            if (trim((string) ($post[$field] ?? '')) === '') $errors[] = $message;
        }

        if (!empty($post['case_number']) && (strlen(trim($post['case_number'])) > 50)) $errors[] = 'Original case number must not exceed 50 characters.';

        if (!empty($post['original_case_date']) && !$this->dateValue($post['original_case_date'])) $errors[] = 'Original case date must be a valid date.';
        if (!empty($post['resolution_date']) && !$this->dateValue($post['resolution_date'])) $errors[] = 'Resolution date must be a valid date.';
        if (!empty($post['incident_datetime']) && !$this->datetimeValue($post['incident_datetime'])) $errors[] = 'Incident date must be a valid date.';

        if (!in_array($post['status'] ?? '', LegacyCase::statuses(), true)) $errors[] = 'Please select a valid status.';

        $complainantType = trim((string) ($post['complainant_type'] ?? ''));
        if (!in_array($complainantType, ['Student', 'Employee', 'Private Individual', 'Others'], true)) {
            $errors[] = 'Please select a valid complainant type.';
        }

        if (!empty($post['case_classification']) && !in_array($post['case_classification'], $this->classifications, true)) {
            $errors[] = 'Please select a valid case classification.';
        }
        if (($post['case_classification'] ?? '') === 'Other' && trim((string) ($post['custom_classification'] ?? '')) === '') {
            $errors[] = 'Please specify the case classification.';
        }

        if (!empty($post['complainant_email']) && !filter_var($post['complainant_email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid complainant email address.';
        }
        if (!PhoneNumber::isValid($post['complainant_contact'] ?? '')) {
            $errors[] = PhoneNumber::ERROR_MESSAGE;
        }

        $storedCase = $isEdit ? LegacyCase::findCase((int) ($post['complaint_id'] ?? 0)) : null;
        if ($complainantType === 'Others' && ($error = OtherOption::error('Others', $post['complainant_type_other'] ?? '', 'Complainant Type',
            $storedCase ? [$storedCase['complainant_type'] ?? '', $storedCase['complainant_type_other'] ?? ''] : null))) {
            $errors[] = $error;
        }
        if ($complainantType === 'Employee' && !Affiliations::isAcceptable($post['complainant_department'] ?? '', $storedCase['complainant_department'] ?? null)
            && trim((string) ($post['complainant_department'] ?? '')) !== '') {
            $errors[] = 'Please select the complainant\'s college, office, or department from the list.';
        }
        $complainantStudentNumber = trim((string) ($post['complainant_student_no'] ?? ''));
        if ($complainantType === 'Student' && $complainantStudentNumber !== ''
            && !StudentNumber::isAcceptable($complainantStudentNumber, $storedCase['complainant_student_no'] ?? null)) {
            $errors[] = 'Complainant student number: ' . StudentNumber::ERROR_MESSAGE;
        }
        $complainantEmployeeNumber = trim((string) ($post['complainant_employee_no'] ?? ''));
        if ($complainantType === 'Employee' && $complainantEmployeeNumber !== ''
            && !EmployeeNumber::isAcceptable($complainantEmployeeNumber, $storedCase['complainant_employee_no'] ?? null)) {
            $errors[] = 'Complainant employee number: ' . EmployeeNumber::ERROR_MESSAGE;
        }
        $errors = array_merge($errors, $this->validatePeople($this->post, $storedCase ? (int) $storedCase['complaint_id'] : 0));
        if ($this->askYesNo('has_evidence', $isEdit)) {
            $errors = array_merge($errors, $this->validateUploads($files['evidence'] ?? []), EvidenceLinks::fromInput($post['evidence_links'] ?? [])['errors']);
        }

        return $errors;
    }

    private function validatePeople(array $post, int $storedComplaintId = 0) {
        $errors = [];
        // Historical rows saved as "Other" without a specification (matched by name) may stay that way.
        $legacyOther = ['respondent' => [], 'witness' => []];
        if ($storedComplaintId > 0) {
            foreach (DB::table('complaint_respondents')->where('complaint_id', $storedComplaintId)->where('respondent_type', 'Other')->get() as $row) {
                if (trim((string) $row->respondent_type_other) === '') $legacyOther['respondent'][strtolower(trim($row->full_name))] = true;
            }
            foreach (DB::table('complaint_witnesses')->where('complaint_id', $storedComplaintId)->where('person_type', 'Other')->get() as $row) {
                if (trim((string) $row->person_type_other) === '') $legacyOther['witness'][strtolower(trim($row->full_name))] = true;
            }
        }
        // Departments already recorded on this case (free text before the standard list) may be kept unchanged.
        $storedDepartments = $storedComplaintId > 0 ? array_map('trim', array_merge(
            DB::table('complaint_respondents')->where('complaint_id', $storedComplaintId)->whereNotNull('office_department')->pluck('office_department')->all(),
            DB::table('complaint_witnesses')->where('complaint_id', $storedComplaintId)->whereNotNull('office_department')->pluck('office_department')->all()
        )) : [];
        $departmentError = function ($department, string $noun) use ($storedDepartments) {
            $department = trim((string) $department);
            if ($department === '' || Affiliations::contains($department) || in_array($department, $storedDepartments, true)) return null;

            return 'Please select a college, office, or department from the list for each employee ' . $noun . '.';
        };
        // Employee and student numbers already recorded on this case may be kept unchanged.
        $storedEmployeeNumbers = $storedComplaintId > 0 ? array_map('trim', array_merge(
            DB::table('complaint_respondents')->where('complaint_id', $storedComplaintId)->whereNotNull('employee_no')->pluck('employee_no')->all(),
            DB::table('complaint_witnesses')->where('complaint_id', $storedComplaintId)->whereNotNull('employee_no')->pluck('employee_no')->all()
        )) : [];
        $storedStudentNumbers = $storedComplaintId > 0 ? array_map('trim', array_merge(
            DB::table('complaint_respondents')->where('complaint_id', $storedComplaintId)->whereNotNull('student_no')->pluck('student_no')->all(),
            DB::table('complaint_witnesses')->where('complaint_id', $storedComplaintId)->whereNotNull('student_no')->pluck('student_no')->all()
        )) : [];
        $studentNumberError = function ($number, string $noun) use ($storedStudentNumbers) {
            $number = trim((string) $number);
            if ($number === '' || StudentNumber::isValid($number) || in_array($number, $storedStudentNumbers, true)) return null;

            return 'Student number for each student ' . $noun . ': ' . StudentNumber::ERROR_MESSAGE;
        };
        $employeeNumberError = function ($number, string $noun) use ($storedEmployeeNumbers) {
            $number = trim((string) $number);
            if ($number === '' || EmployeeNumber::isValid($number) || in_array($number, $storedEmployeeNumbers, true)) return null;

            return 'Employee number for each employee ' . $noun . ': ' . EmployeeNumber::ERROR_MESSAGE;
        };

        foreach (($post['respondent_name'] ?? []) as $index => $name) {
            if (trim((string) $name) === '') continue;
            $type = trim((string) ($post['respondent_type'][$index] ?? ''));
            if ($type === '') $type = 'Student';
            if (!in_array($type, ['Student', 'Employee', 'Private Individual', 'Other'], true)) {
                $errors[] = 'Please select a valid respondent type.';
            }
            $stored = isset($legacyOther['respondent'][strtolower(PersonName::normalize($name))]) ? ['Other', ''] : null;
            if ($error = OtherOption::error($type, $post['respondent_type_other'][$index] ?? '', 'Respondent Type', $stored)) $errors[] = $error;
            if ($type === 'Employee' && ($error = $departmentError($post['respondent_department'][$index] ?? '', 'respondent'))) $errors[] = $error;
            if ($type === 'Employee' && ($error = $employeeNumberError($post['respondent_employee_no'][$index] ?? '', 'respondent'))) $errors[] = $error;
            if ($type === 'Student' && ($error = $studentNumberError($post['respondent_student_no'][$index] ?? '', 'respondent'))) $errors[] = $error;
            if (!PhoneNumber::isValid($post['respondent_contact'][$index] ?? '')) $errors[] = PhoneNumber::ERROR_MESSAGE;
        }

        foreach (($post['witness_name'] ?? []) as $index => $name) {
            if (trim((string) $name) === '') continue;
            $type = trim((string) ($post['witness_type'][$index] ?? ''));
            if ($type === '') $type = 'Student';
            if (!in_array($type, ['Student', 'Employee', 'Private Individual', 'Other'], true)) {
                $errors[] = 'Please select a valid witness type.';
            }
            $stored = isset($legacyOther['witness'][strtolower(PersonName::normalize($name))]) ? ['Other', ''] : null;
            if ($error = OtherOption::error($type, $post['witness_type_other'][$index] ?? '', 'Person Type', $stored)) $errors[] = $error;
            if ($type === 'Employee' && ($error = $departmentError($post['witness_department'][$index] ?? '', 'witness'))) $errors[] = $error;
            if ($type === 'Employee' && ($error = $employeeNumberError($post['witness_employee_no'][$index] ?? '', 'witness'))) $errors[] = $error;
            if ($type === 'Student' && ($error = $studentNumberError($post['witness_student_no'][$index] ?? '', 'witness'))) $errors[] = $error;
            if (!PhoneNumber::isValid($post['witness_contact'][$index] ?? '')) $errors[] = PhoneNumber::ERROR_MESSAGE;
        }

        foreach (($post['hearing_datetime'] ?? []) as $index => $datetime) {
            if (trim((string) $datetime) === '') continue;
            if (!$this->datetimeValue($datetime)) $errors[] = 'One of the hearing dates is not a valid date.';
        }

        return $errors;
    }

    /* Uploaded files of a multi-file field keyed by their form index (empty slots are absent). */
    private function uploadedList($files): array {
        if ($files instanceof UploadedFile) return [0 => $files];
        return array_filter((array) $files, fn ($file) => $file instanceof UploadedFile);
    }

    private function validateUploads($files) {
        return FileUploadService::filesErrors($this->uploadedList($files));
    }

    /* Stores the evidence[] uploads under random names; each file keeps the document type chosen for it. */
    private function collectUploads($files) {
        $docTypes = (array) ($this->post['evidence_doc_type'] ?? []);

        return FileUploadService::storeAllLocally($this->uploadedList($files),
            fn ($index) => in_array($docTypes[$index] ?? '', ['supporting', 'resolution'], true) ? $docTypes[$index] : null);
    }

    private function saveSingle(UploadedFile $file, $docType) {
        if ($error = FileUploadService::fileError($file)) {
            session()->put('legacy_case_errors', [$error]);
            return null;
        }
        try {
            return FileUploadService::storeLocally($file, $docType);
        } catch (Throwable) {
            return null;
        }
    }

    private function removeSavedFiles(array $files) {
        foreach ($files as $file) {
            $path = $file['file_path'] ?? null;
            if (!$path) continue;
            FileUploadService::deleteStoredFile($path);
        }
    }

    private function normalizeRespondents(array $post) {
        $respondents = [];
        foreach (($post['respondent_name'] ?? []) as $index => $name) {
            $name = PersonName::normalize($name);
            if ($name === '') continue;
            $type = trim($post['respondent_type'][$index] ?? '');
            if (!in_array($type, ['Student', 'Employee', 'Private Individual', 'Other'], true)) $type = 'Student';
            $course = trim($post['respondent_course'][$index] ?? '');
            $section = Courses::normalizeSection($post['respondent_section'][$index] ?? '');
            $courseYear = Courses::combine($course, $section);
            if ($courseYear === '' && ($course !== '' || $section !== '')) $courseYear = trim($course . ' | ' . $section, ' |');
            $respondents[] = [
                'respondent_type' => $type,
                'respondent_type_other' => OtherOption::specified($type, $post['respondent_type_other'][$index] ?? ''),
                'full_name' => $name,
                'gender' => $this->genderOrNull($post['respondent_gender'][$index] ?? ''),
                'student_no' => trim($post['respondent_student_no'][$index] ?? '') ?: null,
                'employee_no' => trim($post['respondent_employee_no'][$index] ?? '') ?: null,
                'college' => trim($post['respondent_college'][$index] ?? '') ?: null,
                'office_department' => trim($post['respondent_department'][$index] ?? '') ?: null,
                'course_year' => $courseYear ?: null,
                'position' => trim($post['respondent_position'][$index] ?? '') ?: null,
                'affiliation' => trim($post['respondent_affiliation'][$index] ?? '') ?: null,
                'contact_info' => PhoneNumber::normalize($post['respondent_contact'][$index] ?? '') ?: null,
                'details' => trim($post['respondent_details'][$index] ?? '') ?: null,
            ];
        }
        return $respondents;
    }

    private function normalizeWitnesses(array $post) {
        $witnesses = [];
        foreach (($post['witness_name'] ?? []) as $index => $name) {
            $name = PersonName::normalize($name);
            if ($name === '') continue;
            $type = trim($post['witness_type'][$index] ?? '');
            if (!in_array($type, ['Student', 'Employee', 'Private Individual', 'Other'], true)) $type = 'Student';
            $course = trim($post['witness_course'][$index] ?? '');
            $section = Courses::normalizeSection($post['witness_section'][$index] ?? '');
            $courseYear = Courses::combine($course, $section);
            if ($courseYear === '' && ($course !== '' || $section !== '')) $courseYear = trim($course . ' | ' . $section, ' |');
            $witnesses[] = [
                'person_type' => $type,
                'person_type_other' => OtherOption::specified($type, $post['witness_type_other'][$index] ?? ''),
                'full_name' => $name,
                'gender' => $this->genderOrNull($post['witness_gender'][$index] ?? ''),
                'student_no' => trim($post['witness_student_no'][$index] ?? '') ?: null,
                'contact_info' => PhoneNumber::normalize($post['witness_contact'][$index] ?? '') ?: null,
                'statement' => trim($post['witness_statement'][$index] ?? '') ?: null,
                'employee_no' => trim($post['witness_employee_no'][$index] ?? '') ?: null,
                'college' => trim($post['witness_college'][$index] ?? '') ?: null,
                'office_department' => trim($post['witness_department'][$index] ?? '') ?: null,
                'position' => trim($post['witness_position'][$index] ?? '') ?: null,
                'affiliation' => trim($post['witness_affiliation'][$index] ?? '') ?: null,
                'course_year' => $courseYear ?: null,
            ];
        }
        return $witnesses;
    }

    private function normalizeHearings(array $post) {
        $hearings = [];
        foreach (($post['hearing_datetime'] ?? []) as $index => $datetime) {
            $datetime = trim($datetime);
            if ($datetime === '') continue;
            $venue = trim($post['hearing_venue'][$index] ?? '');
            $remarks = trim($post['hearing_remarks'][$index] ?? '');
            $status = in_array($post['hearing_status'][$index] ?? '', ['Scheduled', 'Completed', 'Cancelled'], true) ? $post['hearing_status'][$index] : 'Completed';
            $hearings[] = [
                'scheduled_by_account_id' => (int) $this->user['account_id'],
                'hearing_datetime' => $this->datetimeValue($datetime),
                'venue' => $venue ?: null,
                'google_meet_link' => null,
                'google_event_id' => null,
                'remarks' => $remarks ?: null,
                'status' => $status,
            ];
        }
        return $hearings;
    }

    /* Male/Female, or a value recorded before the Male/Female standard that the form posted back unchanged
     * (shown as "previously recorded"), so editing a historical record never erases it. */
    private function genderOrNull($value) {
        $value = trim((string) $value);
        if (Sex::isOption($value)) return $value;
        return Sex::isLegacy($value) ? mb_substr($value, 0, 20) : '';
    }

    private function askYesNo($key, $default = false): bool {
        if (!isset($this->post[$key])) return (bool) $default;
        return ($this->post[$key] ?? '') === 'yes';
    }

    private function dateValue($value) {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $value)) {
            if (checkdate((int) substr($value, 5, 2), (int) substr($value, 8, 2), (int) substr($value, 0, 4))) {
                return $value;
            }
        }
        $timestamp = strtotime((string) $value);
        if ($timestamp === false) return '';
        return date('Y-m-d', $timestamp);
    }

    private function datetimeValue($value) {
        $timestamp = strtotime((string) $value);
        if ($timestamp === false) return null;
        return date('Y-m-d H:i:s', $timestamp);
    }
}
