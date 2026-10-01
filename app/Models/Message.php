<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Message extends Model
{
    protected $table = 'case_messages';
    protected $primaryKey = 'message_id';
    protected $guarded = [];
    protected $casts = ['is_read' => 'boolean', 'created_at' => 'datetime', 'read_at' => 'datetime'];

    public static function createMessage($senderAccountId, $receiverAccountId, $message)
    {
        static::startThread($senderAccountId, $receiverAccountId);
        return static::query()->create(['complaint_id' => 0, 'sender_account_id' => $senderAccountId, 'receiver_account_id' => $receiverAccountId, 'message' => trim($message), 'is_read' => false]);
    }

    public static function forPair($firstAccountId, $secondAccountId): array
    {
        return static::query()->where('complaint_id', 0)->where(fn ($q) => $q->where(fn ($q) => $q->where('sender_account_id', $firstAccountId)->where('receiver_account_id', $secondAccountId))
            ->orWhere(fn ($q) => $q->where('sender_account_id', $secondAccountId)->where('receiver_account_id', $firstAccountId)))
            ->orderBy('created_at')->orderBy('message_id')->get()->all();
    }

    public static function markPairMessagesRead($receiverAccountId, $senderAccountId): int
    {
        return static::query()->where('complaint_id', 0)->where('receiver_account_id', $receiverAccountId)->where('sender_account_id', $senderAccountId)->where('is_read', false)->update(['is_read' => true, 'read_at' => now()]);
    }
    public static function markAllRead($accountId): int { return static::query()->where('receiver_account_id', $accountId)->where('is_read', false)->update(['is_read' => true, 'read_at' => now()]); }
    public static function findWithNames($messageId): ?object { return DB::table('messages as m')->leftJoin('accounts as s', 's.account_id', '=', 'm.sender_account_id')->leftJoin('accounts as r', 'r.account_id', '=', 'm.receiver_account_id')->where('m.message_id', $messageId)->select('m.*', 's.first_name as sender_first_name', 's.last_name as sender_last_name', 'r.first_name as receiver_first_name', 'r.last_name as receiver_last_name')->first(); }
    public static function accountName($accountId): string { $row = DB::table('accounts')->where('account_id', $accountId)->first(['first_name', 'last_name']); return trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? '')); }
    public static function counterpartAccount($accountId): ?object { return DB::table('accounts')->where('account_id', $accountId)->first(); }
    public static function isStaffRole($role): bool { return in_array(self::roleKey($role), ['admin', 'sdr-staff', 'sdru-staff', 'coordinator', 'reformation-coordinator', 'head-of-sdru', 'sdru-head'], true); }
    public static function isCoordinatorRole($role): bool { return in_array(self::roleKey($role), ['coordinator', 'reformation-coordinator'], true); }
    public static function isRespondentRole($role): bool { return self::roleKey($role) === 'respondent'; }
    public static function isHeadRole($role): bool { return in_array(self::roleKey($role), ['head-of-sdru', 'sdru-head'], true); }
    public static function roleLabel($role): string { return ucwords(str_replace('-', ' ', self::roleKey($role))); }
    public static function canStartConversations(array $user): bool { return self::roleKey($user['role'] ?? '') !== ''; }

    public static function isValidMessagingPeer(array $currentUser, $peerAccountId): bool
    {
        $self = (int) ($currentUser['account_id'] ?? 0);
        return $self > 0 && (int) $peerAccountId > 0 && $self !== (int) $peerAccountId
            && DB::table('accounts')->where('account_id', $peerAccountId)->where('status', 'active')->exists();
    }

    public static function canStartThread(array $currentUser, $peerAccountId): bool
    {
        return self::canStartConversations($currentUser) && self::isValidMessagingPeer($currentUser, $peerAccountId);
    }

    public static function newConversationCandidates(array $user): array
    {
        $accountId = (int) ($user['account_id'] ?? 0);
        return DB::table('accounts')->where('status', 'active')->where('account_id', '<>', $accountId)
            ->orderBy('last_name')->orderBy('first_name')->get()->all();
    }

    public static function casesForComplainant($accountId): array
    {
        return DB::table('complaints')->where('submitted_by_account_id', $accountId)->where(fn ($q) => $q->whereNull('case_source')->orWhere('case_source', '<>', 'Legacy'))
            ->orderByDesc('submitted_at')->get(['complaint_id', 'case_number', 'status', 'submitted_by_account_id', 'assigned_coordinator_account_id'])->all();
    }

    public static function casesForRespondent($accountId): array
    {
        return DB::table('complaints as c')->join('complaint_respondents as r', 'r.complaint_id', '=', 'c.complaint_id')->where('r.account_id', $accountId)
            ->whereNotNull('c.respondent_released_at')->where(fn ($q) => $q->whereNull('c.case_source')->orWhere('c.case_source', '<>', 'Legacy'))
            ->select('c.complaint_id', 'c.case_number', 'c.status', 'c.submitted_by_account_id', 'c.assigned_coordinator_account_id')->distinct()->get()->all();
    }

    public static function caseGroupsForPeer($accountId): array { return self::casesForPeer($accountId); }
    public static function casesForPeer($accountId): array { return array_merge(self::casesForComplainant($accountId), self::casesForRespondent($accountId)); }

    public static function canAccessCaseMessages(array $case, array $user): bool
    {
        $accountId = (int) ($user['account_id'] ?? 0);
        if ($accountId <= 0) return false;
        if ((int) ($case['submitted_by_account_id'] ?? 0) === $accountId || (int) ($case['assigned_coordinator_account_id'] ?? 0) === $accountId || (int) ($case['assigned_reformation_coordinator_account_id'] ?? 0) === $accountId) return true;
        return DB::table('complaint_respondents')->where('complaint_id', $case['complaint_id'] ?? 0)->where('account_id', $accountId)->exists();
    }

    public static function defaultCounterpartForCase(array $case, array $currentUser): ?object
    {
        $accountId = (int) ($currentUser['account_id'] ?? 0);
        $complainantId = (int) ($case['submitted_by_account_id'] ?? 0);
        if ($accountId !== $complainantId && $complainantId > 0) return DB::table('accounts')->where('account_id', $complainantId)->first();
        $coordinatorId = (int) ($case['assigned_coordinator_account_id'] ?? 0);
        return $coordinatorId > 0 ? DB::table('accounts')->where('account_id', $coordinatorId)->first() : null;
    }

    public static function threadsForUser(array $user): array
    {
        $accountId = (int) ($user['account_id'] ?? 0);
        $rows = DB::table('messages as m')->leftJoin('accounts as s', 's.account_id', '=', 'm.sender_account_id')->leftJoin('accounts as r', 'r.account_id', '=', 'm.receiver_account_id')
            ->where('m.complaint_id', 0)->where(fn ($q) => $q->where('m.sender_account_id', $accountId)->orWhere('m.receiver_account_id', $accountId))
            ->orderByDesc('m.created_at')->select('m.*', 's.first_name as sender_first_name', 's.last_name as sender_last_name', 'r.first_name as receiver_first_name', 'r.last_name as receiver_last_name')->get();
        $threads = [];
        foreach ($rows as $row) {
            $peerId = (int) ($row->sender_account_id == $accountId ? $row->receiver_account_id : $row->sender_account_id);
            if (!isset($threads[$peerId])) $threads[$peerId] = ['account_id' => $peerId, 'messages' => [], 'last_message' => $row];
            $threads[$peerId]['messages'][] = $row;
        }
        return array_values($threads);
    }

    public static function startThread($firstAccountId, $secondAccountId): bool
    {
        return DB::table('conversation_participants')->insertOrIgnore([
            ['complaint_id' => 0, 'account_id' => $firstAccountId, 'counterpart_account_id' => $secondAccountId],
            ['complaint_id' => 0, 'account_id' => $secondAccountId, 'counterpart_account_id' => $firstAccountId],
        ]) >= 0;
    }

    public static function hidePair($accountId, $peerAccountId): bool
    {
        DB::table('hidden_conversations')->updateOrInsert(['complaint_id' => 0, 'account_id' => $accountId, 'counterpart_account_id' => $peerAccountId], ['visible' => false, 'hidden_at' => now()]);
        return true;
    }

    public static function accountThreadExists($accountId, $peerAccountId): bool
    {
        return static::query()->where('complaint_id', 0)->where(fn ($q) => $q->where(fn ($q) => $q->where('sender_account_id', $accountId)->where('receiver_account_id', $peerAccountId))->orWhere(fn ($q) => $q->where('sender_account_id', $peerAccountId)->where('receiver_account_id', $accountId)))->exists();
    }

    private static function roleKey($role): string { return strtolower(str_replace(['_', ' '], '-', (string) $role)); }
}
