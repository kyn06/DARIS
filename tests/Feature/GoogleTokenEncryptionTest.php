<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\FieldEncryptionMigrator;
use App\Services\GoogleCalendarService;
use App\Services\GoogleDriveService;
use App\Services\UserGoogleMailer;
use App\Support\FieldEncryption;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Google refresh tokens are encrypted at rest (user_google_connections and the
 * office token row in system_settings) while Calendar, Meet, Gmail and Drive
 * keep working. The fake token endpoint accepts only the real plaintext
 * tokens, so any integration that sent ciphertext to Google would fail here.
 *
 *   DARIS_MYSQL_TESTS=1 DB_CONNECTION=mysql DB_DATABASE=daris_dev_enc_test DARIS_FIELD_ENCRYPTION=true php artisan test --filter=GoogleTokenEncryptionTest
 */
class GoogleTokenEncryptionTest extends TestCase
{
    use DatabaseTransactions;

    private User $coordinator;
    private User $staff;
    private array $validRefreshTokens = ['rt-personal-real', 'rt-office-real', 'rt-legacy-plain'];
    private array $sentRefreshTokens = [];
    private array $bearers = [];

    protected function setUp(): void
    {
        parent::setUp();
        if (!getenv('DARIS_MYSQL_TESTS') || DB::connection()->getDriverName() !== 'mysql' || !in_array(DB::connection()->getDatabaseName(), ['daris_dev', 'daris_dev_enc_test'], true)) {
            $this->markTestSkipped('Set DARIS_MYSQL_TESTS=1 with DB_CONNECTION=mysql DB_DATABASE=daris_dev_enc_test to run.');
        }
        if (!FieldEncryption::enabled()) {
            $this->markTestSkipped('Run with DARIS_FIELD_ENCRYPTION=true (and the widening migrations applied).');
        }
        config(['services.google.client_id' => 'test-client.apps.googleusercontent.com', 'services.google.client_secret' => 'test-secret']);
        (new \ReflectionProperty(\App\Helpers\GoogleAuth::class, 'config'))->setValue(null, null);
        DB::table('system_settings')->whereIn('setting_key', ['google_calendar_refresh_token', 'google_calendar_email', 'google_calendar_connected_by_account_id'])->delete();

        $make = fn (string $key, string $role) => User::findOrFail(DB::table('accounts')->insertGetId([
            'first_name' => 'Token', 'last_name' => ucfirst($key), 'address' => 'Test', 'role' => $role, 'status' => 'active',
            'email' => 'token-test-' . $key . '-' . bin2hex(random_bytes(3)) . '@clsu.edu.ph',
        ]));
        $this->coordinator = $make('coord', 'coordinator');
        $this->staff = $make('staff', 'sdru-staff');

        Http::fake(function (HttpRequest $request) {
            $url = $request->url();
            if (str_contains($url, 'oauth2.googleapis.com/token')) {
                if (($request['grant_type'] ?? '') === 'authorization_code') {
                    return Http::response(['refresh_token' => 'rt-office-real', 'access_token' => 'at-from-code']);
                }
                $token = (string) ($request['refresh_token'] ?? '');
                $this->sentRefreshTokens[] = $token;
                return in_array($token, $this->validRefreshTokens, true)
                    ? Http::response(['access_token' => 'at-' . $token, 'expires_in' => 3600])
                    : Http::response(['error' => 'invalid_grant'], 400);
            }
            $this->bearers[] = trim(str_replace('Bearer', '', (string) ($request->header('Authorization')[0] ?? '')));
            if (str_contains($url, 'userinfo')) return Http::response(['email' => 'sdru.office.test@clsu.edu.ph']);
            if (str_contains($url, 'gmail.googleapis.com')) return Http::response(['id' => 'gmail-1']);
            if (str_contains($url, '/calendars/')) return Http::response(['id' => 'event-1', 'hangoutLink' => 'https://meet.google.com/abc-defg-hij']);
            if (str_contains($url, '/drive/v3/files')) return Http::response(['files' => [['id' => 'folder-1']]]);

            return Http::response([], 404);
        });
    }

    private function rawToken(int $accountId): ?string
    {
        return FieldEncryption::raw(fn () => DB::table('user_google_connections')->where('account_id', $accountId)->value('refresh_token'));
    }

    private function rawSetting(string $key): ?string
    {
        return FieldEncryption::raw(fn () => DB::table('system_settings')->where('setting_key', $key)->value('setting_value'));
    }

    public function test_personal_token_is_stored_encrypted_and_calendar_meet_gmail_and_drive_use_the_real_token(): void
    {
        $calendar = GoogleCalendarService::instance();
        $this->assertTrue($calendar->userConnect($this->coordinator->account_id, 'rt-personal-real', 'coord.google@clsu.edu.ph', 'sub-coord-' . bin2hex(random_bytes(3))));

        $stored = $this->rawToken($this->coordinator->account_id);
        $this->assertTrue(FieldEncryption::isEncrypted($stored), 'The refresh token is encrypted in the database.');
        $this->assertStringNotContainsString('rt-personal-real', (string) $stored);
        $this->assertSame('rt-personal-real', $calendar->userConnectionRow($this->coordinator->account_id)['refresh_token'], 'Readers get the real token.');
        $this->assertTrue($calendar->userConnected($this->coordinator->account_id));

        // Calendar + Meet: the event is created with an access token obtained from the real refresh token.
        $calendar->forAccount($this->coordinator->account_id);
        $event = $calendar->createEvent(['hearing_datetime' => now()->addDays(3)->format('Y-m-d H:i:s'), 'case_number' => 'TOK-1', 'venue' => 'SDRU Office', 'hearing_type' => 'Initial'], true);
        $this->assertNotEmpty($event, 'Calendar event (with Meet) was created.');
        $this->assertContains('at-rt-personal-real', $this->bearers);

        // Gmail
        $sent = UserGoogleMailer::instance()->sendFromUser($this->coordinator->account_id, 'someone@example.test', 'Subject', '<p>Body</p>');
        $this->assertTrue($sent['sent'] ?? false, json_encode($sent));

        // Drive
        $this->assertTrue(GoogleDriveService::forOwner($this->coordinator->account_id, GoogleDriveService::CONNECTION_PERSONAL)->isAvailable());

        $this->assertNotEmpty($this->sentRefreshTokens);
        $this->assertSame(['rt-personal-real'], array_values(array_unique($this->sentRefreshTokens)), 'Google only ever received the plaintext token.');
    }

    public function test_office_connection_from_the_oauth_callback_encrypts_only_the_token_row(): void
    {
        $result = GoogleCalendarService::instance()->handleCallback('auth-code-123');
        $this->assertTrue($result['success'] ?? false, json_encode($result));
        GoogleCalendarService::instance()->recordOfficeConnector($this->staff->account_id);

        $this->assertTrue(FieldEncryption::isEncrypted($this->rawSetting('google_calendar_refresh_token')), 'Office token encrypted.');
        $this->assertSame('sdru.office.test@clsu.edu.ph', $this->rawSetting('google_calendar_email'), 'Other settings stay as they are.');
        $this->assertSame((string) $this->staff->account_id, $this->rawSetting('google_calendar_connected_by_account_id'));

        $calendar = GoogleCalendarService::instance();
        $this->assertTrue($calendar->isConnected());
        $this->assertSame((int) $this->staff->account_id, $calendar->officeConnectorAccountId());
        $this->assertSame('at-rt-office-real', $calendar->accessTokenFor(0), 'Calendar uses the decrypted office token.');
        $this->assertTrue(GoogleDriveService::forOwner($this->staff->account_id, GoogleDriveService::CONNECTION_OFFICE)->isAvailable(), 'Drive uses it too.');
        $this->assertSame(['rt-office-real'], array_values(array_unique($this->sentRefreshTokens)));

        $calendar->disconnect();
        $this->assertNull($this->rawSetting('google_calendar_refresh_token'));
        $this->assertNull($calendar->officeConnectorAccountId());
    }

    public function test_existing_plaintext_tokens_keep_working_and_the_migration_encrypts_and_restores_them(): void
    {
        // Tokens saved before encryption (plaintext), written directly.
        DB::table('user_google_connections')->insert(['account_id' => $this->coordinator->account_id, 'refresh_token' => 'rt-legacy-plain',
            'email' => 'legacy.google@clsu.edu.ph', 'sub' => 'sub-legacy-' . bin2hex(random_bytes(3)), 'created_at' => now(), 'updated_at' => now()]);
        DB::insert('INSERT INTO system_settings (setting_key, setting_value, updated_at) VALUES (?, ?, NOW())', ['google_calendar_refresh_token', 'rt-office-real']);
        DB::insert('INSERT INTO system_settings (setting_key, setting_value, updated_at) VALUES (?, ?, NOW())', ['google_calendar_email', 'office.plain@clsu.edu.ph']);

        $this->assertSame('at-rt-legacy-plain', GoogleCalendarService::instance()->accessTokenFor($this->coordinator->account_id), 'Plaintext token still works before migration.');

        $migrator = new FieldEncryptionMigrator();
        $migrator->run();
        $this->assertTrue(FieldEncryption::isEncrypted($this->rawToken($this->coordinator->account_id)));
        $this->assertTrue(FieldEncryption::isEncrypted($this->rawSetting('google_calendar_refresh_token')));
        $this->assertSame('office.plain@clsu.edu.ph', $this->rawSetting('google_calendar_email'), 'Only the token row is encrypted.');
        $status = $migrator->status();
        $this->assertSame(0, $status['user_google_connections.refresh_token']['plaintext']);
        $this->assertSame(0, $status['system_settings.setting_value (google_calendar_refresh_token)']['plaintext']);

        $this->sentRefreshTokens = [];
        $this->assertSame('at-rt-legacy-plain', GoogleCalendarService::instance()->accessTokenFor($this->coordinator->account_id));
        $this->assertSame('at-rt-office-real', GoogleCalendarService::instance()->accessTokenFor(0));
        $this->assertSame(['rt-legacy-plain', 'rt-office-real'], $this->sentRefreshTokens, 'Migrated tokens decrypt to the originals.');

        // Running again changes nothing; decrypting restores the exact plaintext.
        $this->assertSame(0, array_sum($migrator->run()));
        $migrator->run(true);
        $this->assertSame('rt-legacy-plain', $this->rawToken($this->coordinator->account_id));
        $this->assertSame('rt-office-real', $this->rawSetting('google_calendar_refresh_token'));
    }
}
