<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesLegacyRequest;
use App\Models\AuditLog;
use App\Models\CaseApproval;
use App\Models\CaseRecord;
use App\Models\Hearing;
use App\Models\Notification;
use App\Services\GoogleCalendarService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class HearingController extends Controller
{
    use HandlesLegacyRequest;

    private $staffRoles = ['admin', 'sdr staff', 'sdr-staff', 'sdru-staff', 'coordinator', 'head-of-sdru', 'sdru-head', 'head of sdru'];

    // ---- HTTP entry points ---------------------------------------------------------

    /** Hearings list + calendar (?ajax=1 → filtered JSON); POST runs the cancel/complete status actions. */
    public function index(Request $request): View|JsonResponse
    {
        $this->boot($request);
        if (($this->get['ajax'] ?? '') === '1') {
            return $this->search();
        }
        $viewData = $this->indexData();
        $hearings = $viewData['hearings'];

        $calMonth = (isset($this->get['month']) && preg_match('/^\d{4}-\d{2}$/', (string) $this->get['month'])) ? $this->get['month'] : date('Y-m');
        $calYear = (int) substr($calMonth, 0, 4);
        $calMonthNum = (int) substr($calMonth, 5, 2);
        $calFirstDay = new \DateTime(sprintf('%04d-%02d-01', $calYear, $calMonthNum));
        $query = $this->get;
        $hearingsByDay = [];
        foreach ($hearings as $hearing) {
            if (substr($hearing['hearing_datetime'], 0, 7) === $calMonth) {
                $hearingsByDay[(int) substr($hearing['hearing_datetime'], 8, 2)][] = $hearing;
            }
        }
        $this->clearFlash();

        return view('hearings.index', $viewData + [
            'scheduledCount' => count(array_filter($hearings, fn ($hearing) => $hearing['status'] === 'Scheduled')),
            'todayCount' => count(array_filter($hearings, fn ($hearing) => substr($hearing['hearing_datetime'], 0, 10) === date('Y-m-d'))),
            'completedCount' => count(array_filter($hearings, fn ($hearing) => $hearing['status'] === 'Completed')),
            'cancelledCount' => count(array_filter($hearings, fn ($hearing) => $hearing['status'] === 'Cancelled')),
            'calMonth' => $calMonth,
            'calYear' => $calYear,
            'calMonthNum' => $calMonthNum,
            'calFirstDay' => $calFirstDay,
            'calDaysInMonth' => (int) $calFirstDay->format('t'),
            'calStartWeekday' => (int) $calFirstDay->format('N'),
            'calFilterParams' => function ($month) use ($query) {
                $query['month'] = $month;
                return '?' . http_build_query($query);
            },
            'hearingsByDay' => $hearingsByDay,
        ]);
    }

    public function create(Request $request): View|JsonResponse
    {
        $this->boot($request);
        if ($request->isMethod('POST') && $request->expectsJson()) {
            return $this->store(true);
        }
        return view('hearings.create', $this->createData());
    }

    public function edit(Request $request): View
    {
        $this->boot($request);
        $viewData = $this->editData((int) ($this->get['id'] ?? 0));
        $old = $viewData['old'];
        $hearing = $viewData['hearing'];

        return view('hearings.edit', $viewData + [
            'selectedComplaintId' => $old['complaint_id'] ?? $hearing['complaint_id'],
            'selectedDatetime' => $old['hearing_datetime'] ?? date('Y-m-d\TH:i', strtotime($hearing['hearing_datetime'])),
        ]);
    }

    /** AJAX: create (or update) the Google Calendar event with a Meet link before the hearing form is saved. */
    public function createMeet(Request $request): JsonResponse
    {
        if (!$request->isMethod('POST')) {
            return response()->json(['success' => false, 'message' => 'Method not allowed.'], 405);
        }
        $this->bootLegacyRequest($request);
        if (($this->user['status'] ?? '') !== 'active' || !in_array($this->roleKey(), ['admin', 'sdr-staff', 'sdru-staff', 'coordinator', 'head-of-sdru', 'sdru-head'], true)) {
            return response()->json(['success' => false, 'message' => 'Staff access required.'], 403);
        }

        $complaintId = (int) ($this->post['complaint_id'] ?? 0);
        $datetime = trim((string) ($this->post['hearing_datetime'] ?? ''));
        $venue = trim((string) ($this->post['venue'] ?? ''));
        $existingLink = trim((string) ($this->post['google_meet_link'] ?? ''));
        $existingEventId = trim((string) ($this->post['google_event_id'] ?? ''));
        $timestamp = strtotime($datetime);

        if ($complaintId <= 0) return response()->json(['success' => false, 'message' => 'Select a case first.'], 422);
        if ($datetime === '' || $timestamp === false || $timestamp < time()) {
            return response()->json(['success' => false, 'message' => 'Choose a valid future hearing date and time.'], 422);
        }
        if ($venue === '') return response()->json(['success' => false, 'message' => 'Enter the hearing location or venue.'], 422);
        if ($existingLink !== '' && !filter_var($existingLink, FILTER_VALIDATE_URL)) {
            return response()->json(['success' => false, 'message' => 'Enter a valid Google Meet link.'], 422);
        }

        $case = CaseRecord::findCase($complaintId);
        if (!$case) {
            return response()->json(['success' => false, 'message' => 'Case not found.'], 404);
        }
        if (!Hearing::isSchedulableCase($complaintId, $this->user)) {
            return response()->json(['success' => false, 'message' => 'The case must be under investigation and, for a coordinator, assigned to your account.'], 403);
        }

        $service = $this->googleCalendar();
        if (!$service->isConfigured() || !$service->isConnected()) {
            return response()->json(['success' => false, 'message' => 'Connect Google Calendar in Settings first.'], 409);
        }

        $pseudoHearing = [
            'hearing_id' => random_int(1, 999999),
            'complaint_id' => $complaintId,
            'case_number' => $case['case_number'],
            'complainant_name' => $case['complainant_name'],
            'hearing_datetime' => date('Y-m-d H:i:s', $timestamp),
            'venue' => $venue,
            'google_meet_link' => $existingLink,
            'remarks' => '',
        ];

        $hasExistingEvent = $existingEventId !== '' && preg_match('/^[A-Za-z0-9_\-]{3,}$/', $existingEventId);
        $meetAccessApplied = false;
        if ($hasExistingEvent && GoogleCalendarService::isGoogleMeetLink($existingLink)) {
            $access = $service->requireHostFirstMeetAccess($existingLink);
            if (empty($access['success'])) {
                return response()->json(['success' => false, 'message' => $access['message']], 409);
            }
            $meetAccessApplied = true;
        }

        $result = $hasExistingEvent
            ? $service->updateEvent($existingEventId, $pseudoHearing)
            : $service->createEvent($pseudoHearing, true);

        if (!$result['success']) {
            return response()->json(['success' => false, 'message' => $result['message']], 500);
        }

        $meetLink = trim((string) ($result['hangout_link'] ?? $existingLink));
        if (GoogleCalendarService::isGoogleMeetLink($meetLink) && !$meetAccessApplied) {
            $access = $service->requireHostFirstMeetAccess($meetLink);
            if (empty($access['success'])) {
                if (!$hasExistingEvent && !empty($result['event_id'])) {
                    $service->deleteEvent($result['event_id']);
                }
                return response()->json(['success' => false, 'message' => $access['message']], 409);
            }
            $meetAccessApplied = true;
        }

        return response()->json([
            'success' => true,
            'google_event_id' => $result['event_id'] ?? $existingEventId,
            'meet_link' => $meetLink,
            'meet_access_restricted' => $meetAccessApplied,
        ]);
    }

    private function boot(Request $request): void
    {
        $this->bootLegacyRequest($request);
        $this->authenticateStaff();
    }

    // ---- Ported from the original controller -------------------------------------

    private function indexData() {
        if (($this->request->method()) === 'POST') {
            $this->handleStatusAction();
        }

        return [
            'user' => $this->user,
            'hearings' => $this->filteredHearings($this->get),
            'calendar' => $this->googleCalendarSummary(),
            'message' => session('hearing_message') ?? null,
            'errors' => session('hearing_errors') ?? [],
        ];
    }

    private function search(): JsonResponse {
        try {
            $hearings = $this->filteredHearings($this->get);
            return response()->json(['success' => true, 'hearings' => $hearings, 'summary' => $this->hearingSummary($hearings)]);
        } catch (Throwable $exception) {
            return response()->json(['success' => false, 'message' => 'Unable to load hearings.'], 500);
        }
    }

    private function filteredHearings(array $input) {
        $search = strtolower(substr(trim((string) ($input['search'] ?? '')), 0, 255));
        $status = substr(trim((string) ($input['status'] ?? '')), 0, 30);
        $year = preg_match('/^\d{4}$/', (string) ($input['year'] ?? '')) ? (string) $input['year'] : '';
        return array_values(array_filter(Hearing::listHearings($this->user), function ($hearing) use ($search, $status, $year) {
            $haystack = strtolower(implode(' ', [$hearing['case_number'] ?? '', $hearing['complainant_name'] ?? '', $hearing['venue'] ?? '']));
            return ($search === '' || str_contains($haystack, $search))
                && ($status === '' || strcasecmp((string) ($hearing['status'] ?? ''), $status) === 0)
                && ($year === '' || substr((string) ($hearing['hearing_datetime'] ?? ''), 0, 4) === $year);
        }));
    }

    private function hearingSummary(array $hearings) {
        return [
            'scheduled' => count(array_filter($hearings, fn($item) => $item['status'] === 'Scheduled')),
            'today' => count(array_filter($hearings, fn($item) => substr($item['hearing_datetime'], 0, 10) === date('Y-m-d'))),
            'completed' => count(array_filter($hearings, fn($item) => $item['status'] === 'Completed')),
            'cancelled' => count(array_filter($hearings, fn($item) => $item['status'] === 'Cancelled')),
        ];
    }

    private function createData() {
        $errors = session('hearing_errors') ?? [];
        $old = session('hearing_old') ?? [];
        $fieldErrors = session('hearing_field_errors') ?? [];

        $requestedComplaintId = (int) ($this->get['complaint_id'] ?? 0);
        if (empty($old['complaint_id']) && $requestedComplaintId > 0 && Hearing::isSchedulableCase($requestedComplaintId, $this->user)) {
            $old['complaint_id'] = $requestedComplaintId;
        }

        session()->forget(['hearing_errors', 'hearing_old', 'hearing_field_errors']);

        if (($this->request->method()) === 'POST') {
            $this->store();
        }

        return [
            'user' => $this->user,
            'cases' => Hearing::getSchedulableCases($this->user),
            'errors' => $errors,
            'fieldErrors' => $fieldErrors,
            'old' => $old,
        ];
    }

    private function editData($hearingId) {
        $hearing = Hearing::findHearing($hearingId);

        if (!$hearing) {
            $this->deny(404, 'Hearing not found.');
        }

        if (!$this->canAccessHearing($hearing)) {
            $this->deny(403, 'Access denied.');
        }

        $errors = session('hearing_errors') ?? [];
        $old = session('hearing_old') ?? [];
        $fieldErrors = session('hearing_field_errors') ?? [];

        session()->forget(['hearing_errors', 'hearing_old', 'hearing_field_errors']);

        if (($this->request->method()) === 'POST') {
            $this->update($hearingId);
        }

        return [
            'user' => $this->user,
            'hearing' => $hearing,
            'cases' => Hearing::getSchedulableCases($this->user),
            'errors' => $errors,
            'fieldErrors' => $fieldErrors,
            'old' => $old,
        ];
    }

    public function clearFlash() {
        session()->forget(['hearing_message', 'hearing_errors', 'hearing_field_errors']);
    }

    private function authenticateStaff() {
        $roleKey = strtolower(str_replace(['_', ' '], '-', $this->user['role'] ?? ''));

        if (!$this->user || $this->user['status'] !== 'active' || !$this->isStaffRole($roleKey)) {
            $this->deny(403, 'Access denied. Staff account required.');
        }
    }

    private function store(bool $asJson = false): ?JsonResponse
    {
        $validation = $this->validate($this->post);
        $errors = $validation['errors'];

        if (!empty($errors) || !empty($validation['fields'])) {
            if ($asJson) {
                $messages = array_merge($errors, array_values($validation['fields']));
                return response()->json(['success' => false, 'message' => implode(' ', $messages)], 422);
            }
            session()->put('hearing_errors', $errors);
            session()->put('hearing_field_errors', $validation['fields']);
            session()->put('hearing_old', $this->post);
            $this->redirectTo(route('hearings.create'));
        }

        if ($this->roleKey() === 'coordinator') {
            $complaintId = (int) $this->post['complaint_id'];
            $case = CaseRecord::findCase($complaintId);
            $payload = $this->post;
            unset($payload['csrf_token']);
            $approval = CaseApproval::createForCase($complaintId, $this->user['account_id'], 'hearing_schedule', 'Hearing Record', $payload);
            Notification::createForHeads('case_action_approval_needed', 'Hearing Approval Needed', 'A coordinator submitted a hearing record for case ' . ($case['case_number'] ?? $complaintId) . ' and is waiting for your review.', 'cases/show.php?id=' . $complaintId . '&approval_id=' . (int) ($approval['approval_id'] ?? 0));
            CaseRecord::createHistory([
                'complaint_id' => $complaintId,
                'action' => 'Hearing Schedule Submitted for Head Approval',
                'previous_status' => $case['status'] ?? '',
                'new_status' => $case['status'] ?? '',
                'remarks' => trim((string) ($payload['remarks'] ?? '')) ?: 'Hearing request submitted for Head approval.',
                'created_by_account_id' => (int) $this->user['account_id'],
                'created_at' => now()->format('Y-m-d H:i:s'),
            ]);
            AuditLog::record($this->user, 'Hearing Schedule Submitted', 'Submitted a hearing schedule for Head approval for ' . ($case['case_number'] ?? $complaintId) . '.');
            session()->put('hearing_message', 'Hearing request submitted for head approval. The schedule was not changed.');
            if ($asJson) {
                return response()->json(['success' => true, 'message' => (string) session('hearing_message')]);
            }
            $this->redirectTo(route('hearings.index'));
        }

        $now = date('Y-m-d H:i:s');

        $hearing = Hearing::schedule([
            'complaint_id' => (int) $this->post['complaint_id'],
            'scheduled_by_account_id' => (int) $this->user['account_id'],
            'hearing_datetime' => date('Y-m-d H:i:s', strtotime($this->post['hearing_datetime'])),
            'venue' => trim($this->post['venue']),
            'google_meet_link' => trim($this->post['google_meet_link'] ?? ''),
            'remarks' => trim($this->post['remarks'] ?? ''),
            'status' => 'Scheduled',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        if (!$hearing) {
            if ($asJson) {
                return response()->json(['success' => false, 'message' => 'The hearing could not be scheduled. Please try again.'], 500);
            }
            session()->put('hearing_errors', ['The hearing could not be scheduled. Please try again.']);
            $this->redirectTo(route('hearings.create'));
        }

        $case = CaseRecord::findCase((int) $this->post['complaint_id']);

        if ($case) {
            Notification::createForUser(
                (int) $case['submitted_by_account_id'],
                'hearing_scheduled',
                'Hearing Scheduled',
                'A hearing for case ' . $case['case_number'] . ' was scheduled on ' . date('M d, Y h:i A', strtotime($hearing['hearing_datetime'])) . '.',
                CaseRecord::caseDetailLink((int) $case['complaint_id'])
            );
        }

        AuditLog::record(
            $this->user,
            'Hearing Scheduling',
            'Scheduled hearing for ' . ($case['case_number'] ?? ('case #' . (int) $this->post['complaint_id'])) . '.'
        );

        $googleEventId = trim((string) ($this->post['google_event_id'] ?? ''));

        if ($googleEventId !== '' && preg_match('/^[A-Za-z0-9_\-]{3,}$/', $googleEventId)) {
            Hearing::updateHearing((int) $hearing['hearing_id'], [
                'google_event_id' => $googleEventId,
                'updated_at' => $now,
            ]);

            $payload = array_merge($hearing, [
                'case_number'     => $case['case_number'] ?? '',
                'complainant_name' => $case['complainant_name'] ?? '',
            ]);

            $result = $this->googleCalendar()->updateEvent($googleEventId, $payload);

            $calNote = $result['success'] ? ' Calendar event with Google Meet saved.' : ' Note: the calendar event could not be updated.';
        } else {
            $calNote = $this->syncHearingToCalendar($hearing, $case);
        }

        session()->put('hearing_message', 'Hearing scheduled successfully.' . $calNote);
        if ($asJson) {
            return response()->json(['success' => true, 'message' => (string) session('hearing_message')]);
        }
        $this->redirectTo(route('hearings.index'));
    }

    private function update($hearingId) {
        $existingHearing = Hearing::findHearing($hearingId);
        $validation = $this->validate($this->post, $existingHearing);
        $errors = $validation['errors'];

        if (!empty($errors) || !empty($validation['fields'])) {
            session()->put('hearing_errors', $errors);
            session()->put('hearing_field_errors', $validation['fields']);
            session()->put('hearing_old', $this->post);
            $this->redirectTo(route('hearings.edit') . '?id=' . $hearingId);
        }

        if ($this->roleKey() === 'coordinator') {
            $hearing = Hearing::findHearing($hearingId);
            $payload = array_merge($this->post, ['hearing_id' => $hearingId]);
            unset($payload['csrf_token']);
            $approval = CaseApproval::createForCase((int) $hearing['complaint_id'], $this->user['account_id'], 'hearing_update', 'Hearing Update', $payload);
            Notification::createForHeads('case_action_approval_needed', 'Hearing Approval Needed', 'A coordinator submitted a hearing update for case ' . ($hearing['case_number'] ?? $hearing['complaint_id']) . ' and is waiting for your review.', 'cases/show.php?id=' . (int) $hearing['complaint_id'] . '&approval_id=' . (int) ($approval['approval_id'] ?? 0));
            session()->put('hearing_message', 'Hearing update submitted for head approval. The schedule was not changed.');
            $this->redirectTo(route('hearings.index'));
        }

        $hearing = Hearing::findHearing($hearingId);
        Hearing::updateHearing($hearingId, [
            'complaint_id' => (int) $this->post['complaint_id'],
            'hearing_datetime' => date('Y-m-d H:i:s', strtotime($this->post['hearing_datetime'])),
            'venue' => trim($this->post['venue']),
            'google_meet_link' => trim($this->post['google_meet_link'] ?? ''),
            'remarks' => trim($this->post['remarks'] ?? ''),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        AuditLog::record(
            $this->user,
            'Hearing Updates',
            'Updated hearing for ' . ($hearing['case_number'] ?? ('hearing #' . $hearingId)) . '.'
        );

        $updated = Hearing::findHearing($hearingId);

        if (!empty($hearing['google_event_id'])) {
            $result = $this->googleCalendar()->updateEvent($hearing['google_event_id'], $updated);

            if ($result['success']) {
                session()->put('hearing_message', 'Hearing updated successfully. Calendar event synced.');
            } else {
                session()->put('hearing_message', 'Hearing updated successfully, but the calendar event could not be synced.');
            }
        } else {
            session()->put('hearing_message', 'Hearing updated successfully.' . $this->syncHearingToCalendar($updated, CaseRecord::findCase((int) $updated['complaint_id'])));
        }

        $this->redirectTo(route('hearings.index'));
    }

    private function handleStatusAction() {
        $hearingId = (int) ($this->post['hearing_id'] ?? 0);
        $action = $this->post['hearing_action'] ?? '';

        if ($hearingId <= 0) {
            session()->put('hearing_errors', ['Invalid hearing selected.']);
            $this->redirectTo(route('hearings.index'));
        }

        $hearing = Hearing::findHearing($hearingId);

        if (!$hearing || !$this->canAccessHearing($hearing)) {
            $this->deny(403, 'Access denied.');
        }

        if ($this->roleKey() === 'coordinator') {
            $approval = CaseApproval::createForCase((int) $hearing['complaint_id'], $this->user['account_id'], 'hearing_cancel', 'Hearing Record', [
                'hearing_id' => $hearingId,
                'hearing_action' => $action,
            ]);
            Notification::createForHeads('case_action_approval_needed', 'Hearing Approval Needed', 'A coordinator submitted a hearing status action for case ' . ($hearing['case_number'] ?? $hearing['complaint_id']) . ' and is waiting for your review.', 'cases/show.php?id=' . (int) $hearing['complaint_id'] . '&approval_id=' . (int) ($approval['approval_id'] ?? 0));
            session()->put('hearing_message', 'Hearing action submitted for head approval. The hearing was not changed.');
            $this->redirectTo(route('hearings.index'));
        }

        if ($action === 'cancel') {
            Hearing::updateStatus($hearingId, 'Cancelled');
            $this->notifyHearingStatus($hearing, 'Cancelled');
            AuditLog::record($this->user, 'Hearing Updates', 'Cancelled hearing for ' . ($hearing['case_number'] ?? ('hearing #' . $hearingId)) . '.');

            if (!empty($hearing['google_event_id'])) {
                $this->googleCalendar()->deleteEvent($hearing['google_event_id']);
            }

            session()->put('hearing_message', 'Hearing cancelled.');
        } elseif ($action === 'complete') {
            Hearing::updateStatus($hearingId, 'Completed');
            $this->notifyHearingStatus($hearing, 'Completed');
            AuditLog::record($this->user, 'Hearing Updates', 'Marked hearing for ' . ($hearing['case_number'] ?? ('hearing #' . $hearingId)) . ' as completed.');
            session()->put('hearing_message', 'Hearing marked as completed.');
        } else {
            session()->put('hearing_errors', ['Invalid hearing action.']);
        }

        $this->redirectTo(route('hearings.index'));
    }

    private function validate(array $post, $existing = null) {
        $errors = [];
        $fieldErrors = [];
        $field = function (string $key, string $message) use (&$fieldErrors) {
            $fieldErrors[$key] = $message;
        };

        if (empty($post['complaint_id'])) {
            $field('complaint_id', 'Please select a case.');
        } elseif (!Hearing::isSchedulableCase((int) $post['complaint_id'], $this->user)) {
            $field('complaint_id', 'Only verified cases can be scheduled for a hearing.');
        }

        $datetime = trim((string) ($post['hearing_datetime'] ?? ''));
        if ($datetime === '') {
            $field('hearing_datetime', 'Please select hearing date and time.');
        } elseif (strtotime($datetime) === false) {
            $field('hearing_datetime', 'Please select a valid hearing date and time.');
        } elseif (strtotime($datetime) < time()
            && (!$existing || strtotime($datetime) !== (int) strtotime((string) ($existing['hearing_datetime'] ?? '')))) {
            $field('hearing_datetime', 'Hearing date and time cannot be in the past.');
        }

        if (empty(trim($post['venue'] ?? ''))) {
            $field('venue', 'Venue is required.');
        }

        if (!empty($post['google_meet_link']) && !filter_var($post['google_meet_link'], FILTER_VALIDATE_URL)) {
            $field('google_meet_link', 'Please enter a valid Google Meet link.');
        }

        return ['errors' => $errors, 'fields' => $fieldErrors];
    }

    private function roleKey() {
        return strtolower(str_replace(['_', ' '], '-', $this->user['role'] ?? ''));
    }

    private function isStaffRole($roleKey) {
        foreach ($this->staffRoles as $role) {
            if ($roleKey === strtolower(str_replace(['_', ' '], '-', $role))) {
                return true;
            }
        }

        return false;
    }

    private function canAccessHearing(array $hearing) {
        if (strtolower(str_replace(['_', ' '], '-', $this->user['role'] ?? '')) !== 'coordinator') {
            return true;
        }

        $case = CaseRecord::findCase((int) $hearing['complaint_id']);

        return $case && !empty($case['assigned_coordinator_account_id']) && (int) $case['assigned_coordinator_account_id'] === (int) $this->user['account_id'];
    }

    private function notifyHearingStatus($hearing, $status) {
        if (!$hearing) {
            return;
        }

        $case = CaseRecord::findCase((int) $hearing['complaint_id']);

        if (!$case) {
            return;
        }

        Notification::createForUser(
            (int) $case['submitted_by_account_id'],
            'hearing_' . strtolower($status),
            'Hearing ' . $status,
            'The hearing for case ' . $case['case_number'] . ' was marked as ' . $status . '.',
            CaseRecord::caseDetailLink((int) $case['complaint_id'])
        );
    }

    private function googleCalendar() {
        return GoogleCalendarService::instance()
            ->forAccount((int) ($this->user['account_id'] ?? 0));
    }

    private function syncHearingToCalendar(array $hearing, $case = null) {
        $calendar = $this->googleCalendar();

        if (!$calendar->isConnected() || !$calendar->isConfigured()) {
            return '';
        }

        if (!$case) {
            $case = CaseRecord::findCase((int) $hearing['complaint_id']);
        }

        if (!$case) {
            return '';
        }

        $payload = array_merge($hearing, [
            'case_number'     => $case['case_number'],
            'complainant_name' => $case['complainant_name'],
        ]);

        $result = $calendar->createEvent($payload);

        if ($result['success']) {
            Hearing::updateHearing((int) $hearing['hearing_id'], [
                'google_event_id' => $result['event_id'],
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            return ' Calendar event created.';
        }

        return ' Note: the calendar event could not be created.';
    }

    private function googleCalendarSummary() {
        try {
            $calendar = $this->googleCalendar();
            $connected = $calendar->isConnected();

            if (!$connected) {
                return [
                    'connected' => false,
                    'email' => null,
                    'upcoming' => [],
                ];
            }

            $upcoming = $calendar->upcomingEvents(8);

            return [
                'connected' => true,
                'email' => $calendar->connectedEmail(),
                'upcoming' => $upcoming['success'] ? $upcoming['events'] : [],
            ];
        } catch (Throwable $exception) {
            return [
                'connected' => false,
                'email' => null,
                'upcoming' => [],
            ];
        }
    }
}
