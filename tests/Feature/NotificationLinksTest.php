<?php

namespace Tests\Feature;

use App\Helpers\Colleges;
use App\Helpers\Courses;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Clicking a notification opens its page, for every role, from the dashboard
 * dropdown, the top-bar dropdown on other pages, and the notifications list,
 * including links stored in older formats.
 *
 *   DARIS_MYSQL_TESTS=1 DB_CONNECTION=mysql DB_DATABASE=daris_dev php artisan test --filter=NotificationLinksTest
 */
class NotificationLinksTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        if (!getenv('DARIS_MYSQL_TESTS') || DB::connection()->getDriverName() !== 'mysql' || !in_array(DB::connection()->getDatabaseName(), ['daris_dev', 'daris_dev_enc_test'], true)) {
            $this->markTestSkipped('Set DARIS_MYSQL_TESTS=1 with DB_CONNECTION=mysql DB_DATABASE=daris_dev to run.');
        }
        URL::forceRootUrl('http://localhost');
    }

    private function account(string $role): User
    {
        $college = Colleges::all()[0];

        return User::findOrFail(DB::table('accounts')->insertGetId([
            'first_name' => 'Notify', 'last_name' => ucfirst($role), 'address' => 'Test', 'role' => $role, 'status' => 'active',
            'email' => 'nl-test-' . $role . '-' . bin2hex(random_bytes(3)) . '@example.test', 'gender' => 'Female', 'phone_number' => '09170000000',
            'student_number' => $role === 'student' ? '26-' . random_int(10000, 99999) : null, 'birthday' => '2004-01-01',
            'college' => $role === 'student' ? $college : null, 'course' => $role === 'student' ? Courses::forCollege($college)[0] : null, 'section' => $role === 'student' ? '4-2' : null,
        ]));
    }

    public function test_every_role_reaches_the_notification_page_from_every_notification_list(): void
    {
        $student = $this->account('student');
        $complaintId = DB::table('complaints')->insertGetId(['case_number' => 'NL-' . random_int(10000, 99999), 'complaint_title' => 'Notification link test',
            'submitted_by_account_id' => $student->account_id, 'complainant_name' => 'Notify Student', 'complainant_type' => 'Student',
            'case_classification' => 'Unclassified', 'incident_datetime' => now(), 'incident_location' => 'Library', 'complaint_details' => 'Test',
            'status' => 'Under Investigation', 'submitted_at' => now()]);

        $staffPage = 'cases/show.php?id=' . $complaintId;
        $roles = [
            'head-of-sdru' => [$staffPage, 'web/views/' . $staffPage, 'web/views/complaints/case_details.php?id=' . $complaintId],
            'sdru-staff' => [$staffPage, 'DARIS/' . $staffPage, 'messages/index.php'],
            'coordinator' => [$staffPage, 'web/views/' . $staffPage],
            'reformation-coordinator' => [$staffPage],
            'student' => ['complaints/case_details.php?id=' . $complaintId, 'web/views/messages/index.php'],
            'respondent' => ['notifications/index.php'],
        ];
        foreach ($roles as $role => $links) {
            $user = $role === 'student' ? $student : $this->account($role);
            if ($role === 'coordinator') DB::table('complaints')->where('complaint_id', $complaintId)->update(['assigned_coordinator_account_id' => $user->account_id]);
            if ($role === 'reformation-coordinator') DB::table('complaints')->where('complaint_id', $complaintId)->update(['assigned_reformation_coordinator_account_id' => $user->account_id]);
            $ids = [];
            foreach ($links as $link) {
                $ids[$link] = DB::table('notifications')->insertGetId(['account_id' => $user->account_id, 'type' => 'test', 'title' => 'Link test', 'message' => $link, 'link' => $link, 'is_read' => 0]);
            }

            $this->actingAs($user);
            $dashboard = $this->get(route('dashboard'))->assertOk();
            $other = $this->get(route('notifications.index'))->assertOk(); // a page with the shared top bar
            foreach ($ids as $link => $id) {
                $destination = Notification::destinationUrl(['link' => $link], $user->getAttributes());
                $this->assertStringNotContainsString('web/views/', $destination, "$role: $link");
                $this->assertStringNotContainsString('DARIS/', $destination, "$role: $link");
                $expected = 'href="' . e($destination) . '" data-notification-id="' . $id . '"';
                $dashboard->assertSee($expected, false);
                $other->assertSee('data-notification-id="' . $id . '"', false);
                $other->assertSee('data-destination="' . e($destination) . '"', false);
                // The destination opens for this user (no access error or missing page).
                $this->get(preg_replace('#^https?://[^/]+#', '', $destination))->assertOk();
            }
            $dashboard->assertSee('window.SICMS_NOTIFY', false)->assertSee('data-notification-open', false);

            // Opening a notification marks it read.
            $first = reset($ids);
            $this->postJson(route('api.notifications'), ['notification_action' => 'mark_one', 'notification_id' => $first])->assertOk();
            $this->assertSame(1, (int) DB::table('notifications')->where('notification_id', $first)->value('is_read'));
        }
    }
}
