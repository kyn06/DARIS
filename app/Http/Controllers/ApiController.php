<?php

namespace App\Http\Controllers;

use App\Helpers\Security;
use App\Http\Middleware\RequireRole;
use App\Models\AuditLog;
use App\Models\CaseRecord;
use App\Models\Notification;
use App\Models\User;
use App\Support\Chatbot;
use DateTime;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Throwable;

/**
 * Small JSON endpoints used by the shared layout scripts and page widgets.
 */
class ApiController extends Controller
{
    /** Mark one / all notifications as read (topbar dropdown). */
    public function notifications(Request $request): JsonResponse
    {
        $accountId = (int) $request->user()->account_id;
        $action = (string) $request->input('notification_action', '');

        if ($action === 'mark_all') {
            Notification::markAllAsRead($accountId);
        } elseif ($action === 'mark_one') {
            Notification::markAsRead((int) $request->input('notification_id', 0), $accountId);
        } else {
            return response()->json(['success' => false, 'message' => 'Unknown notification action.'], 422);
        }

        return response()->json(['success' => true, 'unread' => Notification::unreadCount($accountId)]);
    }

    /** Session liveness probe for back/forward-cache restores (no DB work). */
    public function sessionStatus(Request $request): JsonResponse
    {
        return $request->user()
            ? response()->json(['ok' => true, 'authenticated' => true])
            : response()->json(['ok' => false, 'authenticated' => false], 401);
    }

    /** Logs PrintScreen / print attempts to the audit trail (throttled to one per 30 s). */
    public function securityEvent(Request $request): JsonResponse|Response
    {
        $data = $request->isJson() ? $request->json()->all() : $request->all();
        $events = [
            'printscreen' => ['action' => 'Screenshot Attempt', 'label' => 'PrintScreen'],
            'apple_screenshot' => ['action' => 'Screenshot Attempt', 'label' => 'Apple screenshot shortcut'],
            'print_attempt' => ['action' => 'Print Attempt', 'label' => 'Print'],
        ];

        $eventKey = (string) ($data['event'] ?? '');
        if (!isset($events[$eventKey])) {
            return response()->json(['ok' => false, 'error' => 'Unknown event type.'], 422);
        }

        $throttleKey = 'security_event_' . $eventKey;
        $now = time();
        if ($now - (int) $request->session()->get($throttleKey, 0) < 30) {
            return response()->noContent();
        }
        $request->session()->put($throttleKey, $now);

        $normalized = strtolower(str_replace('\\', '/', preg_replace('/[^A-Za-z0-9\/._-]/', '', (string) ($data['page'] ?? ''))));
        // Laravel's clean URLs have no trailing slash (/hearings, /reports): treat them like legacy's "hearings/" directories.
        if ($normalized !== '' && !str_ends_with($normalized, '/') && !str_contains(basename($normalized), '.')) {
            $normalized .= '/';
        }
        $pageLabels = [
            'cases/show.php' => 'Case Details',
            'cases/index.php' => 'Case Management',
            'legacy-cases/' => 'Case Management',
            'archived-cases/' => 'Case Management',
            'cases/' => 'Case Management',
            'audit-logs/' => 'Audit Logs',
            'hearings/' => 'Hearings',
            'accounts/' => 'Users',
            'messages/' => 'Chat & Messaging',
            'audit_logs/' => 'Audit Logs',
            'reports/' => 'Reports',
            'settings/' => 'Settings',
            'notifications/' => 'Notification',
            'complaints/create.php' => 'Submit Complaint',
            'complaints/case_details.php' => 'Case Details',
            'complaints/my_cases.php' => 'Track My Cases',
            'complaints/revise.php' => 'Revise Complaint',
        ];

        $pageLabel = '';
        foreach ($pageLabels as $fragment => $label) {
            if (str_contains($normalized, $fragment)) {
                $pageLabel = $label;
                break;
            }
        }
        if ($pageLabel === '' && (str_contains($normalized, 'views/dashboard/') || str_ends_with($normalized, '/index.php') || str_ends_with($normalized, '/dashboard') || str_ends_with($normalized, '/dashboard/'))) {
            $pageLabel = 'Dashboard';
        }

        AuditLog::record($request->user()->getAttributes(), $events[$eventKey]['action'],
            $events[$eventKey]['label'] . ' key detected while viewing ' . ($pageLabel !== '' ? $pageLabel : 'the system') . '.');

        return response()->json(['ok' => true]);
    }

    /** Current status of a case, for the staff case page's live status banner. */
    public function caseStatus(Request $request): JsonResponse
    {
        $user = $request->user();
        $role = Security::normalizeRole($user->role);
        if (!in_array($role, RequireRole::GROUPS['staff'], true)) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        try {
            $case = CaseRecord::findCase((int) $request->query('id', 0));
            if (!$case) {
                return response()->json(['success' => false, 'message' => 'Case not found.'], 404);
            }

            if (($role === 'coordinator' && (int) ($case['assigned_coordinator_account_id'] ?? 0) !== (int) $user->account_id)
                || ($role === 'reformation-coordinator' && (int) ($case['assigned_reformation_coordinator_account_id'] ?? 0) !== (int) $user->account_id)) {
                return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
            }

            return response()->json(['success' => true, 'status' => $case['status'] ?? '', 'status_label' => case_status_label($case['status'] ?? ''), 'updated_at' => $case['updated_at'] ?? null]);
        } catch (Throwable) {
            return response()->json(['success' => false, 'message' => 'Unable to load case status.'], 500);
        }
    }

    /** Staff-only lookup of active student accounts by student number. */
    public function studentLookup(Request $request): JsonResponse
    {
        if (!in_array(Security::normalizeRole($request->user()->role), RequireRole::GROUPS['staff'], true)) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        $studentNo = trim((string) $request->query('student_number', ''));
        if ($studentNo === '') {
            return response()->json(['success' => false, 'message' => 'Enter a student number to search.'], 422);
        }
        if (!\App\Helpers\StudentNumber::isValid($studentNo)) {
            return response()->json(['success' => false, 'message' => \App\Helpers\StudentNumber::ERROR_MESSAGE], 422);
        }

        try {
            $results = array_map(static function (array $account): array {
                $age = null;
                if (!empty($account['birthday'])) {
                    $birthday = DateTime::createFromFormat('Y-m-d', $account['birthday']);
                    if ($birthday && $birthday <= new DateTime('today')) {
                        $age = (int) $birthday->diff(new DateTime('today'))->y;
                    }
                }

                return [
                    'account_id' => (int) $account['account_id'],
                    'full_name' => trim(($account['first_name'] ?? '') . ' ' . ($account['last_name'] ?? '')),
                    'student_number' => (string) ($account['student_number'] ?? ''),
                    'college' => (string) ($account['college'] ?? ''),
                    'course' => (string) ($account['course'] ?? ''),
                    'section' => (string) ($account['section'] ?? ''),
                    'phone_number' => (string) ($account['phone_number'] ?? ''),
                    'gender' => (string) ($account['gender'] ?? ''),
                    'birthday' => (string) ($account['birthday'] ?? ''),
                    'address' => (string) ($account['address'] ?? ''),
                    'email' => (string) ($account['email'] ?? ''),
                    'age' => $age,
                ];
            }, User::findActiveStudentsByStudentNumber($studentNo));

            return response()->json(['success' => true, 'accounts' => $results]);
        } catch (Throwable) {
            return response()->json(['success' => false, 'message' => 'Unable to search for student accounts.'], 500);
        }
    }

    /** Public help chatbot. */
    public function chatbot(Request $request): JsonResponse
    {
        $message = trim((string) ($request->json('message') ?? $request->input('message', '')));
        if ($message === '') {
            return response()->json([
                'success' => true,
                'answer' => 'Please type a question so I can help you.',
                'suggestions' => Chatbot::defaultSuggestions(),
            ]);
        }

        return response()->json(['success' => true] + Chatbot::respond($message));
    }
}
