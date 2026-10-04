<?php

namespace Tests\Feature;

use App\Helpers\Security;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Login requires the "I have read and agree to the Privacy Policy" checkbox: never pre-checked,
 * Log In / Google sign-in disabled until it is checked, and enforced on the server for both.
 *
 *   DARIS_MYSQL_TESTS=1 DB_CONNECTION=mysql DB_DATABASE=daris_dev php artisan test --filter=LoginPrivacyAgreementTest
 */
class LoginPrivacyAgreementTest extends TestCase
{
    use DatabaseTransactions;

    private const PASSWORD = 'Correct-Horse-42!';
    private string $email;

    protected function setUp(): void
    {
        parent::setUp();
        if (!getenv('DARIS_MYSQL_TESTS') || DB::connection()->getDriverName() !== 'mysql' || DB::connection()->getDatabaseName() !== 'daris_dev') {
            $this->markTestSkipped('Set DARIS_MYSQL_TESTS=1 with DB_CONNECTION=mysql DB_DATABASE=daris_dev to run.');
        }
        URL::forceRootUrl('http://localhost');
        $this->email = 'lpa-test-' . bin2hex(random_bytes(3)) . '@example.test';
        DB::table('accounts')->insert(['first_name' => 'Login', 'last_name' => 'Tester', 'address' => 'Test', 'role' => 'sdru-staff', 'status' => 'active',
            'email' => $this->email, 'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT), 'gender' => 'Female', 'phone_number' => '09170000000', 'birthday' => '2000-01-01']);
    }

    private function login(array $extra = [])
    {
        $this->get(route('auth.login'));

        return $this->post(route('auth.login'), $extra + ['csrf_token' => Security::csrfToken(), 'email' => $this->email, 'password' => self::PASSWORD]);
    }

    public function test_login_page_shows_an_unchecked_agreement_and_disabled_login(): void
    {
        $html = $this->get(route('auth.login'))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<input type="checkbox" id="privacyAgreement" name="privacy_agreement" value="1" required\s*>/', $html, 'Present, required and not pre-checked.');
        $this->assertStringContainsString('I have read and agree to the', $html);
        $this->assertStringContainsString('<a href="' . route('auth.privacy') . '" target="_blank" rel="noopener">Privacy Policy', $html);
        $this->assertMatchesRegularExpression('/<button type="submit" class="btn-login" id="loginButton" disabled/', $html);
        $this->assertMatchesRegularExpression('/id="googleSignIn" aria-disabled="true"/', $html);
        $this->get(route('auth.privacy'))->assertOk()->assertSee('<h1>Privacy Policy</h1>', false);
    }

    public function test_login_without_the_agreement_is_refused_and_not_counted_as_a_failed_attempt(): void
    {
        foreach (range(1, 6) as $attempt) {
            $this->login()->assertRedirect(route('auth.login'));
            $this->assertSame('Please confirm that you have read and agree to the Privacy Policy before logging in.', session('privacy_error'));
            $this->assertGuest();
            $this->login(['privacy_agreement' => 'on'])->assertRedirect(route('auth.login'));
            $this->assertGuest();
        }
        $this->assertFalse(Security::isLoginLocked($this->email), 'Missing agreement never locks the account.');

        // The error is shown beside the checkbox, the email is kept, and the box is still not pre-checked.
        $this->get(route('auth.login'))->assertSee('id="privacyAgreementError"', false)->assertSee('value="' . $this->email . '"', false)
            ->assertDontSee('name="privacy_agreement" value="1" required checked', false);
    }

    public function test_login_with_the_agreement_keeps_the_existing_authentication_rules(): void
    {
        $this->login(['privacy_agreement' => '1', 'password' => 'wrong-password'])->assertRedirect(route('auth.login'));
        $this->assertSame('Invalid email or password.', session('error'));
        $this->assertGuest();

        $this->login(['privacy_agreement' => '1'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_google_sign_in_also_requires_the_agreement(): void
    {
        $this->get(route('auth.google_signin'))->assertRedirect(route('auth.login'));
        $this->assertSame('Please confirm that you have read and agree to the Privacy Policy before logging in.', session('privacy_error'));

        // With the agreement it continues to Google (or to the existing "not configured" message).
        $response = $this->get(route('auth.google_signin') . '?privacy_agreement=1');
        $this->assertNotSame('Please confirm that you have read and agree to the Privacy Policy before logging in.', session('privacy_error'));
        $this->assertTrue($response->isRedirect());
    }
}
