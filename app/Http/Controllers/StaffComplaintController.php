<?php

namespace App\Http\Controllers;

use App\Helpers\EvidenceLinks;
use App\Helpers\OtherOption;
use App\Helpers\PersonName;
use App\Helpers\PhoneNumber;
use App\Helpers\Security;
use App\Models\AuditLog;
use App\Models\CaseRecord;
use App\Models\Complaint;
use App\Models\ComplaintAccountLink;
use App\Models\ComplaintDraft;
use App\Models\EvidenceLink;
use App\Models\Notification;
use App\Models\User;
use App\Services\ComplaintAcknowledgmentPdf;
use App\Services\ComplaintIntake;
use App\Services\FileUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

/**
 * Staff-assisted complaint submission: SDRU staff encode a NEW complaint that
 * was received outside DARIS (walk-in, letter, email, referral) on the
 * complainant's behalf. The complaint enters the regular case workflow as
 * "Submitted" (shown to SDRU as "Pending Verification") until the SDRU Head verifies it by assigning a
 * discipline coordinator. The complainant needs no account; they may link one
 * later through ComplaintAccountLink (claim code or confirmed link request).
 * After encoding, the case follows the normal workflow: revisions are made by
 * the linked complainant, never by staff.
 *
 * Not to be confused with Migrated Cases (LegacyCaseController), which
 * digitize historical records.
 */
class StaffComplaintController extends Controller
{
    /** Choices on the form; Parent/Guardian is a reporter, not a channel. */
    public const SOURCE_OPTIONS = ['Walk-in', 'Letter', 'Email', 'Parent/Guardian', 'Referral', 'Other'];
    private const DELIVERY_CHANNELS = ['Walk-in', 'Letter', 'Email', 'Other'];
    private const REPORTER_RELATIONSHIPS = ['Parent', 'Guardian', 'Referring Office', 'Other'];
    private const DUPLICATE_WINDOW_DAYS = 60;

    // ---- Encode ------------------------------------------------------------------

    public function create(Request $request): View
    {
        $session = $request->session();
        if (empty($session->get('staff_complaint_token'))) {
            $session->put('staff_complaint_token', bin2hex(random_bytes(24)));
        }
        $old = session('staff_complaint_old', []);
        $draft = self::encodeDraft((int) $request->user()->account_id);
        $restoringDraft = $draft && $request->query('draft') === 'continue';
        if ($restoringDraft && empty($old)) {
            $old = $draft['payload'];
        }

        return view('cases.encode', [
            'user' => $request->user()->getAttributes(),
            'errors' => session('staff_complaint_errors', []),
            'fieldErrors' => session('staff_complaint_field_errors', []),
            'sectionErrors' => session('staff_complaint_section_errors', []),
            'possibleDuplicates' => session('staff_complaint_duplicates', []),
            'old' => $old,
            'submissionToken' => (string) $session->get('staff_complaint_token'),
            'sourceOptions' => self::SOURCE_OPTIONS,
            'deliveryChannels' => self::DELIVERY_CHANNELS,
            'reporterRelationships' => self::REPORTER_RELATIONSHIPS,
            'oldIncident' => ComplaintIntake::incidentTimestamp($old['incident_datetime'] ?? '') ?? false,
            'encodeDraft' => $draft,
            'restoringDraft' => $restoringDraft,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user()->getAttributes();
        $session = $request->session();
        $back = redirect()->route('cases.encode');
        // Typed input only: uploaded files are read separately and cannot be kept in the session.
        $post = array_diff_key($request->input(), array_flip(['csrf_token', '_token']));

        $submissionToken = (string) $request->input('submission_token', '');
        $processedTokens = (array) $session->get('processed_staff_complaint_tokens', []);
        if (isset($processedTokens[$submissionToken])) {
            return redirect()->to(route('cases.encode_receipt') . '?id=' . (int) $processedTokens[$submissionToken]);
        }
        if ($submissionToken === '' || !hash_equals((string) $session->get('staff_complaint_token', ''), $submissionToken)) {
            return $back->with('staff_complaint_errors', ['This form is outdated. Please review it and submit again.'])->with('staff_complaint_old', $post);
        }

        // One Supporting Evidence field: photos, documents, scanned letters, referral memos, signed intake forms.
        $evidence = FileUploadService::normalizeUploadedFiles($request->file('evidence'));

        $validation = ComplaintIntake::validateComplaint($post, $evidence, true);
        $intake = $this->validateIntake($post);
        $errors = array_merge($validation['errors'], $intake['errors']);
        $fieldErrors = $validation['fields'] + $intake['fields'];
        // Messages that belong to a form section (respondents, witnesses, evidence, staff confirmation) are shown there.
        $sectionErrors = ($validation['sections'] ?? []) + $intake['sections'];
        if ($errors || $fieldErrors) {
            return $back->with('staff_complaint_errors', $errors)->with('staff_complaint_field_errors', $fieldErrors)
                ->with('staff_complaint_section_errors', $sectionErrors)->with('staff_complaint_old', $post);
        }

        $complainant = ComplaintIntake::complainantRecord($post);
        $incidentAt = date('Y-m-d H:i:s', (int) ComplaintIntake::incidentTimestamp($post['incident_datetime']));
        $duplicates = $this->possibleDuplicates($complainant, $incidentAt);
        if ($duplicates && empty($post['confirm_not_duplicate'])) {
            return $back->with('staff_complaint_errors', ['A similar complaint already exists. Review the case(s) below and confirm this is a separate complaint before submitting.'])
                ->with('staff_complaint_duplicates', $duplicates)->with('staff_complaint_old', $post);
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
                'complaint_title' => 'Staff-Assisted Complaint',
                'submitted_by_account_id' => null,
                'encoded_by_account_id' => (int) $user['account_id'],
            ] + $complainant + [
                'case_classification' => 'Unclassified',
                'incident_datetime' => $incidentAt,
                'incident_location' => trim((string) $post['incident_location']),
                'complaint_details' => trim((string) $post['complaint_details']),
                'status' => CaseRecord::STATUS_SUBMITTED,
                'case_source' => CaseRecord::SOURCE_STAFF_ASSISTED,
            ] + $intake['values'] + [
                'submitted_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $created = Complaint::createComplaint($complaint, ComplaintIntake::normalizeRespondents($post), ComplaintIntake::normalizeWitnesses($post), $savedFiles, [
                'action' => 'Complaint Encoded by Staff',
                'previous_status' => null,
                'new_status' => CaseRecord::STATUS_SUBMITTED,
                'remarks' => $this->intakeSummary($intake['values']),
                'created_by_account_id' => (int) $user['account_id'],
            ], $evidenceLinks, (int) $user['account_id']);
        } catch (Throwable $exception) {
            FileUploadService::removeSavedFiles($savedFiles);
            Log::error('[DARIS Staff-Assisted Complaint] ' . get_class($exception) . ': ' . $exception->getMessage());

            return $back->with('staff_complaint_errors', ['Unable to save the complaint. Please try again.'])->with('staff_complaint_old', $post);
        }

        $complaintId = (int) $created['complaint_id'];
        $caseNumber = (string) $created['case_number'];
        $processedTokens[$submissionToken] = $complaintId;
        $session->put('processed_staff_complaint_tokens', array_slice($processedTokens, -5, null, true));
        $session->forget('staff_complaint_token');
        ComplaintDraft::deleteForAccount((int) $user['account_id']);

        // Secondary steps: the complaint itself is already committed.
        $claimCode = '';
        $invitedAccount = null;
        try {
            $claimCode = ComplaintAccountLink::issueClaimCode($complaintId, (int) $user['account_id']);
            $invitedAccount = $this->matchingComplainantAccount($created);
            if ($invitedAccount) {
                $this->sendLinkRequest($created, $invitedAccount, $user);
            }
            Notification::createForHeads('staff_complaint_encoded', 'New Staff-Assisted Complaint',
                $caseNumber . ' (' . $this->sourceLabel($created) . ') was encoded by ' . PersonName::normalize($user['first_name'] . ' ' . $user['last_name']) . ' and is awaiting your verification.',
                'cases/show.php?id=' . $complaintId);
            AuditLog::record($user, 'Staff-Assisted Complaint Encoded', 'Encoded staff-assisted complaint ' . $caseNumber . ' for ' . $created['complainant_name']
                . ' (' . $this->sourceLabel($created) . ', received ' . date('M d, Y', strtotime((string) $created['received_at'])) . ').'
                . ($duplicates ? ' Possible duplicate of ' . implode(', ', array_column($duplicates, 'case_number')) . ' acknowledged.' : ''));
            AuditLog::record($user, 'Complaint Claim Code Issued', 'Issued a complainant claim code for ' . $caseNumber . '.');
        } catch (Throwable $exception) {
            Log::error('[DARIS Staff-Assisted Complaint] follow-up for ' . $caseNumber . ' failed: ' . $exception->getMessage());
        }

        return redirect()->to(route('cases.encode_receipt') . '?id=' . $complaintId)
            ->with('encode_receipt', ['complaint_id' => $complaintId, 'claim_code' => $claimCode, 'invited' => $invitedAccount !== null]);
    }

    /** Acknowledgment slip for the complainant; the claim code is shown only once. */
    public function receipt(Request $request): View|Response
    {
        $case = $this->staffAssistedCase((int) $request->query('id', 0));
        if (!$case) {
            return response('This staff-assisted complaint was not found.', 404);
        }
        $flash = session('encode_receipt');
        $flash = is_array($flash) && (int) ($flash['complaint_id'] ?? 0) === (int) $case['complaint_id'] ? $flash : null;
        if (!empty($flash['claim_code'])) {
            $request->session()->put('encode_receipt_claim_' . (int) $case['complaint_id'], ['code' => (string) $flash['claim_code'], 'expires' => time() + self::CLAIM_CODE_RECEIPT_SECONDS]);
        }

        return view('cases.encode_receipt', [
            'acknowledgment' => $this->acknowledgment($case, (string) ($flash['claim_code'] ?? '')),
            'user' => $request->user()->getAttributes(),
            'case' => $case,
            'claimCode' => $flash['claim_code'] ?? '',
            'invited' => (bool) ($flash['invited'] ?? false),
            'claimCodeValidDays' => ComplaintAccountLink::CLAIM_CODE_VALID_DAYS,
            'evidenceFileCount' => count(CaseRecord::getEvidence((int) $case['complaint_id'])),
            'evidenceLinkCount' => count(EvidenceLink::forComplaint((int) $case['complaint_id'])),
        ]);
    }

    /** How long after encoding the receipt's Save as PDF can still include the one-time claim code. */
    private const CLAIM_CODE_RECEIPT_SECONDS = 1800;
    private const DRAFT_KIND = 'staff_encode';

    /** The staff member's unfinished Encode Complaint form, if any (stored with the complaint drafts). */
    private static function encodeDraft(int $accountId): ?array
    {
        $draft = ComplaintDraft::forAccount($accountId);

        return $draft && ($draft['payload']['_draft_kind'] ?? '') === self::DRAFT_KIND ? $draft : null;
    }

    /** Save / discard the Encode Complaint draft (manual Save Draft and auto-save). Files are never part of it. */
    public function draft(Request $request): JsonResponse
    {
        $accountId = (int) $request->user()->account_id;
        $action = (string) $request->input('draft_action', '');
        if ($action === 'discard') {
            if (self::encodeDraft($accountId)) ComplaintDraft::deleteForAccount($accountId);
            return response()->json(['success' => true]);
        }
        if ($action !== 'save') {
            return response()->json(['success' => false, 'message' => 'Invalid draft action.'], 400);
        }
        // A form that was already submitted (its token is used up) can no longer save a draft.
        $token = (string) $request->input('submission_token', '');
        $sessionToken = (string) $request->session()->get('staff_complaint_token', '');
        if ($token === '' || $sessionToken === '' || !hash_equals($sessionToken, $token)) {
            return response()->json(['success' => false, 'message' => 'This form was already submitted or is outdated. Refresh the page to continue.'], 409);
        }
        $payload = json_decode((string) $request->input('payload', ''), true);
        if (!is_array($payload)) {
            return response()->json(['success' => false, 'message' => 'The draft data is invalid.'], 422);
        }
        unset($payload['submission_token'], $payload['csrf_token'], $payload['_token']);
        $payload['_draft_kind'] = self::DRAFT_KIND;

        $existing = ComplaintDraft::forAccount($accountId);
        if ($existing && !self::encodeDraft($accountId)) {
            return response()->json(['success' => false, 'message' => 'Draft could not be saved.'], 409);
        }
        $result = ComplaintDraft::saveVersioned($accountId, $token, $payload, (int) $request->input('version', 0));
        if ($result['status'] === 'conflict') {
            return response()->json(['success' => false, 'conflict' => true, 'message' => 'A newer draft was saved in another window. Refresh before making more changes.'], 409);
        }
        if ($result['status'] !== 'saved') {
            return response()->json(['success' => false, 'message' => 'Draft could not be saved.'], 422);
        }

        return response()->json(['success' => true, 'version' => (int) $result['draft']['version'], 'updated_at' => $result['draft']['updated_at']]);
    }

    /** The acknowledgment shown on screen, printed, and saved as PDF (same content). */
    private function acknowledgment(array $case, string $claimCode): array
    {
        $files = count(CaseRecord::getEvidence((int) $case['complaint_id']));
        $links = count(EvidenceLink::forComplaint((int) $case['complaint_id']));
        $evidence = $files || $links
            ? trim(($files ? $files . ' ' . ($files === 1 ? 'file' : 'files') : '') . ($files && $links ? ', ' : '') . ($links ? $links . ' ' . ($links === 1 ? 'link' : 'links') : ''))
            : 'None';

        return [
            'caseNumber' => (string) $case['case_number'],
            'message' => 'The Student Discipline and Reformation Unit (SDRU) has received your complaint and recorded it in DARIS under the reference number above. '
                . 'It will be reviewed and verified by the SDRU Head, and the SDRU will contact you using the contact details you provided.',
            'details' => [
                ['Complainant', (string) $case['complainant_name']],
                ['Intake Source', case_source_label($case)],
                ['Date Received', !empty($case['received_at']) ? date('F j, Y g:i A', strtotime($case['received_at'])) : '—'],
                ['Date Submitted', date('F j, Y g:i A', strtotime($case['submitted_at']))],
                ['Received By', person_name($case['encoded_by_first_name'] ?? '', $case['encoded_by_last_name'] ?? '') . ', SDRU'],
                ['Evidence Received', $evidence],
            ],
            'claim' => $claimCode === '' ? null : [
                'code' => $claimCode,
                'valid_until' => date('F j, Y', strtotime('+' . ComplaintAccountLink::CLAIM_CODE_VALID_DAYS . ' days', strtotime((string) $case['submitted_at']))),
                'steps' => [
                    'Sign in to DARIS at ' . url('/') . ' with your own account, or create one.',
                    'Open My Cases, choose Link a Complaint, and enter the reference number and claim code above.',
                    "Your account's email or student number must match the details you gave the SDRU office.",
                ],
            ],
            'closing' => 'You do not need a DARIS account for the SDRU to process this complaint. Bring this acknowledgment or quote the reference number when following up with the SDRU office.',
        ];
    }

    /** Save as PDF: the same acknowledgment as the printed receipt, on A4. */
    public function receiptPdf(Request $request): Response
    {
        $case = $this->staffAssistedCase((int) $request->query('id', 0));
        if (!$case) {
            return response('This staff-assisted complaint was not found.', 404);
        }
        $stash = $request->session()->get('encode_receipt_claim_' . (int) $case['complaint_id']);
        $claimCode = is_array($stash) && (int) ($stash['expires'] ?? 0) >= time() ? (string) ($stash['code'] ?? '') : '';
        $ack = $this->acknowledgment($case, $claimCode);
        $pdf = (new ComplaintAcknowledgmentPdf(public_path('assets/clsulogo.png')))->render($ack['caseNumber'], $ack['details'], $ack['message'], $ack['claim'], $ack['closing']);
        AuditLog::record($request->user()->getAttributes(), 'Complaint Acknowledgment PDF', 'Saved the acknowledgment for ' . $case['case_number'] . ' as PDF.');

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="DARIS-Acknowledgment-' . preg_replace('/[^A-Za-z0-9-]/', '', (string) $case['case_number']) . '.pdf"',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    // ---- Legacy staff revision links ----------------------------------------------

    /**
     * Staff no longer revise complaints; the linked complainant does. Older notifications
     * and emails still point at the removed staff revision page, so explain and send the
     * user to the case (complainant account linking) instead of showing a 404.
     */
    public function legacyRevisionLink(Request $request): RedirectResponse
    {
        $case = $this->staffAssistedCase((int) $request->query('id', 0));
        if (!$case) {
            return redirect()->route('cases.index');
        }
        $returned = ($case['status'] ?? '') === 'Returned for Revision';
        $message = match (true) {
            $returned && empty($case['submitted_by_account_id']) => 'SDRU staff no longer revise returned complaints. Link the complainant\'s DARIS account below; the complainant then makes the requested revisions from their account.',
            $returned => 'This complaint is linked to the complainant, who makes the requested revisions from their DARIS account. No staff action is needed.',
            default => 'This complaint is no longer awaiting revision.',
        };

        return redirect()->to(route('cases.show') . '?id=' . (int) $case['complaint_id'] . '#case-intake')->with('staff_intake_message', $message);
    }

    // ---- Claim codes and link requests (case page) --------------------------------

    public function intakeAction(Request $request): RedirectResponse|Response
    {
        $user = $request->user()->getAttributes();
        $case = $this->staffAssistedCase((int) $request->query('id', 0));
        if (!$case) {
            return response('This staff-assisted complaint was not found.', 404);
        }
        if (Security::normalizeRole($user['role'] ?? '') === 'coordinator'
            && (int) ($case['assigned_coordinator_account_id'] ?? 0) !== (int) $user['account_id']) {
            return response('You can only link the complainant on cases assigned to you.', 403);
        }
        $complaintId = (int) $case['complaint_id'];
        $embedCaseActions = $request->boolean('embed_case_actions') ? '&embed_case_actions=1' : '';
        $back = redirect()->to(route('cases.show') . '?id=' . $complaintId . $embedCaseActions . '#case-intake');
        if (!empty($case['submitted_by_account_id'])) {
            return $back->with('staff_intake_error', 'The complainant has already linked their DARIS account to this case.');
        }

        $action = (string) $request->input('intake_action', '');
        if ($action === 'regenerate_code') {
            $code = ComplaintAccountLink::issueClaimCode($complaintId, (int) $user['account_id']);
            AuditLog::record($user, 'Complaint Claim Code Issued', 'Issued a new complainant claim code for ' . $case['case_number'] . ' (any previous code was revoked).');

            return $back->with('staff_intake_claim_code', ['complaint_id' => $complaintId, 'code' => $code]);
        }
        if ($action === 'revoke_code') {
            ComplaintAccountLink::revokeActive($complaintId, ComplaintAccountLink::TYPE_CLAIM_CODE);
            AuditLog::record($user, 'Complaint Claim Code Revoked', 'Revoked the complainant claim code for ' . $case['case_number'] . '.');

            return $back->with('staff_intake_message', 'The claim code was revoked.');
        }
        if ($action === 'send_link_request') {
            $email = trim((string) $request->input('account_email', ''));
            $account = $email !== '' ? User::findByEmailInexact($email) : null;
            if (!$account || ($account['status'] ?? '') !== 'active' || !in_array(Security::normalizeRole($account['role'] ?? ''), ['student', 'employee', 'private-individual'], true)) {
                return $back->with('staff_intake_error', 'No active DARIS portal account uses that email address.');
            }
            $this->sendLinkRequest($case, $account, $user);

            return $back->with('staff_intake_message', 'A link request was sent to ' . $account['email'] . '. The case is linked only after the account owner confirms it.');
        }

        return $back->with('staff_intake_error', 'Invalid action.');
    }

    // ---- Helpers --------------------------------------------------------------------

    private function staffAssistedCase(int $complaintId): ?array
    {
        $case = $complaintId > 0 ? CaseRecord::findCase($complaintId) : null;

        return $case && ($case['case_source'] ?? '') === CaseRecord::SOURCE_STAFF_ASSISTED ? $case : null;
    }

    /** ['values' => complaints columns, 'errors' => [], 'fields' => []] for the intake section. */
    private function validateIntake(array $post): array
    {
        $fields = [];
        $errors = [];
        $source = trim((string) ($post['complaint_source'] ?? ''));
        if (!in_array($source, self::SOURCE_OPTIONS, true)) {
            $fields['complaint_source'] = 'Please select how the complaint was received.';
        }

        $byParent = $source === 'Parent/Guardian';
        $channel = $byParent ? trim((string) ($post['delivery_channel'] ?? '')) : $source;
        if ($byParent && !in_array($channel, self::DELIVERY_CHANNELS, true)) {
            $fields['delivery_channel'] = 'Please select how the parent or guardian delivered the complaint.';
        }
        $channelOther = trim((string) ($post['intake_channel_other'] ?? ''));
        if ($channel === 'Other' && $channelOther === '') {
            $fields['intake_channel_other'] = 'Please specify how the complaint was received.';
        }
        $referringOffice = trim((string) ($post['referring_office'] ?? ''));
        if ($channel === 'Referral' && $referringOffice === '') {
            $fields['referring_office'] = 'Please enter the office or person that referred the complaint.';
        }

        $onBehalf = $byParent || !empty($post['reported_on_behalf']);
        $reporterName = PersonName::normalize($post['reporter_name'] ?? '');
        $relationship = trim((string) ($post['reporter_relationship'] ?? ''));
        $reporterContact = trim((string) ($post['reporter_contact'] ?? ''));
        if ($onBehalf) {
            if ($reporterName === '') $fields['reporter_name'] = 'Please enter the name of the person who reported on the complainant\'s behalf.';
            $allowedRelationships = $byParent ? ['Parent', 'Guardian'] : self::REPORTER_RELATIONSHIPS;
            if (!in_array($relationship, $allowedRelationships, true)) $fields['reporter_relationship'] = 'Please select the reporter\'s relationship to the complainant.';
            elseif ($error = OtherOption::error($relationship, $post['reporter_relationship_other'] ?? '', 'Relationship to Complainant')) $fields['reporter_relationship_other'] = $error;
            if ($reporterContact !== '' && !PhoneNumber::isValid($reporterContact, true)) $fields['reporter_contact'] = PhoneNumber::ERROR_MESSAGE;
        }

        $receivedDate = trim((string) ($post['received_date'] ?? ''));
        $receivedTime = trim((string) ($post['received_time'] ?? '')) ?: '00:00';
        $receivedAt = preg_match('/^\d{4}-\d{2}-\d{2}$/', $receivedDate) ? strtotime($receivedDate . ' ' . $receivedTime) : false;
        if ($receivedAt === false) {
            $fields['received_date'] = 'Please enter the date SDRU received the complaint.';
        } elseif ($receivedAt > time()) {
            $fields['received_date'] = 'The date received cannot be in the future.';
        } else {
            $incident = ComplaintIntake::incidentTimestamp($post['incident_datetime'] ?? '');
            if ($incident !== null && date('Y-m-d', $receivedAt) < date('Y-m-d', $incident)) {
                $fields['received_date'] = 'The date received cannot be before the incident date.';
            }
        }

        if (empty($post['confirm_read_back'])) {
            $errors[] = 'Confirm that the encoded details were read back to and confirmed by the complainant (or match the letter/email received).';
        }
        if (empty($post['confirm_privacy_notice'])) {
            $errors[] = 'Confirm that the complainant was informed how DARIS will use their personal information.';
        }

        return [
            'errors' => $errors,
            'fields' => $fields,
            'sections' => $errors ? ['confirmation' => $errors] : [],
            'values' => [
                'intake_channel' => $channel,
                'intake_channel_other' => $channel === 'Other' ? $channelOther : null,
                'referring_office' => $channel === 'Referral' ? $referringOffice : null,
                'reported_on_behalf' => $onBehalf ? 1 : 0,
                'reporter_name' => $onBehalf ? $reporterName : null,
                'reporter_relationship' => $onBehalf ? $relationship : null,
                'reporter_relationship_other' => $onBehalf ? OtherOption::specified($relationship, $post['reporter_relationship_other'] ?? '') : null,
                'reporter_contact' => $onBehalf ? (PhoneNumber::normalize($reporterContact) ?? '') : null,
                'received_at' => $receivedAt !== false ? date('Y-m-d H:i:s', $receivedAt) : null,
            ],
        ];
    }

    /** Recent active complaints from the same complainant about the same incident date. */
    private function possibleDuplicates(array $complainant, string $incidentAt): array
    {
        $email = strtolower(trim((string) $complainant['complainant_email']));
        $name = strtolower(trim((string) $complainant['complainant_name']));
        $studentNo = strtolower(trim((string) $complainant['complainant_student_no']));

        // The window and incident date narrow the candidates in SQL; the identity
        // comparison runs in PHP because these fields are encrypted at rest.
        $candidates = DB::select("SELECT complaint_id, case_number, status, case_source, submitted_at,
                       complainant_email, complainant_student_no, complainant_name
                FROM complaints
                WHERE COALESCE(case_source, 'Online Submission') <> 'Legacy'
                  AND status NOT IN ('Rejected', 'Archived')
                  AND submitted_at >= ?
                  AND DATE(incident_datetime) = DATE(?)
                ORDER BY submitted_at DESC", [
            now()->subDays(self::DUPLICATE_WINDOW_DAYS)->format('Y-m-d H:i:s'), $incidentAt,
        ]);
        $same = static fn ($value, string $expected) => $expected !== '' && strtolower(trim((string) $value)) === $expected;
        $matches = array_filter($candidates, fn ($row) => $same($row->complainant_email, $email)
            || $same($row->complainant_student_no, $studentNo)
            || strtolower(trim((string) $row->complainant_name)) === $name);

        return array_map(fn ($row) => ['complaint_id' => $row->complaint_id, 'case_number' => $row->case_number, 'status' => $row->status,
            'case_source' => $row->case_source, 'submitted_at' => $row->submitted_at], array_slice(array_values($matches), 0, 5));
    }

    /** An active student account that matches the recorded email or student number. */
    private function matchingComplainantAccount(array $case): ?array
    {
        $candidates = [];
        if (trim((string) ($case['complainant_email'] ?? '')) !== '') {
            $candidates[] = User::findByEmailInexact($case['complainant_email']);
        }
        if (trim((string) ($case['complainant_student_no'] ?? '')) !== '') {
            $candidates[] = User::findActiveByStudentNumber($case['complainant_student_no']);
        }
        foreach ($candidates as $account) {
            if ($account && ($account['status'] ?? '') === 'active' && in_array(Security::normalizeRole($account['role'] ?? ''), ['student', 'employee', 'private-individual'], true)) {
                return $account;
            }
        }

        return null;
    }

    private function sendLinkRequest(array $case, array $account, array $actor): void
    {
        ComplaintAccountLink::inviteAccount((int) $case['complaint_id'], (int) $account['account_id'], (int) $actor['account_id']);
        Notification::createForUser((int) $account['account_id'], 'complaint_link_request', 'Confirm Your SDRU Complaint',
            'The SDRU office recorded complaint ' . $case['case_number'] . ' for you. If you filed it, confirm it to track the case in DARIS. If not, decline the request.',
            'complaints/link.php');
        AuditLog::record($actor, 'Complainant Link Request Sent', 'Sent a link request for ' . $case['case_number'] . ' to the DARIS account ' . $account['email'] . '.');
    }

    private function sourceLabel(array $case): string
    {
        $channel = (string) ($case['intake_channel'] ?? '');
        if ($channel === 'Other' && trim((string) ($case['intake_channel_other'] ?? '')) !== '') {
            $channel = 'Other: ' . trim((string) $case['intake_channel_other']);
        }

        return !empty($case['reported_on_behalf']) && in_array($case['reporter_relationship'] ?? '', ['Parent', 'Guardian'], true)
            ? $channel . ' by ' . strtolower((string) $case['reporter_relationship'])
            : $channel;
    }

    private function intakeSummary(array $values): string
    {
        $parts = ['Received via ' . $this->sourceLabel($values) . ' on ' . date('M d, Y h:i A', strtotime((string) $values['received_at'])) . '.'];
        if (!empty($values['referring_office'])) {
            $parts[] = 'Referred by ' . $values['referring_office'] . '.';
        }
        if (!empty($values['reported_on_behalf'])) {
            $parts[] = 'Reported on the complainant\'s behalf by ' . $values['reporter_name'] . ' (' . OtherOption::label($values['reporter_relationship'], $values['reporter_relationship_other'] ?? null) . ').';
        }

        return implode(' ', $parts);
    }
}
