<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CaseRecord;
use App\Models\Message;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;

/**
 * Chat & messaging (every role). One thread per account pair; staff may start
 * conversations with students, respondents and other staff (coordinators only
 * with people on their assigned cases); students/respondents reply to staff.
 * The page polls ?ajax=poll for new messages.
 */
class MessageController extends Controller
{
    private const EMPTY_CONVERSATION = [
        'recipient' => null,
        'messages' => [],
        'cases' => [],
        'caseGroups' => ['complaints' => [], 'involving_me' => []],
        'isStaffPeer' => false,
        'readOnly' => false,
    ];

    public function index(Request $request, ?string $token = null): View|JsonResponse
    {
        $user = $request->user()->getAttributes();

        if ($request->query('ajax') === 'conversation') {
            return $this->conversationJson($user, (int) $request->query('conversation_id', 0));
        }
        if ($request->query('ajax') === 'poll') {
            return $this->poll($user, (int) $request->query('conversation_id', 0));
        }
        if ($request->query('ajax') === 'unread') {
            return response()->json([
                'success' => true,
                'unread_count' => Message::unreadCountForUser($user),
            ]);
        }

        $conversations = Message::threadsForUser($user);
        $counterpartId = $token !== null
            ? $this->decodeConversationToken($token)
            : (int) $request->query('conversation_id', 0);
        if ($counterpartId <= 0 && !empty($conversations)) {
            $counterpartId = (int) $conversations[0]['counterpart_account_id'];
        }
        $conversation = $counterpartId > 0 ? $this->conversationData($user, $counterpartId, true) : self::EMPTY_CONVERSATION;
        if ($conversation['recipient']) {
            $conversations = Message::threadsForUser($user);
        }

        return view('messages.index', [
            'user' => $user,
            'conversations' => $conversations,
            'candidates' => Message::newConversationCandidates($user),
            'selectedConversationId' => $conversation['recipient'] ? (string) $counterpartId : '',
            'recipient' => $conversation['recipient'],
            'messages' => $conversation['messages'],
            'cases' => $conversation['cases'],
            'caseGroups' => $conversation['caseGroups'] ?? ['complaints' => [], 'involving_me' => []],
            'isStaffPeer' => $conversation['isStaffPeer'],
            'readOnly' => $conversation['readOnly'] ?? false,
            'readOnlyMessage' => Message::ARCHIVED_READ_ONLY_MESSAGE,
            'canStartConversation' => Message::canStartConversations($user),
        ]);
    }

    /** Keep previously shared conversation links working. */
    private function decodeConversationToken(string $token): int
    {
        // Facebook-style thread URLs use the numeric counterpart account ID.
        if (ctype_digit($token)) {
            return max(0, (int) $token);
        }

        $encoded = strtr($token, '-_', '+/');
        $encoded .= str_repeat('=', (4 - strlen($encoded) % 4) % 4);
        $encrypted = base64_decode($encoded, true);
        if ($encrypted === false) {
            return 0;
        }

        try {
            return max(0, (int) Crypt::decryptString($encrypted));
        } catch (DecryptException) {
            return 0;
        }
    }

    public function send(Request $request): JsonResponse|RedirectResponse|Response
    {
        $user = $request->user()->getAttributes();
        $complaintId = (int) $request->input('complaint_id', 0);
        $receiverId = (int) $request->input('receiver_account_id', 0);
        $message = trim((string) $request->input('message', ''));
        $isAjax = $this->isAjax($request);

        if ($complaintId > 0) {
            $case = CaseRecord::findCase($complaintId);
            if (!$case || !Message::canAccessCaseMessages($case, $user)) {
                return $isAjax ? response()->json(['success' => false, 'message' => 'Access denied.'], 403) : response('Access denied.', 403);
            }
        }

        $peer = Message::isValidMessagingPeer($user, $receiverId);
        if ($peer && Message::isArchivedConversation($user, $receiverId)) {
            return $isAjax
                ? response()->json(['success' => false, 'readOnly' => true, 'message' => Message::ARCHIVED_READ_ONLY_MESSAGE], 403)
                : response(Message::ARCHIVED_READ_ONLY_MESSAGE, 403);
        }
        if ($message === '' || $receiverId <= 0 || !$peer) {
            if ($isAjax) {
                return response()->json(['success' => false, 'message' => 'Please select a valid recipient and enter a message.'], 422);
            }

            return redirect()->to($complaintId > 0 ? route('cases.show') . '?id=' . $complaintId : route('messages.index'))
                ->with('case_errors', ['Please select a valid recipient and enter a message.']);
        }

        $createdMessage = Message::createMessage((int) $user['account_id'], $receiverId, $message);

        Notification::notifyNewMessage($receiverId, trim($user['first_name'] . ' ' . $user['last_name']),
            'messages/index.php?conversation_id=' . (int) $user['account_id']);

        AuditLog::record($user, 'Messages Sent',
            'Sent a direct message to ' . Message::accountName($receiverId) . ($complaintId > 0 ? ' for case #' . $complaintId : '') . '.');

        if ($isAjax) {
            return response()->json([
                'success' => true,
                'message' => $createdMessage,
                'messages' => Message::forPair((int) $user['account_id'], $receiverId),
                'conversations' => Message::threadsForUser($user),
            ]);
        }

        return redirect()->to(route('cases.show') . '?id=' . $complaintId)->with('case_message', 'Message sent.');
    }

    public function start(Request $request): JsonResponse|RedirectResponse|Response
    {
        $user = $request->user()->getAttributes();
        $counterpartId = (int) $request->input('counterpart_account_id', 0);
        $isAjax = $this->isAjax($request);

        $peer = Message::isValidMessagingPeer($user, $counterpartId);
        $canStart = $counterpartId > 0 && Message::canStartThread($user, $counterpartId);
        if (!$canStart || !$peer) {
            return $isAjax
                ? response()->json(['success' => false, 'message' => 'This recipient is not available for a new conversation.'], 422)
                : response('Invalid recipient.', 422);
        }

        Message::startThread((int) $user['account_id'], $counterpartId);
        AuditLog::record($user, 'Conversations Started', 'Started a conversation with ' . Message::accountName($counterpartId) . '.');

        if ($isAjax) {
            return response()->json([
                'success' => true,
                'message' => 'Conversation started.',
                'conversations' => Message::threadsForUser($user),
                'candidates' => Message::newConversationCandidates($user),
            ]);
        }

        return redirect()->to(route('messages.index') . '?conversation_id=' . $counterpartId)->with('case_message', 'Conversation started.');
    }

    public function delete(Request $request): JsonResponse|RedirectResponse|Response
    {
        $user = $request->user()->getAttributes();
        $counterpartId = (int) $request->input('counterpart_account_id', 0);
        $isAjax = $this->isAjax($request);

        if ($counterpartId <= 0 || !Message::accountThreadExists((int) $user['account_id'], $counterpartId)) {
            return $isAjax
                ? response()->json(['success' => false, 'message' => 'Conversation not found or access denied.'], 403)
                : response('Access denied.', 403);
        }

        Message::hidePair((int) $user['account_id'], $counterpartId);
        AuditLog::record($user, 'Messages Deleted', 'Deleted their copy of the conversation with ' . Message::accountName($counterpartId) . '.');

        if ($isAjax) {
            return response()->json([
                'success' => true,
                'message' => 'Conversation deleted.',
                'conversations' => Message::threadsForUser($user),
                'candidates' => Message::newConversationCandidates($user),
            ]);
        }

        return redirect()->route('messages.index')->with('case_message', 'Conversation deleted.');
    }

    private function conversationJson(array $user, int $conversationId): JsonResponse
    {
        $conversation = $this->conversationData($user, $conversationId, true);
        if (!$conversation['recipient']) {
            return response()->json(['success' => false, 'message' => 'Conversation not found or access denied.'], 403);
        }

        return response()->json([
            'success' => true,
            'conversation' => $conversation,
            'conversations' => Message::threadsForUser($user),
            'currentUserId' => (int) $user['account_id'],
        ]);
    }

    private function poll(array $user, int $counterpartId): JsonResponse
    {
        $conversation = $counterpartId > 0
            ? $this->conversationData($user, $counterpartId, true)
            : null;
        $payload = [
            'success' => true,
            'conversations' => Message::threadsForUser($user),
            'candidates' => Message::newConversationCandidates($user),
            'currentUserId' => (int) $user['account_id'],
        ];
        if ($conversation !== null) {
            $payload['conversation'] = $conversation;
        }

        return response()->json($payload);
    }

    private function conversationData(array $user, int $counterpartId, bool $markRead): array
    {
        $counterpart = Message::counterpartAccount($counterpartId);
        if (!$counterpart || Message::isValidMessagingPeer($user, $counterpartId) === null) {
            return self::EMPTY_CONVERSATION;
        }

        $counterpartId = (int) $counterpart['account_id'];
        if ($markRead) {
            Message::markPairMessagesRead((int) $user['account_id'], $counterpartId);
        }

        $isStaffPeer = Message::isStaffRole($counterpart['role']);
        $caseGroups = $isStaffPeer ? ['complaints' => [], 'involving_me' => []] : Message::caseGroupsForPeer($counterpartId);

        // The picture is exposed only through its authenticated URL, never the stored path.
        $counterpart['avatar_url'] = Message::avatarUrl($counterpartId);

        return [
            'recipient' => $counterpart,
            'readOnly' => Message::isArchivedConversation($user, $counterpartId),
            'messages' => Message::forPair((int) $user['account_id'], $counterpartId),
            'cases' => array_merge($caseGroups['complaints'], $caseGroups['involving_me']),
            'caseGroups' => $caseGroups,
            'isStaffPeer' => $isStaffPeer,
        ];
    }

    private function isAjax(Request $request): bool
    {
        return $request->input('ajax') === '1' || $request->query('ajax') === '1' || $request->ajax();
    }
}
