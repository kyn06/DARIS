<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountController extends Controller
{
    private const HEAD_ROLES = ['head-of-sdru', 'sdru-head'];

    private const CREATABLE_ROLES = [
        'coordinator' => 'Discipline Coordinator',
        'reformation-coordinator' => 'Reformation Coordinator',
        'sdru-staff' => 'SDRU Staff',
    ];

    public function index(Request $request): View
    {
        $this->authorizeHead($request);
        $filters = $this->filters($request);
        $accounts = User::listAccounts($filters + ['group' => 'staff']);
        $complainants = User::listAccounts($filters + ['group' => 'complainants']);

        return view('accounts.index', [
            'user' => $request->user(),
            'accounts' => $accounts,
            'complainants' => $complainants,
            'respondents' => $this->respondents($filters),
            'isHead' => true,
            'filters' => $filters,
            'roles' => self::CREATABLE_ROLES,
            'summary' => $this->summaryFor(array_merge($accounts, $complainants)),
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $this->authorizeHead($request);
        $filters = $this->filters($request);
        $accounts = User::listAccounts($filters + ['group' => 'staff']);
        $complainants = User::listAccounts($filters + ['group' => 'complainants']);

        return response()->json([
            'success' => true,
            'accounts' => $accounts,
            'complainants' => $complainants,
            'respondents' => $this->respondents($filters),
            'summary' => $this->summaryFor(array_merge($accounts, $complainants)),
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $this->authorizeHead($request);
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('accounts', 'email')],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
            'role' => ['required', Rule::in(array_keys(self::CREATABLE_ROLES))],
        ]);

        $account = User::query()->create([
            'first_name' => $this->normalizeName($validated['first_name']),
            'last_name' => $this->normalizeName($validated['last_name']),
            'email' => strtolower(trim($validated['email'])),
            'password_hash' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'status' => 'active',
        ]);

        AuditLog::record($request->user(), 'User Creation', 'Created ' . self::CREATABLE_ROLES[$validated['role']] . ' account for ' . $account->email . '.');

        return $request->expectsJson()
            ? response()->json(['success' => true, 'message' => 'Account created successfully.', 'account' => $account], 201)
            : redirect()->route('accounts.index')->with('account_message', 'Account created successfully.');
    }

    public function toggleStatus(Request $request): JsonResponse|RedirectResponse
    {
        $this->authorizeHead($request);
        $validated = $request->validate(['account_id' => ['required', 'integer'], 'status' => ['required', Rule::in(['active', 'inactive'])]]);
        $target = User::query()->findOrFail($validated['account_id']);
        abort_if(in_array($this->roleKey($target->role), ['student', 'respondent'], true), 422, 'Only staff accounts can be enabled or disabled here.');
        abort_if((int) $target->account_id === (int) $request->user()->account_id, 422, 'You cannot change the status of your own account.');

        $target->status = $validated['status'];
        $target->save();
        AuditLog::record($request->user(), 'Account Status Update', ucwords(str_replace(['-', '_'], ' ', $target->role)) . ' account ' . $target->email . ' set to ' . $target->status . '.');
        $message = $target->status === 'active' ? 'Account enabled successfully.' : 'Account disabled successfully.';

        if ($request->expectsJson() || $request->input('ajax') === '1') {
            return response()->json(['success' => true, 'message' => $message, 'status' => $target->status,
                'summary' => $this->summaryFor(array_merge(User::listAccounts(['group' => 'staff']), User::listAccounts(['group' => 'complainants'])))]);
        }

        return redirect()->route('accounts.index')->with('account_message', $message);
    }

    public function updateRespondentContact(Request $request): RedirectResponse|JsonResponse
    {
        $this->authorizeHead($request);
        $validated = $request->validate([
            'respondent_id' => ['required', 'integer', 'exists:complaint_respondents,respondent_id'],
            'email' => ['required', 'email', 'max:255'],
            'contact_info' => ['nullable', 'string', 'max:40'],
        ]);
        $respondent = DB::table('complaint_respondents')->where('respondent_id', $validated['respondent_id'])->first();
        abort_unless($respondent, 404);
        $email = strtolower(trim($validated['email']));
        $contact = trim($validated['contact_info'] ?? '');
        $duplicate = User::findByEmailInexact($email);
        abort_if($duplicate && (int) $duplicate->account_id !== (int) ($respondent->account_id ?? 0), 422, 'That email is already used by another account.');

        DB::transaction(function () use ($respondent, $email, $contact) {
            DB::table('complaint_respondents')->where('respondent_id', $respondent->respondent_id)->update(['email' => $email, 'contact_info' => $contact]);
            if ($respondent->account_id) {
                DB::table('accounts')->where('account_id', $respondent->account_id)->update(['email' => $email, 'phone_number' => $contact, 'updated_at' => now()]);
            }
        });

        AuditLog::record($request->user(), 'Respondent Contact Updated', 'Updated contact information for respondent #' . $respondent->respondent_id . '.');
        return $this->respondentUpdateResponse($request, 'Respondent contact information updated.');
    }

    public function updateRespondentProfile(Request $request): RedirectResponse|JsonResponse
    {
        $this->authorizeHead($request);
        $validated = $request->validate([
            'respondent_id' => ['required', 'integer', 'exists:complaint_respondents,respondent_id'],
            'first_name' => ['required', 'string', 'max:100'], 'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'], 'contact_info' => ['nullable', 'string', 'max:40'],
        ]);
        $respondent = DB::table('complaint_respondents')->where('respondent_id', $validated['respondent_id'])->first();
        abort_unless($respondent && $respondent->account_id, 404, 'Respondent record not found.');
        $account = User::query()->findOrFail($respondent->account_id);
        abort_unless($this->roleKey($account->role) === 'respondent', 422, 'Respondent account not found.');
        $email = strtolower(trim($validated['email']));
        $duplicate = User::findByEmailInexact($email);
        abort_if($duplicate && (int) $duplicate->account_id !== (int) $account->account_id, 422, 'That email is already used by another account.');
        $first = $this->normalizeName($validated['first_name']);
        $last = $this->normalizeName($validated['last_name']);
        $contact = trim($validated['contact_info'] ?? '');

        DB::transaction(function () use ($account, $respondent, $email, $first, $last, $contact) {
            $account->first_name = $first;
            $account->last_name = $last;
            $account->email = $email;
            $account->phone_number = $contact;
            $account->save();
            DB::table('complaint_respondents')->where('respondent_id', $respondent->respondent_id)->where('account_id', $account->account_id)
                ->update(['full_name' => $first . ' ' . $last, 'email' => $email, 'contact_info' => $contact]);
        });

        AuditLog::record($request->user(), 'Respondent Profile Updated', 'Updated respondent account ' . $email . '.');
        return $this->respondentUpdateResponse($request, 'Respondent details updated. Case links were preserved.');
    }

    private function respondents(array $filters): array
    {
        return DB::table('accounts as a')->leftJoin('complaint_respondents as r', 'r.account_id', '=', 'a.account_id')
            ->leftJoin('complaints as c', function ($join) {
                $join->on('c.complaint_id', '=', 'r.complaint_id')->where(fn ($q) => $q->whereNull('c.case_source')->orWhere('c.case_source', '<>', 'Legacy'));
            })->whereRaw("LOWER(REPLACE(REPLACE(a.role, '_', '-'), ' ', '-')) = 'respondent'")
            ->when($filters['search'] ?? '', fn ($q, $v) => $q->where(fn ($q) => $q->where('a.first_name', 'like', "%$v%")
                ->orWhere('a.last_name', 'like', "%$v%") ->orWhere('a.email', 'like', "%$v%")
                ->orWhere('a.phone_number', 'like', "%$v%") ->orWhere('c.case_number', 'like', "%$v%")))
            ->groupBy('a.account_id', 'a.first_name', 'a.last_name', 'a.email', 'a.phone_number', 'a.student_number', 'a.college', 'a.course', 'a.status', 'a.created_at')
            ->orderByDesc('a.created_at')->orderByDesc('a.account_id')
            ->select('a.account_id', 'a.first_name', 'a.last_name', 'a.email', 'a.phone_number', 'a.student_number', 'a.college', 'a.course', 'a.status as account_status')
            ->selectRaw('MIN(r.respondent_id) AS respondent_id, MAX(r.respondent_type) AS respondent_type, MAX(r.employee_no) AS employee_no, MAX(r.office_department) AS office_department, MAX(r.affiliation) AS affiliation, GROUP_CONCAT(DISTINCT c.case_number ORDER BY c.case_number SEPARATOR ", ") AS case_numbers')
            ->get()->all();
    }

    private function summaryFor(array $accounts): array
    {
        $active = count(array_filter($accounts, fn ($account) => strtolower((string) (is_array($account) ? $account['status'] : $account->status)) === 'active'));
        return ['total' => count($accounts), 'active' => $active, 'inactive' => count($accounts) - $active];
    }

    private function filters(Request $request): array
    {
        return ['search' => substr(trim((string) $request->query('search', '')), 0, 255),
            'role' => substr(trim((string) $request->query('role', '')), 0, 50),
            'status' => substr(trim((string) $request->query('status', '')), 0, 30)];
    }

    private function authorizeHead(Request $request): void
    {
        abort_unless($request->user() && in_array($this->roleKey($request->user()->role), self::HEAD_ROLES, true), 403, 'Head SDRU account required.');
    }

    private function roleKey($role): string { return strtolower(str_replace(['_', ' '], '-', (string) $role)); }
    private function normalizeName(string $name): string { return trim(preg_replace('/\s+/', ' ', $name)); }

    private function respondentUpdateResponse(Request $request, string $message): RedirectResponse|JsonResponse
    {
        return $request->expectsJson()
            ? response()->json(['success' => true, 'message' => $message])
            : redirect()->route('accounts.index')->with('account_message', $message);
    }
}
