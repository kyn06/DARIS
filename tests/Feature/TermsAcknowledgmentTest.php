<?php

namespace Tests\Feature;

use App\Helpers\Security;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Terms of Service / Privacy Notice: an informational note on the login page (no checkbox), and a blocking
 * modal on the login page after sign-in, stored per account and asked again only for a new version.
 *
 *   DARIS_MYSQL_TESTS=1 DB_CONNECTION=mysql DB_DATABASE=daris_dev php artisan test --filter=TermsAcknowledgmentTest
 */
class TermsAcknowledgmentTest extends TestCase
{
    use DatabaseTransactions;

    protected bool $enforceTermsAcknowledgment = true;

    private const PASSWORD = 'Correct-Horse-42!';
    private string $email;
    private int $accountId;

    protected function setUp(): void
    {
        parent::setUp();
        if (!getenv('DARIS_MYSQL_TESTS') || DB::connection()->getDriverName() !== 'mysql' || !in_array(DB::connection()->getDatabaseName(), ['daris_dev', 'daris_dev_enc_test'], true)) {
            $this->markTestSkipped('Set DARIS_MYSQL_TESTS=1 with DB_CONNECTION=mysql DB_DATABASE=daris_dev to run.');
        }
        URL::forceRootUrl('http://localhost');
        $this->email = 'tos-test-' . bin2hex(random_bytes(3)) . '@example.test';
        $this->accountId = (int) DB::table('accounts')->insertGetId(['first_name' => 'Terms', 'last_name' => 'Tester', 'address' => 'Test', 'role' => 'sdru-staff', 'status' => 'active',
            'email' => $this->email, 'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT), 'gender' => 'Female', 'phone_number' => '09170000000', 'birthday' => '2000-01-01',
            'created_at' => now(), 'updated_at' => now()]);
    }

    private function login(array $extra = [])
    {
        $this->get(route('auth.login'));

        return $this->post(route('auth.login'), $extra + ['csrf_token' => Security::csrfToken(), 'email' => $this->email, 'password' => self::PASSWORD]);
    }

    private function acceptedVersion(): ?string
    {
        return DB::table('accounts')->where('account_id', $this->accountId)->value('terms_accepted_version');
    }

    public function test_login_page_has_an_informational_note_and_no_checkbox(): void
    {
        $html = $this->get(route('auth.login'))->assertOk()->getContent();
        $this->assertStringNotContainsString('type="checkbox"', $html);
        $this->assertStringNotContainsString('privacy_agreement', $html);
        $this->assertStringNotContainsString('terms-modal-backdrop"', $html, 'No modal for guests.');
        $this->assertMatchesRegularExpression('/<button type="submit" class="btn-login" id="loginButton">/', $html, 'Log In is enabled.');
        $this->assertStringContainsString('By continuing, you acknowledge the', $html);
        $this->assertStringContainsString('<a href="' . route('auth.terms') . '">Terms of Service</a>', $html);
        $this->assertStringContainsString('<a href="' . route('auth.privacy') . '?from=login">Privacy Notice</a>', $html);
    }

    public function test_login_keeps_the_existing_authentication_rules(): void
    {
        $this->login(['password' => 'wrong-password'])->assertRedirect(route('auth.login'));
        $this->assertSame('Invalid email or password.', session('error'));
        $this->assertGuest();

        $this->login()->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_first_sign_in_shows_the_blocking_modal_before_the_dashboard(): void
    {
        $this->login();
        $this->get(route('dashboard'))->assertRedirect(route('auth.login'));
        $this->get(route('settings.index'))->assertRedirect(route('auth.login'));
        $this->getJson(route('api.case_status'))->assertStatus(403);

        $html = $this->get(route('auth.login'))->assertOk()->getContent();
        $this->assertStringContainsString('role="dialog" aria-modal="true"', $html);
        $this->assertStringContainsString('Terms &amp; Privacy', $html);
        $this->assertStringContainsString('I have read and agree to the Terms of Service and acknowledge the Privacy Notice.', $html);
        $this->assertMatchesRegularExpression('/id="termsContinue" disabled/', $html, 'Continue starts disabled.');
        // Both documents are read inside the modal, from the same partials as /terms and /privacy.
        $this->assertStringContainsString('id="termsReader"', $html);
        $this->assertStringContainsString('<h2>1. Acceptance of Terms</h2>', $html);
        $this->assertStringContainsString('<h2>1. Introduction</h2>', $html);
        $this->assertStringContainsString('href="' . route('auth.logout') . '"', $html);
        $this->assertStringNotContainsString('id="loginButton"', $html, 'The sign-in form is not shown behind the modal.');
    }

    public function test_continuing_without_the_checkbox_is_refused(): void
    {
        $this->login();
        $this->post(route('terms.acknowledge'), ['csrf_token' => Security::csrfToken()])->assertRedirect(route('auth.login'));
        $this->assertNull($this->acceptedVersion());
        $this->get(route('auth.login'))->assertSee('id="termsAgreementError"', false);
        $this->get(route('dashboard'))->assertRedirect(route('auth.login'));
    }

    public function test_acceptance_is_stored_once_and_returns_to_the_intended_page(): void
    {
        $this->login();
        $this->get(route('settings.index'))->assertRedirect(route('auth.login'));

        $this->post(route('terms.acknowledge'), ['csrf_token' => Security::csrfToken(), 'terms_agreement' => '1'])
            ->assertRedirect(route('settings.index'));
        $this->assertSame(config('daris.terms_version'), $this->acceptedVersion());
        $this->assertNotNull(DB::table('accounts')->where('account_id', $this->accountId)->value('terms_accepted_at'));

        // Not asked again, including on the next sign-in; the login page goes straight to the dashboard.
        $this->get(route('dashboard'))->assertOk();
        $this->get(route('auth.login'))->assertRedirect(route('dashboard'));
        $this->post(route('auth.logout'), ['csrf_token' => Security::csrfToken()]);
        $this->login()->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_a_new_version_is_asked_again(): void
    {
        DB::table('accounts')->where('account_id', $this->accountId)->update(['terms_accepted_version' => '2000-01-01', 'terms_accepted_at' => now()]);
        $this->login();
        $this->get(route('dashboard'))->assertRedirect(route('auth.login'));
        $this->get(route('auth.login'))->assertSee('terms-modal-backdrop"', false);
    }

    public function test_google_signed_in_student_gets_the_same_modal(): void
    {
        // A Google-linked student, signed in the way User::loginWithGoogle() finishes (User::startSession).
        DB::table('accounts')->where('account_id', $this->accountId)->update(['role' => 'student', 'auth_provider' => 'google', 'google_sub' => 'test-sub-' . $this->accountId]);
        $this->get(route('auth.login'));
        User::startSession((array) DB::table('accounts')->where('account_id', $this->accountId)->first(), 'Test Google sign-in.');

        $this->get(route('dashboard'))->assertRedirect(route('auth.login'));
        $this->get(route('auth.login'))->assertSee('terms-modal-backdrop"', false);
        $this->post(route('terms.acknowledge'), ['csrf_token' => Security::csrfToken(), 'terms_agreement' => '1'])->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_google_sign_in_no_longer_needs_the_login_checkbox(): void
    {
        // Continues to Google (or to the existing "not configured" message) without any agreement parameter.
        $response = $this->get(route('auth.google_signin'));
        $this->assertTrue($response->isRedirect());
        $this->assertNull(session('privacy_error'));
    }
}
