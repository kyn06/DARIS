<?php

namespace Tests\Feature;

use App\Helpers\Affiliations;
use App\Helpers\Colleges;
use App\Helpers\Courses;
use App\Helpers\GoogleAuth;
use App\Helpers\ProfileCompletion;
use App\Models\CaseRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Employee and Private Individual share the Student portal: the same dashboard,
 * complaint, case, settings and notification pages, their own required profile
 * fields, and a complainant role that always follows the signed-in account.
 *
 *   DARIS_MYSQL_TESTS=1 DB_CONNECTION=mysql DB_DATABASE=daris_dev php artisan test --filter=PortalRoleAccountsTest
 */
class PortalRoleAccountsTest extends TestCase
{
    use DatabaseTransactions;

    private const PASSWORD = 'Str0ng!Passphrase#2026';

    protected function setUp(): void
    {
        parent::setUp();
        if (!getenv('DARIS_MYSQL_TESTS') || DB::connection()->getDriverName() !== 'mysql' || !in_array(DB::connection()->getDatabaseName(), ['daris_dev', 'daris_dev_enc_test'], true)) {
            $this->markTestSkipped('Set DARIS_MYSQL_TESTS=1 with DB_CONNECTION=mysql DB_DATABASE=daris_dev to run.');
        }
        config(['mail.default' => 'array']);
        URL::forceRootUrl('http://localhost');
    }

    /* ------------------------------------------------------------------ fixtures */

    private function createAccount(string $role, array $overrides = []): User
    {
        $college = Colleges::all()[0];
        $fields = [
            'first_name' => 'Rita', 'last_name' => 'Portal', 'address' => 'Science City of Munoz',
            'phone_number' => '09171234567', 'gender' => 'Female', 'birthday' => '1995-06-15',
            'status' => 'active', 'role' => $role,
            'email' => strtolower($role . '-portal-' . bin2hex(random_bytes(3)) . '@example.test'),
            'password_hash' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
        ];

        if ($role === 'student') {
            $fields += [
                'student_number' => '26-' . random_int(10000, 99999), 'college' => $college,
                'course' => Courses::forCollege($college)[0], 'section' => '4-2',
            ];
        }
        if ($role === 'employee') {
            $fields += ['employee_number' => 'EMP-1234', 'department' => 'Office of Admissions', 'position' => 'Registrar'];
        }
        if ($role === 'private-individual') {
            $fields += ['relationship_to_clsu' => 'Parent of a student'];
        }

        return User::findOrFail(DB::table('accounts')->insertGetId(array_merge($fields, $overrides)));
    }

    private function registerPayload(array $overrides = []): array
    {
        return array_merge([
            'role' => 'employee',
            'first_name' => 'Nina', 'last_name' => 'Registrar', 'email' => 'nina.registrar' . bin2hex(random_bytes(3)) . '@clsu.edu.ph',
            'phone_number' => '09171234567', 'gender' => 'Female', 'address' => 'Science City of Munoz',
            'birthday' => '1992-04-01',
            'employee_number' => 'EMP-7788', 'department' => 'Office of Admissions', 'position' => 'Registrar',
            'relationship_to_clsu' => '',
            'password' => self::PASSWORD, 'confirm_password' => self::PASSWORD,
        ], $overrides);
    }

    /* -------------------------------------------------------- profile completion */

    public function test_each_portal_role_requires_its_own_profile_fields(): void
    {
        foreach (['student', 'employee', 'private-individual'] as $role) {
            $this->assertTrue(ProfileCompletion::isPortalAccount(['role' => $role]), $role);
        }
        $this->assertFalse(ProfileCompletion::isPortalAccount(['role' => 'coordinator']));
        $this->assertFalse(ProfileCompletion::isPortalAccount(['role' => 'respondent']));

        $student = ProfileCompletion::requiredFields(['role' => 'student']);
        $employee = ProfileCompletion::requiredFields(['role' => 'employee']);
        $individual = ProfileCompletion::requiredFields(['role' => 'private-individual']);

        $this->assertArrayHasKey('student_number', $student);
        $this->assertArrayNotHasKey('student_number', $employee, 'Employees have no student number.');
        $this->assertArrayNotHasKey('college', $employee);
        $this->assertArrayNotHasKey('section', $employee);
        $this->assertArrayHasKey('employee_number', $employee);
        $this->assertArrayHasKey('department', $employee);
        $this->assertArrayHasKey('position', $employee);

        $this->assertArrayNotHasKey('student_number', $individual);
        $this->assertArrayNotHasKey('employee_number', $individual);
        $this->assertArrayHasKey('relationship_to_clsu', $individual);
        // Everyone shares the plain contact details.
        foreach (['first_name', 'last_name', 'phone_number', 'gender', 'address', 'birthday'] as $shared) {
            $this->assertArrayHasKey($shared, $employee);
            $this->assertArrayHasKey($shared, $individual);
        }

        // Only the missing role-specific fields are reported.
        $partial = $this->createAccount('employee', ['department' => '', 'position' => '']);
        $this->assertSame(['College/Office/Department', 'Position'], ProfileCompletion::missingFields($partial->getAttributes()));
        $this->assertFalse(ProfileCompletion::isComplete($partial->getAttributes()));

        DB::table('accounts')->where('account_id', $partial->account_id)->update(['department' => 'Office of Admissions', 'position' => 'Registrar']);
        $this->assertTrue(ProfileCompletion::isComplete($partial->fresh()->getAttributes()));
    }

    /* ------------------------------------------------------------- registration */

    public function test_an_employee_can_register_with_a_clsu_address(): void
    {
        $payload = $this->registerPayload();
        $this->post(route('auth.register'), $payload)->assertRedirect(route('auth.login'));

        $account = User::findByEmail($payload['email']);
        $this->assertNotNull($account);
        $this->assertSame('employee', $account['role']);
        $this->assertSame('EMP-7788', $account['employee_number']);
        $this->assertSame('Office of Admissions', $account['department']);
        $this->assertSame('Registrar', $account['position']);
        $this->assertNull($account['relationship_to_clsu'], 'Employee details are not mixed in.');
        $this->assertNull($account['student_number']);
        $this->assertTrue(password_verify(self::PASSWORD, $account['password_hash']));
    }

    public function test_a_private_individual_can_register_with_a_clsu_address(): void
    {
        $payload = $this->registerPayload(['role' => 'private-individual', 'relationship_to_clsu' => 'Alumni association officer']);
        $this->post(route('auth.register'), $payload)->assertRedirect(route('auth.login'));

        $account = User::findByEmail($payload['email']);
        $this->assertNotNull($account);
        $this->assertSame('private-individual', $account['role']);
        $this->assertSame('Alumni association officer', $account['relationship_to_clsu'], 'Free text, not a fixed list.');
        $this->assertNull($account['employee_number']);
        $this->assertNull($account['department']);
        $this->assertTrue(ProfileCompletion::isComplete($account));
    }

    public function test_a_clsu_address_is_accepted_for_both_roles(): void
    {
        foreach (['clsu.edu.ph', 'clsu2.edu.ph'] as $domain) {
            foreach (['employee', 'private-individual'] as $role) {
                $payload = $this->registerPayload([
                    'role' => $role,
                    'email' => 'clsu-' . $role . '-' . bin2hex(random_bytes(3)) . '@' . $domain,
                    'relationship_to_clsu' => 'Parent of a student',
                ]);
                $this->post(route('auth.register'), $payload)->assertRedirect(route('auth.login'));
                $this->assertSame($role, User::findByEmail($payload['email'])['role']);
            }
        }
    }

    public function test_registration_rejects_other_email_domains_and_duplicates(): void
    {
        $this->from(route('auth.create_acc'));
        $this->post(route('auth.register'), $this->registerPayload(['email' => 'someone@gmail.com']))
            ->assertRedirect(route('auth.create_acc'))
            ->assertSessionHas('register_errors', fn ($errors) => in_array('Use a @clsu.edu.ph or @clsu2.edu.ph email address.', $errors, true));
        $this->post(route('auth.register'), $this->registerPayload(['email' => 'someone@yahoo.com']))
            ->assertRedirect(route('auth.create_acc'))
            ->assertSessionHas('register_errors', fn ($errors) => in_array('Use a @clsu.edu.ph or @clsu2.edu.ph email address.', $errors, true));

        $existing = $this->createAccount('employee', ['email' => 'taken.' . bin2hex(random_bytes(3)) . '@clsu.edu.ph']);
        $this->post(route('auth.register'), $this->registerPayload(['email' => $existing['email']]))
            ->assertRedirect(route('auth.create_acc'))
            ->assertSessionHas('register_errors', fn ($errors) => in_array('That email address already has a DARIS account. Sign in instead.', $errors, true));
    }

    public function test_registration_rejects_an_incomplete_role_profile(): void
    {
        $this->from(route('auth.create_acc'));

        // An employee without the work details.
        $this->post(route('auth.register'), $this->registerPayload(['employee_number' => '', 'department' => '', 'position' => '']))
            ->assertRedirect(route('auth.create_acc'))
            ->assertSessionHas('register_errors', fn ($errors) => in_array('Enter your employee number (up to 50 characters).', $errors, true)
                && in_array(Affiliations::ERROR, $errors, true)
                && in_array('Enter your position (up to 255 characters).', $errors, true));

        // A private individual without a relationship to CLSU.
        $this->post(route('auth.register'), $this->registerPayload(['role' => 'private-individual', 'relationship_to_clsu' => '']))
            ->assertRedirect(route('auth.create_acc'))
            ->assertSessionHas('register_errors', fn ($errors) => in_array('Enter your relationship to CLSU (up to 255 characters).', $errors, true));

        // Student accounts are not self-registered; they arrive through an invitation.
        $this->post(route('auth.register'), $this->registerPayload(['role' => 'student']))
            ->assertRedirect(route('auth.create_acc'))
            ->assertSessionHas('register_errors', fn ($errors) => in_array('Select Employee or Private Individual as your account type.', $errors, true));

        // A weak password and a mismatch are both refused.
        $this->post(route('auth.register'), $this->registerPayload(['password' => 'weak', 'confirm_password' => 'weak']))
            ->assertRedirect(route('auth.create_acc'))
            ->assertSessionHas('register_errors', fn ($errors) => in_array('Password must be at least 12 characters.', $errors, true));
        $this->post(route('auth.register'), $this->registerPayload(['confirm_password' => 'Different!Passphrase#2026']))
            ->assertRedirect(route('auth.create_acc'))
            ->assertSessionHas('register_errors', fn ($errors) => in_array('Passwords do not match.', $errors, true));
    }

    public function test_the_create_account_page_offers_only_the_two_new_roles(): void
    {
        $this->get(route('auth.create_acc'))->assertOk()
            ->assertSee('Employee')
            ->assertSee('Private Individual')
            ->assertSee('<option value="employee"', false)
            ->assertSee('<option value="private-individual"', false)
            ->assertDontSee('<option value="student"', false, 'Students register through an invitation, not this form.')
            ->assertSee('name="employee_number"', false)
            ->assertSee('name="department"', false)
            ->assertSee('name="position"', false)
            ->assertSee('name="relationship_to_clsu"', false)
            ->assertSee('Use your @clsu.edu.ph or @clsu2.edu.ph address.');

        // The login page offers a way in.
        $this->get(route('auth.login'))->assertOk()->assertSee(route('auth.create_acc'), false);
    }

    /* ------------------------------------------------------------ google sign-in */

    public function test_only_students_may_be_provisioned_from_google(): void
    {
        $this->assertSame(['student'], GoogleAuth::SELF_PROVISION_ROLES);
        $this->assertTrue(GoogleAuth::canAutoProvision('student'));
        $this->assertFalse(GoogleAuth::canAutoProvision('employee'));
        $this->assertFalse(GoogleAuth::canAutoProvision('private-individual'));
        $this->assertFalse(GoogleAuth::canAutoProvision('coordinator'), 'Staff are provisioned by a Head, never automatically.');
    }

    public function test_registration_rejects_an_invalid_employee_number(): void
    {
        $this->from(route('auth.create_acc'));
        $payload = $this->registerPayload(['employee_number' => 'dcscsdsc']);
        $this->post(route('auth.register'), $payload)
            ->assertRedirect(route('auth.create_acc'))
            ->assertSessionHas('register_field_errors', fn ($errors) => ($errors['employee_number'] ?? []) === [\App\Helpers\EmployeeNumber::ERROR_MESSAGE]);
        $this->assertNull(User::findByEmail($payload['email']), 'Nothing is created for an invalid employee number.');
    }

    public function test_registration_accepts_only_a_listed_department(): void
    {
        $this->from(route('auth.create_acc'));
        $payload = $this->registerPayload(['department' => 'Registrar Office']);
        $this->post(route('auth.register'), $payload)
            ->assertRedirect(route('auth.create_acc'))
            ->assertSessionHas('register_field_errors', fn ($errors) => ($errors['department'] ?? []) === [Affiliations::ERROR])
            ->assertSessionHasInput('department', 'Registrar Office');
        $this->assertNull(User::findByEmail($payload['email']), 'Nothing is created for an unlisted department.');

        // The form shows the error under the field and keeps the other answers.
        $this->get(route('auth.create_acc'))->assertOk()
            ->assertSee('id="department-error"', false)
            ->assertSee(Affiliations::ERROR)
            ->assertSee('value="' . $payload['first_name'] . '"', false);

        // A college alone is not enough at registration: its department is required.
        $this->post(route('auth.register'), $this->registerPayload(['email' => $payload['email'], 'department' => 'College of Engineering']))
            ->assertRedirect(route('auth.create_acc'))
            ->assertSessionHas('register_field_errors', fn ($errors) => ($errors['department'] ?? []) === [Affiliations::DEPARTMENT_ERROR]);
        $this->assertNull(User::findByEmail($payload['email']));

        $department = 'Department of Civil Engineering, College of Engineering';
        $this->post(route('auth.register'), $this->registerPayload(['email' => $payload['email'], 'department' => $department]))
            ->assertRedirect(route('auth.login'));
        $this->assertSame($department, User::findByEmail($payload['email'])['department']);
    }

    public function test_settings_keep_a_historical_department_until_a_listed_one_is_chosen(): void
    {
        $employee = $this->createAccount('employee', ['department' => 'Records Unit']);
        $this->actingAs($employee)->get(route('settings.index'))->assertOk()
            ->assertSee('Records Unit (previously recorded)');

        $save = fn (string $department) => $this->actingAs($employee->fresh())->post('/settings', [
            'first_name' => 'Rita', 'last_name' => 'Portal', 'phone_number' => '09171234567', 'gender' => 'Female',
            'address' => 'Science City of Munoz', 'birthday' => '1995-06-15',
            'employee_number' => 'EMP-1234', 'department' => $department, 'position' => 'Clerk',
        ]);

        $save('Records Unit')->assertOk()->assertDontSee(Affiliations::ERROR);
        $this->assertSame('Records Unit', $employee->fresh()['department'], 'Saving unchanged keeps the historical value.');
        $this->assertSame('Clerk', $employee->fresh()['position']);

        $save('Records Section')->assertOk()->assertSee(Affiliations::ERROR);
        $this->assertSame('Records Unit', $employee->fresh()['department'], 'New free text is refused.');

        $save('Administrative Services Office')->assertOk()->assertSee('Profile updated successfully.');
        $this->assertSame('Administrative Services Office', $employee->fresh()['department']);
    }

    /* ------------------------------------------------------------------ settings */

    public function test_settings_show_and_save_the_role_specific_fields(): void
    {
        $employee = $this->createAccount('employee', ['department' => '', 'position' => '']);
        $this->actingAs($employee)->get(route('settings.index'))->assertOk()
            ->assertSee('Employee Number')
            ->assertSee('College/Office/Department')
            ->assertSee('Position')
            ->assertDontSee('Relationship to CLSU');

        $this->actingAs($employee)->post('/settings', [
            'first_name' => 'Rita', 'last_name' => 'Portal', 'phone_number' => '09171234567', 'gender' => 'Female',
            'address' => 'Science City of Munoz', 'birthday' => '1995-06-15',
            'employee_number' => 'EMP-5150', 'department' => 'Library and Information Services Office', 'position' => 'Librarian',
        ])->assertOk()->assertSee('Profile updated successfully.');

        $updated = $employee->fresh();
        $this->assertSame('EMP-5150', $updated['employee_number']);
        $this->assertSame('Library and Information Services Office', $updated['department'], 'The selected standard value is saved.');
        $this->assertSame('Librarian', $updated['position']);
        $this->assertTrue(ProfileCompletion::isComplete($updated->getAttributes()));

        // The employee work fields are required on save.
        $this->actingAs($updated)->post('/settings', [
            'first_name' => 'Rita', 'last_name' => 'Portal', 'phone_number' => '09171234567', 'gender' => 'Female',
            'address' => 'Science City of Munoz', 'birthday' => '1995-06-15',
            'employee_number' => 'EMP-5150', 'department' => '', 'position' => '',
        ])->assertOk()
            ->assertSee('College/Office/Department is required.')
            ->assertSee('Position is required.');
        $this->assertSame('Library and Information Services Office', $updated->fresh()['department'], 'The rejected save changed nothing.');

        $individual = $this->createAccount('private-individual', ['relationship_to_clsu' => '']);
        $this->actingAs($individual)->get(route('settings.index'))->assertOk()
            ->assertSee('Relationship to CLSU')
            ->assertDontSee('Employee Number');

        $this->actingAs($individual)->post('/settings', [
            'first_name' => 'Rita', 'last_name' => 'Portal', 'phone_number' => '09171234567', 'gender' => 'Female',
            'address' => 'Science City of Munoz', 'birthday' => '1995-06-15', 'relationship_to_clsu' => 'Guardian',
        ])->assertOk()->assertSee('Profile updated successfully.');
        $this->assertSame('Guardian', $individual->fresh()['relationship_to_clsu']);

        // A student is not asked for the new fields.
        $this->actingAs($this->createAccount('student'))->get(route('settings.index'))->assertOk()
            ->assertSee('Student Number')
            ->assertDontSee('Relationship to CLSU')
            ->assertDontSee('Employee Number');
    }

    /* ------------------------------------------------- shared portal and complaints */

    public function test_all_three_roles_share_the_same_portal_pages(): void
    {
        foreach (['student', 'employee', 'private-individual'] as $role) {
            $account = $this->createAccount($role);
            $this->actingAs($account)->get(route('dashboard'))->assertOk();
            $this->actingAs($account)->get(route('complaints.my_cases'))->assertOk();
            $this->actingAs($account)->get(route('student.involving_me'))->assertOk();
            $this->actingAs($account)->get(route('notifications.index'))->assertOk();
            $this->actingAs($account)->get(route('settings.index'))->assertOk();
            $this->actingAs($account)->get(route('complaints.create'))->assertOk()
                ->assertSee('Submit Complaint');
        }
    }

    public function test_the_complaint_category_always_follows_the_account(): void
    {
        $cases = [
            ['employee', 'Employee', 'Office of Admissions'],
            ['private-individual', 'Private Individual', null],
        ];

        foreach ($cases as [$role, $label, $department]) {
            $account = $this->createAccount($role);
            $this->actingAs($account)->get(route('complaints.create'))->assertOk();

            // Posting another category must not change it. The form sends the account's own
            // details, which is what a browser submits.
            $this->post(route('complaints.create'), [
                'submission_token' => session('complaint_submission_token'),
                'complainant_type' => 'Student', 'complainant_name' => 'Rita Portal', 'complainant_age' => '30',
                'complainant_gender' => 'Female', 'complainant_email' => $account['email'],
                'complainant_contact' => '09171234567', 'complainant_address' => 'Science City of Munoz',
                'complainant_birthday' => '1995-06-15', 'complainant_employee_no' => 'EMP-1234',
                'complainant_department' => 'Office of Admissions', 'complainant_position' => 'Registrar',
                'complainant_relationship' => 'Parent of a student',
                'incident_datetime' => date('Y-m-d', strtotime('-1 day')) . 'T10:00', 'incident_location' => 'Gym',
                'complaint_details' => 'Portal role complaint.', 'respondent_unknown' => '1', 'witness_none' => '1',
                'has_evidence' => 'no',
            ])->assertRedirect(route('complaints.create'));

            $this->assertStringContainsString('Case Number', (string) session('complaint_success'),
                json_encode(session('complaint_errors')) . json_encode(session('complaint_field_errors')));

            $row = (array) DB::table('complaints')->where('submitted_by_account_id', $account->account_id)
                ->orderByDesc('complaint_id')->first();
            $this->assertSame($label, $row['complainant_type']);
            $this->assertSame('Rita Portal', $row['complainant_name']);
            $this->assertSame('Online Submission', $row['case_source']);
            $this->assertSame('Submitted', $row['status']);

            if ($department !== null) {
                $this->assertSame('EMP-1234', $row['complainant_employee_no']);
                $this->assertSame($department, $row['complainant_department']);
                $this->assertSame('Registrar', $row['complainant_position']);
                $this->assertSame('', $row['complainant_relationship']);
            } else {
                $this->assertSame('Parent of a student', $row['complainant_relationship']);
                $this->assertSame('', $row['complainant_employee_no']);
            }
        }
    }

    public function test_an_employee_complaint_needs_its_work_details(): void
    {
        $account = $this->createAccount('employee', ['employee_number' => '', 'department' => '', 'position' => '']);
        $this->actingAs($account)->get(route('complaints.create'))->assertOk();

        $this->post(route('complaints.create'), [
            'submission_token' => session('complaint_submission_token'),
            'complainant_type' => 'Employee',
            'incident_datetime' => date('Y-m-d', strtotime('-1 day')) . 'T10:00', 'incident_location' => 'Gym',
            'complaint_details' => 'Incomplete employee complaint.', 'respondent_unknown' => '1', 'witness_none' => '1',
            'has_evidence' => 'no',
        ])->assertRedirect(route('complaints.create'));

        $this->assertSame(0, DB::table('complaints')->where('submitted_by_account_id', $account->account_id)->count());
        $fieldErrors = (array) session('complaint_field_errors');
        $this->assertArrayHasKey('complainant_employee_no', $fieldErrors, 'An employee without work details cannot file.');
        $this->assertArrayHasKey('complainant_department', $fieldErrors);
        $this->assertArrayHasKey('complainant_position', $fieldErrors);
    }

    /* ------------------------------------------------------ invitation activation */

    /**
     * Creates a case with one invited respondent and returns [token, email, complaintId, respondentId].
     * The recorded respondent type fixes the account type the invitation can create (Student,
     * Employee, Private Individual); "Other" leaves the choice to the respondent.
     */
    private function invitedRespondent(string $email, string $respondentType = 'Private Individual'): array
    {
        $now = now()->format('Y-m-d H:i:s');
        $complaintId = (int) DB::table('complaints')->insertGetId([
            'case_number' => 'INV-' . bin2hex(random_bytes(5)), 'complaint_title' => 'Invited respondent case',
            'complainant_name' => 'Rita Portal', 'complainant_type' => 'Private Individual',
            'case_classification' => 'Unclassified', 'incident_datetime' => $now, 'status' => 'Under Investigation',
            'case_source' => 'Staff-Assisted', 'submitted_at' => $now, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $respondentId = (int) DB::table('complaint_respondents')->insertGetId([
            'complaint_id' => $complaintId, 'identity_status' => 'Known', 'respondent_type' => $respondentType,
            'full_name' => 'Invited Person', 'email' => $email,
        ]);
        $token = bin2hex(random_bytes(24));
        DB::table('complaint_respondents')->where('respondent_id', $respondentId)->update([
            'invitation_token' => hash('sha256', $token), 'invitation_email' => strtolower($email),
            'invited_at' => $now, 'invitation_verified_at' => null, 'released_at' => null,
        ]);

        return [$token, strtolower($email), $complaintId, $respondentId];
    }

    public function test_an_invited_respondent_can_register_as_employee_or_private_individual(): void
    {
        foreach (['employee' => 'Employee', 'private-individual' => 'Private Individual'] as $role => $type) {
            [$token, $email, $complaintId, $respondentId] = $this->invitedRespondent('invited-' . $role . '-' . bin2hex(random_bytes(3)) . '@gmail.com', $type);

            // The account type recorded on the case is shown read-only.
            $this->get(route('respondent.activate') . '?token=' . $token)->assertOk()
                ->assertSee('value="' . $type . '" readonly', false)
                ->assertSee('Set by your case invitation.');

            $this->post('/web/views/auth/activate.php', [
                'invitation_token' => $token, 'email' => $email, 'role' => $role,
                'first_name' => 'Invited', 'last_name' => ucfirst($role), 'phone_number' => '09171234567',
                'gender' => 'Male', 'address' => 'Science City of Munoz', 'birthday' => '1990-02-02',
                'employee_number' => 'EMP-4242', 'department' => 'Financial Management Services Office', 'position' => 'Cashier',
                'relationship_to_clsu' => 'Sibling of a student',
                'password' => self::PASSWORD, 'confirm_password' => self::PASSWORD,
            ])->assertRedirect(route('dashboard'));

            $account = User::findByEmail($email);
            $this->assertNotNull($account, 'The invitation created a ' . $role . ' account.');
            $this->assertSame($role, $account['role']);
            if ($role === 'employee') {
                $this->assertSame('EMP-4242', $account['employee_number']);
                $this->assertSame('Financial Management Services Office', $account['department']);
                $this->assertSame('Cashier', $account['position']);
                $this->assertTrue(ProfileCompletion::isComplete($account));
            } else {
                $this->assertSame('Sibling of a student', $account['relationship_to_clsu']);
                $this->assertTrue(ProfileCompletion::isComplete($account));
            }

            // The respondent row is linked and the case shows up under Cases Involving Me.
            $respondent = (array) DB::table('complaint_respondents')->where('respondent_id', $respondentId)->first();
            $this->assertSame((int) $account['account_id'], (int) $respondent['account_id']);
            $this->assertNotNull($respondent['invitation_verified_at']);
            $this->assertNull($respondent['invitation_token'], 'The invitation cannot be reused.');

            $signedIn = User::findOrFail((int) $account['account_id']);
            $this->actingAs($signedIn)->get(route('student.involving_me'))->assertOk();

            // SDRU forwards the case; only then does the respondent see its contents.
            $this->actingAs($signedIn)->get(route('student.involved_case_show') . '?id=' . $complaintId)->assertForbidden();
            CaseRecord::releaseToRespondents($complaintId, (int) $this->createAccount('sdru-staff')->account_id);
            $this->actingAs($signedIn)->get(route('student.involved_case_show') . '?id=' . $complaintId)->assertOk();
            $this->post(route('auth.logout'));
        }
    }

    public function test_an_invitation_refuses_an_incomplete_role_profile(): void
    {
        [$token, $email, , ] = $this->invitedRespondent('incomplete-' . bin2hex(random_bytes(3)) . '@gmail.com', 'Employee');

        // Employee without the work details.
        $this->post('/web/views/auth/activate.php', [
            'invitation_token' => $token, 'email' => $email, 'role' => 'employee',
            'first_name' => 'Invited', 'last_name' => 'Person', 'phone_number' => '09171234567',
            'gender' => 'Male', 'address' => 'Science City of Munoz', 'birthday' => '1990-02-02',
            'employee_number' => '', 'department' => '', 'position' => '',
            'password' => self::PASSWORD, 'confirm_password' => self::PASSWORD,
        ])->assertRedirect(route('respondent.activate') . '?token=' . $token)
            ->assertSessionHas('activate_error', 'Enter your employee number, College/Office/Department, and position.');

        $this->assertNull(User::findByEmail($email), 'No account was created by the refused attempt.');

        // Private individual without a relationship.
        [$token, $email, , ] = $this->invitedRespondent('incomplete-pi-' . bin2hex(random_bytes(3)) . '@gmail.com', 'Private Individual');
        $this->post('/web/views/auth/activate.php', [
            'invitation_token' => $token, 'email' => $email, 'role' => 'private-individual',
            'first_name' => 'Invited', 'last_name' => 'Person', 'phone_number' => '09171234567',
            'gender' => 'Male', 'address' => 'Science City of Munoz', 'birthday' => '1990-02-02',
            'relationship_to_clsu' => '',
            'password' => self::PASSWORD, 'confirm_password' => self::PASSWORD,
        ])->assertRedirect(route('respondent.activate') . '?token=' . $token)
            ->assertSessionHas('activate_error', 'Enter your relationship to CLSU.');

        $this->assertNull(User::findByEmail($email), 'No account was created by the refused attempt.');

        // An unsupported role is refused outright (an "Other" respondent chooses the type).
        [$token, $email, , ] = $this->invitedRespondent('incomplete-other-' . bin2hex(random_bytes(3)) . '@gmail.com', 'Other');
        $this->post('/web/views/auth/activate.php', [
            'invitation_token' => $token, 'email' => $email, 'role' => 'coordinator',
            'first_name' => 'Invited', 'last_name' => 'Person',
            'password' => self::PASSWORD, 'confirm_password' => self::PASSWORD,
        ])->assertRedirect(route('respondent.activate') . '?token=' . $token)
            ->assertSessionHas('activate_error', 'Choose Student, Employee, or Private Individual.');

        // A mismatched email never activates the invitation.
        $this->post('/web/views/auth/activate.php', [
            'invitation_token' => $token, 'email' => 'someone.else@gmail.com', 'role' => 'employee',
            'first_name' => 'Invited', 'last_name' => 'Person', 'phone_number' => '09171234567',
            'gender' => 'Male', 'address' => 'Science City of Munoz', 'birthday' => '1990-02-02',
            'employee_number' => 'EMP-4242', 'department' => 'Financial Management Services Office', 'position' => 'Cashier',
            'password' => self::PASSWORD, 'confirm_password' => self::PASSWORD,
        ])->assertRedirect(route('respondent.activate') . '?token=' . $token)
            ->assertSessionHas('activate_error', 'The account email must match the address this invitation was sent to.');

        $this->assertNull(User::findByEmail($email), 'No account was created by any refused attempt.');
    }

    public function test_the_account_type_recorded_on_the_case_cannot_be_changed_by_the_form(): void
    {
        [$token, $email, , $respondentId] = $this->invitedRespondent('locked-' . bin2hex(random_bytes(3)) . '@gmail.com', 'Employee');

        // A tampered request asks for a Private Individual account; the invitation still creates an Employee one.
        $this->post('/web/views/auth/activate.php', [
            'invitation_token' => $token, 'email' => $email, 'role' => 'private-individual',
            'first_name' => 'Invited', 'last_name' => 'Person', 'phone_number' => '09171234567',
            'gender' => 'Male', 'address' => 'Science City of Munoz', 'birthday' => '1990-02-02',
            'employee_number' => 'EMP-4242', 'department' => 'Financial Management Services Office', 'position' => 'Cashier',
            'relationship_to_clsu' => 'Sibling of a student',
            'password' => self::PASSWORD, 'confirm_password' => self::PASSWORD,
        ])->assertRedirect(route('dashboard'));

        $account = User::findByEmail($email);
        $this->assertSame('employee', $account['role']);
        $this->assertSame((int) $account['account_id'], (int) DB::table('complaint_respondents')->where('respondent_id', $respondentId)->value('account_id'));
    }

    public function test_an_invited_respondent_only_sees_the_case_once_it_is_released(): void
    {
        [$token, $email, $complaintId, ] = $this->invitedRespondent('unreleased-' . bin2hex(random_bytes(3)) . '@gmail.com', 'Employee');

        $this->post('/web/views/auth/activate.php', [
            'invitation_token' => $token, 'email' => $email, 'role' => 'employee',
            'first_name' => 'Invited', 'last_name' => 'Person', 'phone_number' => '09171234567',
            'gender' => 'Male', 'address' => 'Science City of Munoz', 'birthday' => '1990-02-02',
            'employee_number' => 'EMP-4242', 'department' => 'Financial Management Services Office', 'position' => 'Cashier',
            'password' => self::PASSWORD, 'confirm_password' => self::PASSWORD,
        ])->assertRedirect(route('dashboard'));

        $account = User::findOrFail((int) User::findByEmail($email)['account_id']);
        $this->actingAs($account)->get(route('student.involving_me'))->assertOk();
        $this->actingAs($account)->get(route('student.involved_case_show') . '?id=' . $complaintId)->assertForbidden();

        // Once SDRU releases the case the same employee account can open it.
        CaseRecord::releaseToRespondents($complaintId, (int) $this->createAccount('sdru-staff')->account_id);
        $this->actingAs($account)->get(route('student.involved_case_show') . '?id=' . $complaintId)->assertOk();
    }

    public function test_a_new_account_signs_in_with_its_email_and_password(): void
    {
        foreach (['employee', 'private-individual'] as $role) {
            $account = $this->createAccount($role);
            $this->post(route('auth.login.submit'), ['email' => $account['email'], 'password' => self::PASSWORD])
                ->assertRedirect(route('dashboard'));
            $this->assertAuthenticatedAs($account);

            $this->post(route('auth.logout'));
        }
    }
}