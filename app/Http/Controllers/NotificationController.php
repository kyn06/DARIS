<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/** Notifications page (every role): list, live search/filter, mark read. */
class NotificationController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user()->getAttributes();
        $accountId = (int) $user['account_id'];

        if ($request->query('ajax') === '1') {
            return $this->search($request, $user);
        }

        // Rows saved before clean URLs still store the internal folder path and
        // may point at a student-only page the current account cannot open.
        $notifications = Notification::allForUser($accountId);
        foreach ($notifications as $index => $notification) {
            $notifications[$index]['link'] = Notification::resolveLink($notification['link'] ?? '', $user);
        }

        return view('notifications.index', [
            'user' => $user,
            'notifications' => $notifications,
            'unreadCount' => Notification::unreadCount($accountId),
            'currentGroup' => null,
        ]);
    }

    public function update(Request $request): JsonResponse|RedirectResponse
    {
        $accountId = (int) $request->user()->account_id;
        $action = (string) $request->input('notification_action', '');
        $isAjax = $request->ajax() || str_contains((string) $request->header('Accept'), 'application/json');
        $success = false;

        if ($action === 'mark_one') {
            $notificationId = (int) $request->input('notification_id', 0);
            if ($notificationId <= 0) {
                if ($isAjax) return response()->json(['success' => false, 'message' => 'Please select a valid notification.'], 422);
            } elseif (!Notification::belongsToAccount($notificationId, $accountId)) {
                if ($isAjax) return response()->json(['success' => false, 'message' => 'That notification was not found.'], 404);
            } else {
                $success = Notification::markAsRead($notificationId, $accountId);
            }
        } elseif ($action === 'mark_all') {
            $success = Notification::markAllAsRead($accountId);
        } elseif ($isAjax) {
            return response()->json(['success' => false, 'message' => 'Invalid notification action.'], 422);
        }

        if ($isAjax) {
            return response()->json([
                'success' => (bool) $success,
                'message' => $success ? ($action === 'mark_all' ? 'All notifications marked as read.' : 'Notification marked as read.') : 'Unable to update the notification.',
                'unread' => Notification::unreadCount($accountId),
                'notification_id' => (int) $request->input('notification_id', 0),
            ]);
        }

        return redirect()->route('notifications.index');
    }

    private function search(Request $request, array $user): JsonResponse
    {
        try {
            $read = (string) $request->query('read', '');
            $filters = [
                'search' => substr(trim((string) $request->query('search', '')), 0, 255),
                'read' => in_array($read, ['read', 'unread'], true) ? $read : '',
            ];
            $items = Notification::filteredForUser((int) $user['account_id'], $filters);
            foreach ($items as $index => $item) {
                $items[$index]['link'] = Notification::resolveLink($item['link'] ?? '', $user);
            }

            return response()->json([
                'success' => true,
                'notifications' => $items,
                'total' => count($items),
                'unread' => Notification::unreadCount((int) $user['account_id']),
            ]);
        } catch (Throwable) {
            return response()->json(['success' => false, 'message' => 'Unable to load notifications.'], 500);
        }
    }
}
