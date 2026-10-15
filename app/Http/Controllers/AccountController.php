<?php

namespace App\Http\Controllers;

use App\Helpers\GoogleAuth;
use App\Helpers\PersonName;
use App\Helpers\PhoneNumber;
use App\Helpers\Security;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\FieldEncryption;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

/**
 * User management (Head of SDRU): staff directory with create / enable /
 * disable, complainant directory, and respondent contact/profile edits.
 */
class AccountController extends Controller
{
    private const CREATABLE_ROLES = [
        'coordinator' => 'Discipline Coordinator',
        'reformation-coordinator' => 'Reformation Coordinator',
        'sdru-staff' => 'SDRU Staff',
    ];

    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user()->getAttributes();
        $isHead = $this->isHead($user);
        $filters = $this->filters($request->query());

        if ($request->query('ajax') === '1') {
            try {
                $accounts = $isHead ? User::listAccounts(array_merge($filters, ['group' => 'staff'])) : [];
                $complainants = $isHead ? User::listAccounts(array_merge($filters, ['group' => 'complainants'])) : [];

                return response()->json([
                    'success' => true,
                    'accounts' => $accounts,
                    'complainants' => $complainants,
                    'respondents' => $isHead ? $this->respondents($filters) : [],
                    'summary' => $this->summaryFor(array_merge($accounts, $complainants)),
                ]);
            } catch (Throwable) {
                return response()->json(['success' => false, 'message' => 'Unable to load accounts.'], 500);
            }
        }

        $accounts = $isHead ? User::listAccounts(array_merge($filters, ['group' => 'staff'])) : [];
        $complainants = $isHead ? User::listAccounts(array_merge($filters, ['group' => 'complainants'])) : [];
        $visibleTotal = count($accounts) + count($complainants);
        $visibleActive = count(array_filter(array_merge($accounts, $complainants),
            fn ($account) => strtolower((string) ($account['status'] ?? $account['account_status'] ?? 'inactive')) === 'active'));

        return view('accounts.index', [
            'user' => $user,
            'accounts' => $accounts,
            'complainants' => $complainants,
            'respondents' => $isHead ? $this->respondents($filters) : [],
            'isHead' => $isHead,
            'filters' => $filters,
            'roles' => self::CREATABLE_ROLES,
            'message' => session('account_message'),
            'errors' => session('account_errors', []),
            'fieldErrors' => session('account_field_errors', []),
            'old' => session('account_old', []),
            'visibleTotal' => $visibleTotal,
            'visibleActive' => $visibleActive,
            'visibleInactive' => $visibleTotal - $visibleActive,
        ]);
    }

    public function action(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user()->getAttributes();

        return match ((string) $request->input('action', '')) {
            'toggle_status' => $this->toggleStatus($request, $user),
            'update_respondent_contact' => $this->updateRespondentContact($request, $user),
            'update_respondent_profile' => $this->updateRespondentProfile($request, $user),
            '' => $this->store($request, $user),
            default => response()->json(['error' => 'Unknown account action.'], 400),
        };
    }

    private function toggleStatus(Request $request, array $user): JsonResponse|RedirectResponse
    {
        $isAjax = $request->input('ajax') === '1';
        $fail = fn (string $message) => $isAjax
            ? response()->json(['success' => false, 'message' => $message], 422)
            : $this->flashError($message);

        $target = User::findRow((int) $request->input('account_id', 0));
        $targetRole = $target ? Security::normalizeRole($target['role'] ?? '') : '';
        if (!$target || $targetRole === 'student') {
            return $fail('Only staff accounts can be enabled or disabled here.');
        }
        if ((int) $target['account_id'] === (int) $user['account_id']) {
            return $fail('You cannot change the status of your own account.');
        }

        $status = $request->input('status') === 'active' ? 'active' : 'inactive';
        if (!User::updateById((int) $target['account_id'], ['status' => $status, 'updated_at' => now()->format('Y-m-d H:i:s')])) {
            return $fail('Unable to update the account status.');
        }

        AuditLog::record($user, 'Account Status Update',
            ucwords(str_replace(['-', '_'], ' ', (string) $target['role'])) . ' account ' . $target['email'] . ' set to ' . $status . '.');

        $message = $status === 'active' ? 'Account enabled successfully.' : 'Account disabled successfully.';

        if ($isAjax) {
            $all = array_merge(User::listAccounts(['group' => 'staff']), User::listAccounts(['group' => 'complainants']));

            return response()->json(['success' => true, 'message' => $message, 'status' => $status, 'summary' => $this->summaryFor($all)]);
        }

        return redirect()->route('accounts.index')->with('account_message', $message);
    }

    private function updateRespondentContact(Request $request, array $user): RedirectResponse
    {
        $respondentId = (int) $request->input('respondent_id', 0);
        $respondent = $this->respondentById($respondentId);
        if (!$respondent) return $this->flashError('Respondent record not found.');

        $email = strtolower(trim((string) $request->input('email', '')));
        $contact = PhoneNumber::normalize($request->input('contact_info', ''));
        if ($contact === null) return $this->flashError(PhoneNumber::ERROR_MESSAGE);
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) return $this->flashError('Please enter a valid respondent email address.');
        if (!empty($respondent['account_id'])) {
            $existing = User::findByEmailInexact($email);
            if ($existing && (int) $existing['account_id'] !== (int) $respondent['account_id']) return $this->flashError('That email is already used by another account.');
        }

        try {
            DB::transaction(function () use ($email, $contact, $respondentId, $respondent) {
                DB::update('UPDATE complaint_respondents SET email = ?, contact_info = ? WHERE respondent_id = ?',
                    [FieldEncryption::protect($email), FieldEncryption::protect($contact), $respondentId]);
                if (!empty($respondent['account_id'])) {
                    DB::update('UPDATE accounts SET email = ?, phone_number = ?, updated_at = ? WHERE account_id = ?',
                        [$email, $contact, now()->format('Y-m-d H:i:s'), (int) $respondent['account_id']]);
                }
            });
        } catch (Throwable $exception) {
            Log::error('SICMS respondent contact update failed: ' . $exception->getMessage());
            return $this->flashError('Unable to update respondent contact information.');
        }

        $changed = [];
        if ($email !== (string) $respondent['email']) $changed[] = 'email';
        if ($contact !== (string) $respondent['contact_info']) $changed[] = 'contact number';
        AuditLog::record($user, 'Respondent Contact Updated', 'Updated ' . ($changed ? implode(' and ', $changed) : 'contact information') . ' for respondent #' . $respondentId . '.');

        return redirect()->route('accounts.index')->with('account_message', 'Respondent contact information updated.');
    }

    private function updateRespondentProfile(Request $request, array $user): RedirectResponse
    {
        if (!$this->isHead($user)) return $this->flashError('Only the Head of SDRU can edit respondent details.');

        $respondentId = (int) $request->input('respondent_id', 0);
        $respondent = $this->respondentById($respondentId);
        if (!$respondent || empty($respondent['account_id'])) return $this->flashError('Respondent record not found.');
        $account = User::findRow((int) $respondent['account_id']);
        if (!$account || Security::normalizeRole($account['role'] ?? '') !== 'respondent') return $this->flashError('Respondent account not found.');

        $firstName = PersonName::normalize($request->input('first_name', ''));
        $lastName = PersonName::normalize($request->input('last_name', ''));
        $email = strtolower(trim((string) $request->input('email', '')));
        if ($firstName === '' || $lastName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->flashError('Provide a name and valid email address.');
        }
        $existing = User::findByEmailInexact($email);
        if ($existing && (int) $existing['account_id'] !== (int) $account['account_id']) return $this->flashError('That email is already used by another account.');

        $contact = PhoneNumber::normalize($request->input('contact_info', ''));
        if ($contact === null) return $this->flashError(PhoneNumber::ERROR_MESSAGE);

        try {
            DB::transaction(function () use ($firstName, $lastName, $email, $contact, $respondentId, $account) {
                DB::update('UPDATE accounts SET first_name = ?, last_name = ?, email = ?, phone_number = ?, updated_at = ? WHERE account_id = ?',
                    [$firstName, $lastName, $email, $contact, now()->format('Y-m-d H:i:s'), (int) $account['account_id']]);
                DB::update('UPDATE complaint_respondents SET full_name = ?, email = ?, contact_info = ? WHERE respondent_id = ? AND account_id = ?',
                    [FieldEncryption::protect($firstName . ' ' . $lastName), FieldEncryption::protect($email), FieldEncryption::protect($contact), $respondentId, (int) $account['account_id']]);
            });
        } catch (Throwable $exception) {
            Log::error('SICMS respondent profile update failed: ' . $exception->getMessage());
            return $this->flashError('Unable to update respondent details.');
        }

        AuditLog::record($user, 'Respondent Profile Updated', 'Updated respondent account ' . $email . '.');

        return redirect()->route('accounts.index')->with('account_message', 'Respondent details updated. Case links were preserved.');
    }

    private function store(Request $request, array $user): RedirectResponse
    {
        if (!$this->isHead($user)) return $this->flashError('Only the Head SDRU can create staff accounts.');

        $post = $request->except(['csrf_token', '_token']);
        $validation = $this->validateAccount($post);
        if (!empty($validation['errors']) || !empty($validation['fields'])) {
            return redirect()->route('accounts.index')
                ->with('account_errors', $validation['errors'])
                ->with('account_field_errors', $validation['fields'])
                ->with('account_old', $post);
        }

        $now = now()->format('Y-m-d H:i:s');
        $role = trim((string) $post['role']);
        $created = User::createAccount([
            'first_name' => PersonName::normalize($post['first_name']),
            'last_name' => PersonName::normalize($post['last_name']),
            'email' => trim((string) $post['email']),
            'password_hash' => password_hash((string) $post['password'], PASSWORD_DEFAULT),
            'role' => $role,
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        if (!$created) {
            return redirect()->route('accounts.index')->with('account_errors', ['Unable to create account.']);
        }

        AuditLog::record($user, 'User Creation', 'Created ' . self::CREATABLE_ROLES[$role] . ' account for ' . trim((string) $post['email']) . '.');

        return redirect()->route('accounts.index')->with('account_message', 'Account created successfully.');
    }

    private function validateAccount(array $post): array
    {
        $fieldErrors = [];
        $email = strtolower(trim((string) ($post['email'] ?? '')));
        $password = (string) ($post['password'] ?? '');
        $role = trim((string) ($post['role'] ?? ''));

        foreach (['first_name' => 'First name', 'last_name' => 'Last name', 'email' => 'Email', 'password' => 'Temporary password', 'confirm_password' => 'Password confirmation', 'role' => 'Role'] as $key => $label) {
            if (trim((string) ($post[$key] ?? '')) === '') {
                $fieldErrors[$key] = $label . ' is required.';
            }
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $fieldErrors['email'] = 'Please enter a valid email address.';
        }
        if ($email !== '' && !GoogleAuth::isAllowedAccountEmail($email)) {
            $fieldErrors['email'] = GoogleAuth::domainMessage(GoogleAuth::accountDomains());
        }
        if ($password !== (string) ($post['confirm_password'] ?? '')) {
            $fieldErrors['confirm_password'] = 'Passwords do not match.';
        }
        if (!array_key_exists($role, self::CREATABLE_ROLES)) {
            $fieldErrors['role'] = 'Please select a valid role.';
        }
        if ($email !== '' && User::findByEmail($email)) {
            $fieldErrors['email'] = 'An account with that email already exists.';
        }

        return ['errors' => Security::strongPasswordErrors($password), 'fields' => $fieldErrors];
    }

    private function respondents(array $filters): array
    {
        $sql = "SELECT a.account_id, a.first_name, a.last_name, a.email, a.phone_number, a.student_number,
                       a.college, a.course, a.status AS account_status,
                       MIN(r.respondent_id) AS respondent_id, MAX(r.respondent_type) AS respondent_type,
                       MAX(r.employee_no) AS employee_no, MAX(r.office_department) AS office_department,
                       MAX(r.affiliation) AS affiliation,
                       GROUP_CONCAT(DISTINCT c.case_number ORDER BY c.case_number SEPARATOR ', ') AS case_numbers
                FROM accounts a
                LEFT JOIN complaint_respondents r ON r.account_id = a.account_id
                LEFT JOIN complaints c ON c.complaint_id = r.complaint_id AND (c.case_source IS NULL OR c.case_source <> 'Legacy')
                WHERE LOWER(REPLACE(REPLACE(a.role, '_', '-'), ' ', '-')) = 'respondent'";
        $params = [];
        if (!empty($filters['search'])) {
            $sql .= ' AND (a.first_name LIKE ? OR a.last_name LIKE ? OR a.email LIKE ? OR a.phone_number LIKE ? OR c.case_number LIKE ?)';
            $params = array_fill(0, 5, '%' . $filters['search'] . '%');
        }
        $sql .= ' GROUP BY a.account_id ORDER BY a.created_at DESC, a.account_id DESC';

        try {
            return array_map(fn ($row) => (array) $row, DB::select($sql, $params));
        } catch (Throwable) {
            return [];
        }
    }

    private function respondentById(int $respondentId): ?array
    {
        $row = DB::selectOne('SELECT respondent_id, account_id, email, contact_info FROM complaint_respondents WHERE respondent_id = ? LIMIT 1', [$respondentId]);

        return $row ? (array) $row : null;
    }

    private function isHead(array $user): bool
    {
        return in_array(Security::normalizeRole($user['role'] ?? ''), ['head-of-sdru', 'sdru-head'], true);
    }

    private function flashError(string $message): RedirectResponse
    {
        return redirect()->route('accounts.index')->with('account_errors', [$message]);
    }

    private function summaryFor(array $all): array
    {
        $active = count(array_filter($all, fn ($account) => strtolower((string) $account['status']) === 'active'));

        return ['total' => count($all), 'active' => $active, 'inactive' => count($all) - $active];
    }

    private function filters(array $input): array
    {
        return [
            'search' => substr(trim((string) ($input['search'] ?? '')), 0, 255),
            'role' => substr(trim((string) ($input['role'] ?? '')), 0, 50),
            'status' => substr(trim((string) ($input['status'] ?? '')), 0, 30),
        ];
    }
}
