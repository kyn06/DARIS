<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\User;
use App\Services\FileUploadService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Chat: a conversation whose connecting case(s) are all Archived is read-only for every role (history kept,
 * other active cases unaffected); profile pictures are shown to the other participants through the
 * authenticated picture URL, never the storage path.
 *
 *   DARIS_MYSQL_TESTS=1 DB_CONNECTION=mysql DB_DATABASE=daris_dev php artisan test --filter=ChatArchiveAvatarTest
 */
class ChatArchiveAvatarTest extends TestCase
{
    use DatabaseTransactions;

    private array $a = [];
    private int $caseId;
    private ?string $pictureFile = null;

    protected function setUp(): void
    {
        parent::setUp();
        if (!getenv('DARIS_MYSQL_TESTS') || DB::connection()->getDriverName() !== 'mysql' || !in_array(DB::connection()->getDatabaseName(), ['daris_dev', 'daris_dev_enc_test'], true)) {
            $this->markTestSkipped('Set DARIS_MYSQL_TESTS=1 with DB_CONNECTION=mysql DB_DATABASE=daris_dev to run.');
        }
        config(['mail.default' => 'array']);
        URL::forceRootUrl('http://localhost');
        foreach (['head' => 'head-of-sdru', 'coordinator' => 'coordinator', 'other_coordinator' => 'coordinator', 'student' => 'student', 'other_student' => 'student'] as $key => $role) {
            $this->a[$key] = User::findOrFail(DB::table('accounts')->insertGetId([
                'first_name' => 'Chat', 'last_name' => ucfirst(str_replace('_', '', $key)), 'address' => 'Test', 'role' => $role, 'status' => 'active',
                'email' => 'chat-test-' . $key . '-' . bin2hex(random_bytes(3)) . '@example.test', 'gender' => 'Female', 'phone_number' => '09170000000', 'birthday' => '2004-01-01',
            ]));
        }
        $this->caseId = $this->makeCase('student', 'coordinator', 'Reformation Completed');
        $this->makeCase('other_student', 'coordinator', 'Under Investigation');
    }

    protected function tearDown(): void
    {
        if ($this->pictureFile && is_file($this->pictureFile)) {
            unlink($this->pictureFile);
        }
        parent::tearDown();
    }

    private function makeCase(string $complainant, string $coordinator, string $status): int
    {
        return DB::table('complaints')->insertGetId(['case_number' => 'CHAT-' . random_int(10000, 99999), 'complaint_title' => 'Chat test',
            'submitted_by_account_id' => $this->a[$complainant]->account_id, 'complainant_name' => 'Chat ' . $complainant, 'complainant_type' => 'Student',
            'case_classification' => 'Minor Offense', 'incident_datetime' => now()->subDays(9), 'incident_location' => 'Library', 'complaint_details' => 'Test',
            'status' => $status, 'submitted_at' => now()->subDays(9), 'assigned_coordinator_account_id' => $this->a[$coordinator]->account_id]);
    }

    private function send(string $from, string $to, string $text)
    {
        return $this->actingAs($this->a[$from])->post(route('messages.send'), ['ajax' => '1', 'receiver_account_id' => $this->a[$to]->account_id, 'message' => $text]);
    }

    private function conversation(string $viewer, string $peer)
    {
        return $this->actingAs($this->a[$viewer])->getJson(route('messages.index') . '?ajax=conversation&conversation_id=' . $this->a[$peer]->account_id);
    }

    private function pairCount(string $x, string $y): int
    {
        return count(Message::forPair($this->a[$x]->account_id, $this->a[$y]->account_id));
    }

    public function test_unread_message_counts_are_user_scoped_and_clear_when_a_thread_is_read(): void
    {
        $this->send('student', 'coordinator', 'Unread counter test.')->assertOk()->assertJson(['success' => true]);

        $this->actingAs($this->a['coordinator'])
            ->getJson(route('messages.index') . '?ajax=unread')
            ->assertOk()
            ->assertJsonPath('unread_count', 1);
        $this->actingAs($this->a['student'])
            ->getJson(route('messages.index') . '?ajax=unread')
            ->assertOk()
            ->assertJsonPath('unread_count', 0);

        $conversation = $this->conversation('coordinator', 'student')->assertOk();
        $thread = collect($conversation->json('conversations'))->firstWhere('counterpart_account_id', $this->a['student']->account_id);
        $this->assertSame(0, (int) $thread['unread_total']);
        $this->actingAs($this->a['coordinator'])
            ->getJson(route('messages.index') . '?ajax=unread')
            ->assertOk()
            ->assertJsonPath('unread_count', 0);
    }

    public function test_an_archived_case_makes_its_conversation_read_only_for_every_role(): void
    {
        // Reformation Completed (before the automatic archive): chat works both ways.
        $this->send('student', 'coordinator', 'Hello, any update?')->assertOk()->assertJson(['success' => true]);
        $this->send('coordinator', 'student', 'Your reformation is completed.')->assertOk()->assertJson(['success' => true]);
        $this->conversation('student', 'coordinator')->assertOk()->assertJsonPath('conversation.readOnly', false);

        DB::table('complaints')->where('complaint_id', $this->caseId)->update(['status' => 'Archived']);

        // Every role is refused by the server; nothing is stored.
        foreach ([['student', 'coordinator'], ['coordinator', 'student'], ['head', 'student'], ['student', 'head']] as [$from, $to]) {
            $before = $this->pairCount($from, $to);
            $this->send($from, $to, 'One more thing')->assertStatus(403)
                ->assertJson(['success' => false, 'readOnly' => true, 'message' => Message::ARCHIVED_READ_ONLY_MESSAGE]);
            $this->assertSame($before, $this->pairCount($from, $to), "$from -> $to");
        }

        // History stays readable; the page shows the notice instead of a usable composer.
        $this->conversation('student', 'coordinator')->assertOk()->assertJsonPath('conversation.readOnly', true)->assertJsonCount(2, 'conversation.messages');
        $this->actingAs($this->a['coordinator'])->get(route('messages.index') . '?conversation_id=' . $this->a['student']->account_id)->assertOk()
            ->assertSee(Message::ARCHIVED_READ_ONLY_MESSAGE)->assertSee('let selectedReadOnly = true;', false);

        // Other conversations are unaffected: the same coordinator with a student on an active case, and staff to staff.
        $this->send('coordinator', 'other_student', 'Hearing next week.')->assertOk()->assertJson(['success' => true]);
        $this->send('head', 'coordinator', 'Staff note.')->assertOk()->assertJson(['success' => true]);
        $this->conversation('coordinator', 'other_student')->assertJsonPath('conversation.readOnly', false);

        // The student files another (active) case handled by someone else: the Head can reach them again,
        // but the thread with the coordinator of the archived case stays read-only.
        $this->makeCase('student', 'other_coordinator', 'Under Investigation');
        $this->send('head', 'student', 'About your new complaint.')->assertOk()->assertJson(['success' => true]);
        $this->send('coordinator', 'student', 'Still there?')->assertStatus(403);

        // Unarchiving reopens it.
        DB::table('complaints')->where('complaint_id', $this->caseId)->update(['status' => 'Reformation Completed']);
        $this->send('coordinator', 'student', 'Case reopened for follow-up.')->assertOk()->assertJson(['success' => true]);
    }

    public function test_other_participants_see_the_saved_profile_picture_without_the_storage_path(): void
    {
        $stored = 'pic_' . $this->a['coordinator']->account_id . '_test.jpg';
        $this->pictureFile = FileUploadService::storagePath('storage/profile_pics/' . $stored);
        if (!is_dir(dirname($this->pictureFile))) mkdir(dirname($this->pictureFile), 0775, true);
        // A minimal 1x1 JPEG (GD is not required).
        file_put_contents($this->pictureFile, base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA='));
        DB::table('accounts')->where('account_id', $this->a['coordinator']->account_id)->update(['profile_pic' => 'storage/profile_pics/' . $stored]);
        $this->send('coordinator', 'student', 'Hi!')->assertOk();

        $expected = route('settings.profile_pic', ['id' => $this->a['coordinator']->account_id]);
        $json = $this->conversation('student', 'coordinator')->assertOk();
        $this->assertStringStartsWith($expected, (string) $json->json('conversation.recipient.avatar_url'));
        $thread = collect($json->json('conversations'))->firstWhere('counterpart_account_id', $this->a['coordinator']->account_id);
        $this->assertStringStartsWith($expected, (string) $thread['counterpart_avatar_url']);
        $this->assertStringNotContainsString('storage/profile_pics', $json->getContent(), 'The storage path is never sent.');

        // The page renders the picture for the other participant; someone without one keeps initials.
        $this->actingAs($this->a['student'])->get(route('messages.index') . '?conversation_id=' . $this->a['coordinator']->account_id)->assertOk()
            ->assertSee('class="avatar has-photo"', false)->assertDontSee('storage/profile_pics');
        $this->assertNull($this->conversation('coordinator', 'student')->json('conversation.recipient.avatar_url'));

        // The picture itself loads for a signed-in participant, and not for a guest.
        $url = (string) $json->json('conversation.recipient.avatar_url');
        $this->actingAs($this->a['student'])->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        auth()->logout();
        $this->assertNotSame(200, $this->get($url)->status());
    }
}
