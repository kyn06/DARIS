<?php

namespace App\Models;

use App\Helpers\GoogleAuth;
use App\Helpers\PersonName;
use App\Models\Concerns\QueriesRows;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * A DARIS account (table `accounts`).
 *
 * Roles: student (complainant; may also be linked to a case as respondent),
 * sdru-staff, coordinator (Discipline Coordinator), reformation-coordinator,
 * head-of-sdru, sysad. The legacy "admin"/"sdr-staff"/"sdru-head" spellings are still
 * honoured wherever roles are checked.
 */
class User extends Authenticatable
{
    use QueriesRows;

    protected $table = 'accounts';
    protected $primaryKey = 'account_id';
    protected $guarded = ['account_id'];

    // The accounts table has no remember_token column.
    protected $rememberTokenName = false;

    protected $hidden = [
        'password_hash',
        'password_reset_token_hash',
    ];

    /** One hour. Kept in one place so the message and the check cannot drift. */
    const PASSWORD_RESET_TTL_MINUTES = 60;

    /** At most this many links per account inside the window below. */
    const PASSWORD_RESET_MAX_PER_WINDOW = 3;
    const PASSWORD_RESET_WINDOW_MINUTES = 60;

    const EMAIL_VERIFICATION_CODE_TTL_MINUTES = 10;

    /** Fewer than this many seconds between two requests for one account. */
    const PASSWORD_RESET_COOLDOWN_SECONDS = 60;

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    // ---- Relationships & accessors -------------------------------------

    public function complaints(): HasMany
    {
        return $this->hasMany(CaseRecord::class, 'submitted_by_account_id', 'account_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'account_id', 'account_id');
    }

    public function loginSessions(): HasMany
    {
        return $this->hasMany(LoginSession::class, 'account_id', 'account_id');
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    /** Role normalised to its dashed key, e.g. "Head of SDRU" -> "head-of-sdru". */
    public function getRoleKeyAttribute(): string
    {
        return strtolower(str_replace(['_', ' '], '-', (string) $this->role));
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role_key, $roles, true);
    }

    /** The full account row as the original array shape (incl. password_hash). */
    public function toAccountArray(): array
    {
        return $this->getAttributes();
    }

    // ---- Lookups (array rows) -----------------------------------------

    /** The auth schema is created by migration; kept for callers of the original API. */
    public static function ensureAuthSchema(): void
    {
    }

    public static function findByEmail($email): ?array
    {
        return static::selectRow('SELECT * FROM accounts WHERE email = ?', [(string) $email]);
    }

    /* Case-insensitive email lookup used when linking an existing account to a
     * respondent, and by the password reset request form. */
    public static function findByEmailInexact($email): ?array
    {
        return static::selectRow('SELECT * FROM accounts WHERE LOWER(TRIM(email)) = LOWER(TRIM(?)) LIMIT 1', [(string) $email]);
    }

    /* Active account whose student number matches exactly (any role). */
    public static function findActiveByStudentNumber($studentNo): ?array
    {
        $studentNo = trim((string) $studentNo);
        if ($studentNo === '') return null;

        return static::selectRow("SELECT * FROM accounts WHERE status = 'active' AND LOWER(TRIM(student_number)) = LOWER(TRIM(?)) LIMIT 1", [$studentNo]);
    }

    /* Complainant (student-role) accounts matching a recorded student number,
     * each flagged with name_matches so callers can prefer full-name matches. */
    public static function findComplainantsByStudentNo($studentNo, $fullName = '', $limit = 10): array
    {
        $studentNo = trim((string) $studentNo);
        if ($studentNo === '') return [];

        $matches = static::selectRows("SELECT account_id, first_name, last_name, email, role, status, student_number, college, course
                FROM accounts
                WHERE role = 'student'
                  AND LOWER(TRIM(student_number)) = LOWER(TRIM(?))
                ORDER BY last_name ASC, first_name ASC
                LIMIT ?", [$studentNo, (int) $limit]);

        $normalizedFull = $fullName !== '' ? self::normalizeName($fullName) : '';
        foreach ($matches as &$match) {
            $match['name_matches'] = $normalizedFull !== ''
                && self::normalizeName(($match['first_name'] ?? '') . ' ' . ($match['last_name'] ?? '')) === $normalizedFull;
        }
        unset($match);

        return $matches;
    }

    /* Active student-role accounts matching an exact student number. */
    public static function findActiveStudentsByStudentNumber($studentNo, $limit = 10): array
    {
        $studentNo = trim((string) $studentNo);
        if ($studentNo === '') return [];

        return static::selectRows("SELECT * FROM accounts
                WHERE role = 'student' AND status = 'active'
                  AND LOWER(TRIM(student_number)) = LOWER(TRIM(?))
                ORDER BY last_name ASC, first_name ASC
                LIMIT ?", [$studentNo, (int) $limit]);
    }

    private static function normalizeName($name): string
    {
        return strtolower(preg_replace('/\s+/', ' ', trim((string) $name)));
    }

    /* Accounts whose email (or name) keys into respondent contact info. */
    public static function searchAccounts($term, $limit = 20): array
    {
        $term = trim((string) $term);
        if ($term === '') return [];
        $like = '%' . $term . '%';

        return static::selectRows("SELECT account_id, email, first_name, last_name, role, status
                FROM accounts
                WHERE LOWER(email) LIKE LOWER(?)
                   OR LOWER(first_name) LIKE LOWER(?)
                   OR LOWER(last_name) LIKE LOWER(?)
                   OR LOWER(CONCAT(first_name, ' ', last_name)) LIKE LOWER(?)
                ORDER BY last_name ASC
                LIMIT ?", [$like, $like, $like, $like, (int) $limit]);
    }

    public static function findByGoogleSub($sub): ?array
    {
        $sub = trim((string) $sub);
        if ($sub === '') return null;

        return static::selectRow('SELECT * FROM accounts WHERE google_sub = ? LIMIT 1', [$sub]);
    }

    public static function hasGoogleSub($accountId): bool
    {
        $row = static::findRow((int) $accountId);
        return $row !== null && trim((string) ($row['google_sub'] ?? '')) !== '';
    }

    // ---- Sign-in ------------------------------------------------------------

    /**
     * Starts the authenticated session for a resolved account: Laravel auth
     * login, session id rotation, device registration and the audit entry.
     */
    public static function startSession(array $userData, string $auditDescription): void
    {
        $user = static::query()->find((int) $userData['account_id']);
        Auth::login($user);
        $request = request();
        $request->session()->regenerate();
        $request->session()->put('email', $user->email);
        $request->session()->put('role', $user->role);

        LoginSession::register($user->account_id, $request->session()->getId(), (string) $request->userAgent(), $request->ip() ?? 'unknown');
        AuditLog::record($userData, 'User Login', $auditDescription);
    }

    /**
     * Compare-and-set of a Google `sub` onto an account during sign-in. The
     * `google_sub IS NULL` guard means a concurrent sign-in cannot overwrite a
     * link established in between.
     */
    private static function attachGoogleSub($accountId, $sub): bool
    {
        $accountId = (int) $accountId;
        $sub = trim((string) $sub);

        try {
            $affected = DB::update('UPDATE accounts SET google_sub = ?, google_linked_at = NOW(), updated_at = NOW()
                                    WHERE account_id = ? AND google_sub IS NULL', [$sub, $accountId]);
            if ($affected > 0) {
                return true;
            }
        } catch (Throwable $e) {
            report($e);
            return false;
        }

        // Nothing was updated: the link already existed or another request won
        // the race. Accept it only if it is now ours.
        $current = self::findByGoogleSub($sub);

        return $current !== null && (int) $current['account_id'] === $accountId;
    }

    private static function completeGoogleLogin(array $userData, string $note = ''): bool
    {
        if (($userData['auth_provider'] ?? null) !== 'google') {
            static::updateById((int) $userData['account_id'], ['auth_provider' => 'google', 'updated_at' => now()->format('Y-m-d H:i:s')]);
        }

        self::startSession($userData, 'User logged in with Google.' . ($note !== '' ? ' ' . $note : ''));

        return true;
    }

    /**
     * Signs a user in from a verified Google identity.
     *
     * Resolution order: 1) `sub` (the immutable Google account id) — the only
     * trusted link; 2) email — used once, to attach a `sub` to an account that
     * has none. Staff are never auto-linked; only students may be created
     * automatically. On failure the reason is flashed as session('error').
     */
    public static function loginWithGoogle(array $profile): bool
    {
        $fail = static function (string $message): bool {
            session()->flash('error', $message);
            return false;
        };

        $email = strtolower(trim((string) ($profile['email'] ?? '')));
        $sub = trim((string) ($profile['google_sub'] ?? ''));

        if ($email === '') {
            return $fail('Your Google account did not provide an email address.');
        }
        if (!GoogleAuth::isGoogleEmail($email)) {
            return $fail(GoogleAuth::domainMessage(GoogleAuth::googleDomains()));
        }
        if ($sub === '') {
            return $fail('Google did not return a verifiable account identifier. Please try again.');
        }

        // 1. Identity match. `sub` wins over anything the email says.
        $userData = self::findByGoogleSub($sub);
        if ($userData) {
            if ($userData['status'] != 'active') {
                return $fail('Your account is deactivated. Please contact the SDRU office.');
            }
            if (GoogleAuth::emailDomain($userData['email'] ?? '') === 'gmail.com'
                && in_array(strtolower(trim((string) ($userData['role'] ?? ''))), ['employee', 'private-individual'], true)) {
                return $fail('Gmail-registered Employee and Private Individual accounts must sign in with their DARIS email and password.');
            }

            $accountEmail = strtolower(trim((string) ($userData['email'] ?? '')));
            if ($accountEmail !== '' && $accountEmail !== $email) {
                AuditLog::record($userData, 'Google Email Mismatch', 'Google sign-in for this account used a different email address (' . $email . '). The account email was not changed.');
            }

            return self::completeGoogleLogin($userData);
        }

        // 2. No link yet, so fall back to the email exactly once.
        $userData = self::findByEmail($email);
        if ($userData) {
            if ($userData['status'] != 'active') {
                return $fail('Your account is deactivated. Please contact the SDRU office.');
            }
            if (trim((string) ($userData['google_sub'] ?? '')) !== '') {
                return $fail('This account is already linked to a different Google account. Please use that Google account, or unlink it from Settings first.');
            }

            $role = strtolower(trim((string) ($userData['role'] ?? '')));
            if (GoogleAuth::emailDomain($email) === 'gmail.com' && in_array($role, ['employee', 'private-individual'], true)) {
                return $fail('Gmail-registered Employee and Private Individual accounts must sign in with their DARIS email and password.');
            }
            if (GoogleAuth::isStaffRole($role)) {
                return $fail('Staff accounts must be linked to Google once from Settings before Google sign-in is allowed. Until then, please sign in with your email address and password.');
            }
            if (!GoogleAuth::canAutoProvision($role)) {
                return $fail('This account cannot be signed in with Google. Please contact the SDRU office.');
            }
            if (!self::attachGoogleSub((int) $userData['account_id'], $sub)) {
                return $fail('That Google account could not be linked to your account. Please contact the SDRU office.');
            }

            $userData['google_sub'] = $sub;

            return self::completeGoogleLogin($userData, 'Google account linked to this DARIS account on first sign-in.');
        }

        // 3. Unknown Google identity: only a student account may be created automatically.
        $created = self::createAccount([
            'first_name' => (string) ($profile['first_name'] ?? '-'),
            'last_name' => (string) ($profile['last_name'] ?? '-'),
            'email' => $email,
            'password_hash' => null,
            'auth_provider' => 'google',
            'role' => 'student',
            'status' => 'active',
            'phone_number' => '',
            'gender' => '',
            'address' => '',
        ]);
        if (!$created) {
            return $fail('Could not create your account. Please try again.');
        }

        $userData = self::findByEmail($email);
        if (!$userData) {
            return $fail('Could not sign you in with Google. Please try again.');
        }
        if (!self::attachGoogleSub((int) $userData['account_id'], $sub)) {
            return $fail('Could not link your Google account. Please try again.');
        }

        $userData['google_sub'] = $sub;

        return self::completeGoogleLogin($userData, 'New student account created from a Google sign-in.');
    }

    /**
     * Links a Google identity to an existing DARIS account (Settings flow). The
     * verified Google email becomes the account's DARIS email unless another
     * account already uses it.
     *
     * @return array{success:bool,message:string}
     */
    public static function bindGoogleSub($accountId, $sub, $googleEmail): array
    {
        $accountId = (int) $accountId;
        $sub = trim((string) $sub);
        $googleEmail = strtolower(trim((string) $googleEmail));

        if ($accountId <= 0 || $sub === '' || $googleEmail === '') {
            return ['success' => false, 'message' => 'Could not verify this Google account. Please try again.'];
        }

        $account = static::findRow($accountId);
        if (!$account) {
            return ['success' => false, 'message' => 'Your account could not be found. Please sign in again.'];
        }

        $previousEmail = trim((string) ($account['email'] ?? ''));
        $existing = trim((string) ($account['google_sub'] ?? ''));
        if ($existing !== '' && !hash_equals($existing, $sub)) {
            return ['success' => false, 'message' => 'Your account is already linked to a different Google account. Unlink it first before linking another.'];
        }

        if (static::selectRow('SELECT account_id FROM accounts WHERE LOWER(TRIM(email)) = ? AND account_id <> ? LIMIT 1', [$googleEmail, $accountId])) {
            return ['success' => false, 'message' => 'That Google email is already used by another DARIS account. The DARIS email was not changed.'];
        }

        if (static::selectRow('SELECT account_id FROM accounts WHERE google_sub = ? AND account_id <> ? LIMIT 1', [$sub, $accountId])) {
            return ['success' => false, 'message' => 'That Google account is already linked to a different DARIS account. Each Google account can only sign in to one DARIS account.'];
        }

        try {
            DB::update('UPDATE accounts SET email = ?, google_linked_at = IF(google_sub IS NULL, NOW(), google_linked_at), google_sub = ?, updated_at = NOW() WHERE account_id = ?',
                [$googleEmail, $sub, $accountId]);
        } catch (QueryException $e) {
            report($e);
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                return ['success' => false, 'message' => 'That Google email or account is already in use by another DARIS account. The DARIS email was not changed.'];
            }
            return ['success' => false, 'message' => 'Could not update your DARIS email and link this Google account. Please try again.'];
        }

        if (session()->has('email')) {
            session()->put('email', $googleEmail);
        }

        $emailChanged = strcasecmp($previousEmail, $googleEmail) !== 0;
        AuditLog::record($account, 'Google Account Connected', $emailChanged
            ? 'Google was connected from Settings. The verified Google email replaced the previous DARIS email.'
            : 'Google was connected from Settings and linked for Google sign-in.');

        return ['success' => true, 'reason' => 'ok', 'message' => $emailChanged
            ? 'Your DARIS email was updated to ' . $googleEmail . ', and Google sign-in is now linked.'
            : 'Google sign-in is now linked to your account.'];
    }

    /**
     * Removes the Google sign-in link, leaving email, password and any Google
     * Calendar/Gmail/Drive tokens untouched. Refused when it would leave the
     * account with no way to sign in.
     *
     * @return array{success:bool,reason:string,message:string}
     */
    public static function unlinkGoogleSub($accountId): array
    {
        $accountId = (int) $accountId;
        $account = $accountId > 0 ? static::findRow($accountId) : null;
        if (!$account) {
            return ['success' => false, 'reason' => 'no_account', 'message' => 'Your account could not be found. Please sign in again.'];
        }
        if (trim((string) ($account['google_sub'] ?? '')) === '') {
            return ['success' => true, 'reason' => 'none', 'message' => 'Google sign-in is not linked to your account.'];
        }
        if (trim((string) ($account['password_hash'] ?? '')) === '') {
            return ['success' => false, 'reason' => 'no_password', 'message' => 'Set a password on this page first, then unlink Google sign-in. Without a password you would have no way left to sign in.'];
        }

        try {
            DB::update('UPDATE accounts SET google_sub = NULL, google_linked_at = NULL, updated_at = NOW() WHERE account_id = ?', [$accountId]);
        } catch (Throwable $e) {
            report($e);
            return ['success' => false, 'reason' => 'failed', 'message' => 'Could not unlink Google sign-in. Please try again.'];
        }

        AuditLog::record($account, 'Google Sign-in Unlinked', 'Google sign-in was unlinked from this account in Settings. The account email, password, and Google Calendar / Gmail / Drive connection were left unchanged.');

        return ['success' => true, 'reason' => 'ok', 'message' => 'Google sign-in was unlinked. You can still sign in with your email and password, and your Google Calendar, Gmail, and Drive connection is unchanged.'];
    }

    // ---- Password reset -----------------------------------------------------

    /**
     * Records a reset request and returns the raw token only when allowed. The
     * rate limit lives in the database so clearing cookies cannot bypass it.
     *
     * @return array{ok:bool,error:string,token:string,expires_at:string}
     */
    public static function createPasswordResetToken($accountId): array
    {
        $fail = static fn ($message) => ['ok' => false, 'error' => $message, 'token' => '', 'expires_at' => ''];

        $accountId = (int) $accountId;
        $account = $accountId > 0 ? static::findRow($accountId) : null;
        if (!$account) {
            return $fail('Could not start a password reset. Please try again.');
        }

        $now = time();
        $requestedAt = trim((string) ($account['password_reset_requested_at'] ?? ''));
        $requests = (int) ($account['password_reset_request_count'] ?? 0);
        $windowStart = $requestedAt !== '' ? strtotime($requestedAt) : false;

        if ($windowStart === false || ($now - $windowStart) > self::PASSWORD_RESET_WINDOW_MINUTES * 60) {
            $requests = 0;
            $windowStart = $now;
        }

        if ($requests > 0 && ($now - $windowStart) < self::PASSWORD_RESET_COOLDOWN_SECONDS) {
            $wait = self::PASSWORD_RESET_COOLDOWN_SECONDS - ($now - $windowStart);
            return $fail('A reset link was just sent. Please wait ' . max(1, (int) ceil($wait)) . ' second(s) before asking for another one.');
        }

        if ($requests >= self::PASSWORD_RESET_MAX_PER_WINDOW) {
            $minutesLeft = max(1, (int) ceil((self::PASSWORD_RESET_WINDOW_MINUTES * 60 - ($now - $windowStart)) / 60));
            return $fail('Too many reset links have been requested for this account. Please try again in about ' . $minutesLeft . ' minute(s), or ask the SDRU office to reset it for you.');
        }

        // 32 bytes of entropy; only its SHA-256 is stored.
        $token = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', $now + self::PASSWORD_RESET_TTL_MINUTES * 60);

        try {
            DB::update('UPDATE accounts
                    SET password_reset_token_hash = ?, password_reset_expires_at = ?,
                        password_reset_requested_at = ?, password_reset_request_count = ?,
                        updated_at = NOW()
                  WHERE account_id = ?', [hash('sha256', $token), $expiresAt, date('Y-m-d H:i:s', $windowStart), $requests + 1, $accountId]);
        } catch (Throwable $e) {
            report($e);
            return $fail('Could not start a password reset. Please try again.');
        }

        return ['ok' => true, 'error' => '', 'token' => $token, 'expires_at' => $expiresAt];
    }

    /** Resolves an unexpired reset token to its account row. */
    public static function findAccountByResetToken($token): ?array
    {
        $token = trim((string) $token);
        if ($token === '') {
            return null;
        }

        $tokenHash = hash('sha256', $token);
        $row = static::selectRow('SELECT * FROM accounts WHERE password_reset_token_hash = ? LIMIT 1', [$tokenHash]);
        if (!$row || !hash_equals((string) $row['password_reset_token_hash'], $tokenHash)) {
            return null;
        }

        $expiresAt = trim((string) ($row['password_reset_expires_at'] ?? ''));
        $expiresTimestamp = $expiresAt !== '' ? strtotime($expiresAt) : false;
        if ($expiresTimestamp === false || $expiresTimestamp < time()) {
            return null;
        }

        return $row;
    }

    /** Sets a new password from a reset link and burns the token in the same statement. */
    public static function completePasswordReset($accountId, $newPassword): bool
    {
        $accountId = (int) $accountId;
        if ($accountId <= 0) {
            return false;
        }

        try {
            return DB::update('UPDATE accounts
                    SET password_hash = ?, password_reset_token_hash = NULL,
                        password_reset_expires_at = NULL, password_reset_requested_at = NULL,
                        password_reset_request_count = NULL, updated_at = NOW()
                  WHERE account_id = ?', [password_hash((string) $newPassword, PASSWORD_DEFAULT), $accountId]) > 0;
        } catch (Throwable $e) {
            report($e);
            return false;
        }
    }

    /** Ends every signed-in session for an account, so a reset logs others out. */
    public static function revokeAllLoginSessions($accountId): bool
    {
        $accountId = (int) $accountId;
        if ($accountId <= 0) {
            return false;
        }

        try {
            DB::table('login_sessions')->where('account_id', $accountId)->whereNull('revoked_at')
                ->update(['revoked_at' => now()->format('Y-m-d H:i:s')]);
        } catch (Throwable $e) {
            report($e);
            return false;
        }

        return true;
    }

    /** True when this account can sign in with an email address and password. */
    public static function hasPassword($accountId): bool
    {
        $account = static::findRow((int) $accountId);
        return $account !== null && trim((string) ($account['password_hash'] ?? '')) !== '';
    }

    /** Issues a six-digit, one-time verification code and stores only a keyed hash. */
    public function issueEmailVerificationCode(): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        DB::table('accounts')->where('account_id', $this->account_id)->update([
            'email_verification_token_hash' => self::emailVerificationCodeHash($code),
            'email_verification_expires_at' => now()->addMinutes(self::EMAIL_VERIFICATION_CODE_TTL_MINUTES)->format('Y-m-d H:i:s'),
            'email_verification_attempts' => 0,
            'updated_at' => now()->format('Y-m-d H:i:s'),
        ]);

        return $code;
    }

    /** Confirms a valid code, limiting each issued code to five attempts. */
    public static function verifyEmailCode(int $accountId, string $code): bool
    {
        if ($accountId <= 0 || !preg_match('/^\d{6}$/', $code)) return false;

        $account = static::selectRow('SELECT account_id, email_verification_token_hash FROM accounts
            WHERE account_id = ? AND email_verified_at IS NULL
              AND email_verification_token_hash IS NOT NULL
              AND email_verification_expires_at >= NOW()
              AND email_verification_attempts < 5 LIMIT 1', [$accountId]);
        if (!$account) return false;

        $hash = self::emailVerificationCodeHash($code);
        if (!hash_equals((string) $account['email_verification_token_hash'], $hash)) {
            DB::update('UPDATE accounts SET email_verification_attempts = email_verification_attempts + 1, updated_at = NOW()
                WHERE account_id = ? AND email_verification_attempts < 5', [$accountId]);
            return false;
        }

        return DB::update('UPDATE accounts SET email_verified_at = NOW(), email_verification_token_hash = NULL,
                email_verification_expires_at = NULL, email_verification_attempts = 0, updated_at = NOW()
              WHERE account_id = ? AND email_verification_token_hash = ? AND email_verification_expires_at >= NOW()
                AND email_verification_attempts < 5', [$accountId, $hash]) > 0;
    }

    private static function emailVerificationCodeHash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }

    // ---- Account management -----------------------------------------------

    /** Creates an account (names normalised) and records the audit entry. */
    public static function createAccount(array $data): ?self
    {
        foreach (['first_name', 'last_name'] as $field) {
            if (array_key_exists($field, $data)) $data[$field] = PersonName::normalize($data[$field]);
        }

        $now = now()->format('Y-m-d H:i:s');
        $data += ['created_at' => $now, 'updated_at' => $now];
        $result = static::createRow($data);
        if ($result) {
            AuditLog::record($result, 'User Creation', 'User account created for ' . ($result['email'] ?? 'new account') . '.');
        }

        return $result ? static::query()->find($result['account_id']) : null;
    }

    /**
     * Updates the account (names normalised) and writes the same audit trail
     * as the original system: User Update plus Role Change / (De)activation.
     */
    public function updateAccount(array $data): bool
    {
        foreach (['first_name', 'last_name'] as $field) {
            if (array_key_exists($field, $data)) $data[$field] = PersonName::normalize($data[$field]);
        }

        $previousRole = $this->role;
        $previousStatus = $this->status;
        $result = static::updateById($this->account_id, $data);
        if (!$result) {
            return false;
        }

        $this->setRawAttributes($result, true);
        AuditLog::record($result, 'User Update', 'User account updated.');

        if (array_key_exists('role', $data) && $previousRole !== $data['role']) {
            AuditLog::record($result, 'Role Change', 'Role changed from ' . $previousRole . ' to ' . $data['role'] . '.');
        }
        if (array_key_exists('status', $data) && $previousStatus !== $data['status']) {
            $action = $data['status'] === 'active' ? 'User Activation' : 'User Deactivation';
            AuditLog::record($result, $action, 'User status changed from ' . $previousStatus . ' to ' . $data['status'] . '.');
        }

        return true;
    }

    public static function countAllUsers(): int
    {
        return static::countAll();
    }

    public static function countNewUsers($startDate, $endDate): int
    {
        return static::countNew($startDate, $endDate);
    }

    public static function countUsersByStatus($status): int
    {
        return static::countByStatus($status);
    }

    public static function listAccounts(array $filters = []): array
    {
        $group = ($filters['group'] ?? '') === 'complainants' ? 'complainants' : 'staff';
        $roleKey = "LOWER(REPLACE(REPLACE(role, '_', '-'), ' ', '-'))";
        // Students plus the self-registered portal roles created from the login
        // "Create Account" page (employee / private individual) are complainants.
        $complainantRoles = ['student', 'employee', 'private-individual'];
        $placeholders = implode(', ', array_fill(0, count($complainantRoles), '?'));
        $sql = 'SELECT account_id, first_name, last_name, email, role, status, phone_number, address, created_at, updated_at
                FROM accounts
                WHERE ' . ($group === 'complainants' ? "$roleKey IN ($placeholders)" : "$roleKey NOT IN ($placeholders)");
        $params = $complainantRoles;

        if (!empty($filters['search'])) {
            $sql .= ' AND (first_name LIKE ? OR last_name LIKE ? OR email LIKE ?)';
            $like = '%' . $filters['search'] . '%';
            array_push($params, $like, $like, $like);
        }
        if (!empty($filters['role'])) { $sql .= ' AND role = ?'; $params[] = $filters['role']; }
        if (!empty($filters['status'])) { $sql .= ' AND status = ?'; $params[] = $filters['status']; }

        $sql .= ' ORDER BY created_at DESC, account_id DESC';

        try {
            return static::selectRows($sql, $params);
        } catch (Throwable) {
            return [];
        }
    }
}
