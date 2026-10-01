<?php

namespace App\Http\Controllers;

use App\Helpers\Colleges;
use App\Helpers\Courses;
use App\Helpers\PersonName;
use App\Helpers\PhoneNumber;
use App\Helpers\ProfileCompletion;
use App\Models\AuditLog;
use App\Models\CaseRecord;
use App\Models\Complaint;
use App\Models\ComplaintDraft;
use App\Models\CounterStatement;
use App\Models\Message;
use App\Models\Notification;
use App\Services\FileUploadService;
use DateTime;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

/**
 * Complainant portal (student accounts): submit a complaint (with autosaved
 * draft), track cases, view case details (and answer a forwarded
 * counter-statement), and revise a complaint returned for revision.
 */
class ComplaintController extends Controller
{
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

    private const STATUSES = ['Under Investigation', 'Returned for Revision', 'Rejected', 'Resolved', 'Reformation in Progress', 'Reformation Completed', 'Escalated', 'Archived'];
    private const PERSON_TYPES = ['Student', 'Employee', 'Private Individual', 'Other'];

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

        // Complainant fields pre-filled from the profile.
        $complainantProgram = Courses::split($old['complainant_course_year'] ?? '');
        $courseSource = trim((string) ($old['complainant_course'] ?? ''));
        if ($courseSource === '') $courseSource = trim((string) ($complainantProgram['course'] ?? ''));
        if ($courseSource === '') $courseSource = trim((string) ($user['course'] ?? ''));
        $complainantSection = trim((string) ($old['complainant_section'] ?? ''));
        if ($complainantSection === '') $complainantSection = trim((string) ($complainantProgram['section'] ?? ''));
        if ($complainantSection === '') $complainantSection = trim((string) ($user['section'] ?? ''));
        $complainantType = $old['complainant_type'] ?? 'Student';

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
            'oldIncident' => !empty($old['incident_datetime']) ? strtotime($old['incident_datetime']) : false,
            'successCaseNumber' => $success && preg_match('/Case Number:\s*([^\s]+)/', $success, $caseMatch) ? $caseMatch[1] : '',
            'complainantProgram' => $complainantProgram,
            'complainantCourseSource' => $courseSource,
            'complainantCourse' => Courses::canonical($courseSource),
            'complainantSection' => $complainantSection,
            'complainantType' => $complainantType,
            'complainantName' => $complainantType === 'Student' ? trim($user['first_name'] . ' ' . $user['last_name']) : ($old['complainant_name'] ?? ''),
            'complainantGender' => $old['complainant_gender'] ?? ($complainantType === 'Student' ? trim($user['gender'] ?? '') : ''),
            'complainantStudentNo' => $old['complainant_student_no'] ?? ($user['student_number'] ?? ''),
            'complainantCollege' => $old['complainant_college'] ?? ($user['college'] ?? ''),
            'complainantContact' => $old['complainant_contact'] ?? ($user['phone_number'] ?? ''),
            'complainantAge' => $complainantAge === null ? '' : (int) $complainantAge,
            'profileIncomplete' => ProfileCompletion::isStudentAccount($user) && !ProfileCompletion::isComplete($user),
            'profileMissingFields' => ProfileCompletion::isStudentAccount($user) ? ProfileCompletion::missingFields($user) : [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user()->getAttributes();
        $session = $request->session();
        $back = redirect()->route('complaints.create');
        $post = $request->except(['csrf_token', '_token']);

        $submissionToken = (string) $request->input('submission_token', '');
        $sessionToken = (string) $session->get('complaint_submission_token', '');
        $processedTokens = (array) $session->get('processed_complaint_tokens', []);
        if ($submissionToken === '' || !hash_equals($sessionToken, $submissionToken)) {
            return $back->with('complaint_errors', ['This complaint form is outdated. Please review it and submit again.']);
        }
        if (isset($processedTokens[$submissionToken])) {
            return $back->with('complaint_success', $processedTokens[$submissionToken]);
        }

        $evidence = FileUploadService::normalizeUploadedFiles($request->file('evidence'));
        $validation = $this->validateComplaint($post, $evidence);
        if (!empty($validation['errors']) || !empty($validation['fields'])) {
            return $back->with('complaint_errors', $validation['errors'])
                ->with('complaint_field_errors', $validation['fields'])
                ->with('complaint_old', $post);
        }

        $savedFiles = [];
        try {
            if (trim((string) ($post['has_evidence'] ?? '')) === 'yes') {
                $savedFiles = $this->saveEvidenceFiles($evidence);
            }
            $now = now()->format('Y-m-d H:i:s');
            $complainantType = in_array($post['complainant_type'] ?? '', ['Student', 'Employee', 'Private Individual', 'Others'], true) ? $post['complainant_type'] : 'Student';
            $isStudentComplainant = $complainantType === 'Student';

            $complaint = [
                'complaint_title' => 'Student Complaint',
                'submitted_by_account_id' => (int) $user['account_id'],
                'complainant_type' => $complainantType,
                'complainant_name' => PersonName::normalize($isStudentComplainant ? ($user['first_name'] . ' ' . $user['last_name']) : ($post['complainant_name'] ?? '')),
                'complainant_gender' => $this->normalizedGender($post['complainant_gender'] ?? ($isStudentComplainant ? ($user['gender'] ?? '') : '')),
                'complainant_age' => (int) ($post['complainant_age'] ?? 0),
                'complainant_relationship' => $complainantType === 'Private Individual' ? trim((string) ($post['complainant_relationship'] ?? '')) : '',
                'complainant_employee_no' => $complainantType === 'Employee' ? trim((string) ($post['complainant_employee_no'] ?? '')) : '',
                'complainant_department' => $complainantType === 'Employee' ? trim((string) ($post['complainant_department'] ?? '')) : '',
                'complainant_position' => $complainantType === 'Employee' ? trim((string) ($post['complainant_position'] ?? '')) : '',
                'complainant_affiliation' => $complainantType === 'Others' ? trim((string) ($post['complainant_affiliation'] ?? '')) : '',
                'complainant_purpose' => $complainantType === 'Others' ? trim((string) ($post['complainant_purpose'] ?? '')) : '',
                'complainant_student_no' => $isStudentComplainant ? trim((string) ($post['complainant_student_no'] ?? '')) : '',
                'complainant_email' => $isStudentComplainant ? trim((string) $user['email']) : trim((string) ($post['complainant_email'] ?? '')),
                'complainant_contact' => PhoneNumber::normalize($post['complainant_contact'] ?? '') ?? '',
                'complainant_college' => $isStudentComplainant ? trim((string) ($post['complainant_college'] ?? '')) : '',
                'complainant_course' => $isStudentComplainant ? Courses::canonical($post['complainant_course'] ?? '') : '',
                'complainant_year_level' => $isStudentComplainant ? Courses::yearLevel(trim((string) ($post['complainant_section'] ?? ''))) : '',
                'complainant_section' => $isStudentComplainant ? trim((string) ($post['complainant_section'] ?? '')) : '',
                'complainant_course_year' => $isStudentComplainant ? trim((string) ($post['complainant_course_year'] ?? '')) : '',
                'case_classification' => 'Unclassified',
                'incident_datetime' => date('Y-m-d H:i:s', strtotime((string) $post['incident_datetime'])),
                'incident_location' => trim((string) $post['incident_location']),
                'complaint_details' => trim((string) $post['complaint_details']),
                'status' => 'Under Investigation',
                'submitted_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $createdComplaint = Complaint::createComplaint($complaint, $this->normalizeRespondents($post), $this->normalizeWitnesses($post), $savedFiles);

            $success = 'Complaint submitted successfully. Case Number: ' . $createdComplaint['case_number'];
            $processedTokens[$submissionToken] = $success;
            $session->put('processed_complaint_tokens', array_slice($processedTokens, -5, null, true));
            ComplaintDraft::deleteForAccount((int) $user['account_id']);
            $session->forget('complaint_submission_token');

            Notification::createForUser((int) $user['account_id'], 'complaint_submitted', 'Complaint Submitted',
                'Your complaint was submitted successfully. Case Number: ' . $createdComplaint['case_number'],
                'complaints/case_details.php?id=' . (int) $createdComplaint['complaint_id']);
            Notification::createForHeads('complaint_submitted', 'New Complaint Submitted',
                $createdComplaint['case_number'] . ' was submitted by ' . $complaint['complainant_name'] . '.',
                'cases/show.php?id=' . $createdComplaint['complaint_id']);
            AuditLog::record($user, 'Complaint Submission', 'Submitted complaint ' . $createdComplaint['case_number'] . '.');

            return $back->with('complaint_success', $success);
        } catch (Throwable $exception) {
            FileUploadService::removeSavedFiles($savedFiles);
            Log::error('[SICMS Complaint Submission] ' . get_class($exception) . ': ' . $exception->getMessage());

            return $back->with('complaint_errors', ['Unable to submit complaint. Please try again.'])->with('complaint_old', $post);
        }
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
        $allCases = Complaint::forStudent($accountId, 10000, ['sort' => 'newest'], 0);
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
            'cases' => Complaint::forStudent($accountId, $perPage, $filters, ($page - 1) * $perPage),
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => max(1, (int) ceil($total / $perPage)),
            'classifications' => self::CLASSIFICATIONS,
            'profileIncomplete' => ProfileCompletion::isStudentAccount($user) && !ProfileCompletion::isComplete($user),
            'profileMissingFields' => ProfileCompletion::isStudentAccount($user) ? ProfileCompletion::missingFields($user) : [],
            'statuses' => self::STATUSES,
            'allCases' => $allCases,
            'forwardedCases' => array_values(array_filter(CaseRecord::casesForRespondent($accountId), fn ($case) => !empty($case['respondent_released_at']))),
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

        Message::markAllRead((int) $user['account_id']);
        $messagePeer = Message::defaultCounterpartForCase($case, $user);
        $forwardedStatement = CounterStatement::forwardedForComplaint($complaintId);

        return view('complaints.case_details', [
            'user' => $user,
            'case' => $case,
            'respondents' => CaseRecord::getRespondents($complaintId),
            'witnesses' => CaseRecord::getWitnesses($complaintId),
            'evidence' => $this->studentVisibleEvidence($complaintId),
            'history' => CaseRecord::getHistory($complaintId),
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

    public function submitRevision(Request $request): RedirectResponse|Response
    {
        $user = $request->user()->getAttributes();
        [$case, $revision, $error] = $this->revisableCase($request, $user);
        if ($error) {
            return $error;
        }

        $complaintId = (int) $case['complaint_id'];
        $post = $request->except(['csrf_token', '_token']);
        $allowed = $this->allowedRevisionFields($revision);
        $back = fn () => redirect()->to(route('complaints.revise') . '?id=' . $complaintId);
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
                $respondents = $this->normalizeRespondents($post);
                if (!$respondents) $errors[] = 'At least one respondent is required.';
                $errors = array_merge($errors, $this->validateRespondents($post));
            }
        }
        if (in_array('witnesses', $allowed, true)) {
            if (!empty($post['witness_none'])) {
                $witnesses = [];
            } else {
                $witnesses = $this->normalizeWitnesses($post);
                if (!$witnesses) $errors[] = 'At least one witness is required.';
                $errors = array_merge($errors, $this->validateWitnesses($post));
            }
        }

        $newFiles = array_values(array_filter(FileUploadService::normalizeUploadedFiles($request->file('evidence')),
            fn (UploadedFile $file) => $file->getClientOriginalName() !== ''));
        if (in_array('evidence', $allowed, true) && $newFiles) {
            $errors = array_merge($errors, $this->validateEvidenceFiles($newFiles));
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
            if (in_array('evidence', $allowed, true) && $newFiles) $savedFiles = $this->saveEvidenceFiles($newFiles);
            $removeIds = in_array('evidence', $allowed, true) ? array_map('intval', (array) ($post['remove_evidence'] ?? [])) : [];
            $removedPaths = Complaint::submitRevision($complaintId, (int) $user['account_id'], $updates, $respondents, $witnesses, $savedFiles, $removeIds);
            foreach ($removedPaths as $path) {
                FileUploadService::deleteStoredFile((string) $path);
            }

            try {
                $recipientIds = array_unique(array_filter([(int) ($revision['created_by_account_id'] ?? 0), (int) ($case['assigned_coordinator_account_id'] ?? 0)]));
                foreach ($recipientIds as $recipientId) {
                    Notification::createForUser($recipientId, 'complaint_revised', 'Revised Complaint Submitted',
                        $case['case_number'] . ' was revised and submitted for verification.', 'cases/show.php?id=' . $complaintId);
                }
                AuditLog::record($user, 'Complaint Revision', 'Submitted revisions for ' . $case['case_number'] . '. Fields: ' . implode(', ', $allowed) . '.');
            } catch (Throwable) {
                // The committed revision remains valid if a secondary notification fails.
            }

            return redirect()->route('complaints.my_cases')->with('complaint_success', 'Complaint Revised Successfully. Your revised complaint is awaiting SDRU verification.');
        } catch (Throwable) {
            FileUploadService::removeSavedFiles($savedFiles);
            return $back()->with('revision_errors', ['Unable to submit the revised complaint. Please try again.'])->with('revision_old', $post);
        }
    }

    /** [case, revision request, error response|null] for the revise pages. */
    private function revisableCase(Request $request, array $user): array
    {
        $complaintId = (int) $request->query('id', 0);
        $case = Complaint::findForStudent($complaintId, (int) $user['account_id']);
        if (!$case || $case['status'] !== 'Returned for Revision') {
            return [null, null, response('This complaint is not available for revision.', 403)];
        }

        $revision = CaseRecord::getLatestRevisionRequest($complaintId);
        if (!$revision || empty($revision['revision_fields'])) {
            return [null, null, response('Revision instructions are incomplete. Please contact SDRU.', 409)];
        }

        return [$case, $revision, null];
    }

    private function allowedRevisionFields(array $revision): array
    {
        return array_values(array_intersect(
            ['complaint_details', 'incident_date', 'incident_time', 'incident_location', 'respondents', 'witnesses', 'evidence'],
            (array) ($revision['revision_fields'] ?? [])
        ));
    }

    // ---- Validation & normalisation ---------------------------------------------------

    /** @param UploadedFile[] $evidence */
    private function validateComplaint(array $post, array $evidence): array
    {
        $errors = [];
        $fieldErrors = [];
        $complainantType = trim((string) ($post['complainant_type'] ?? ''));

        if (!in_array($complainantType, ['Student', 'Employee', 'Private Individual', 'Others'], true)) {
            $fieldErrors['complainant_type'] = 'Please select a valid complainant type.';
        }

        foreach ([
            'complainant_name' => 'Complainant name is required.',
            'complainant_email' => 'Complainant email is required.',
            'complainant_contact' => 'Complainant contact number is required.',
            'incident_datetime' => 'Incident date and time is required.',
            'incident_location' => 'Incident location is required.',
            'complaint_details' => 'Complaint details are required.',
        ] as $fieldName => $message) {
            if (empty(trim((string) ($post[$fieldName] ?? '')))) {
                $fieldErrors[$fieldName] = $message;
            }
        }

        if (!PhoneNumber::isValid(trim((string) ($post['complainant_contact'] ?? '')), true)) {
            $fieldErrors['complainant_contact'] = PhoneNumber::ERROR_MESSAGE;
        }

        $incident = trim((string) ($post['incident_datetime'] ?? ''));
        if ($incident !== '' && strtotime($incident) !== false && strtotime($incident) > time()) {
            $fieldErrors['incident_datetime'] = 'Incident date cannot be in the future.';
        }

        if ($complainantType === 'Student') {
            foreach (['complainant_student_no' => 'Student number', 'complainant_college' => 'College', 'complainant_course' => 'Course', 'complainant_section' => 'Section'] as $fieldName => $label) {
                if (trim((string) ($post[$fieldName] ?? '')) === '') $fieldErrors[$fieldName] = $label . ' is required for student complainants.';
            }
            $validSections = array_merge(...array_values(Courses::sections()));
            if (!Colleges::contains($post['complainant_college'] ?? '')) $fieldErrors['complainant_college'] = 'Please select a valid college.';
            if (!Courses::belongsToCollege($post['complainant_course'] ?? '', $post['complainant_college'] ?? '')) {
                $fieldErrors['complainant_course'] = 'Please select a course offered by the selected college.';
            }
            if (!in_array($post['complainant_section'] ?? '', $validSections, true)) $fieldErrors['complainant_section'] = 'Please select a valid section.';
        } elseif ($complainantType === 'Employee') {
            foreach (['complainant_employee_no' => 'Employee number', 'complainant_department' => 'College, office, or department', 'complainant_position' => 'Position'] as $fieldName => $label) {
                if (trim((string) ($post[$fieldName] ?? '')) === '') $fieldErrors[$fieldName] = $label . ' is required for employee complainants.';
            }
        } elseif ($complainantType === 'Private Individual' && !in_array(trim((string) ($post['complainant_relationship'] ?? '')), ['', 'Parent', 'Guardian', 'Alumni', 'Visitor', 'Community Member', 'Other'], true)) {
            $fieldErrors['complainant_relationship'] = 'Please select a valid relationship to CLSU.';
        }

        if (!empty($post['complainant_gender']) && !in_array($post['complainant_gender'], ['Male', 'Female'], true)) {
            $fieldErrors['complainant_gender'] = 'Please select a valid complainant gender.';
        }

        $age = trim((string) ($post['complainant_age'] ?? ''));
        if ($age === '') {
            $fieldErrors['complainant_age'] = 'Complainant age is required.';
        } elseif (!ctype_digit($age) || (int) $age < 1 || (int) $age > 120) {
            $fieldErrors['complainant_age'] = 'Please enter a valid complainant age (1 to 120).';
        }

        if (!empty($post['complainant_email']) && !filter_var($post['complainant_email'], FILTER_VALIDATE_EMAIL)) {
            $fieldErrors['complainant_email'] = 'Please enter a valid complainant email address.';
        }

        $hasEvidenceValue = trim((string) ($post['has_evidence'] ?? ''));
        if (!in_array($hasEvidenceValue, ['yes', 'no'], true)) {
            $errors[] = 'Please indicate whether you have supporting evidence to submit.';
        }
        if ($hasEvidenceValue !== 'yes') {
            $evidence = [];
        } elseif (!$evidence) {
            $errors[] = 'At least one supporting evidence file is required.';
        }

        $errors = array_merge($errors, $this->validateRespondents($post), $this->validateWitnesses($post), $this->validateEvidenceFiles($evidence));

        return ['errors' => $errors, 'fields' => $fieldErrors];
    }

    private function normalizeRespondents(array $post): array
    {
        $respondents = [];
        if (!empty($post['respondent_unknown'])) {
            return $respondents;
        }

        foreach ((array) ($post['respondent_name'] ?? []) as $index => $name) {
            $name = PersonName::normalize($name);
            if ($name === '') {
                continue;
            }

            $type = trim((string) ($post['respondent_type'][$index] ?? ''));
            if (!in_array($type, self::PERSON_TYPES, true)) $type = 'Student';
            $isStudent = $type === 'Student';
            $course = $isStudent ? trim((string) ($post['respondent_course'][$index] ?? '')) : '';
            $section = $isStudent ? trim((string) ($post['respondent_section'][$index] ?? '')) : '';
            $courseYear = Courses::combine($course, $section);
            if ($courseYear === '' && ($course !== '' || $section !== '')) {
                $courseYear = trim($course . ' | ' . $section, ' |');
            }

            $respondents[] = [
                'respondent_type' => $type,
                'full_name' => $name,
                'gender' => $this->normalizedGender($post['respondent_gender'][$index] ?? ''),
                'age' => $this->personAge($post['respondent_age'][$index] ?? ''),
                'student_no' => $isStudent ? trim((string) ($post['respondent_student_no'][$index] ?? '')) : '',
                'employee_no' => trim((string) ($post['respondent_employee_no'][$index] ?? '')),
                'college' => $isStudent ? trim((string) ($post['respondent_college'][$index] ?? '')) : '',
                'office_department' => trim((string) ($post['respondent_department'][$index] ?? '')),
                'course_year' => $courseYear,
                'position' => trim((string) ($post['respondent_position'][$index] ?? '')),
                'affiliation' => trim((string) ($post['respondent_affiliation'][$index] ?? '')),
                'contact_info' => PhoneNumber::normalize($post['respondent_contact'][$index] ?? '') ?? '',
                'email' => trim((string) ($post['respondent_email'][$index] ?? '')),
                'address' => trim((string) ($post['respondent_address'][$index] ?? '')),
                'details' => trim((string) ($post['respondent_details'][$index] ?? '')),
            ];
        }

        return $respondents;
    }

    private function normalizeWitnesses(array $post): array
    {
        $witnesses = [];
        if (!empty($post['witness_none'])) {
            return $witnesses;
        }

        foreach ((array) ($post['witness_name'] ?? []) as $index => $name) {
            $name = PersonName::normalize($name);
            if ($name === '') {
                continue;
            }

            $type = trim((string) ($post['witness_type'][$index] ?? ''));
            if (!in_array($type, self::PERSON_TYPES, true)) $type = 'Student';
            $isStudent = $type === 'Student';
            $course = $isStudent ? trim((string) ($post['witness_course'][$index] ?? '')) : '';
            $section = $isStudent ? trim((string) ($post['witness_section'][$index] ?? '')) : '';
            $courseYear = Courses::combine($course, $section);
            if ($courseYear === '' && ($course !== '' || $section !== '')) {
                $courseYear = trim($course . ' | ' . $section, ' |');
            }

            $witnesses[] = [
                'person_type' => $type,
                'full_name' => $name,
                'gender' => $this->normalizedGender($post['witness_gender'][$index] ?? ''),
                'age' => $this->personAge($post['witness_age'][$index] ?? ''),
                'student_no' => $isStudent ? trim((string) ($post['witness_student_no'][$index] ?? '')) : '',
                'contact_info' => PhoneNumber::normalize($post['witness_contact'][$index] ?? '') ?? '',
                'email' => trim((string) ($post['witness_email'][$index] ?? '')),
                'address' => trim((string) ($post['witness_address'][$index] ?? '')),
                'statement' => trim((string) ($post['witness_statement'][$index] ?? '')),
                'employee_no' => trim((string) ($post['witness_employee_no'][$index] ?? '')),
                'college' => $isStudent ? trim((string) ($post['witness_college'][$index] ?? '')) : '',
                'office_department' => trim((string) ($post['witness_department'][$index] ?? '')),
                'position' => trim((string) ($post['witness_position'][$index] ?? '')),
                'affiliation' => trim((string) ($post['witness_affiliation'][$index] ?? '')),
                'course_year' => $courseYear,
            ];
        }

        return $witnesses;
    }

    private function validateRespondents(array $post): array
    {
        if (!empty($post['respondent_unknown'])) {
            return [];
        }
        if (!array_filter(array_map('trim', (array) ($post['respondent_name'] ?? [])), 'strlen')) {
            return ['At least one respondent is required, or select "I don\'t know the respondent".'];
        }

        $errors = [];
        foreach ((array) ($post['respondent_name'] ?? []) as $index => $name) {
            if (trim((string) $name) === '') continue;
            $type = trim((string) ($post['respondent_type'][$index] ?? '')) ?: 'Student';
            if (!in_array($type, self::PERSON_TYPES, true)) {
                $errors[] = 'Please select a valid respondent type.';
                continue;
            }
            $errors = array_merge($errors, $this->validatePerson($post, 'respondent', $index, ucfirst(strtolower($type)) . ' respondent'));
        }

        return $errors;
    }

    private function validateWitnesses(array $post): array
    {
        if (!empty($post['witness_none'])) {
            return [];
        }
        if (!array_filter(array_map('trim', (array) ($post['witness_name'] ?? [])), 'strlen')) {
            return ['At least one witness is required, or select "I don\'t have a witness".'];
        }

        $errors = [];
        foreach ((array) ($post['witness_name'] ?? []) as $index => $name) {
            if (trim((string) $name) === '') continue;
            $type = trim((string) ($post['witness_type'][$index] ?? '')) ?: 'Student';
            if (!in_array($type, self::PERSON_TYPES, true)) {
                $errors[] = 'Please select a valid witness type.';
                continue;
            }
            $errors = array_merge($errors, $this->validatePerson($post, 'witness', $index, ucfirst(strtolower($type)) . ' witness'));
        }

        return $errors;
    }

    private function validatePerson(array $post, string $prefix, $index, string $label): array
    {
        $errors = [];
        $typeField = $prefix === 'witness' ? 'witness_type' : 'respondent_type';
        if (trim((string) ($post[$typeField][$index] ?? '')) === 'Student') {
            $college = trim((string) ($post[$prefix . '_college'][$index] ?? ''));
            $course = trim((string) ($post[$prefix . '_course'][$index] ?? ''));
            if ($college !== '' && !Colleges::contains($college)) {
                $errors[] = 'Please select a valid college for each ' . $label . '.';
            }
            if ($course !== '' && !Courses::belongsToCollege($course, $college)) {
                $errors[] = 'Please select a course offered by the selected college for each ' . $label . '.';
            }
        }

        $gender = trim((string) ($post[$prefix . '_gender'][$index] ?? ''));
        if ($gender !== '' && !in_array($gender, ['Male', 'Female'], true)) {
            $errors[] = 'Please select a valid gender for each ' . $label . '.';
        }
        $age = trim((string) ($post[$prefix . '_age'][$index] ?? ''));
        if ($age !== '' && $this->personAge($age) === null) {
            $errors[] = 'Please enter a valid age (1 to 120) for each ' . $label . '.';
        }
        $email = trim((string) ($post[$prefix . '_email'][$index] ?? ''));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address for each ' . $label . '.';
        }

        return $errors;
    }

    private function personAge($value): ?int
    {
        $value = trim((string) $value);
        if (!ctype_digit($value)) {
            return null;
        }
        $age = (int) $value;

        return ($age >= 1 && $age <= 120) ? $age : null;
    }

    private function normalizedGender($value): string
    {
        $value = trim((string) $value);
        return in_array($value, ['Male', 'Female'], true) ? $value : '';
    }

    /** @param UploadedFile[] $files */
    private function validateEvidenceFiles(array $files): array
    {
        $errors = [];
        foreach ($files as $file) {
            $name = (string) $file->getClientOriginalName();
            if ($name === '') continue;

            if ($file->getError() !== UPLOAD_ERR_OK) {
                $errors[] = $name . ' could not be uploaded.';
                continue;
            }
            if (!$file->isValid()) {
                $errors[] = $name . ' is not a valid uploaded file.';
                continue;
            }
            if ((int) $file->getSize() > FileUploadService::MAX_BYTES) {
                $errors[] = $name . ' exceeds the 5MB file limit.';
            }
            if (!in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), FileUploadService::ALLOWED_EXTENSIONS, true)) {
                $errors[] = $name . ' has an invalid file type.';
                continue;
            }
            if (!in_array(mime_content_type($file->getRealPath()), FileUploadService::ALLOWED_MIME_TYPES, true)) {
                $errors[] = $name . ' has an invalid file content type.';
            }
        }

        return $errors;
    }

    /**
     * Complaint evidence is always kept in local storage.
     *
     * @param UploadedFile[] $files
     */
    private function saveEvidenceFiles(array $files): array
    {
        $uploadDir = FileUploadService::storagePath('storage/evidence');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $savedFiles = [];
        foreach ($files as $file) {
            $name = (string) $file->getClientOriginalName();
            if ($name === '') continue;
            if (!$file->isValid()) {
                throw new Exception('Invalid uploaded file.');
            }

            $size = (int) $file->getSize();
            $storedFilename = now()->format('YmdHis') . '_' . bin2hex(random_bytes(12)) . '.' . strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $file->move($uploadDir, $storedFilename);
            $destination = $uploadDir . DIRECTORY_SEPARATOR . $storedFilename;

            $savedFiles[] = [
                'original_filename' => basename($name),
                'stored_filename' => $storedFilename,
                'file_path' => 'storage/evidence/' . $storedFilename,
                'mime_type' => mime_content_type($destination),
                'file_size' => $size,
            ];
        }

        return $savedFiles;
    }

    private function studentVisibleEvidence(int $complaintId): array
    {
        return array_values(array_filter(CaseRecord::getEvidence($complaintId), fn ($file) => empty($file['counter_statement_id'])));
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


}
