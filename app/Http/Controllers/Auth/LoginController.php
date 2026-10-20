<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\Security;
use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureTermsAccepted;
use App\Models\AuditLog;
use App\Models\LoginSession;
use App\Models\User;
use App\Support\Chatbot;
use App\Services\SecuritySettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $invitationToken = trim((string) $request->query('invitation', ''));
        if ($invitationToken !== '') $request->session()->put('respondent_invitation_token', $invitationToken);
        $termsRequired = false;
        if ($request->user()) {
            // Signed in but the current Terms/Privacy version is not acknowledged yet: show the blocking modal here.
            $termsRequired = EnsureTermsAccepted::required($request->user()->getAttributes());
            if (!$termsRequired) {
                return redirect()->route('dashboard');
            }
        }

        return view('auth.login', [
            'termsRequired' => $termsRequired,
            'termsUser' => $termsRequired ? $request->user()->getAttributes() : [],
            'termsError' => session('terms_error'),
            // logout redirects here with logged_out=1 so this page can raise the
            // browser-side flag protected pages read on a back/forward restore.
            'justLoggedOut' => $request->query('logged_out') === '1',
            'logoutFlagValue' => json_encode(Security::LOGOUT_FLAG),
            'successMessage' => session('success'),
            'errorMessage' => session('error'),
            'invitationPending' => trim((string) $request->session()->get('respondent_invitation_token', '')) !== '',
            'googleSignInEnabled' => (bool) (SecuritySettings::get()['google_signin_enabled'] ?? false)
                && \App\Helpers\GoogleAuth::isConfigured(),
        ]);
    }

    public function login(Request $request): RedirectResponse|JsonResponse
    {
        // The public help chatbot posts JSON to this same public URL (some
        // shared hosts block requests to nested paths).
        if (str_contains(strtolower((string) $request->header('Content-Type')), 'application/json')) {
            return $this->chatbot($request);
        }

        if ($request->user()) {
            return redirect()->route('dashboard');
        }

        $email = strtolower(trim((string) $request->input('email', '')));
        $password = (string) $request->input('password', '');

        // The Terms of Service / Privacy Notice are acknowledged once after sign-in (EnsureTermsAccepted).
        if (Security::isLoginLocked($email)) {
            return $this->lockedResponse($email);
        }

        $userData = $email !== '' ? User::findByEmail($email) : null;
        if ($userData && password_verify($password, (string) ($userData['password_hash'] ?? ''))) {
            if ($userData['status'] == 'inactive') {
                return redirect()->route('auth.login')->withInput($request->only('email'))
                    ->with('error', 'Your account is deactivated. Please contact the SDRU office.');
            }

            Security::clearLoginAttempts($email);
            User::startSession($userData, 'User logged in successfully.');

            $invitationToken = (string) $request->session()->get('respondent_invitation_token', '');
            if ($invitationToken !== '') {
                return redirect()->to(route('respondent.activate') . '?token=' . urlencode($invitationToken));
            }

            // Back to the page that sent a signed-out user here (e.g. a case link in an email).
            return redirect()->intended(route('dashboard'));
        }

        Security::recordFailedLogin($email);
        if (Security::isLoginLocked($email)) {
            return $this->lockedResponse($email);
        }

        return redirect()->route('auth.login')->withInput($request->only('email'))->with('error', 'Invalid email or password.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user) {
            AuditLog::record($user->getAttributes(), 'User Logout', 'User logged out.');
            // Revoke the server-side record of this session too, so the session
            // list in Settings cannot keep offering a session that is gone.
            LoginSession::revoke($request->session()->getId(), (int) $user->account_id);
        }

        Security::destroySession(false);

        return redirect()->to(route('auth.login') . '?logged_out=1')
            ->header('Clear-Site-Data', '"cache"');
    }

    /** Public registration for non-student portal accounts. */
    public function createAccount(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('dashboard');
        }

        return view('auth.register', [
            'errorMessage' => session('error'),
            'old' => session()->getOldInput(),
            'fieldErrors' => (array) session('register_field_errors', []),
            'invitationPending' => trim((string) $request->session()->get('respondent_invitation_token', '')) !== '',
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        if ($request->user()) return redirect()->route('dashboard');

        $role = trim((string) $request->input('role', ''));
        $allowedRoles = ['employee', 'private-individual'];
        $firstName = \App\Helpers\PersonName::normalize($request->input('first_name', ''));
        $lastName = \App\Helpers\PersonName::normalize($request->input('last_name', ''));
        $email = strtolower(trim((string) $request->input('email', '')));
        $phoneInput = trim((string) $request->input('phone_number', ''));
        $phone = \App\Helpers\PhoneNumber::normalize($phoneInput);
        $gender = trim((string) $request->input('gender', ''));
        $address = trim((string) $request->input('address', ''));
        $birthday = trim((string) $request->input('birthday', ''));
        $employeeNumber = trim((string) $request->input('employee_number', ''));
        $department = trim((string) $request->input('department', ''));
        $position = trim((string) $request->input('position', ''));
        $relationship = trim((string) $request->input('relationship_to_clsu', ''));
        $password = (string) $request->input('password', '');
        // Keyed by field so each message is shown under its own input; the list is also shown as a summary.
        $fieldErrors = [];

        if (!in_array($role, $allowedRoles, true)) $fieldErrors['role'][] = 'Select Employee or Private Individual as your account type.';
        if ($firstName === '' || strlen($firstName) > 100) $fieldErrors['first_name'][] = 'Enter a valid first name (up to 100 characters).';
        if ($lastName === '' || strlen($lastName) > 100) $fieldErrors['last_name'][] = 'Enter a valid last name (up to 100 characters).';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
            $fieldErrors['email'][] = 'Enter a valid email address.';
        } elseif (!in_array(substr(strrchr($email, '@') ?: '', 1), ['clsu.edu.ph', 'clsu2.edu.ph'], true)) {
            $fieldErrors['email'][] = 'Use a @clsu.edu.ph or @clsu2.edu.ph email address.';
        } elseif (User::findByEmailInexact($email)) {
            $fieldErrors['email'][] = 'That email address already has a DARIS account. Sign in instead.';
        }
        if ($phone === null || $phone === '') $fieldErrors['phone_number'][] = \App\Helpers\PhoneNumber::ERROR_MESSAGE;
        if (!\App\Helpers\Sex::isOption($gender)) $fieldErrors['gender'][] = 'Select Male or Female for sex.';
        if ($address === '' || strlen($address) > 1000) $fieldErrors['address'][] = 'Enter your address (up to 1000 characters).';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthday) || $birthday > now()->format('Y-m-d')) $fieldErrors['birthday'][] = 'Enter a valid date of birth that is not in the future.';
        if ($role === 'employee') {
            if ($employeeNumber === '') $fieldErrors['employee_number'][] = 'Enter your employee number (up to 50 characters).';
            elseif (!\App\Helpers\EmployeeNumber::isValid($employeeNumber)) $fieldErrors['employee_number'][] = \App\Helpers\EmployeeNumber::ERROR_MESSAGE;
            if (!\App\Helpers\Affiliations::contains($department)) $fieldErrors['department'][] = \App\Helpers\Affiliations::ERROR;
            elseif (\App\Helpers\Affiliations::needsDepartment($department)) $fieldErrors['department'][] = \App\Helpers\Affiliations::DEPARTMENT_ERROR;
            if ($position === '' || strlen($position) > 255) $fieldErrors['position'][] = 'Enter your position (up to 255 characters).';
        }
        if ($role === 'private-individual' && ($relationship === '' || strlen($relationship) > 255)) $fieldErrors['relationship_to_clsu'][] = 'Enter your relationship to CLSU (up to 255 characters).';
        foreach (Security::strongPasswordErrors($password) as $passwordError) $fieldErrors['password'][] = $passwordError;
        if ($password !== (string) $request->input('confirm_password', '')) $fieldErrors['confirm_password'][] = 'Passwords do not match.';

        if ($fieldErrors) {
            return redirect()->route('auth.create_acc')->withInput($request->except(['password', 'confirm_password']))
                ->with('register_errors', array_values(array_unique(array_merge(...array_values($fieldErrors)))))
                ->with('register_field_errors', $fieldErrors);
        }

        try {
            $account = User::createAccount([
                'first_name' => $firstName, 'last_name' => $lastName, 'email' => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT), 'role' => $role, 'status' => 'active',
                'phone_number' => $phone, 'gender' => $gender, 'address' => $address, 'birthday' => $birthday,
                'employee_number' => $role === 'employee' ? $employeeNumber : null,
                'department' => $role === 'employee' ? $department : null,
                'position' => $role === 'employee' ? $position : null,
                'relationship_to_clsu' => $role === 'private-individual' ? $relationship : null,
            ]);
        } catch (\Throwable $exception) {
            report($exception);
            $account = null;
        }
        if (!$account) return redirect()->route('auth.create_acc')->withInput($request->except(['password', 'confirm_password']))->with('register_errors', ['An account could not be created. The email may already be registered; please sign in or try again.']);

        return redirect()->route('auth.login')->with('success', 'Account created. Sign in with your email and password.');
    }

    private function chatbot(Request $request): JsonResponse
    {
        $message = trim((string) $request->json('message', $request->input('message', '')));
        if ($message === '') {
            return response()->json([
                'success' => true,
                'answer' => 'Please type a question so I can help you.',
                'suggestions' => Chatbot::defaultSuggestions(),
            ]);
        }

        return response()->json(['success' => true] + Chatbot::respond($message));
    }

    private function lockedResponse(string $email): RedirectResponse
    {
        $remainingMinutes = max(1, (int) ceil(Security::loginLockRemaining($email) / 60));

        return redirect()->route('auth.login')
            ->with('error', 'Too many failed login attempts. Please try again in ' . $remainingMinutes . ' minute(s).');
    }
}
