<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CaseRecord;
use App\Models\Message;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MessageController extends Controller
{
    private function user(): array { return Auth::user()->toArray(); }

    public function index(): JsonResponse
    {
        $user = $this->user();
        return response()->json(['success' => true, 'conversations' => Message::threadsForUser($user), 'candidates' => Message::newConversationCandidates($user), 'currentUserId' => (int) $user['account_id']]);
    }

    public function conversation(Request $request, int $conversationId): JsonResponse
    {
        $user = $this->user();
        abort_unless(Message::isValidMessagingPeer($user, $conversationId) !== null, 403);
        Message::markPairMessagesRead((int) $user['account_id'], $conversationId);
        return response()->json(['success' => true, 'recipient' => Message::counterpartAccount($conversationId), 'messages' => Message::forPair((int) $user['account_id'], $conversationId)]);
    }

    public function poll(Request $request): JsonResponse
    {
        $user = $this->user();
        $payload = ['success' => true, 'conversations' => Message::threadsForUser($user), 'candidates' => Message::newConversationCandidates($user), 'currentUserId' => (int) $user['account_id']];
        if ($id = (int) $request->query('conversation_id', 0)) {
            abort_unless(Message::isValidMessagingPeer($user, $id) !== null, 403);
            $payload['conversation'] = ['recipient' => Message::counterpartAccount($id), 'messages' => Message::forPair((int) $user['account_id'], $id)];
        }
        return response()->json($payload);
    }

    public function conversationJson(Request $request, int $conversationId): JsonResponse { return $this->conversation($request, $conversationId); }

    public function send(Request $request): JsonResponse
    {
        $data = $request->validate(['receiver_account_id' => ['required', 'integer', 'min:1'], 'message' => ['required', 'string', 'max:10000'], 'complaint_id' => ['nullable', 'integer', 'min:1']]);
        $user = $this->user();
        $receiverId = (int) $data['receiver_account_id'];
        abort_unless(Message::isValidMessagingPeer($user, $receiverId) !== null, 422, 'Recipient is unavailable.');
        if (!empty($data['complaint_id'])) {
            $case = CaseRecord::findCase($data['complaint_id']);
            abort_unless($case && Message::canAccessCaseMessages($case->toArray(), $user), 403);
        }
        $created = Message::createMessage((int) $user['account_id'], $receiverId, trim($data['message']));
        Notification::notifyNewMessage($receiverId, trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')), 'messages/index.php?conversation_id=' . (int) $user['account_id']);
        AuditLog::record($user, 'Messages Sent', 'Sent a direct message to ' . Message::accountName($receiverId) . '.');
        return response()->json(['success' => true, 'message' => $created, 'messages' => Message::forPair((int) $user['account_id'], $receiverId), 'conversations' => Message::threadsForUser($user)]);
    }

    public function start(Request $request): JsonResponse
    {
        $data = $request->validate(['counterpart_account_id' => ['required', 'integer', 'min:1']]);
        $user = $this->user();
        $peer = (int) $data['counterpart_account_id'];
        abort_unless(Message::canStartThread($user, $peer) && Message::isValidMessagingPeer($user, $peer) !== null, 422, 'Recipient is unavailable.');
        Message::startThread((int) $user['account_id'], $peer);
        AuditLog::record($user, 'Conversations Started', 'Started a conversation with ' . Message::accountName($peer) . '.');
        return response()->json(['success' => true, 'conversations' => Message::threadsForUser($user), 'candidates' => Message::newConversationCandidates($user)]);
    }

    public function delete(Request $request): JsonResponse
    {
        $data = $request->validate(['counterpart_account_id' => ['required', 'integer', 'min:1']]);
        $user = $this->user();
        $peer = (int) $data['counterpart_account_id'];
        abort_unless(Message::accountThreadExists((int) $user['account_id'], $peer), 404);
        Message::hidePair((int) $user['account_id'], $peer);
        AuditLog::record($user, 'Messages Deleted', 'Deleted their copy of the conversation with ' . Message::accountName($peer) . '.');
        return response()->json(['success' => true, 'conversations' => Message::threadsForUser($user), 'candidates' => Message::newConversationCandidates($user)]);
    }
}
