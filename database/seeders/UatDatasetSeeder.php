<?php

namespace Database\Seeders;

use App\Helpers\Courses;
use App\Http\Controllers\LegacyCaseController;
use App\Http\Controllers\StaffComplaintController;
use App\Models\AuditLog;
use App\Models\CaseRecord;
use App\Models\Complaint;
use App\Models\ComplaintAccountLink;
use App\Models\LegacyCase;
use App\Models\Notification;
use App\Models\User;
use App\Services\ComplaintIntake;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use ReflectionClass;
use ReflectionMethod;
use RuntimeException;

/**
 * UAT dataset for manual end-to-end testing (development only).
 *
 *   php artisan db:seed --class=UatDatasetSeeder
 *
 * Never runs automatically: it is not called from DatabaseSeeder, and it refuses to run unless
 * APP_ENV=local and the database is daris_dev. Re-running replaces only the records it created
 * itself (its test.*@clsu.edu.ph accounts and the cases they submitted or encoded).
 *
 * Creates 4 SDRU accounts, 5 student complainants, 2 additional Student accounts for invitation testing,
 * and 13 unprocessed cases through the same code the forms use:
 *   - 5 online complaints (status Submitted, unassigned; respondents unknown),
 *   - 3 migrated cases (historical status + migration review Pending Review, awaiting the Head),
 *   - 5 staff-encoded complaints (status Submitted, shown to SDRU as Pending Verification).
 * Temporary passwords are random on every run; they are printed and written to
 * storage/app/private/uat_credentials.txt (git-ignored), never stored in code.
 */
class UatDatasetSeeder extends Seeder
{
    // daris_dev_enc_test: the throwaway copy used to test field encryption.
    private const DATABASES = ['daris_dev', 'daris_dev_enc_test'];
    private const EMAIL_PATTERN = 'test.%@clsu.edu.ph';
    private const WORDS = ['Mango', 'Narra', 'Sampaguita', 'Carabao', 'Bamboo', 'Anahaw', 'Molave', 'Kalamansi', 'Tamaraw', 'Banaba', 'Pandan', 'Ilang'];

    private array $accounts = [];
    private array $credentials = [];
    private array $cases = [];

    public function run(): void
    {
        if (!app()->environment('local') || !in_array(DB::connection()->getDatabaseName(), self::DATABASES, true)) {
            throw new RuntimeException('UatDatasetSeeder runs only with APP_ENV=local on the ' . implode(' or ', self::DATABASES) . ' database.');
        }

        $this->removePreviousRun();
        // All or nothing: a validation failure leaves no partial dataset behind.
        DB::transaction(function () {
            $this->createAccounts();
            $this->createOnlineComplaints();
            $this->createMigratedCases();
            $this->createStaffEncodedComplaints();
        });
        $this->report();
    }

    // ---- Re-run cleanup (only this seeder's own records) ---------------------------

    private function removePreviousRun(): void
    {
        $accountIds = DB::table('accounts')->where('email', 'like', self::EMAIL_PATTERN)->pluck('account_id')->all();
        if (!$accountIds) {
            return;
        }
        $caseIds = DB::table('complaints')->whereIn('submitted_by_account_id', $accountIds)
            ->orWhereIn('encoded_by_account_id', $accountIds)->pluck('complaint_id')->all();

        DB::transaction(function () use ($accountIds, $caseIds) {
            if ($caseIds) {
                foreach (['complaint_evidence', 'counter_statements', 'complaint_evidence_links', 'submission_versions', 'hearings', 'reformation_records',
                             'reformation_reports', 'reformation_participants', 'case_updates', 'case_approvals', 'case_history', 'complaint_account_links',
                             'complaint_respondents', 'complaint_witnesses', 'complaints'] as $table) {
                    DB::table($table)->whereIn('complaint_id', $caseIds)->delete();
                }
                // Notifications other accounts (e.g. other Heads) received about these cases.
                foreach ($caseIds as $caseId) {
                    DB::table('notifications')->where(fn ($query) => $query->where('link', 'like', '%?id=' . (int) $caseId)
                        ->orWhere('link', 'like', '%?id=' . (int) $caseId . '&%'))->delete();
                }
            }
            DB::table('notifications')->whereIn('account_id', $accountIds)->delete();
            DB::table('case_messages')->whereIn('sender_account_id', $accountIds)->orWhereIn('receiver_account_id', $accountIds)->delete();
            DB::table('conversation_participants')->whereIn('account_id', $accountIds)->orWhereIn('counterpart_account_id', $accountIds)->delete();
            DB::table('hidden_conversations')->whereIn('account_id', $accountIds)->orWhereIn('counterpart_account_id', $accountIds)->delete();
            foreach (['complaint_drafts', 'legacy_case_drafts', 'login_sessions', 'user_google_connections'] as $table) {
                DB::table($table)->whereIn('account_id', $accountIds)->delete();
            }
            // Account references the cases above no longer hold (e.g. a respondent account linked during testing).
            DB::table('complaint_respondents')->whereIn('account_id', $accountIds)->update(['account_id' => null]);
            DB::table('accounts')->whereIn('account_id', $accountIds)->delete();
        });
        $this->command?->warn('Removed the previous UAT run: ' . count($accountIds) . ' accounts, ' . count($caseIds) . ' cases.');
    }

    // ---- Accounts ------------------------------------------------------------------

    private function createAccounts(): void
    {
        $engineering = 'College of Engineering';
        $science = 'College of Science';
        $business = 'College of Business and Accountancy';
        $student = fn (string $number, string $college, int $course, string $section) => [
            'student_number' => $number, 'college' => $college, 'course' => Courses::forCollege($college)[$course], 'section' => $section,
        ];

        $people = [
            'head' => ['Lorna', 'Villareal', 'test.head@clsu.edu.ph', 'head-of-sdru', 'Female', []],
            'discipline' => ['Marco', 'Dizon', 'test.discipline@clsu.edu.ph', 'coordinator', 'Male', []],
            'reformation' => ['Teresa', 'Galang', 'test.reformation@clsu.edu.ph', 'reformation-coordinator', 'Female', []],
            'staff' => ['Jomar', 'Pineda', 'test.staff@clsu.edu.ph', 'sdru-staff', 'Male', []],
            'student1' => ['Alyssa Mae', 'Robles', 'test.complainant1@clsu.edu.ph', 'student', 'Female', $student('26-90001', $engineering, 0, '3-1')],
            'student2' => ['Bryan', 'Ignacio', 'test.complainant2@clsu.edu.ph', 'student', 'Male', $student('26-90002', $science, 0, '2-2')],
            'student3' => ['Clarisse', 'Manalo', 'test.complainant3@clsu.edu.ph', 'student', 'Female', $student('26-90003', $business, 0, '1-3')],
            'student4' => ['Dennis', 'Soriano', 'test.complainant4@clsu.edu.ph', 'student', 'Male', $student('26-90004', $engineering, 1, '4-1')],
            'student5' => ['Ella', 'Fajardo', 'test.complainant5@clsu.edu.ph', 'student', 'Female', $student('26-90005', $science, 1, '2-1')],
            'respondent1' => ['Rico', 'Valdez', 'test.respondent1@clsu.edu.ph', 'student', 'Male', $student('26-90011', $engineering, 0, '3-2')],
            'respondent2' => ['Liza', 'Tolentino', 'test.respondent2@clsu.edu.ph', 'student', 'Female', $student('26-90012', $business, 0, '2-3')],
        ];

        $phone = 9175550100;
        foreach ($people as $key => [$first, $last, $email, $role, $gender, $extra]) {
            $password = self::WORDS[random_int(0, count(self::WORDS) - 1)] . '@' . random_int(1000, 9999);
            $account = User::createAccount([
                'first_name' => $first, 'last_name' => $last, 'email' => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'role' => $role, 'status' => 'active',
                'phone_number' => '0' . (++$phone), 'gender' => $gender,
                'birthday' => $role === 'student' ? '2005-0' . random_int(1, 9) . '-1' . random_int(0, 9) : '1985-06-15',
                'address' => 'Science City of Muñoz, Nueva Ecija',
            ] + $extra);
            if (!$account) {
                throw new RuntimeException('Could not create the account ' . $email . '.');
            }
            $this->accounts[$key] = $account->getAttributes();
            $this->credentials[] = [trim($first . ' ' . $last), $this->roleLabel($role), $email, $password];
        }
    }

    // ---- 5 online complaints (unknown respondents) -------------------------------

    private function createOnlineComplaints(): void
    {
        $complaints = [
            ['student1', '2026-09-24 12:40', 'Student Lounge, 2nd floor, College of Engineering Building',
                "I left my black backpack on a table in the Student Lounge for about ten minutes while I bought lunch. When I came back, the backpack was gone. It contained my laptop (gray, with a CLSU sticker), a calculator and my class notes. Nobody at the nearby tables saw who took it.",
                'A person in a dark blue hoodie was seen near the table shortly before; face not seen.', 'Male', 'Theft / missing belongings'],
            ['student2', '2026-09-26 16:15', 'Covered walkway beside the University Library',
                "While walking to my 4 PM class, a student I do not know shouted insults at me and called me names in front of other students. He followed me for a few meters and repeated the insults before walking away toward the parking area.",
                'Tall, about 5\'10", short curly hair, wearing a white PE uniform shirt with a red lanyard.', 'Male', 'Intimidation, Threat and Harassment'],
            ['student3', '2026-09-27 21:30', 'Online: anonymous social media account (direct messages)',
                "Since September 27, I have received repeated messages from an anonymous account with no profile photo. The messages contain insulting and inappropriate comments about my appearance and mention my class schedule, so I believe the sender is a CLSU student. I have kept screenshots.",
                'Anonymous account using the handle "@clsu.secret.admirer.0927"; the sender seems to know my class schedule.', '', 'Cyberbullying'],
            ['student4', '2026-09-29 18:05', 'Bicycle parking area near the Engineering Annex',
                "When I returned to the bicycle parking area after my laboratory class, the front wheel of my bicycle was bent and the brake cable was cut. The guard on duty said he saw someone tampering with bicycles earlier but could not identify the person.",
                'Seen by the guard: medium build, wearing a cap and a gray jacket, carrying a black sling bag.', 'Male', 'Damage to personal property'],
            ['student5', '2026-09-30 19:20', 'Outside the Women\'s Dormitory gate',
                "On my way back to the dormitory, an unknown person standing near the gate made inappropriate remarks and gestures toward me and two other residents. He left on a motorcycle when the dormitory guard approached.",
                'Wore a maroon jacket and a full-face helmet; left on a black motorcycle. Seemed to be in his early twenties.', 'Male', 'Sexual Harassment'],
        ];

        foreach ($complaints as [$who, $incidentAt, $location, $details, $description, $observedSex, $suggested]) {
            $account = $this->accounts[$who];
            $profile = ComplaintIntake::studentProfileComplainant($account);
            $post = ['complainant_type' => 'Student', 'incident_datetime' => $incidentAt, 'incident_location' => $location, 'complaint_details' => $details,
                'has_evidence' => 'no', 'witness_mode' => 'none',
                'respondent_identity' => [0 => 'unknown'], 'respondent_description' => [0 => $description], 'respondent_observed_sex' => [0 => $observedSex],
            ] + $profile['values'];
            $this->assertValid(ComplaintIntake::validateComplaint($post, []), 'online complaint of ' . $account['email'], $profile['missing']);

            // Same record as ComplaintController::store().
            $now = now()->format('Y-m-d H:i:s');
            $complaint = ['complaint_title' => 'Student Complaint', 'submitted_by_account_id' => (int) $account['account_id']]
                + ComplaintIntake::complainantRecord($post, $account) + [
                    'case_classification' => 'Unclassified',
                    'incident_datetime' => date('Y-m-d H:i:s', strtotime($incidentAt)),
                    'incident_location' => $location, 'complaint_details' => $details,
                    'status' => CaseRecord::STATUS_SUBMITTED, 'submitted_at' => $now, 'created_at' => $now, 'updated_at' => $now,
                ];
            $created = Complaint::createComplaint($complaint, ComplaintIntake::normalizeRespondents($post), ComplaintIntake::normalizeWitnesses($post), [], null, [], (int) $account['account_id']);
            Notification::createForUser((int) $account['account_id'], 'complaint_submitted', 'Complaint Submitted',
                'Your complaint was submitted successfully. Case Number: ' . $created['case_number'], 'complaints/case_details.php?id=' . (int) $created['complaint_id']);
            Notification::createForHeads('complaint_submitted', 'New Complaint Submitted',
                $created['case_number'] . ' was submitted by ' . $complaint['complainant_name'] . '.', 'cases/show.php?id=' . $created['complaint_id']);
            AuditLog::record($account, 'Complaint Submission', 'Submitted complaint ' . $created['case_number'] . '.');

            $this->cases[] = [$created['case_number'], $this->scenario($details), 'Online Complaint', $complaint['complainant_name'] . ' (' . $account['email'] . ')',
                'Unknown: ' . $description, 'Complaint Submitted / Pending Verification (unassigned)', 'Classify as "' . $suggested . '"; assign a Discipline Coordinator; identify the unknown respondent; investigate and resolve.'];
        }
    }

    // ---- 3 migrated cases (Pending Review) ----------------------------------------

    private function createMigratedCases(): void
    {
        $staff = $this->accounts['staff'];
        $controller = new LegacyCaseController();
        $state = new ReflectionClass($controller);
        $state->getProperty('user')->setValue($controller, $staff);

        $cases = [
            ['UAT-MIG-2024-001', 'Public Disturbance', '', 'Resolved', '2024-02-12', '2024-02-08 10:30', 'Room 204, College of Arts and Social Sciences Building',
                'During a lecture, the respondent repeatedly disrupted the class by shouting, using his phone loudly and arguing with the instructor after being asked to stop. The instructor reported the incident to the SDRU the same day.',
                ['Gabriel Santos', 'Male', 'Student'], [['Rafael Medina', 'Male', '24-50117', 'College of Arts and Social Sciences']], [],
                'Written warning and apology letter to the instructor.', 'Respondent submitted an apology letter; parents were informed.', '2024-03-01'],
            ['UAT-MIG-2025-014', 'Other', 'Damage to University Property', 'Under Investigation', '2025-08-20', '2025-08-18 15:45', 'Chemistry Laboratory 2, College of Science',
                'Two students were seen moving laboratory equipment without permission during a vacant period; a microscope and two glass cabinets were damaged. The laboratory custodian filed the complaint and listed the damaged items.',
                ['Engr. Patricia Lim', 'Female', 'Employee'], [['Joel Reyes', 'Male', '23-41208', 'College of Science'], ['Mark Anthony Cruz', 'Male', '23-41377', 'College of Science']], [],
                '', '', ''],
            ['UAT-MIG-2025-022', 'Intimidation, Threat and Harassment', '', 'Under Investigation', '2025-11-05', '2025-11-03 13:10', 'University canteen, main campus',
                'An argument between two students over a group project escalated in the canteen; the respondent pushed the complainant and threatened him in front of other students. A classmate witnessed the incident and gave a written statement.',
                ['Nathaniel Ortiz', 'Male', 'Student'], [['Kyle Bautista', 'Male', '22-30544', 'College of Engineering']], [['Sophia Lim', 'Female', '22-30981', 'Saw the respondent push the complainant and heard the threat.']],
                '', '', ''],
        ];

        foreach ($cases as [$number, $classification, $customClassification, $historicalStatus, $originalDate, $incidentAt, $location, $details,
                     [$complainantName, $complainantSex, $complainantType], $respondents, $witnesses, $outcome, $actionTaken, $resolutionDate]) {
            $post = ['case_number' => $number, 'case_classification' => $classification, 'custom_classification' => $customClassification,
                'complainant_type' => $complainantType, 'complainant_name' => $complainantName, 'complainant_gender' => $complainantSex,
                'complainant_contact' => '', 'complainant_department' => $complainantType === 'Employee' ? 'College of Science' : '',
                'complainant_position' => $complainantType === 'Employee' ? 'Laboratory Custodian' : '',
                'incident_datetime' => $incidentAt, 'incident_location' => $location, 'complaint_details' => $details, 'status' => $historicalStatus,
                'original_case_date' => $originalDate, 'legacy_outcome' => $outcome, 'action_taken' => $actionTaken, 'resolution_date' => $resolutionDate,
                'remarks_notes' => 'UAT sample record digitized from the paper file.', 'legacy_entry_source' => 'SDRU paper records (UAT sample)',
                'has_respondents' => 'yes', 'has_witnesses' => $witnesses ? 'yes' : 'no', 'has_evidence' => 'no', 'has_hearings' => 'no',
                'respondent_name' => array_column($respondents, 0), 'respondent_gender' => array_column($respondents, 1),
                'respondent_type' => array_fill(0, count($respondents), 'Student'), 'respondent_student_no' => array_column($respondents, 2),
                'respondent_college' => array_column($respondents, 3),
                'witness_name' => array_column($witnesses, 0), 'witness_gender' => array_column($witnesses, 1), 'witness_type' => array_fill(0, count($witnesses), 'Student'),
                'witness_student_no' => array_column($witnesses, 2), 'witness_statement' => array_column($witnesses, 3)];
            if ($complainantType === 'Student') {
                $post['complainant_student_no'] = '24-6' . random_int(1000, 9999);
            }
            $state->getProperty('post')->setValue($controller, $post);
            $this->assertValid(['errors' => $this->invokePrivate($controller, 'validateCase', $post, []), 'fields' => []], 'migrated case ' . $number);

            // Same steps as LegacyCaseController::store().
            $complaint = $this->invokePrivate($controller, 'caseInput', $post, 'create');
            $complaint['submitted_at'] = date('Y-m-d H:i:s');
            $complaint['migration_review_status'] = LegacyCase::REVIEW_PENDING;
            $created = CaseRecord::createLegacyCase($complaint, $this->invokePrivate($controller, 'normalizeRespondents', $post),
                $this->invokePrivate($controller, 'normalizeWitnesses', $post), [], [], (int) $staff['account_id'], []);
            $created['historical_status'] = $historicalStatus;
            $this->invokePrivate($controller, 'requestCreationApproval', $created);
            AuditLog::record($staff, 'Legacy Case Created', 'Digitized legacy case ' . $created['case_number'] . ' and submitted it for head approval.');

            $this->cases[] = [$created['case_number'], $this->scenario($details), 'Migrated Case', $complainantName,
                implode(', ', array_column($respondents, 0)) . ($witnesses ? ' (witness: ' . implode(', ', array_column($witnesses, 0)) . ')' : ''),
                'Historical: ' . $historicalStatus . ' · Migration: ' . LegacyCase::REVIEW_PENDING,
                'Head reviews the migrated record: approve it, or return it for revision so Staff can correct and resubmit.'];
        }
    }

    // ---- 5 staff-encoded complaints ------------------------------------------------

    private function createStaffEncodedComplaints(): void
    {
        $staff = $this->accounts['staff'];
        $controller = new StaffComplaintController();
        $engineering = 'College of Engineering';

        $known = fn (string $name, string $sex, string $studentNo, string $college, int $course, string $section, string $details = '') => [
            'name' => $name, 'gender' => $sex, 'student_no' => $studentNo, 'college' => $college,
            'course' => Courses::forCollege($college)[$course], 'section' => $section, 'details' => $details,
        ];
        $complaints = [
            ['Walk-in', ['received' => '2026-10-01 09:15'], ['Gino Paredes', 'Male', 20, '26-71001', $engineering, 0, '3-1', '09176660101', ''],
                '2026-09-30 14:20', 'Hallway outside Room 105, College of Engineering',
                'The complainant came to the SDRU office and reported that a classmate repeatedly cursed at him and made insulting remarks about his family during a group activity, in front of other students.',
                [$known('Rico Valdez', 'Male', '26-90011', $engineering, 0, '3-2', 'Classmate in the same section.')], [], 'Verbal misconduct',
                'Verify (assign a Discipline Coordinator); link Rico Valdez to test.respondent1@clsu.edu.ph; release to respondent; counter-statement; hearing; resolve.'],
            ['Email', ['received' => '2026-10-01 16:40'], ['Hazel Ramirez', 'Female', 19, '26-71002', 'College of Science', 0, '2-1', '', 'hazel.ramirez.uat@example.com'],
                '2026-09-28 11:00', 'Dormitory Building B, Room 12',
                'The complainant emailed the SDRU: her roommate borrowed her tablet without permission and returned it with a cracked screen, then refused to discuss repairing or replacing it.',
                [$known('Paolo Lacson', 'Male', '26-71102', 'College of Science', 0, '2-1', 'Roommate in Dormitory Building B.')], [], 'Damage to personal property',
                'Verify; ask the complainant to link her account with the claim code; investigate; reject or return for revision to test those paths.'],
            ['Letter', ['received' => '2026-10-02 08:30'], ['Iris Navarro', 'Female', 21, '26-71003', 'College of Business and Accountancy', 0, '2-3', '09176660103', ''],
                '2026-09-25 17:30', 'Basketball court near the Gymnasium',
                'In a handwritten letter, the complainant reports a continuing conflict with a classmate that turned into a shouting match and pushing at the basketball court. A friend tried to separate them.',
                [$known('Liza Tolentino', 'Female', '26-90012', 'College of Business and Accountancy', 0, '2-3')],
                [['name' => 'Joanna Cruz', 'gender' => 'Female', 'statement' => 'Saw the argument and helped separate them.']], 'Student conflict',
                'Verify; link Liza Tolentino to test.respondent2@clsu.edu.ph; hearing with witness; resolve; then assign reformation (complainant and/or respondent) to test the reformation workflow.'],
            ['Parent/Guardian', ['received' => '2026-10-02 10:05', 'delivery' => 'Walk-in', 'reporter' => ['Rosario Aquino', 'Parent', '09176660204']],
                ['Kevin Aquino', 'Male', 18, '26-71004', $engineering, 1, '1-2', '09176660104', ''],
                '2026-09-29 07:45', 'Jeepney terminal at the university main gate',
                'The complainant\'s mother came to the SDRU office to report that her son was shoved and threatened by an older student at the jeepney terminal, and that the student demanded money from him.',
                [$known('Nathan Cruz', 'Male', '26-71104', $engineering, 1, '3-1')], [], 'Intimidation, Threat and Harassment',
                'Verify; confirm the Reporter (parent) and Complainant (student) are shown separately; invite the respondent by email; investigate; escalate if needed.'],
            ['Referral', ['received' => '2026-10-02 14:20', 'office' => 'Office of the College Dean, College of Engineering', 'reporter' => ['Ramon Cortez', 'Referring Office', '09176660205']],
                ['Maria Lourdes Santos', 'Female', 20, '26-71005', $engineering, 0, '2-2', '09176660105', ''],
                '2026-09-26 15:00', 'Computer Laboratory 3, College of Engineering',
                'The College Dean\'s office referred a complaint: during a laboratory exam, a classmate took photos of the complainant\'s answers without consent and shared them in a group chat.',
                [$known('Victor Ramos', 'Male', '26-71105', $engineering, 0, '2-2')], [], 'Other: Academic misconduct',
                'Verify; check the referring office is displayed; investigate; resolve with an outcome.'],
        ];

        foreach ($complaints as [$source, $intake, [$name, $sex, $age, $studentNo, $college, $course, $section, $contact, $email], $incidentAt, $location, $details,
                     $respondents, $witnesses, $suggested, $workflow]) {
            [$receivedDate, $receivedTime] = explode(' ', $intake['received']);
            $post = ['complaint_source' => $source, 'delivery_channel' => $intake['delivery'] ?? '', 'referring_office' => $intake['office'] ?? '',
                'received_date' => $receivedDate, 'received_time' => $receivedTime, 'confirm_read_back' => '1', 'confirm_privacy_notice' => '1',
                'complainant_type' => 'Student', 'complainant_name' => $name, 'complainant_gender' => $sex, 'complainant_age' => (string) $age,
                'complainant_student_no' => $studentNo, 'complainant_college' => $college, 'complainant_course' => Courses::forCollege($college)[$course],
                'complainant_section' => $section, 'complainant_contact' => $contact, 'complainant_email' => $email,
                'incident_datetime' => $incidentAt, 'incident_location' => $location, 'complaint_details' => $details, 'has_evidence' => 'no',
                'witness_mode' => $witnesses ? 'known' : 'none'];
            if (!empty($intake['reporter'])) {
                [$reporterName, $relationship, $reporterContact] = $intake['reporter'];
                $post += ['reported_on_behalf' => '1', 'reporter_name' => $reporterName, 'reporter_relationship' => $relationship, 'reporter_contact' => $reporterContact];
            }
            foreach ($respondents as $index => $person) {
                foreach (['identity' => 'known', 'name' => $person['name'], 'type' => 'Student', 'gender' => $person['gender'], 'student_no' => $person['student_no'],
                             'college' => $person['college'], 'course' => $person['course'], 'section' => $person['section'], 'details' => $person['details']] as $field => $value) {
                    $post['respondent_' . $field][$index] = $value;
                }
            }
            foreach ($witnesses as $index => $person) {
                foreach (['identity' => 'known', 'name' => $person['name'], 'type' => 'Student', 'gender' => $person['gender'], 'statement' => $person['statement']] as $field => $value) {
                    $post['witness_' . $field][$index] = $value;
                }
            }

            // Same validation and record as StaffComplaintController::store().
            $validation = ComplaintIntake::validateComplaint($post, [], true);
            $intakeResult = $this->invokePrivate($controller, 'validateIntake', $post);
            $this->assertValid(['errors' => array_merge($validation['errors'], $intakeResult['errors']), 'fields' => $validation['fields'] + $intakeResult['fields']], 'staff complaint of ' . $name);

            $now = now()->format('Y-m-d H:i:s');
            $complaint = ['complaint_title' => 'Staff-Assisted Complaint', 'submitted_by_account_id' => null, 'encoded_by_account_id' => (int) $staff['account_id']]
                + ComplaintIntake::complainantRecord($post) + [
                    'case_classification' => 'Unclassified', 'incident_datetime' => date('Y-m-d H:i:s', strtotime($incidentAt)),
                    'incident_location' => $location, 'complaint_details' => $details,
                    'status' => CaseRecord::STATUS_SUBMITTED, 'case_source' => CaseRecord::SOURCE_STAFF_ASSISTED,
                ] + $intakeResult['values'] + ['submitted_at' => $now, 'created_at' => $now, 'updated_at' => $now];
            $created = Complaint::createComplaint($complaint, ComplaintIntake::normalizeRespondents($post), ComplaintIntake::normalizeWitnesses($post), [], [
                'action' => 'Complaint Encoded by Staff', 'previous_status' => null, 'new_status' => CaseRecord::STATUS_SUBMITTED,
                'remarks' => $this->invokePrivate($controller, 'intakeSummary', $intakeResult['values']), 'created_by_account_id' => (int) $staff['account_id'],
            ], [], (int) $staff['account_id']);
            $claimCode = ComplaintAccountLink::issueClaimCode((int) $created['complaint_id'], (int) $staff['account_id']);
            $sourceLabel = $this->invokePrivate($controller, 'sourceLabel', $created);
            Notification::createForHeads('staff_complaint_encoded', 'New Staff-Assisted Complaint',
                $created['case_number'] . ' (' . $sourceLabel . ') was encoded by ' . $staff['first_name'] . ' ' . $staff['last_name'] . ' and is awaiting your verification.',
                'cases/show.php?id=' . $created['complaint_id']);
            AuditLog::record($staff, 'Staff-Assisted Complaint Encoded', 'Encoded staff-assisted complaint ' . $created['case_number'] . ' for ' . $created['complainant_name']
                . ' (' . $sourceLabel . ', received ' . date('M d, Y', strtotime((string) $created['received_at'])) . ').');
            AuditLog::record($staff, 'Complaint Claim Code Issued', 'Issued a complainant claim code for ' . $created['case_number'] . '.');

            $reporter = !empty($intake['reporter']) ? ' · Reporter: ' . $intake['reporter'][0] . ' (' . $intake['reporter'][1] . ')' : '';
            $this->cases[] = [$created['case_number'], $this->scenario($details), 'Staff-Encoded (' . $sourceLabel . ')', $name . $reporter . ' · claim code ' . $claimCode,
                implode(', ', array_column($respondents, 'name')) . ($witnesses ? ' (witness: ' . implode(', ', array_column($witnesses, 'name')) . ')' : ''),
                CaseRecord::STATUS_SUBMITTED, 'Suggested classification "' . $suggested . '". ' . $workflow];
        }
    }

    // ---- Helpers --------------------------------------------------------------------

    private function invokePrivate(object $controller, string $method, ...$arguments)
    {
        $reflection = new ReflectionMethod($controller, $method);
        return $reflection->invoke($controller, ...$arguments);
    }

    private function assertValid(array $validation, string $what, array $missingProfile = []): void
    {
        $problems = array_merge($missingProfile ? ['Missing profile: ' . implode(', ', $missingProfile)] : [], $validation['errors'], array_values($validation['fields']));
        if ($problems) {
            throw new RuntimeException('Invalid UAT data for ' . $what . ': ' . implode(' ', $problems));
        }
    }

    private function scenario(string $details): string
    {
        return mb_strimwidth($details, 0, 70, '…');
    }

    private function roleLabel(string $role): string
    {
        return ['head-of-sdru' => 'Head of SDRU', 'coordinator' => 'Discipline Coordinator', 'reformation-coordinator' => 'Reformation Coordinator',
            'sdru-staff' => 'SDRU Staff', 'student' => 'Student'][$role] ?? $role;
    }

    private function report(): void
    {
        $lines = ['DARIS UAT dataset (daris_dev) — generated ' . now()->format('Y-m-d H:i') . '. Development only; do not commit.', '', 'TEST CREDENTIALS'];
        foreach ($this->credentials as [$name, $role, $email, $password]) {
            $lines[] = str_pad($name, 22) . str_pad($role, 26) . str_pad($email, 34) . $password;
        }
        $lines[] = '';
        $lines[] = 'SAMPLE CASES';
        foreach ($this->cases as $case) {
            $lines[] = implode(' | ', $case);
        }
        $path = storage_path('app/private/uat_credentials.txt');
        if (!is_dir(dirname($path))) mkdir(dirname($path), 0775, true);
        file_put_contents($path, implode(PHP_EOL, $lines) . PHP_EOL);

        $this->command?->table(['Name', 'Role', 'Email', 'Temporary Password'], $this->credentials);
        $this->command?->table(['Case Number', 'Scenario', 'Type', 'Complainant', 'Respondent', 'Initial Status'], array_map(fn ($c) => array_slice($c, 0, 6), $this->cases));
        $this->command?->info('Saved to ' . $path . ' (git-ignored).');
    }
}
