<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CaseRecord;
use App\Models\Message;
use App\Models\Notification;
use App\Services\AttachmentWatermarkService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Throwable;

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
        $uploadValidation = Validator::make($request->all(), [
            'attachments' => ['sometimes', 'array', 'max:10'],
            'attachments.*' => ['file', 'max:10240'],
        ], [
            'attachments.max' => 'You can attach up to 10 files to one message.',
            'attachments.*.max' => 'Each attachment must be 10 MB or smaller.',
        ]);
        if ($uploadValidation->fails()) {
            $error = $uploadValidation->errors()->first();
            return $isAjax
                ? response()->json(['success' => false, 'message' => $error], 422)
                : redirect()->back()->withInput()->with('case_errors', [$error]);
        }
        $uploadedFiles = array_values(array_filter($request->file('attachments', [])));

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
        if (($message === '' && !$uploadedFiles) || $receiverId <= 0 || !$peer) {
            if ($isAjax) {
                return response()->json(['success' => false, 'message' => 'Please select a valid recipient and enter a message or attachment.'], 422);
            }

            return redirect()->to($complaintId > 0 ? route('cases.show') . '?id=' . $complaintId : route('messages.index'))
                ->with('case_errors', ['Please select a valid recipient and enter a message or attachment.']);
        }

        $createdMessage = Message::createMessage((int) $user['account_id'], $receiverId, $message);
        if ($createdMessage && $uploadedFiles) {
            $storedPaths = [];
            try {
                foreach ($uploadedFiles as $file) {
                    $storedName = bin2hex(random_bytes(24));
                    $path = $file->storeAs('message-attachments', $storedName, 'local');
                    if (!$path) {
                        throw new \RuntimeException('Unable to store an attachment.');
                    }
                    $storedPaths[] = $path;
                    DB::table('message_attachments')->insert([
                        'message_id' => (int) $createdMessage['message_id'],
                        'original_filename' => mb_substr($file->getClientOriginalName(), 0, 255),
                        'file_path' => $path,
                        'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                        'file_size' => (int) $file->getSize(),
                        'created_at' => now()->format('Y-m-d H:i:s'),
                    ]);
                }
            } catch (Throwable $exception) {
                foreach ($storedPaths as $path) {
                    Storage::disk('local')->delete($path);
                }
                DB::table('message_attachments')->where('message_id', (int) $createdMessage['message_id'])->delete();
                DB::table('case_messages')->where('message_id', (int) $createdMessage['message_id'])->delete();
                report($exception);
                $error = 'The message could not be sent because an attachment could not be saved.';
                return $isAjax ? response()->json(['success' => false, 'message' => $error], 500) : response($error, 500);
            }
        }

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

    public function attachment(Request $request, int $attachment): \Symfony\Component\HttpFoundation\Response
    {
        $accountId = (int) $request->user()->account_id;
        $file = DB::table('message_attachments')
            ->join('case_messages', 'case_messages.message_id', '=', 'message_attachments.message_id')
            ->where('message_attachments.attachment_id', $attachment)
            ->where('case_messages.complaint_id', 0)
            ->where(function ($query) use ($accountId) {
                $query->where('case_messages.sender_account_id', $accountId)
                    ->orWhere('case_messages.receiver_account_id', $accountId);
            })
            ->first(['message_attachments.file_path', 'message_attachments.original_filename', 'message_attachments.mime_type']);

        if (!$file || !Storage::disk('local')->exists($file->file_path)) {
            return response('Attachment not found.', 404);
        }

        $filename = str_replace(["\r", "\n", '"'], ['', '', "'"], basename(str_replace('\\', '/', $file->original_filename)));
        AuditLog::record($request->user()->getAttributes(), 'Message Attachment Access', 'Downloaded message attachment ' . $filename . '.');

        if (in_array($file->mime_type, ['image/jpeg', 'image/png', 'application/pdf'], true)) {
            $contents = Storage::disk('local')->get($file->file_path);
            $stamped = AttachmentWatermarkService::stamp($contents, $file->mime_type, $request->user()->getAttributes());
            if ($stamped === null) {
                return response('This file could not be watermarked for download. Please contact the SDRU office.', 422, [
                    'Cache-Control' => 'private, no-store, max-age=0',
                    'X-Content-Type-Options' => 'nosniff',
                ]);
            }

            return response($stamped, 200, [
                'Content-Type' => $file->mime_type,
                'Content-Length' => (string) strlen($stamped),
                'Content-Disposition' => 'attachment; filename="' . addcslashes($filename, '"\\') . '"',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store, max-age=0',
            ]);
        }

        return Storage::disk('local')->download($file->file_path, $filename, [
            'Content-Type' => $file->mime_type ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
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
