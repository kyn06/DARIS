<?php

namespace App\Models;

use App\Models\Concerns\QueriesRows;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Verified linking of a staff-assisted complaint to the complainant's own
 * DARIS account. A complaint is never linked by name or by staff alone:
 *
 * - claim_code: a one-time code SDRU hands to the complainant (stored only as
 *   an HMAC). The signed-in complainant enters case number + code, and the
 *   account must also match the recorded email or student number.
 * - account_invite: SDRU asks a specific existing account to confirm the
 *   complaint is theirs; only that account's owner can accept it.
 *
 * Linking sets complaints.submitted_by_account_id, after which every existing
 * complainant feature (tracking, notifications, messages) applies unchanged.
 */
class ComplaintAccountLink extends Model
{
    use QueriesRows;

    protected $table = 'complaint_account_links';
    protected $primaryKey = 'link_id';
    protected $guarded = [];
    public $timestamps = false;

    const TYPE_CLAIM_CODE = 'claim_code';
    const TYPE_ACCOUNT_INVITE = 'account_invite';
    const CLAIM_CODE_VALID_DAYS = 30;
    const INVITE_VALID_DAYS = 14;
    const MAX_FAILED_ATTEMPTS = 5;
    // No 0/O, 1/I/L: codes are read aloud and copied from paper.
    private const CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    // ---- Codes ----------------------------------------------------------------

    public static function normalizeCode($code): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $code));
    }

    private static function hashCode(string $code): string
    {
        return hash_hmac('sha256', self::normalizeCode($code), (string) config('app.key'));
    }

    private static function generateCode(): string
    {
        $code = '';
        for ($i = 0; $i < 10; $i++) {
            $code .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
        }

        return substr($code, 0, 5) . '-' . substr($code, 5);
    }

    /** Revokes any active code and issues a new one. Returns the plain code (shown once). */
    public static function issueClaimCode(int $complaintId, int $issuerAccountId): string
    {
        $code = self::generateCode();
        $now = now();

        DB::transaction(function () use ($complaintId, $issuerAccountId, $code, $now) {
            self::revokeActive($complaintId, self::TYPE_CLAIM_CODE);
            static::insertRow('complaint_account_links', [
                'complaint_id' => $complaintId,
                'link_type' => self::TYPE_CLAIM_CODE,
                'code_hash' => self::hashCode($code),
                'issued_by_account_id' => $issuerAccountId,
                'issued_at' => $now->format('Y-m-d H:i:s'),
                'expires_at' => $now->copy()->addDays(self::CLAIM_CODE_VALID_DAYS)->format('Y-m-d H:i:s'),
            ]);
        });

        return $code;
    }

    /** Revokes active (unused, unexpired) links of one type, or all types when null. */
    public static function revokeActive(int $complaintId, ?string $type = null): int
    {
        return DB::table('complaint_account_links')
            ->where('complaint_id', $complaintId)
            ->when($type !== null, fn ($query) => $query->where('link_type', $type))
            ->whereNull('used_at')->whereNull('revoked_at')
            ->update(['revoked_at' => now()->format('Y-m-d H:i:s')]);
    }

    /** The complaint's current claim code row (no secret), or null. */
    public static function activeClaimCode(int $complaintId): ?array
    {
        return static::selectRow("SELECT link_id, issued_at, expires_at, failed_attempts, issued_by_account_id
                FROM complaint_account_links
                WHERE complaint_id = ? AND link_type = ? AND used_at IS NULL AND revoked_at IS NULL AND expires_at > NOW()
                ORDER BY link_id DESC LIMIT 1", [$complaintId, self::TYPE_CLAIM_CODE]);
    }

    /** Pending link requests sent to accounts for this complaint (staff view). */
    public static function pendingInvitesForComplaint(int $complaintId): array
    {
        return static::selectRows("SELECT l.link_id, l.issued_at, l.expires_at, a.email, a.first_name, a.last_name
                FROM complaint_account_links l
                INNER JOIN accounts a ON a.account_id = l.invited_account_id
                WHERE l.complaint_id = ? AND l.link_type = ? AND l.used_at IS NULL AND l.revoked_at IS NULL AND l.expires_at > NOW()
                ORDER BY l.link_id DESC", [$complaintId, self::TYPE_ACCOUNT_INVITE]);
    }

    // ---- Invites ----------------------------------------------------------------

    public static function inviteAccount(int $complaintId, int $accountId, int $issuerAccountId): int
    {
        return DB::transaction(function () use ($complaintId, $accountId, $issuerAccountId) {
            DB::table('complaint_account_links')
                ->where('complaint_id', $complaintId)->where('link_type', self::TYPE_ACCOUNT_INVITE)
                ->where('invited_account_id', $accountId)
                ->whereNull('used_at')->whereNull('revoked_at')
                ->update(['revoked_at' => now()->format('Y-m-d H:i:s')]);

            return static::insertRow('complaint_account_links', [
                'complaint_id' => $complaintId,
                'link_type' => self::TYPE_ACCOUNT_INVITE,
                'invited_account_id' => $accountId,
                'issued_by_account_id' => $issuerAccountId,
                'issued_at' => now()->format('Y-m-d H:i:s'),
                'expires_at' => now()->addDays(self::INVITE_VALID_DAYS)->format('Y-m-d H:i:s'),
            ]);
        });
    }

    /** Open link requests addressed to this account (complainant view). */
    public static function pendingInvitesForAccount(int $accountId): array
    {
        return static::selectRows("SELECT l.link_id, l.complaint_id, l.issued_at, l.expires_at,
                       c.case_number, c.received_at, c.intake_channel, c.submitted_at
                FROM complaint_account_links l
                INNER JOIN complaints c ON c.complaint_id = l.complaint_id
                WHERE l.invited_account_id = ? AND l.link_type = ? AND l.used_at IS NULL AND l.revoked_at IS NULL
                  AND l.expires_at > NOW() AND c.submitted_by_account_id IS NULL AND c.case_source = ?
                ORDER BY l.link_id DESC", [$accountId, self::TYPE_ACCOUNT_INVITE, CaseRecord::SOURCE_STAFF_ASSISTED]);
    }

    /** Declines one of the account's own pending requests. */
    public static function declineInvite(int $linkId, int $accountId): ?array
    {
        $invite = self::findOpenInvite($linkId, $accountId);
        if (!$invite) return null;

        DB::table('complaint_account_links')->where('link_id', $linkId)->update(['revoked_at' => now()->format('Y-m-d H:i:s')]);

        return $invite;
    }

    private static function findOpenInvite(int $linkId, int $accountId): ?array
    {
        return static::selectRow("SELECT l.*, c.case_number FROM complaint_account_links l
                INNER JOIN complaints c ON c.complaint_id = l.complaint_id
                WHERE l.link_id = ? AND l.invited_account_id = ? AND l.link_type = ?
                  AND l.used_at IS NULL AND l.revoked_at IS NULL AND l.expires_at > NOW()
                  AND c.submitted_by_account_id IS NULL AND c.case_source = ?",
            [$linkId, $accountId, self::TYPE_ACCOUNT_INVITE, CaseRecord::SOURCE_STAFF_ASSISTED]);
    }

    // ---- Linking ----------------------------------------------------------------

    /**
     * Claim by case number + code. Returns ['status' => ...] where status is
     * 'linked' (with 'complaint'), 'already_linked' (with 'complaint', the case
     * was already linked to this same account), 'invalid' (deliberately generic,
     * so case numbers cannot be probed), 'locked' (with 'complaint', code just
     * revoked after too many attempts), or 'identity_mismatch' (with
     * 'complaint').
     */
    public static function claimWithCode(string $caseNumber, string $code, array $account): array
    {
        $complaint = static::selectRow('SELECT * FROM complaints WHERE case_number = ? AND case_source = ? LIMIT 1',
            [trim($caseNumber), CaseRecord::SOURCE_STAFF_ASSISTED]);
        if (!$complaint) {
            return ['status' => 'invalid'];
        }

        // Landing on a case this same account already linked is a success, not
        // an error: a double-submitted or replayed claim must not show a false
        // "expired/invalid" message after the first request linked the case.
        // A case linked to a different account stays generic so case numbers
        // cannot be probed.
        $accountId = (int) $account['account_id'];
        if (!empty($complaint['submitted_by_account_id'])) {
            return (int) $complaint['submitted_by_account_id'] === $accountId
                ? ['status' => 'already_linked', 'complaint' => $complaint]
                : ['status' => 'invalid'];
        }

        $link = static::selectRow("SELECT * FROM complaint_account_links
                WHERE complaint_id = ? AND link_type = ? AND used_at IS NULL AND revoked_at IS NULL AND expires_at > NOW()
                ORDER BY link_id DESC LIMIT 1", [(int) $complaint['complaint_id'], self::TYPE_CLAIM_CODE]);
        if (!$link || (int) $link['failed_attempts'] >= self::MAX_FAILED_ATTEMPTS) {
            return ['status' => 'invalid'];
        }

        if (!hash_equals((string) $link['code_hash'], self::hashCode($code))) {
            $attempts = (int) $link['failed_attempts'] + 1;
            $changes = ['failed_attempts' => $attempts];
            if ($attempts >= self::MAX_FAILED_ATTEMPTS) {
                $changes['revoked_at'] = now()->format('Y-m-d H:i:s');
            }
            DB::table('complaint_account_links')->where('link_id', (int) $link['link_id'])->update($changes);

            return $attempts >= self::MAX_FAILED_ATTEMPTS
                ? ['status' => 'locked', 'complaint' => $complaint]
                : ['status' => 'invalid'];
        }

        if (!self::identityMatches($complaint, $account)) {
            return ['status' => 'identity_mismatch', 'complaint' => $complaint];
        }

        return self::link($complaint, (int) $link['link_id'], $account, 'claim code')
            ? ['status' => 'linked', 'complaint' => $complaint]
            : self::linkedToSameAccount((int) $complaint['complaint_id'], $accountId);
    }

    /** After a link() race, treat a case already linked to this account as success. */
    private static function linkedToSameAccount(int $complaintId, int $accountId): array
    {
        $fresh = static::selectRow('SELECT * FROM complaints WHERE complaint_id = ? LIMIT 1', [$complaintId]);

        return $fresh && !empty($fresh['submitted_by_account_id']) && (int) $fresh['submitted_by_account_id'] === $accountId
            ? ['status' => 'already_linked', 'complaint' => $fresh]
            : ['status' => 'invalid'];
    }

    /** Accepts one of the account's own pending requests. */
    public static function acceptInvite(int $linkId, array $account): ?array
    {
        $invite = self::findOpenInvite($linkId, (int) $account['account_id']);
        if (!$invite) return null;

        $complaint = static::selectRow('SELECT * FROM complaints WHERE complaint_id = ?', [(int) $invite['complaint_id']]);

        return $complaint && self::link($complaint, $linkId, $account, 'confirmed link request') ? $complaint : null;
    }

    /** The account must match the email or student number SDRU recorded. */
    public static function identityMatches(array $complaint, array $account): bool
    {
        $recordedEmail = strtolower(trim((string) ($complaint['complainant_email'] ?? '')));
        $recordedStudentNo = strtolower(trim((string) ($complaint['complainant_student_no'] ?? '')));

        return ($recordedEmail !== '' && $recordedEmail === strtolower(trim((string) ($account['email'] ?? ''))))
            || ($recordedStudentNo !== '' && $recordedStudentNo === strtolower(trim((string) ($account['student_number'] ?? ''))));
    }

    private static function link(array $complaint, int $linkId, array $account, string $method): bool
    {
        return DB::transaction(function () use ($complaint, $linkId, $account, $method) {
            $complaintId = (int) $complaint['complaint_id'];
            $accountId = (int) $account['account_id'];
            $now = now()->format('Y-m-d H:i:s');

            $locked = static::selectRow('SELECT complaint_id, status FROM complaints
                    WHERE complaint_id = ? AND submitted_by_account_id IS NULL AND case_source = ? FOR UPDATE',
                [$complaintId, CaseRecord::SOURCE_STAFF_ASSISTED]);
            if (!$locked) return false;

            DB::table('complaints')->where('complaint_id', $complaintId)
                ->update(['submitted_by_account_id' => $accountId, 'complainant_linked_at' => $now, 'updated_at' => $now]);
            DB::table('complaint_account_links')->where('link_id', $linkId)
                ->update(['used_at' => $now, 'used_by_account_id' => $accountId]);
            DB::table('complaint_account_links')->where('complaint_id', $complaintId)->where('link_id', '<>', $linkId)
                ->whereNull('used_at')->whereNull('revoked_at')->update(['revoked_at' => $now]);

            CaseRecord::createHistory([
                'complaint_id' => $complaintId,
                'action' => 'Complainant Account Linked',
                'previous_status' => $locked['status'],
                'new_status' => $locked['status'],
                'remarks' => 'The complainant linked their DARIS account to this staff-assisted complaint (' . $method . ').',
                'created_by_account_id' => $accountId,
                'created_at' => $now,
            ]);

            return true;
        });
    }
}
