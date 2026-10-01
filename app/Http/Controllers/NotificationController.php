<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $accountId = (int) Auth::id();
        $filters = [
            'search' => mb_substr(trim((string) $request->query('search', '')), 0, 255),
            'read' => in_array($request->query('read'), ['read', 'unread'], true) ? $request->query('read') : '',
        ];
        $items = Notification::filteredForUser($accountId, $filters);
        foreach ($items as $item) {
            $item->link = Notification::resolveLink($item->link, ['account_id' => $accountId, 'role' => Auth::user()->role]);
        }
        return response()->json(['success' => true, 'notifications' => $items, 'total' => count($items), 'unread' => Notification::unreadCount($accountId)]);
    }

    public function search(Request $request): JsonResponse
    {
        return $this->index($request);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'notification_action' => ['required', 'in:mark_one,mark_all'],
            'notification_id' => ['required_if:notification_action,mark_one', 'integer', 'min:1'],
        ]);
        $accountId = (int) Auth::id();
        if ($data['notification_action'] === 'mark_all') {
            Notification::markAllAsRead($accountId);
        } else {
            abort_unless(Notification::belongsToAccount($data['notification_id'], $accountId), 404);
            Notification::markAsRead($data['notification_id'], $accountId);
        }
        return response()->json([
            'success' => true,
            'message' => $data['notification_action'] === 'mark_all' ? 'All notifications marked as read.' : 'Notification marked as read.',
            'unread' => Notification::unreadCount($accountId),
            'notification_id' => (int) ($data['notification_id'] ?? 0),
        ]);
    }
}
