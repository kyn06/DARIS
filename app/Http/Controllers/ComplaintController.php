<?php

namespace App\Http\Controllers;

use App\Helpers\Courses;
use App\Helpers\EvidenceLinks;
use App\Helpers\ProfileCompletion;
use App\Http\Controllers\Concerns\RevisesComplaints;
use App\Models\AuditLog;
use App\Models\CaseRecord;
use App\Models\Complaint;
use App\Models\ComplaintDraft;
use App\Models\CounterStatement;
use App\Models\EvidenceLink;
use App\Models\Message;
use App\Models\Notification;
use App\Services\ComplaintIntake;
use App\Services\FileUploadService;
use DateTime;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;
use App\Helpers\Security;
use App\Models\ReformationParticipant;

/**
 * Complainant portal (student accounts): submit a complaint (with autosaved
 * draft), track cases, view case details (and answer a forwarded
 * counter-statement), and revise a complaint returned for revision.
 */
class ComplaintController extends Controller
{
    use RevisesComplaints;

    private const CLASSIFICATIONS = [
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
    ];

    private const STATUSES = [CaseRecord::STATUS_SUBMITTED, CaseRecord::STATUS_VERIFIED, 'Under Investigation', 'Returned for Revision', 'Rejected', 'Resolved', 'For Reformation', 'Reformation in Progress', 'Awaiting Reformation Approval', 'Reformation Completed', 'Escalated', 'Archived'];

    // ---- Submit complaint ------------------------------------------------------

    public function create(Request $request): View
    {
        $user = $request->user()->getAttributes();
        $session = $request->session();
        if (empty($session->get('complaint_submission_token'))) {
            $session->put('complaint_submission_token', bin2hex(random_bytes(24)));
        }

        $old = session('complaint_old', []);
        $draft = ComplaintDraft::forAccount((int) $user['account_id']);
        $restoringDraft = $draft && $request->query('draft') === 'continue';
        if ($restoringDraft && empty($old)) {
            $old = $draft['payload'];
        }
        $success = session('complaint_success');

        // A student complainant's own details always show what is saved in Settings now,
        // whatever a failed post or an older draft contained.
        $accountComplainantType = $this->accountComplainantType($user);
        $accountProfile = ComplaintIntake::accountProfileComplainant($user, $accountComplainantType);
        $old['complainant_type'] = $accountComplainantType;
        // Every signed-in complainant's own details come from Settings, whatever
        // a failed post or an older draft contained.
        $old = array_replace($old, $accountProfile['values']);
        unset($old['complainant_course_year']);

        // Complainant fields pre-filled from the profile.
        $complainantProgram = Courses::split($old['complainant_course_year'] ?? '');
        $courseSource = trim((string) ($old['complainant_course'] ?? ''));
        if ($courseSource === '') $courseSource = trim((string) ($complainantProgram['course'] ?? ''));
        if ($courseSource === '') $courseSource = trim((string) ($user['course'] ?? ''));
        $complainantSection = trim((string) ($old['complainant_section'] ?? ''));
        if ($complainantSection === '') $complainantSection = trim((string) ($complainantProgram['section'] ?? ''));
        if ($complainantSection === '') $complainantSection = trim((string) ($user['section'] ?? ''));
        $complainantType = $accountComplainantType;

        $complainantAge = $old['complainant_age'] ?? null;
        if ($complainantAge === '') $complainantAge = null;
        if ($complainantAge === null && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($user['birthday'] ?? ''))) {
            $birthday = DateTime::createFromFormat('Y-m-d', $user['birthday']);
            $today = new DateTime();
            if ($birthday && $birthday <= $today) {
                $complainantAge = (int) $today->diff($birthday)->y;
            }
        }

        return view('complaints.create', [
            'user' => $user,
            'classifications' => self::CLASSIFICATIONS,
            'errors' => session('complaint_errors', []),
            'fieldErrors' => session('complaint_field_errors', []),
            'old' => $old,
            'success' => $success,
            'submissionToken' => (string) $session->get('complaint_submission_token'),
            'complaintDraft' => $draft,
            'restoringDraft' => $restoringDraft,
            'oldIncident' => ComplaintIntake::incidentTimestamp($old['incident_datetime'] ?? '') ?? false,
            'successCaseNumber' => $success && preg_match('/Case Number:\s*([^\s]+)/', $success, $caseMatch) ? $caseMatch[1] : '',
            'complainantProgram' => $complainantProgram,
            'complainantCourseSource' => $courseSource,
            'complainantCourse' => Courses::canonical($courseSource),
            'complainantSection' => $complainantSection,
            'complainantType' => $complainantType,
            'complainantName' => $old['complainant_name'] ?? trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')),
            'complainantGender' => $old['complainant_gender'] ?? trim((string) ($user['gender'] ?? '')),
            'complainantStudentNo' => $old['complainant_student_no'] ?? ($user['student_number'] ?? ''),
            'complainantCollege' => $old['complainant_college'] ?? ($user['college'] ?? ''),
            'complainantContact' => $old['complainant_contact'] ?? ($user['phone_number'] ?? ''),
            'complainantAge' => $complainantAge === null ? '' : (int) $complainantAge,
            'profileIncomplete' => ProfileCompletion::isPortalAccount($user) && !ProfileCompletion::isComplete($user),
            'profileMissingFields' => ProfileCompletion::isPortalAccount($user) ? ProfileCompletion::missingFields($user) : [],
            'accountProfile' => $accountProfile,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user()->getAttributes();
        $session = $request->session();
        $back = redirect()->route('complaints.create');
        // Typed input only: uploaded files are read separately and cannot be kept in the session.
        $post = array_diff_key($request->input(), array_flip(['csrf_token', '_token']));

        $submissionToken = (string) $request->input('submission_token', '');
        $sessionToken = (string) $session->get('complaint_submission_token', '');
        $processedTokens = (array) $session->get('processed_complaint_tokens', []);
        if ($submissionToken === '' || !hash_equals($sessionToken, $submissionToken)) {
            return $back->with('complaint_errors', ['This complaint form is outdated. Please review it and submit again.']);
        }
        if (isset($processedTokens[$submissionToken])) {
            return $back->with('complaint_success', $processedTokens[$submissionToken]);
        }

        // A student complainant's own details are taken from Settings, never from the post.
        $accountComplainantType = $this->accountComplainantType($user);
        $post['complainant_type'] = $accountComplainantType;
        $accountProfile = ComplaintIntake::accountProfileComplainant($user, $accountComplainantType);
        $post = array_replace($post, $accountProfile['values']);
        unset($post['complainant_course_year']);

        $evidence = FileUploadService::normalizeUploadedFiles($request->file('evidence'));
        $validation = ComplaintIntake::validateComplaint($post, $evidence);
        if ($accountProfile['missing']) {
            array_unshift($validation['errors'], 'Your ' . implode(', ', $accountProfile['missing']) . ' ' . (count($accountProfile['missing']) === 1 ? 'is' : 'are') . ' missing in Settings. Please update your Settings, then submit again.');
        }
        // A problem with a Settings-provided value can only be fixed in Settings.
        foreach (array_intersect_key($validation['fields'], ComplaintIntake::profileFields($accountComplainantType)) as $field => $message) {
            $validation['fields'][$field] = rtrim($message, '.') . '. Update it in Settings.';
        }
        if (!empty($validation['errors']) || !empty($validation['fields'])) {
            return $back->with('complaint_errors', $validation['errors'])
                ->with('complaint_field_errors', $validation['fields'])
                ->with('complaint_old', $post);
        }

        $savedFiles = [];
        $hasEvidence = trim((string) ($post['has_evidence'] ?? '')) === 'yes';
        $evidenceLinks = $hasEvidence ? EvidenceLinks::fromInput($post['evidence_links'] ?? [])['urls'] : [];
        try {
            if ($hasEvidence) {
                $savedFiles = ComplaintIntake::saveEvidenceFiles($evidence, null, (int) $user['account_id']);
            }
            $now = now()->format('Y-m-d H:i:s');

            $complaint = [
                'complaint_title' => $accountComplainantType . ' Complaint',
                'submitted_by_account_id' => (int) $user['account_id'],
            ] + ComplaintIntake::complainantRecord($post, $user) + [
                'case_classification' => 'Unclassified',
                'incident_datetime' => date('Y-m-d H:i:s', (int) ComplaintIntake::incidentTimestamp($post['incident_datetime'])),
                'incident_location' => trim((string) $post['incident_location']),
                'complaint_details' => trim((string) $post['complaint_details']),
                // Stays Submitted until SDRU verifies it (assigns a discipline coordinator).
                'status' => CaseRecord::STATUS_SUBMITTED,
                'submitted_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $createdComplaint = Complaint::createComplaint($complaint, ComplaintIntake::normalizeRespondents($post), ComplaintIntake::normalizeWitnesses($post), $savedFiles,
                null, $evidenceLinks, (int) $user['account_id']);
        } catch (Throwable $exception) {
            FileUploadService::removeSavedFiles($savedFiles);
            Log::error('[SICMS Complaint Submission] Complaint could not be stored.', [
                'account_id' => (int) $user['account_id'],
                'exception' => $exception,
            ]);

            return $back->with('complaint_errors', ['Unable to submit complaint. Please try again.'])->with('complaint_old', $post);
        }

        // The complaint transaction has committed. Notification, audit, draft, or
        // session cleanup failures must never report the submission as failed (or
        // remove evidence that the committed complaint now references).
        $success = 'Complaint submitted successfully. Case Number: ' . $createdComplaint['case_number'];
        $processedTokens[$submissionToken] = $success;

        try {
            $session->put('processed_complaint_tokens', array_slice($processedTokens, -5, null, true));
            $session->forget('complaint_submission_token');
            ComplaintDraft::deleteForAccount((int) $user['account_id']);
            Notification::createForUser((int) $user['account_id'], 'complaint_submitted', 'Complaint Submitted',
                'Your complaint was submitted successfully. Case Number: ' . $createdComplaint['case_number'],
                'complaints/case_details.php?id=' . (int) $createdComplaint['complaint_id']);
            Notification::createForHeads('complaint_submitted', 'New Complaint Submitted',
                $createdComplaint['case_number'] . ' was submitted by ' . $complaint['complainant_name'] . '.',
                'cases/show.php?id=' . $createdComplaint['complaint_id']);
            AuditLog::record($user, 'Complaint Submission', 'Submitted complaint ' . $createdComplaint['case_number'] . '.');
        } catch (Throwable $exception) {
            Log::error('[SICMS Complaint Submission] Complaint stored but post-submission tasks failed.', [
                'account_id' => (int) $user['account_id'],
                'complaint_id' => (int) $createdComplaint['complaint_id'],
                'case_number' => $createdComplaint['case_number'],
                'exception' => $exception,
            ]);
        }

        return $back->with('complaint_success', $success);
    }

    /** Autosave / discard of the in-progress complaint form (JSON). */
    public function draft(Request $request): JsonResponse
    {
        $accountId = (int) $request->user()->account_id;
        $action = (string) $request->input('draft_action', '');

        if ($action === 'discard') {
            ComplaintDraft::deleteForAccount($accountId);
            return response()->json(['success' => true]);
        }
        if ($action !== 'save') {
            return response()->json(['success' => false, 'message' => 'Invalid draft action.'], 400);
        }

        $submissionToken = (string) $request->input('submission_token', '');
        $sessionToken = (string) $request->session()->get('complaint_submission_token', '');
        if ($submissionToken === '' || $sessionToken === '' || !hash_equals($sessionToken, $submissionToken)) {
            return response()->json(['success' => false, 'message' => 'This form is outdated. Refresh the page before saving.'], 409);
        }

        $payload = json_decode((string) $request->input('payload', ''), true);
        if (!is_array($payload)) {
            return response()->json(['success' => false, 'message' => 'The draft data is invalid.'], 422);
        }

        $result = ComplaintDraft::saveVersioned($accountId, $submissionToken, $payload, (int) $request->input('version', 0));
        if ($result['status'] === 'conflict') {
            return response()->json(['success' => false, 'conflict' => true, 'message' => 'A newer draft exists. Refresh before making more changes.'], 409);
        }
        if ($result['status'] !== 'saved') {
            return response()->json(['success' => false, 'message' => 'Draft could not be saved.'], 422);
        }

        return response()->json(['success' => true, 'version' => (int) $result['draft']['version'], 'updated_at' => $result['draft']['updated_at']]);
    }

    // ---- Track my cases ----------------------------------------------------------

    public function myCases(Request $request): View|JsonResponse
    {
        $user = $request->user()->getAttributes();
        $accountId = (int) $user['account_id'];
        // During reformation, a participant whose own final report was approved sees their case as Reformation Completed.
        $allCases = ReformationParticipant::withViewerStatus(Complaint::forStudent($accountId, 10000, ['sort' => 'newest'], 0), $accountId);
        $filteredCases = $this->filteredStudentCases($allCases, $request->query());

        if ($request->query('ajax') === '1') {
            return response()->json([
                'summary' => summary_payload($filteredCases),
                'cases' => array_map('case_payload', $filteredCases),
            ]);
        }

        $years = array_values(array_unique(array_map(fn ($case) => date('Y', strtotime($case['submitted_at'])), $allCases)));
        rsort($years);

        $filters = $this->trackingFilters($request->query());
        $page = max(1, (int) $request->query('page', 1));
        $perPage = 8;
        $total = Complaint::countForStudent($accountId, $filters);

        return view('complaints.my_cases', [
            'user' => $user,
            'filters' => $filters,
            'cases' => ReformationParticipant::withViewerStatus(Complaint::forStudent($accountId, $perPage, $filters, ($page - 1) * $perPage), $accountId),
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => max(1, (int) ceil($total / $perPage)),
            'classifications' => self::CLASSIFICATIONS,
            'profileIncomplete' => ProfileCompletion::isPortalAccount($user) && !ProfileCompletion::isComplete($user),
            'profileMissingFields' => ProfileCompletion::isPortalAccount($user) ? ProfileCompletion::missingFields($user) : [],
            'statuses' => self::STATUSES,
            'allCases' => $allCases,
            'forwardedCases' => ReformationParticipant::withViewerStatus(CaseRecord::casesForRespondent($accountId), $accountId),
            'filteredCases' => $filteredCases,
            'summary' => summary_payload($filteredCases),
            'successMessage' => session('complaint_success', ''),
            'years' => $years,
        ]);
    }

    // ---- Case details ----------------------------------------------------------------

    public function caseDetails(Request $request): View|Response
    {
        $user = $request->user()->getAttributes();
        $complaintId = (int) $request->query('id', 0);
        $case = Complaint::findForStudent($complaintId, (int) $user['account_id']);
        if (!$case) {
            return response('Access denied.', 403);
        }
        $case = ReformationParticipant::withViewerStatusOne($case, (int) $user['account_id']);

        Message::markAllRead((int) $user['account_id']);
        $messagePeer = Message::defaultCounterpartForCase($case, $user);
        $forwardedStatement = CounterStatement::forwardedForComplaint($complaintId);

        return view('complaints.case_details', [
            'user' => $user,
            'case' => $case,
            'respondents' => CaseRecord::getRespondents($complaintId),
            'witnesses' => CaseRecord::getWitnesses($complaintId),
            'evidence' => $this->studentVisibleEvidence($complaintId),
            'evidenceLinks' => EvidenceLink::forComplaint($complaintId),
            // Internal SDRU notes never reach the complainant's page; only official remarks (decision) do.
            'history' => array_map(fn (array $entry) => array_diff_key($entry, ['remarks' => true, 'official_remarks' => true]), CaseRecord::getHistory($complaintId)),
            'decision' => CaseRecord::latestDecision($case),
            'myReformation' => ReformationParticipant::ownSummary($complaintId, (int) $user['account_id']),
            'hearings' => Complaint::hearingsForStudentCase($complaintId, (int) $user['account_id']),
            'messages' => $messagePeer ? Message::forPair((int) $user['account_id'], (int) $messagePeer['account_id']) : [],
            'messageReceiver' => $messagePeer,
            'counterStatement' => $forwardedStatement,
            'complaintResponse' => $forwardedStatement ? [
                'content' => (string) ($forwardedStatement['complaint_response_content'] ?? ''),
                'status' => !empty($forwardedStatement['complaint_response_submitted_at'])
                    ? 'Submitted'
                    : (trim((string) ($forwardedStatement['complaint_response_content'] ?? '')) !== '' ? 'Draft' : ''),
                'submitted_at' => $forwardedStatement['complaint_response_submitted_at'] ?? null,
                'forwarded_at' => $forwardedStatement['forwarded_at'] ?? null,
            ] : null,
            'complaintResponseClosed' => !in_array($case['status'] ?? '', ['Under Investigation'], true),
            'complaintResponseError' => session('complaint_response_error'),
            'complaintResponseInfo' => session('complaint_response_info'),
        ]);
    }

    /** Complainant's response to the counter-statement the coordinator forwarded. */
    public function caseDetailsAction(Request $request): RedirectResponse|Response
    {
        $user = $request->user()->getAttributes();
        $complaintId = (int) $request->query('id', $request->input('id', 0));
        $case = Complaint::findForStudent($complaintId, (int) $user['account_id']);
        if (!$case) {
            return response('Access denied.', 403);
        }

        $back = fn (string $key, string $message) => redirect()->to(route('complaints.case_details') . '?id=' . $complaintId)->with($key, $message);
        $action = (string) $request->input('case_action', '');

        if (!in_array($action, ['save_complaint_response', 'submit_complaint_response'], true)) {
            return $back('complaint_response_error', 'Invalid response action.');
        }
        if (!in_array($case['status'] ?? '', ['Under Investigation'], true)) {
            return $back('complaint_response_error', 'This case is closed. Responses can no longer be submitted.');
        }
        $statement = CounterStatement::forwardedForComplaint($complaintId);
        if (!$statement) {
            return $back('complaint_response_error', 'The SDRU has not forwarded the respondent counter-statement to you on this case.');
        }
        if (!empty($statement['complaint_response_submitted_at'])) {
            return $back('complaint_response_error', 'You have already submitted your response to the respondent counter-statement.');
        }
        $content = trim((string) $request->input('complaint_response', ''));
        if ($content === '') {
            return $back('complaint_response_error', 'Please write your response before saving.');
        }

        if ($action === 'save_complaint_response') {
            CounterStatement::saveComplaintResponse((int) $statement['counter_statement_id'], $content);
            return $back('complaint_response_info', 'Draft response saved.');
        }

        CounterStatement::submitComplaintResponse((int) $statement['counter_statement_id'], $content);
        CaseRecord::recordCaseActivity($complaintId, 'Complaint Response Submitted',
            'The complainant submitted a response to the counter-statement on ' . ($case['case_number'] ?? ('Case #' . $complaintId)) . '.',
            (int) $user['account_id']);

        return $back('complaint_response_info', 'Your response was submitted. The SDRU will review it and continue the investigation.');
    }

    // ---- Revise a returned complaint -------------------------------------------------

    public function revise(Request $request): View|Response
    {
        $user = $request->user()->getAttributes();
        [$case, $revision, $error] = $this->revisableCase($request, $user);
        if ($error) {
            return $error;
        }

        return $this->revisionPage($user, $case, $revision);
    }

    public function submitRevision(Request $request): RedirectResponse|Response
    {
        $user = $request->user()->getAttributes();
        [$case, $revision, $error] = $this->revisableCase($request, $user);
        if ($error) {
            return $error;
        }

        $failure = $this->applyRevision($request, $user, $case, $revision, route('complaints.revise'));

        return $failure ?? redirect()->route('complaints.my_cases')->with('complaint_success', 'Complaint Revised Successfully. Your revised complaint is awaiting SDRU verification.');
    }

    /** [case, revision request, error response|null] for the revise pages. */
    private function revisableCase(Request $request, array $user): array
    {
        $complaintId = (int) $request->query('id', 0);
        $case = Complaint::findForStudent($complaintId, (int) $user['account_id']);
        if (!$case || $case['status'] !== 'Returned for Revision') {
            return [null, null, response('This complaint is not available for revision.', 403)];
        }

        $revision = $this->revisionRequest($complaintId);
        if (!$revision) {
            return [null, null, response('Revision instructions are incomplete. Please contact SDRU.', 409)];
        }

        return [$case, $revision, null];
    }


    private function trackingFilters(array $input): array
    {
        $sort = $input['sort'] ?? 'newest';

        return [
            'case_number' => trim((string) ($input['case_number'] ?? '')),
            'status' => trim((string) ($input['status'] ?? '')),
            'classification' => trim((string) ($input['classification'] ?? '')),
            'date_from' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($input['date_from'] ?? '')) ? $input['date_from'] : '',
            'date_to' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($input['date_to'] ?? '')) ? $input['date_to'] : '',
            'academic_year' => preg_match('/^\d{4}$/', (string) ($input['academic_year'] ?? '')) ? $input['academic_year'] : '',
            'sort' => in_array($sort, ['newest', 'oldest', 'updated'], true) ? $sort : 'newest',
        ];
    }

    private function filteredStudentCases(array $cases, array $input): array
    {
        $search = trim((string) ($input['search'] ?? ''));
        $status = in_array($input['status'] ?? '', self::STATUSES, true) ? $input['status'] : '';
        $year = preg_match('/^\d{4}$/', (string) ($input['year'] ?? '')) ? (string) $input['year'] : '';

        return array_values(array_filter($cases, function ($case) use ($search, $status, $year) {
            $matchesSearch = $search === '' || stripos((string) $case['case_number'], $search) !== false || stripos((string) $case['case_classification'], $search) !== false;
            $matchesStatus = $status === '' || $case['status'] === $status;
            $matchesYear = $year === '' || date('Y', strtotime($case['submitted_at'])) === $year;
            return $matchesSearch && $matchesStatus && $matchesYear;
        }));
    }

    private function accountComplainantType(array $user): string
    {
        return match (Security::normalizeRole($user['role'] ?? '')) {
            'employee' => 'Employee',
            'private-individual' => 'Private Individual',
            default => 'Student',
        };
    }


}
