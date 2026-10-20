<?php

namespace Tests\Feature;

use App\Models\CaseRecord;
use App\Models\ComplaintAccountLink;
use App\Models\User;
use App\Support\FieldEncryption;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Field-encryption validation against an imported copy of the production
 * database (daris_prod_enc_test only; skipped everywhere else). Every test
 * runs inside a rolled-back transaction, and nothing record-specific is
 * printed: page checks are written as status codes and SHA-256 hashes to
 * PROD_SMOKE_OUT so runs before and after encryption can be compared.
 *
 *   DARIS_PROD_COPY_TESTS=1 DB_CONNECTION=mysql DB_DATABASE=daris_prod_enc_test \
 *     PROD_SMOKE_OUT=/path/out.json php vendor/bin/phpunit --filter ProductionCopyEncryptionTest
 */
class ProductionCopyEncryptionTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        if (!getenv('DARIS_PROD_COPY_TESTS') || DB::connection()->getDriverName() !== 'mysql' || DB::connection()->getDatabaseName() !== 'daris_prod_enc_test') {
            $this->markTestSkipped('Set DARIS_PROD_COPY_TESTS=1 with DB_CONNECTION=mysql DB_DATABASE=daris_prod_enc_test to run.');
        }
        config(['mail.default' => 'array']);
        URL::forceRootUrl('http://localhost');
    }

    /** Volatile parts of a page (CSRF tokens, clock, relative times) removed before hashing. */
    private function normalize(string $html): string
    {
        $html = preg_replace('/(name="(?:csrf-token|_token|csrf_token)"\s+(?:content|value)=")[^"]*"/', '$1"', $html);
        $html = preg_replace('/(["\'])[A-Za-z0-9]{40}\1/', '"TOKEN"', $html);
        $html = preg_replace('/id="currentDateTime">[^<]*</', 'id="currentDateTime"><', $html);
        $html = preg_replace('/\b\d+\s+(?:second|minute|hour|day|week|month|year)s?\s+ago\b|\bjust now\b/i', 'AGO', $html);
        // Clock-dependent dates/times and per-request tokens in links (e.g. export links).
        $html = preg_replace([
            '/\b(?:Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)[a-z]*\.? \d{1,2},? \d{4}(?:,? \d{1,2}:\d{2}(?::\d{2})?\s*(?:AM|PM)?)?/i',
            '/\b\d{4}-\d{2}-\d{2}(?:[ T]\d{2}:\d{2}(?::\d{2})?)?\b/',
            '/\b\d{1,2}:\d{2}(?::\d{2})?\s*(?:AM|PM)\b/i',
            '/=[A-Za-z0-9]{40}\b/',
        ], ['DATE', 'DATE', 'TIME', '=TOKEN'], $html);

        return $html;
    }

    public function test_every_account_can_open_its_pages_and_no_ciphertext_is_shown(): void
    {
        $results = [];
        $complaints = DB::table('complaints')->orderBy('complaint_id')->get(['complaint_id', 'case_source']);
        $staffRoles = ['sdru-staff', 'coordinator', 'reformation-coordinator', 'head-of-sdru'];
        $portalRoles = ['student', 'employee', 'private-individual'];

        // Search terms taken from the data itself (never printed): part of a complainant and a respondent name.
        $terms = [];
        foreach (DB::table('complaints')->limit(3)->pluck('complainant_name') as $name) if (mb_strlen((string) $name) >= 4) $terms[] = mb_substr($name, 0, 4);
        foreach (DB::table('complaint_respondents')->where('full_name', '<>', '')->limit(3)->pluck('full_name') as $name) if (mb_strlen((string) $name) >= 4) $terms[] = mb_substr($name, -4);

        foreach (User::query()->where('status', 'active')->orderBy('account_id')->get() as $user) {
            $role = strtolower((string) $user->role);
            $urls = ['/dashboard', '/notifications', '/messages', '/settings', '/hearings', '/reports'];
            if (in_array($role, $staffRoles, true)) {
                array_push($urls, '/cases', '/archived-cases', '/legacy-cases');
                foreach ($terms as $i => $term) $urls[] = '/cases?search=' . rawurlencode($term) . '&_t=' . $i;
                foreach ($complaints as $c) {
                    $urls[] = $c->case_source === 'Legacy' ? '/legacy-cases/show?id=' . $c->complaint_id : '/cases/show/' . $c->complaint_id;
                }
            }
            if ($role === 'head-of-sdru') array_push($urls, '/accounts', '/audit-logs');
            if (in_array($role, $portalRoles, true)) {
                array_push($urls, '/complaints/mine', '/respondent', '/student/cases-involving-me');
                foreach (DB::table('complaints')->where('submitted_by_account_id', $user->account_id)->pluck('complaint_id') as $id) $urls[] = '/complaints/case-details?id=' . $id;
                foreach (DB::table('complaint_respondents')->where('account_id', $user->account_id)->pluck('complaint_id') as $id) $urls[] = '/respondent/case?id=' . $id;
            }

            $this->actingAs($user);
            foreach ($urls as $url) {
                $response = $this->get($url);
                $status = $response->getStatusCode();
                $body = (string) $response->getContent();
                $key = 'account#' . $user->account_id . ' (' . $role . ') ' . preg_replace('/search=[^&]*/', 'search=*', $url);
                $this->assertLessThan(500, $status, $key . ' returned a server error');
                // Boolean checks only: a failing assertion must not print page content.
                $this->assertFalse(str_contains($body, FieldEncryption::PREFIX), $key . ' shows ciphertext');
                $results[$key] = [$status, hash('sha256', $this->normalize($body))];
            }
        }

        if ($out = getenv('PROD_SMOKE_OUT')) {
            file_put_contents($out, json_encode($results, JSON_PRETTY_PRINT));
        }
        $this->assertNotEmpty($results);
    }

    public function test_login_invitation_linking_claim_code_and_chat_work_on_real_records(): void
    {
        $outcome = [];

        // Login with a temporary account (rolled back).
        $email = 'enc-check-' . bin2hex(random_bytes(3)) . '@clsu.edu.ph';
        DB::table('accounts')->insert(['first_name' => 'Enc', 'last_name' => 'Check', 'email' => $email, 'role' => 'student', 'status' => 'active',
            'address' => 'x', 'password_hash' => password_hash('Enc-Check-Pass-2026!', PASSWORD_DEFAULT), 'created_at' => now(), 'updated_at' => now()]);
        $this->post(route('auth.login.submit'), ['email' => $email, 'password' => 'Enc-Check-Pass-2026!'])->assertRedirect(route('dashboard'));
        $outcome['login'] = 'ok';
        auth()->logout();

        // Respondent invitation on a real, unlinked respondent with a recorded email: invite, open, register, link.
        $respondent = DB::table('complaint_respondents as r')->join('complaints as c', 'c.complaint_id', '=', 'r.complaint_id')
            ->whereNull('r.account_id')->whereNotNull('r.email')->where('r.email', '<>', '')
            ->where(fn ($q) => $q->whereNull('c.case_source')->orWhere('c.case_source', '<>', 'Legacy'))
            ->orderBy('r.respondent_id')->first(['r.respondent_id', 'r.complaint_id', 'r.email']);
        if ($respondent) {
            DB::table('accounts')->whereRaw('LOWER(email) = ?', [strtolower(trim($respondent->email))])->delete();
            $token = bin2hex(random_bytes(24));
            $this->assertTrue(CaseRecord::storeRespondentInvitation($respondent->complaint_id, $respondent->respondent_id, $token), 'invitation stored');
            $stored = FieldEncryption::raw(fn () => DB::table('complaint_respondents')->where('respondent_id', $respondent->respondent_id)->value('invitation_email'));
            $outcome['invitation_email_stored'] = FieldEncryption::isEncrypted($stored) ? 'encrypted' : (FieldEncryption::enabled() ? 'PLAINTEXT' : 'plaintext (encryption off)');
            $page = $this->get(route('respondent.activate') . '?token=' . $token)->assertOk()->getContent();
            $this->assertTrue(str_contains((string) $page, e(strtolower(trim($respondent->email)))), 'invitation page shows the decrypted invited email');

            $type = DB::table('complaint_respondents')->where('respondent_id', $respondent->respondent_id)->value('respondent_type');
            $role = ['Employee' => 'employee', 'Private Individual' => 'private-individual'][$type] ?? 'student';
            $profile = $role === 'student' ? [] : ['phone_number' => '09171234567', 'gender' => 'Male', 'address' => 'Test', 'birthday' => '2000-01-01',
                'employee_number' => 'EMP-1001', 'department' => 'Dept', 'position' => 'Pos', 'relationship_to_clsu' => 'Visitor'];
            $this->post(route('respondent.activate'), ['invitation_token' => $token, 'email' => strtolower(trim($respondent->email)), 'first_name' => 'Invited',
                'last_name' => 'Respondent', 'role' => $role, 'password' => 'Invite-Check-Pass-2026!', 'confirm_password' => 'Invite-Check-Pass-2026!'] + $profile)
                ->assertRedirect(route('dashboard'));
            $linked = DB::table('complaint_respondents')->where('respondent_id', $respondent->respondent_id)->first(['account_id', 'invitation_verified_at']);
            $this->assertNotNull($linked->account_id, 'respondent linked to the new account');
            $this->assertNotNull($linked->invitation_verified_at);
            $outcome['invitation_link'] = 'ok';
            $outcome['coordinator_notified'] = DB::table('notifications')->where('type', 'respondent_invitation_accepted')->where('created_at', '>=', now()->subMinute())->exists() ? 'yes' : 'no';
            auth()->logout();
        } else {
            $outcome['invitation_link'] = 'skipped (no unlinked respondent with an email)';
        }

        // Claim code on a real staff-assisted complaint, claimed by an account matching the recorded email.
        $case = DB::table('complaints')->where('case_source', CaseRecord::SOURCE_STAFF_ASSISTED)->whereNull('submitted_by_account_id')
            ->whereNotNull('complainant_email')->where('complainant_email', '<>', '')->orderBy('complaint_id')->first(['complaint_id', 'case_number', 'complainant_email']);
        if ($case) {
            $head = DB::table('accounts')->where('role', 'head-of-sdru')->value('account_id');
            $code = ComplaintAccountLink::issueClaimCode($case->complaint_id, (int) $head);
            DB::table('accounts')->whereRaw('LOWER(email) = ?', [strtolower(trim($case->complainant_email))])->delete();
            $claimant = ['account_id' => DB::table('accounts')->insertGetId(['first_name' => 'Claim', 'last_name' => 'Check', 'email' => strtolower(trim($case->complainant_email)),
                'role' => 'student', 'status' => 'active', 'address' => 'x', 'created_at' => now(), 'updated_at' => now()]), 'email' => strtolower(trim($case->complainant_email))];
            $outcome['claim_code'] = ComplaintAccountLink::claimWithCode($case->case_number, $code, $claimant)['status'];
            $this->assertSame('linked', $outcome['claim_code']);
        } else {
            $outcome['claim_code'] = 'skipped (no unclaimed staff-assisted case with an email)';
        }

        // Chat: send between two real accounts and read the thread back.
        $sender = User::query()->where('role', 'coordinator')->first();
        $receiver = User::query()->where('role', 'student')->first();
        if ($sender && $receiver) {
            $sent = \App\Models\Message::createMessage($sender->account_id, $receiver->account_id, 'Encryption check message');
            $raw = FieldEncryption::raw(fn () => DB::table('case_messages')->where('message_id', $sent['message_id'])->value('message'));
            $outcome['chat_stored'] = FieldEncryption::isEncrypted($raw) ? 'encrypted' : (FieldEncryption::enabled() ? 'PLAINTEXT' : 'plaintext (encryption off)');
            $pair = \App\Models\Message::forPair($receiver->account_id, $sender->account_id);
            $this->assertSame('Encryption check message', end($pair)['message']);
            $outcome['chat_read'] = 'ok';
        }

        if (FieldEncryption::enabled()) {
            $this->assertNotSame('PLAINTEXT', $outcome['invitation_email_stored'] ?? '');
            $this->assertNotSame('PLAINTEXT', $outcome['chat_stored'] ?? '');
        }
        fwrite(STDERR, "\nWORKFLOW OUTCOME " . json_encode($outcome) . "\n");
    }
}
