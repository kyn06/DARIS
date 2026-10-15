<?php

namespace Tests\Feature;

use App\Helpers\Colleges;
use App\Helpers\Courses;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Student Settings (Birthday under Personal Information, flexible Year & Section)
 * and the Submit Complaint form taking the student complainant's own details
 * from Settings, read-only and enforced on the server.
 *
 *   DARIS_MYSQL_TESTS=1 DB_CONNECTION=mysql DB_DATABASE=daris_dev php artisan test --filter=StudentProfileComplaintTest
 */
class StudentProfileComplaintTest extends TestCase
{
    use DatabaseTransactions;

    private User $student;
    private string $college;
    private string $course;
    private string $otherCollege;
    private string $otherCourse;

    protected function setUp(): void
    {
        parent::setUp();
        if (!getenv('DARIS_MYSQL_TESTS') || DB::connection()->getDriverName() !== 'mysql' || !in_array(DB::connection()->getDatabaseName(), ['daris_dev', 'daris_dev_enc_test'], true)) {
            $this->markTestSkipped('Set DARIS_MYSQL_TESTS=1 with DB_CONNECTION=mysql DB_DATABASE=daris_dev to run.');
        }
        config(['mail.default' => 'array']);
        URL::forceRootUrl('http://localhost');
        [$this->college, $this->otherCollege] = [Colleges::all()[0], Colleges::all()[1]];
        $this->course = Courses::forCollege($this->college)[0];
        $this->otherCourse = Courses::forCollege($this->otherCollege)[0];
        $id = DB::table('accounts')->insertGetId([
            'first_name' => 'Sofia', 'last_name' => 'Settings', 'address' => 'Science City of Muñoz', 'role' => 'student', 'status' => 'active',
            'email' => 'sp-test-' . bin2hex(random_bytes(3)) . '@example.test', 'gender' => 'Female', 'phone_number' => '09171234567',
            'student_number' => '26-55555', 'college' => $this->college, 'course' => $this->course, 'section' => '4-BSIT2',
            'birthday' => date('Y-m-d', strtotime('-20 years -10 days')),
        ]);
        $this->student = User::findOrFail($id);
    }

    private function settingsPayload(array $overrides = []): array
    {
        return array_replace([
            'action' => 'update_profile', 'first_name' => 'Sofia', 'last_name' => 'Settings', 'phone_number' => '09171234567', 'gender' => 'Female',
            'address' => 'Science City of Muñoz', 'student_number' => '26-55555', 'college' => $this->college, 'course' => $this->course,
            'section' => '4-BSIT2', 'birthday' => $this->student->birthday,
        ], $overrides);
    }

    private function complaintPayload(array $overrides = []): array
    {
        return array_replace([
            'submission_token' => session('complaint_submission_token'), 'complainant_type' => 'Student',
            'incident_datetime' => date('Y-m-d', strtotime('-1 day')) . 'T09:00', 'incident_location' => 'Library', 'complaint_details' => 'Profile lock test.',
            'respondent_identity' => ['n1' => 'known'], 'respondent_type' => ['n1' => 'Student'], 'respondent_name' => ['n1' => 'Rafael Respondent'],
            'respondent_student_no' => ['n1' => '26-99999'], 'respondent_college' => ['n1' => $this->otherCollege], 'respondent_course' => ['n1' => $this->otherCourse],
            'respondent_section' => ['n1' => '2-b'], 'witness_mode' => 'none', 'has_evidence' => 'no',
        ], $overrides);
    }

    private function latestComplaint(): array
    {
        return (array) DB::table('complaints')->where('submitted_by_account_id', $this->student->account_id)->orderByDesc('complaint_id')->first();
    }

    public function test_settings_lists_birthday_under_personal_information_and_accepts_flexible_sections(): void
    {
        $page = $this->actingAs($this->student)->get(route('settings.index'))->assertOk()->getContent();
        $personal = strpos($page, 'Personal Information');
        $birthday = strpos($page, 'id="birthday"');
        $studentInfo = strpos($page, 'Student Information');
        $this->assertTrue($personal < $birthday && $birthday < $studentInfo, 'Birthday sits in Personal Information, before Student Information.');
        $this->assertStringContainsString('value="4-BSIT2"', $page, 'The saved Year & Section is shown as saved.');

        foreach (['41' => '4-1', '4a' => '4-A', '4 bsit2' => '4-BSIT2', 'bsit 42' => 'BSIT 4-2', '6-1' => '6-1'] as $typed => $saved) {
            $this->post(route('settings.index'), $this->settingsPayload(['section' => $typed]));
            $this->assertSame($saved, DB::table('accounts')->where('account_id', $this->student->account_id)->value('section'), $typed);
        }
        foreach (['7-1', '12-1', '4', 'A-1'] as $typed) {
            $this->post(route('settings.index'), $this->settingsPayload(['section' => $typed]));
            $this->assertSame('6-1', DB::table('accounts')->where('account_id', $this->student->account_id)->value('section'), "$typed is refused and the saved value kept");
        }

        // A value saved before these rules is shown unchanged (not rewritten) until the student changes it.
        DB::table('accounts')->where('account_id', $this->student->account_id)->update(['section' => 'Section A-1']);
        $this->get(route('settings.index'))->assertOk()->assertSee('value="Section A-1"', false);
    }

    public function test_complaint_form_shows_the_saved_details_read_only_with_a_settings_link(): void
    {
        // An older draft with different complainant details does not override Settings.
        DB::table('complaint_drafts')->insert(['account_id' => $this->student->account_id, 'version' => 1, 'submission_token' => 'x',
            'payload' => json_encode(['complainant_type' => 'Student', 'complainant_student_no' => '99-00000', 'complainant_section' => '1-1', 'complaint_details' => 'Kept draft text'])]);
        $page = $this->actingAs($this->student)->get(route('complaints.create') . '?draft=continue')->assertOk();
        $page->assertSee('Your details below come from your Settings')->assertSee('Update in Settings')
            ->assertSee('href="' . route('settings.index') . '" data-settings-link', false)
            ->assertSee('value="26-55555"', false)->assertDontSee('value="99-00000"', false)
            ->assertSee('value="4-BSIT2"', false)->assertSee('"complainant_age":"20"', false)
            ->assertSee('Kept draft text');
    }

    public function test_server_uses_saved_details_even_when_the_request_is_modified(): void
    {
        $this->actingAs($this->student)->get(route('complaints.create'))->assertOk();
        $this->post(route('complaints.create'), $this->complaintPayload([
            'complainant_name' => 'Someone Else', 'complainant_gender' => 'Male', 'complainant_age' => '45', 'complainant_student_no' => '11-11111',
            'complainant_email' => 'spoof@example.test', 'complainant_contact' => '09998887777', 'complainant_college' => $this->otherCollege,
            'complainant_course' => $this->otherCourse, 'complainant_section' => '1-1', 'complainant_course_year' => 'Fake | 1-1',
        ]))->assertRedirect(route('complaints.create'));
        $this->assertStringContainsString('Case Number', (string) session('complaint_success'), json_encode(session('complaint_errors')) . json_encode(session('complaint_field_errors')));

        $case = $this->latestComplaint();
        $this->assertSame(['Sofia Settings', 'Female', 20, '26-55555', $this->student->email, '09171234567', $this->college, $this->course, '4-BSIT2', 'Fourth Year'],
            [$case['complainant_name'], $case['complainant_gender'], (int) $case['complainant_age'], $case['complainant_student_no'], $case['complainant_email'],
                $case['complainant_contact'], $case['complainant_college'], $case['complainant_course'], $case['complainant_section'], $case['complainant_year_level']]);

        // Respondent details stay exactly as entered.
        $respondent = (array) DB::table('complaint_respondents')->where('complaint_id', $case['complaint_id'])->first();
        $this->assertSame(['Rafael Respondent', '26-99999', $this->otherCollege, $this->otherCourse . ' | 2-B'],
            [$respondent['full_name'], $respondent['student_no'], $respondent['college'], $respondent['course_year']]);
    }

    public function test_updated_settings_are_used_next_time_and_missing_details_point_to_settings(): void
    {
        $this->actingAs($this->student)->post(route('settings.index'), $this->settingsPayload(['section' => '3a', 'phone_number' => '09181112222', 'college' => $this->otherCollege, 'course' => $this->otherCourse]));
        $this->get(route('complaints.create'))->assertOk()->assertSee('value="3-A"', false)->assertSee('value="09181112222"', false);
        $this->post(route('complaints.create'), $this->complaintPayload());
        $case = $this->latestComplaint();
        $this->assertSame(['3-A', '09181112222', $this->otherCollege, $this->otherCourse], [$case['complainant_section'], $case['complainant_contact'], $case['complainant_college'], $case['complainant_course']]);

        // A detail missing from Settings cannot be filled in on the complaint form.
        DB::table('accounts')->where('account_id', $this->student->account_id)->update(['phone_number' => '']);
        // (Real requests reload the account; the test client keeps the same user object, so refresh it.)
        $this->actingAs($this->student->fresh());
        $this->get(route('complaints.create'))->assertOk()->assertSee('Missing in Settings: Phone number');
        $this->post(route('complaints.create'), $this->complaintPayload(['complainant_contact' => '09171234567', 'complaint_details' => 'Second attempt']));
        $this->assertStringContainsString('Your Phone number is missing in Settings', implode(' ', (array) session('complaint_errors')));
        $this->assertStringContainsString('Update it in Settings.', implode(' ', (array) session('complaint_field_errors')));
        // complaint_details is encrypted at rest, so it is compared after decryption.
        $this->assertSame(0, DB::table('complaints')->get()->filter(fn ($row) => $row->complaint_details === 'Second attempt')->count());
    }

    public function test_the_complainant_role_follows_the_account_not_the_request(): void
    {
        // A student account cannot file as another category: the complainant role comes
        // from the signed-in account, and the saved details are used as they are.
        $this->actingAs($this->student)->get(route('complaints.create'))->assertOk();
        $this->post(route('complaints.create'), $this->complaintPayload(['complainant_type' => 'Private Individual', 'complainant_name' => 'Pedro Parent',
            'complainant_age' => '48', 'complainant_contact' => '09175556666', 'complainant_relationship' => 'Parent', 'complainant_gender' => 'Male', 'complainant_email' => 'pedro.parent@example.test']));
        $this->assertStringContainsString('Case Number', (string) session('complaint_success'), json_encode(session('complaint_errors')) . json_encode(session('complaint_field_errors')));
        $case = $this->latestComplaint();
        $this->assertSame('Student', $case['complainant_type']);
        $this->assertSame('Sofia Settings', $case['complainant_name'], 'The request could not rename the complainant.');
        $this->assertSame(20, (int) $case['complainant_age']);
        $this->assertSame('09171234567', $case['complainant_contact']);
        $this->assertSame('26-55555', (string) $case['complainant_student_no'], 'The student profile was still applied.');
    }
}
