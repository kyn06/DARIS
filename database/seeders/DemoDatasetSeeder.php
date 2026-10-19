<?php

namespace Database\Seeders;

use App\Helpers\Courses;
use App\Models\CaseRecord;
use App\Models\SubmissionVersion;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Synthetic demonstration dataset: 105 fictional SDRU cases (2023–2026) with complete,
 * chronological histories, audit logs, messages, notifications, hearings and reformation records.
 *
 *   DB_DATABASE=daris_demo php artisan db:seed --class=DemoDatasetSeeder
 *
 * Runs only with APP_ENV=local on the dedicated daris_demo database. Every row it inserts is
 * listed in demo_dataset_rows, so a re-run first removes exactly its previous rows (accounts,
 * settings and anything else in the database are left alone) and then rebuilds the same data
 * (fixed random seed). Nothing is sent: rows are written directly with their historical
 * timestamps instead of through Notification/Mailer, and the mailer is forced to "array".
 *
 * Case sources: 30 Online Submission, 38 Staff-Assisted (manually encoded walk-in, letter,
 * email and referral complaints, with their original received dates), 37 Legacy (migrated
 * from the old SDRU case tracker, keeping legacy case numbers and original case dates; only
 * the migration itself is recorded, not invented step-by-step histories).
 */
class DemoDatasetSeeder extends Seeder
{
    private const DATABASE = 'daris_demo';
    private const DOMAIN = 'demo.daris.local';
    private const TRACK = 'demo_dataset_rows';
    private const SEED = 20261019;
    private const NOW = '2026-10-19 08:30:00';
    private const FILE_DIR = 'evidence/demo'; // under storage/app (git-ignored)

    /** Primary keys, in the order rows are removed on a re-run (children first). */
    private const TABLES = [
        'notifications' => 'notification_id', 'audit_logs' => 'audit_log_id', 'case_messages' => 'message_id',
        'conversation_participants' => 'participant_id', 'complaint_evidence' => 'evidence_id', 'reformation_reports' => 'report_id',
        'reformation_records' => 'reformation_record_id', 'reformation_participants' => 'participant_id',
        'counter_statements' => 'counter_statement_id', 'hearings' => 'hearing_id', 'case_updates' => 'update_id',
        'case_approvals' => 'approval_id', 'case_history' => 'history_id', 'submission_versions' => 'version_id',
        'complaint_account_links' => 'link_id', 'complaint_witnesses' => 'witness_id', 'complaint_respondents' => 'respondent_id',
        'complaints' => 'complaint_id', 'accounts' => 'account_id',
    ];

    private const CLASSIFICATIONS = [
        'Intimidation, Threat and Harassment' => 17, 'Cyberbullying' => 15, 'Physical Assault' => 13, 'Public Disturbance' => 12,
        'Bringing Intoxicating Beverages/Drinks within the University Premises' => 9, 'Plagiarism' => 8, 'Sexual Harassment' => 8,
        'Forging, falsifying public documents, and misinterpretation of fact' => 7, 'Hazing' => 5, 'Attempted Rape' => 2,
    ];
    private const SERIOUS = ['Sexual Harassment', 'Hazing', 'Attempted Rape', 'Physical Assault'];
    private const COLLEGES = [
        'College of Engineering' => 18, 'College of Arts and Social Sciences' => 14, 'College of Business and Accountancy' => 14,
        'College of Education' => 13, 'College of Science' => 11, 'College of Agriculture' => 10,
        'College of Home Science and Industry' => 9, 'College of Veterinary Science and Medicine' => 6, 'College of Fisheries' => 5,
    ];
    // Academic calendar: busy during semesters, quiet in May–July and December.
    private const MONTH_WEIGHTS = [1 => 9, 2 => 11, 3 => 12, 4 => 8, 5 => 4, 6 => 3, 7 => 4, 8 => 9, 9 => 12, 10 => 12, 11 => 10, 12 => 5];

    private const MALE = ['Joshua', 'Mark Anthony', 'John Paul', 'Carlo', 'Miguel', 'Paolo', 'Rafael', 'Jerome', 'Kenneth', 'Christian', 'Adrian', 'Vince',
        'Angelo', 'Bryan', 'Renz', 'Lance', 'Patrick', 'Gerald', 'Nathaniel', 'Jericho', 'Elmer', 'Rodel', 'Kyle', 'Jasper', 'Marvin', 'Dominic'];
    private const FEMALE = ['Andrea', 'Patricia', 'Kimberly', 'Nicole', 'Angelica', 'Camille', 'Bea', 'Trisha', 'Hannah', 'Jasmine', 'Princess', 'Mikaela',
        'Ella', 'Danica', 'Shaira', 'Lovely', 'Czarina', 'Rhea', 'Joanna', 'Kristine', 'Alyssa', 'Margarette', 'Janelle', 'Erika', 'Frances', 'Gwyneth'];
    private const SURNAMES = ['Dela Cruz', 'Garcia', 'Reyes', 'Ramos', 'Mendoza', 'Santos', 'Flores', 'Gonzales', 'Bautista', 'Villanueva', 'Fernando',
        'Castillo', 'Aquino', 'Pascual', 'Domingo', 'Salazar', 'Manalo', 'Tolentino', 'Lacson', 'Valdez', 'Soriano', 'Ignacio', 'Roxas', 'Agustin',
        'Cabrera', 'Mercado', 'De Leon', 'Esguerra', 'Galvez', 'Panganiban', 'Sison', 'Ocampo', 'Lagman', 'Macaraeg', 'Pangilinan', 'Quiambao',
        'Dizon', 'Tiongson', 'Samonte', 'Vergara', 'Alcantara', 'Gatchalian', 'Mallari', 'Pineda', 'Sarmiento', 'Basa', 'Corpuz', 'Tadeo'];
    private const LOCATIONS = ['Covered walkway beside the University Library', 'Student Lounge, College of Engineering Building', 'University canteen, main campus',
        'Room 204, College of Arts and Social Sciences Building', 'Basketball court near the Gymnasium', 'Men\'s Dormitory, Building C',
        'Women\'s Dormitory gate', 'Jeepney terminal at the university main gate', 'Computer Laboratory 3, College of Engineering',
        'Freedom Park near the Administration Building', 'Parking area beside the College of Business and Accountancy', 'CLSU Oval, during intramurals',
        'Hallway outside the College of Education faculty room', 'Agricultural Science Building, 2nd floor', 'Online: class group chat (Messenger)',
        'Online: Facebook confession page', 'Boarding house area, Brgy. Bantug (off-campus, student organization activity)', 'Fisheries laboratory building'];
    private const UAS = [
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36',
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:132.0) Gecko/20100101 Firefox/132.0',
        'Mozilla/5.0 (Linux; Android 14; SM-A256E) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Mobile Safari/537.36',
        'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1',
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_6) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.6 Safari/605.1.15',
    ];

    private DateTimeZone $tz;
    private DateTimeImmutable $now;
    private string $password = '';
    private string $termsVersion = '';
    private array $acct = [];          // key => account row (staff roles)
    private array $heads = [];
    private array $students = [];      // demo complainant student accounts
    private array $respondentPool = []; // demo respondent student accounts (some reused: repeat respondents)
    private array $actorIp = [];
    private array $activity = [];      // account_id => [Y-m-d => earliest DateTimeImmutable]
    private array $firstActivity = [];
    private array $pairs = [];
    private array $usedEmails = [];
    private array $samples = [];
    private array $counts = [];
    private int $legacySeq = 0;
    private int $upcomingHearings = 0;

    public function run(): void
    {
        if (!app()->environment('local') || DB::connection()->getDatabaseName() !== self::DATABASE) {
            throw new RuntimeException('DemoDatasetSeeder runs only with APP_ENV=local on the ' . self::DATABASE . ' database.');
        }
        config(['mail.default' => 'array']);
        mt_srand(self::SEED);
        $this->tz = new DateTimeZone('Asia/Manila');
        $this->now = new DateTimeImmutable(self::NOW, $this->tz);
        $this->termsVersion = (string) config('daris.terms_version');
        $this->password = 'Demo-' . random_int(1000, 9999) . '!';

        $this->ensureTrackingTable();
        $this->removePreviousRun();
        DB::transaction(function () {
            $this->createStaffAccounts();
            foreach ($this->plan() as $spec) {
                $spec['source'] === 'legacy' ? $this->buildLegacyCase($spec) : $this->buildDigitalCase($spec);
            }
            $this->recordLogins();
            $this->finalizeAccounts();
        });
        $this->report();
    }

    // =====================================================================
    // Tracking and re-run cleanup
    // =====================================================================

    private function ensureTrackingTable(): void
    {
        if (!Schema::hasTable(self::TRACK)) {
            Schema::create(self::TRACK, function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('table_name', 64);
                $table->unsignedBigInteger('row_id');
                $table->index(['table_name', 'row_id']);
            });
        }
    }

    private function removePreviousRun(): void
    {
        $tracked = DB::table(self::TRACK)->get()->groupBy('table_name')->map(fn ($rows) => $rows->pluck('row_id')->all());
        if ($tracked->isEmpty()) return;

        DB::transaction(function () use ($tracked) {
            $caseIds = $tracked->get('complaints', []);
            foreach (self::TABLES as $table => $key) {
                foreach (array_chunk($tracked->get($table, []), 500) as $ids) {
                    DB::table($table)->whereIn($key, $ids)->delete();
                }
                // Rows other people added to the demo cases while trying the demo.
                if ($caseIds && $table !== 'accounts' && $table !== 'complaints' && Schema::hasColumn($table, 'complaint_id')) {
                    foreach (array_chunk($caseIds, 500) as $ids) DB::table($table)->whereIn('complaint_id', $ids)->delete();
                }
            }
            DB::table(self::TRACK)->delete();
        });
        $dir = storage_path('app/' . self::FILE_DIR);
        foreach (glob($dir . '/*') ?: [] as $file) @unlink($file);
        $this->command?->warn('Removed the previous demo run: ' . count($caseIds = $tracked->get('complaints', [])) . ' cases, '
            . count($tracked->get('accounts', [])) . ' demo accounts.');
    }

    private function ins(string $table, array $row): int
    {
        $id = (int) DB::table($table)->insertGetId($row);
        DB::table(self::TRACK)->insert(['table_name' => $table, 'row_id' => $id]);
        $this->counts[$table] = ($this->counts[$table] ?? 0) + 1;
        return $id;
    }

    // =====================================================================
    // Accounts
    // =====================================================================

    private function createStaffAccounts(): void
    {
        $existing = fn (string $role, ?string $email = null) => (array) (DB::table('accounts')->where('role', $role)->where('status', 'active')
            ->where('email', 'not like', '%@' . self::DOMAIN)->when($email, fn ($q) => $q->where('email', $email))->orderBy('account_id')->first() ?? []);

        $this->heads = array_values(array_filter([$existing('head-of-sdru')]));
        if (!$this->heads) {
            $this->heads[] = $this->staffAccount('Lorna', 'Villareal', 'head-of-sdru', 'Female', '2022-06-01 09:00:00', 'Head, Student Discipline and Reformation Unit');
        }
        $this->acct['head'] = $this->heads[0];

        $coord = $existing('coordinator');
        $this->acct['coord_existing'] = $coord ?: $this->staffAccount('Kassandra', 'Ferrer', 'coordinator', 'Female', '2022-07-01 09:00:00', 'Discipline Coordinator');
        $this->acct['coord_ramon'] = $this->staffAccount('Ramon', 'Bautista', 'coordinator', 'Male', '2022-07-11 08:30:00', 'Discipline Coordinator');
        $this->acct['coord_cristina'] = $this->staffAccount('Cristina', 'Mendoza', 'coordinator', 'Female', '2022-08-01 08:30:00', 'Discipline Coordinator');
        $this->acct['coord_allan'] = $this->staffAccount('Allan', 'Navarro', 'coordinator', 'Male', '2024-06-17 08:30:00', 'Discipline Coordinator');

        $reform = $existing('reformation-coordinator');
        $this->acct['reform_existing'] = $reform ?: $this->staffAccount('Teresa', 'Galang', 'reformation-coordinator', 'Female', '2022-07-01 09:00:00', 'Reformation Coordinator');
        $this->acct['reform_josefina'] = $this->staffAccount('Josefina', 'Aguilar', 'reformation-coordinator', 'Female', '2022-08-15 08:30:00', 'Guidance Counselor / Reformation Coordinator');

        $staff = $existing('sdru-staff', 'staff.sdru@daris.local') ?: $existing('sdru-staff');
        $this->acct['staff_existing'] = $staff ?: $this->staffAccount('Jomar', 'Pineda', 'sdru-staff', 'Male', '2022-07-01 09:00:00', 'SDRU Staff');
        $this->acct['staff_liezel'] = $this->staffAccount('Liezel', 'Ramos', 'sdru-staff', 'Female', '2022-09-05 08:30:00', 'Administrative Aide, SDRU');
    }

    private function staffAccount(string $first, string $last, string $role, string $gender, string $createdAt, string $position): array
    {
        return $this->account($first, $last, $role, $gender, [
            'employee_number' => sprintf('EMP-%04d', mt_rand(1000, 9999)), 'department' => 'Student Discipline and Reformation Unit',
            'position' => $position, 'birthday' => sprintf('19%02d-%02d-%02d', mt_rand(72, 92), mt_rand(1, 12), mt_rand(1, 28)),
        ], new DateTimeImmutable($createdAt, $this->tz));
    }

    private function account(string $first, string $last, string $role, string $gender, array $extra, DateTimeImmutable $createdAt): array
    {
        $base = strtolower(preg_replace('/[^a-z]+/i', '.', $first . ' ' . $last));
        $email = trim($base, '.') . '@' . self::DOMAIN;
        for ($n = 2; isset($this->usedEmails[$email]); $n++) $email = trim($base, '.') . $n . '@' . self::DOMAIN;
        $this->usedEmails[$email] = true;
        $row = [
            'first_name' => $first, 'last_name' => $last, 'email' => $email, 'password_hash' => password_hash($this->password, PASSWORD_DEFAULT),
            'role' => $role, 'status' => 'active', 'gender' => $gender, 'phone_number' => '09' . mt_rand(150000000, 999999999),
            'address' => $this->pick(['Science City of Muñoz, Nueva Ecija', 'Brgy. Bantug, Science City of Muñoz', 'San Jose City, Nueva Ecija',
                'Talavera, Nueva Ecija', 'Cabanatuan City, Nueva Ecija', 'Guimba, Nueva Ecija', 'Tarlac City, Tarlac', 'Sto. Domingo, Nueva Ecija']),
            'terms_accepted_version' => $this->termsVersion ?: null, 'terms_accepted_at' => $this->fmt($createdAt),
            'created_at' => $this->fmt($createdAt), 'updated_at' => $this->fmt($createdAt),
        ] + $extra;
        $row['account_id'] = $this->ins('accounts', $row);
        $this->actorIp[$row['account_id']] = in_array($role, ['student', 'private-individual'], true)
            ? '136.158.' . mt_rand(1, 250) . '.' . mt_rand(2, 250) : '10.20.' . mt_rand(1, 30) . '.' . mt_rand(10, 240);
        return $row;
    }

    private function studentAccount(array $person, DateTimeImmutable $before): array
    {
        $created = $before->modify('-' . mt_rand(20, 400) . ' days');
        $floor = new DateTimeImmutable('2022-08-01 09:00:00', $this->tz);
        if ($created < $floor) $created = $floor->modify('+' . mt_rand(0, 60) . ' days');
        return $this->account($person['first'], $person['last'], 'student', $person['sex'], [
            'student_number' => $person['student_no'], 'college' => $person['college'], 'course' => $person['course'], 'section' => $person['section'],
            'birthday' => $person['birthday'],
        ], $this->office($created));
    }

    /** Demo accounts get created_at just before their first recorded activity. */
    private function finalizeAccounts(): void
    {
        foreach ($this->firstActivity as $accountId => $first) {
            if (!isset($this->actorIp[$accountId])) continue; // only accounts this seeder created
            $created = DB::table('accounts')->where('account_id', $accountId)->value('created_at');
            if ($created && new DateTimeImmutable($created, $this->tz) > $first) {
                DB::table('accounts')->where('account_id', $accountId)->update(['created_at' => $this->fmt($first->modify('-' . mt_rand(1, 20) . ' days')), 'updated_at' => $this->fmt($first)]);
            }
        }
    }

    // =====================================================================
    // Plan: 105 cases by source, year and end state
    // =====================================================================

    private function plan(): array
    {
        $digital = [
            'online' => [
                2023 => ['archived_resolved' => 2, 'archived_reformation' => 1, 'archived_rejected' => 1, 'archived_escalated' => 1],
                2024 => ['archived_resolved' => 3, 'archived_reformation' => 2, 'archived_rejected' => 1, 'resolved' => 1],
                2025 => ['archived_resolved' => 2, 'archived_reformation' => 2, 'resolved' => 2, 'escalated' => 1, 'rejected' => 1],
                2026 => ['submitted' => 3, 'returned' => 1, 'verified' => 1, 'under_investigation' => 2, 'reformation_in_progress' => 1, 'awaiting_reformation' => 1, 'resolved' => 1],
            ],
            'encoded' => [
                2023 => ['archived_resolved' => 5, 'archived_reformation' => 2, 'archived_escalated' => 1, 'archived_rejected' => 1],
                2024 => ['archived_resolved' => 4, 'archived_reformation' => 2, 'resolved' => 2, 'archived_rejected' => 1, 'escalated' => 1],
                2025 => ['archived_resolved' => 3, 'archived_reformation' => 2, 'resolved' => 2, 'escalated' => 1, 'rejected' => 1, 'archived_escalated' => 1],
                2026 => ['submitted' => 2, 'verified' => 1, 'under_investigation' => 3, 'for_reformation' => 1, 'reformation_completed' => 1, 'resolved' => 1],
            ],
        ];
        $legacy = [
            2023 => ['Archived' => 8, 'Resolved' => 3, 'Escalated' => 1],
            2024 => ['Archived' => 6, 'Resolved' => 4, 'Escalated' => 1],
            2025 => ['Archived' => 3, 'Resolved' => 4, 'Under Investigation' => 1, 'Escalated' => 1],
            2026 => ['Resolved' => 2, 'Under Investigation' => 2, 'Archived' => 1],
        ];
        // 2026 cases that are still open get dates that fit their stage.
        $windows = [
            'submitted' => ['2026-09-28', '2026-10-16'], 'returned' => ['2026-09-14', '2026-10-06'], 'verified' => ['2026-09-08', '2026-10-09'],
            'under_investigation' => ['2026-06-15', '2026-09-22'], 'resolved' => ['2026-03-02', '2026-07-24'], 'for_reformation' => ['2026-05-04', '2026-07-31'],
            'reformation_in_progress' => ['2026-02-02', '2026-05-15'], 'awaiting_reformation' => ['2026-01-12', '2026-04-17'],
            'reformation_completed' => ['2026-01-12', '2026-03-20'],
        ];

        $specs = [];
        foreach ($digital as $source => $years) {
            foreach ($years as $year => $paths) {
                foreach ($paths as $path => $n) {
                    for ($i = 0; $i < $n; $i++) {
                        $date = ($year === 2026 && isset($windows[$path]))
                            ? $this->randomDate($windows[$path][0], $windows[$path][1]) : $this->sampleDate($year);
                        $specs[] = ['source' => $source, 'year' => $year, 'path' => $path, 'date' => $date];
                    }
                }
            }
        }
        foreach ($legacy as $year => $statuses) {
            foreach ($statuses as $status => $n) {
                for ($i = 0; $i < $n; $i++) {
                    $date = $year === 2026 ? $this->randomDate('2026-01-06', '2026-03-27') : $this->sampleDate($year);
                    $specs[] = ['source' => 'legacy', 'year' => $year, 'status' => $status, 'date' => $date];
                }
            }
        }
        // Digital cases are numbered (SDRU-YYYYMMDD-NNNN, yearly sequence) and built in date order.
        usort($specs, fn ($a, $b) => $a['date'] <=> $b['date']);
        $sequence = [];
        foreach ($specs as &$spec) {
            if ($spec['source'] !== 'legacy') {
                $y = (int) $spec['date']->format('Y');
                $sequence[$y] = ($sequence[$y] ?? 0) + 1;
                $spec['case_number'] = 'SDRU-' . $spec['date']->format('Ymd') . '-' . sprintf('%04d', $sequence[$y]);
            }
        }
        unset($spec);
        return $specs;
    }

    // =====================================================================
    // Digital cases (online + staff-assisted): full workflow history
    // =====================================================================

    private function buildDigitalCase(array $spec)
    {
        $path = $spec['path'];
        $online = $spec['source'] === 'online';
        $classification = $this->classificationFor($path);
        $complainant = $this->person(null, $online ? 'Student' : $this->weighted(['Student' => 70, 'Employee' => 14, 'Private Individual' => 16]));
        $complainant['type'] = $complainant['type'] ?? 'Student';
        $respondents = $this->respondentsFor($complainant, $classification, $online, $spec['year']);
        $witnesses = mt_rand(1, 100) <= 38 ? array_map(fn () => $this->person(), range(1, mt_rand(1, 2))) : [];
        $coordinator = $this->coordinatorFor($spec['date']);
        $staff = mt_rand(1, 100) <= 55 ? $this->acct['staff_existing'] : $this->acct['staff_liezel'];
        $head = $this->acct['head'];
        $reformer = ($spec['year'] >= 2026 || mt_rand(1, 100) <= 40) ? $this->acct['reform_existing'] : $this->acct['reform_josefina'];
        $incidentAt = $spec['date']->modify('-' . mt_rand(0, 9) . ' days')->setTime(mt_rand(7, 20), $this->pick([0, 10, 15, 20, 30, 40, 45, 50]));
        $location = $this->locationFor($classification);
        [$details, $respondentDescription] = $this->narrative($classification, $location, $incidentAt);
        $caseNumber = $spec['case_number'];
        $reached = fn (string $stage) => $this->reaches($path, $stage);

        // ---- Intake ------------------------------------------------------------------
        $complainantAccount = null;
        $t = $online ? $this->anyTime($spec['date']) : $this->office($spec['date']);
        $row = [
            'case_number' => $caseNumber, 'case_classification' => 'Unclassified', 'incident_datetime' => $this->fmt($incidentAt),
            'incident_location' => $location, 'complaint_details' => $details, 'status' => CaseRecord::STATUS_SUBMITTED,
            'submitted_at' => $this->fmt($t), 'created_at' => $this->fmt($t), 'updated_at' => $this->fmt($t),
        ];
        if ($online) {
            $complainantAccount = $this->complainantAccount($complainant, $t);
            $complainant = $this->personFromAccount($complainantAccount, $complainant);
            $row += ['complaint_title' => 'Student Complaint', 'submitted_by_account_id' => $complainantAccount['account_id'], 'case_source' => CaseRecord::SOURCE_ONLINE];
        } else {
            $received = $t->modify('-' . mt_rand(0, 2) . ' days');
            $received = $this->office($received->setTime(8, 0));
            if ($received > $t) $received = $t->modify('-' . mt_rand(30, 180) . ' minutes');
            $channel = $this->weighted(['Walk-in' => 46, 'Letter' => 18, 'Email' => 18, 'Referral' => 18]);
            $intake = ['intake_channel' => $channel, 'received_at' => $this->fmt($received)];
            if ($channel === 'Referral') {
                $intake['referring_office'] = $this->pick(['Office of the College Dean, ' . ($complainant['college'] ?? 'College of Engineering'), 'Guidance and Counseling Office',
                    'Office of Student Affairs', 'University Security Office', 'Dormitory Management Office']);
            }
            if ($complainant['type'] === 'Student' && mt_rand(1, 100) <= 22) {
                $intake += ['reported_on_behalf' => 1, 'reporter_name' => $this->pick(self::FEMALE) . ' ' . $complainant['last'],
                    'reporter_relationship' => 'Parent', 'reporter_contact' => '09' . mt_rand(150000000, 999999999)];
            }
            $row += ['complaint_title' => 'Staff-Assisted Complaint', 'submitted_by_account_id' => null, 'encoded_by_account_id' => $staff['account_id'],
                'case_source' => CaseRecord::SOURCE_STAFF_ASSISTED] + $intake;
        }
        $row += $this->complainantColumns($complainant);
        $id = $this->ins('complaints', $row);
        $case = ['id' => $id, 'number' => $caseNumber, 'complainant' => $complainantAccount, 'online' => $online, 'source' => $row['case_source'],
            'status' => CaseRecord::STATUS_SUBMITTED, 'path' => $path, 'staff' => $staff];

        $respondentRows = [];
        foreach ($respondents as $r) {
            $respondentRows[] = $r + ['respondent_id' => $this->ins('complaint_respondents', $this->respondentColumns($r) + ['complaint_id' => $id, 'created_at' => $this->fmt($t)])];
        }
        foreach ($witnesses as $w) {
            $this->ins('complaint_witnesses', ['complaint_id' => $id, 'identity_status' => 'known', 'person_type' => 'Student', 'full_name' => $w['first'] . ' ' . $w['last'],
                'gender' => $w['sex'], 'student_no' => $w['student_no'], 'college' => $w['college'], 'course_year' => $w['course'] . ' ' . $w['section'],
                'statement' => $this->pick(['Saw the incident while passing by and stayed until it ended.', 'Was with the complainant when it happened.',
                    'Heard the argument and saw the respondent leave the area.', 'Received the screenshots from the complainant on the same day.']),
                'created_at' => $this->fmt($t)]);
        }
        if (mt_rand(1, 100) <= 45) {
            foreach (range(1, mt_rand(1, 2)) as $n) {
                $this->evidence($id, $online ? $complainantAccount['account_id'] : $staff['account_id'], $t,
                    $this->pick(['Screenshot of messages', 'Photo of the incident area', 'Written statement', 'Medical certificate', 'Copy of class record']) . " $n", $caseNumber);
            }
        }
        $this->baselineVersion($id, $online ? $complainantAccount['account_id'] : $staff['account_id'], $t);

        if ($online) {
            $this->audit($complainantAccount, 'Complaint Submission', 'Submitted complaint ' . $caseNumber . '.', $t);
            $this->notify($complainantAccount['account_id'], 'complaint_submitted', 'Complaint Submitted', 'Your complaint was submitted successfully. Case Number: ' . $caseNumber, $this->detailLink($id), $t);
            $this->notifyHeads('complaint_submitted', 'New Complaint Submitted', $caseNumber . ' was submitted by ' . $complainant['name'] . '.', $this->staffLink($id), $t);
        } else {
            $source = $row['intake_channel'] . (!empty($row['reported_on_behalf']) ? ', on behalf' : '');
            $summary = 'Received via ' . $row['intake_channel'] . ' on ' . date('M d, Y h:i A', strtotime($row['received_at'])) . '.'
                . (!empty($row['referring_office']) ? ' Referred by ' . $row['referring_office'] . '.' : '')
                . (!empty($row['reported_on_behalf']) ? ' Reported on the complainant\'s behalf by ' . $row['reporter_name'] . ' (Parent).' : '');
            $this->history($case, 'Complaint Encoded by Staff', null, CaseRecord::STATUS_SUBMITTED, $summary, $staff, $t);
            $this->audit($staff, 'Staff-Assisted Complaint Encoded', 'Encoded staff-assisted complaint ' . $caseNumber . ' for ' . $complainant['name']
                . ' (' . $row['intake_channel'] . ', received ' . date('M d, Y', strtotime($row['received_at'])) . ').', $t);
            $t = $t->modify('+' . mt_rand(1, 4) . ' minutes');
            $this->ins('complaint_account_links', ['complaint_id' => $id, 'link_type' => 'claim_code', 'code_hash' => hash('sha256', 'demo-claim-' . $caseNumber),
                'issued_by_account_id' => $staff['account_id'], 'issued_at' => $this->fmt($t), 'expires_at' => $this->fmt($t->modify('+30 days'))]);
            $this->audit($staff, 'Complaint Claim Code Issued', 'Issued a complainant claim code for ' . $caseNumber . '.', $t);
            $this->notifyHeads('staff_complaint_encoded', 'New Staff-Assisted Complaint', $caseNumber . ' (' . $source . ') was encoded by ' . $this->name($staff) . ' and is awaiting your verification.', $this->staffLink($id), $t);
            // Some student complainants later link their own DARIS account with the claim code.
            if ($complainant['type'] === 'Student' && $spec['year'] >= 2025 && mt_rand(1, 100) <= 45) {
                $linkedAt = $this->later($t, 1, 6, false);
                $complainantAccount = $this->complainantAccount($complainant, $linkedAt, true);
                $row['submitted_by_account_id'] = $complainantAccount['account_id'];
                $row['complainant_linked_at'] = $this->fmt($linkedAt);
                DB::table('complaint_account_links')->where('complaint_id', $id)->update(['used_at' => $this->fmt($linkedAt), 'used_by_account_id' => $complainantAccount['account_id']]);
                $this->audit(null, 'Complainant Account Linked', 'Linked ' . $caseNumber . ' to the DARIS account ' . $complainantAccount['email'] . ' (claim code).', $linkedAt);
                $this->notifyHeads('complaint_linked', 'Complainant Linked an Account', 'The complainant linked their DARIS account to ' . $caseNumber . '.', $this->staffLink($id), $linkedAt);
                $case['complainant'] = $complainantAccount;
                $t = $linkedAt;
            }
        }

        // Staff sometimes ask an online complainant for missing details before verification.
        if ($case['complainant'] && mt_rand(1, 100) <= ($path === 'submitted' ? 70 : 25)) {
            $this->thread($staff, $case['complainant'], $this->later($t, 0.1, 1.5), [
                [0, 'Good day! This is ' . $this->name($staff) . ' from SDRU. Regarding ' . $caseNumber . ', could you tell us the approximate time of the incident and if anyone else saw what happened?'],
                [1, $this->pick(['Good afternoon po. Mga ' . $incidentAt->format('g:i A') . ' po yun. ' . ($witnesses ? 'Yung classmate ko po na si ' . $witnesses[0]['first'] . ' nakakita.' : 'Wala po akong kasama noon.'),
                    'Hello po, ' . $incidentAt->format('g:i A') . ' po yung time, sa ' . mb_strtolower(explode(',', $location)[0]) . ' po.'])],
                [0, 'Thank you. We noted this in your complaint record. We will update you once your complaint is verified.'],
                [1, 'Salamat po!'],
            ], $path === 'submitted' ? 2 : 4);
        }
        if ($path === 'submitted') return $this->finish($case, $row, $t, []);

        // ---- Return for revision (online complainants only) ----------------------------
        if ($online && ($path === 'returned' || mt_rand(1, 100) <= 14)) {
            $t = $this->later($t, 1, 4);
            $reason = $this->pick(['Please add the approximate time and the exact location of the incident.',
                'Please describe the screenshots you mentioned and attach them if possible.',
                'Please identify the respondent more specifically (name, course or a clear description).']);
            $this->history($case, 'Returned for Revision', CaseRecord::STATUS_SUBMITTED, 'Returned for Revision', null, $head, $t, ['official_remarks' => $reason]);
            $this->audit($head, 'Complaint Updates', 'Returned complaint ' . $caseNumber . ' for revision.', $t);
            $this->statusNotice($case, 'Returned for Revision', $t, $reason);
            $case['status'] = 'Returned for Revision';
            if ($path === 'returned') return $this->finish($case, $row, $t, []);
            $t = $this->later($t, 0.5, 5, false);
            $this->history($case, 'Submitted Revised Complaint', 'Returned for Revision', CaseRecord::STATUS_SUBMITTED, 'Student submitted the requested revisions.', $case['complainant'], $t);
            $this->version($id, $case['complainant']['account_id'], $t, 2, ['official_remarks' => $reason]);
            $this->audit($case['complainant'], 'Complaint Revision', 'Submitted the revised complaint ' . $caseNumber . '.', $t);
            $this->notifyHeads('complaint_revised', 'Revised Complaint Submitted', $caseNumber . ' was revised and submitted for verification.', $this->staffLink($id), $t);
            $case['status'] = CaseRecord::STATUS_SUBMITTED;
        }

        // ---- Classification, rejection or verification --------------------------------
        $t = $this->later($t, 0.5, $spec['year'] >= 2026 ? 4 : 9);
        $this->history($case, 'Case Classification', $case['status'], $case['status'], 'Classified as ' . $classification . '.', $head, $t);
        $this->audit($head, 'Case Classification', 'Classified ' . $caseNumber . ' as ' . $classification . '.', $t);
        $row['case_classification'] = $classification;

        if (str_contains($path, 'rejected')) {
            $t = $t->modify('+' . mt_rand(3, 40) . ' minutes');
            $reason = $this->pick(['The incident happened outside university premises and does not involve CLSU students; the complainant was referred to the barangay.',
                'After follow-up, the complaint does not contain enough information to identify the respondent or establish the incident.',
                'The concern is an academic grading dispute and was referred to the Office of the College Dean.']);
            $this->history($case, 'Rejected Complaint', CaseRecord::STATUS_SUBMITTED, 'Rejected', null, $head, $t, ['official_remarks' => $reason]);
            $this->audit($head, 'Complaint Updates', 'Rejected complaint ' . $caseNumber . '.', $t);
            $this->statusNotice($case, 'Rejected', $t, $reason);
            $case['status'] = 'Rejected';
            if ($path === 'archived_rejected') $t = $this->archive($case, $t, 20, 90);
            return $this->finish($case, $row, $t, []);
        }

        $t = $t->modify('+' . mt_rand(2, 25) . ' minutes');
        $this->history($case, 'Complaint Verified', CaseRecord::STATUS_SUBMITTED, CaseRecord::STATUS_VERIFIED, 'The SDRU Head verified the complaint and assigned a discipline coordinator.', $head, $t);
        $this->history($case, 'Assigned Coordinator', CaseRecord::STATUS_VERIFIED, CaseRecord::STATUS_VERIFIED, '', $head, $t, ['assigned_coordinator_account_id' => $coordinator['account_id']]);
        $this->audit($head, 'Case Assignment', 'Assigned coordinator for ' . $caseNumber . '.', $t);
        $this->notify($coordinator['account_id'], 'coordinator_assigned', 'Case Assigned', 'You were assigned as coordinator for case ' . $caseNumber . '.', $this->staffLink($id), $t);
        $this->statusNotice($case, CaseRecord::STATUS_VERIFIED, $t);
        $case['status'] = CaseRecord::STATUS_VERIFIED;
        $case['coordinator'] = $coordinator;
        $row['assigned_coordinator_account_id'] = $coordinator['account_id'];
        if ($path === 'verified') {
            return $this->finish($case, $row, $t, []);
        }

        // ---- Investigation -------------------------------------------------------------
        $t = $this->later($t, 0.2, 3);
        $this->history($case, 'Investigation Started', CaseRecord::STATUS_VERIFIED, 'Under Investigation', 'The assigned discipline coordinator started the investigation.', $coordinator, $t, ['assigned_coordinator_account_id' => $coordinator['account_id']]);
        $this->audit($coordinator, 'Investigation Started', 'Started the investigation for ' . $caseNumber . '. Status: Under Investigation.', $t);
        $this->notifyHeads('investigation_started', 'Investigation Started', 'The assigned discipline coordinator started the investigation for case ' . $caseNumber . '.', $this->staffLink($id), $t);
        $this->statusNotice($case, 'Under Investigation', $t);
        $case['status'] = 'Under Investigation';
        $row += ['investigation_started_at' => $this->fmt($t), 'investigation_started_by_account_id' => $coordinator['account_id']];

        // Unknown respondents are identified during the investigation.
        foreach ($respondentRows as $r) {
            if (($r['identity'] ?? 'known') === 'unknown') {
                $at = $this->later($t, 1, 6);
                DB::table('complaint_respondents')->where('respondent_id', $r['respondent_id'])->update(['identity_status' => 'known', 'identified_at' => $this->fmt($at), 'identified_by_account_id' => $coordinator['account_id']]);
                $this->ins('case_updates', ['complaint_id' => $id, 'author_account_id' => $coordinator['account_id'], 'update_type' => 'additional_details',
                    'details' => 'Respondent identified as ' . $r['first'] . ' ' . $r['last'] . ' after reviewing the CCTV log and the statements of witnesses.', 'case_status_snapshot' => 'Under Investigation', 'created_at' => $this->fmt($at)]);
                $this->audit($coordinator, 'Case Update', 'Added Case Update (Update Respondent Details) to ' . $caseNumber . '.', $at);
                $t = $at;
            }
        }
        foreach (range(1, mt_rand(1, 3)) as $i) {
            $t = $this->later($t, 2, 12);
            $type = $this->weighted(['investigation_update' => 60, 'clarification' => 15, 'administrative' => 10, 'additional_evidence' => 15]);
            $updateId = $this->ins('case_updates', ['complaint_id' => $id, 'author_account_id' => $coordinator['account_id'], 'update_type' => $type,
                'details' => $this->updateText($type, $respondents[0]), 'case_status_snapshot' => 'Under Investigation', 'created_at' => $this->fmt($t)]);
            if ($type === 'additional_evidence') $this->evidence($id, $coordinator['account_id'], $t, 'Investigation evidence ' . $i, $caseNumber, $updateId);
            $this->audit($coordinator, 'Case Update', 'Added Case Update (' . (\App\Models\CaseUpdate::TYPES[$type] ?? 'Update') . ') to ' . $caseNumber . '.', $t);
        }
        if (mt_rand(1, 100) <= 22) {
            $this->thread($head, $coordinator, $this->later($t, 0.1, 2), [
                [0, 'Please prioritize ' . $caseNumber . '. The complainant\'s ' . $this->pick(['parent', 'adviser', 'college dean']) . ' called the office this morning.'],
                [1, 'Noted po, Ma\'am. I will update the case record and schedule the hearing this week.'],
            ], 2);
        }

        // Respondent with a DARIS account: invitation, release, counter-statement.
        $linked = null;
        foreach ($respondentRows as $r) {
            if (!empty($r['account']) && $spec['year'] >= 2024) { $linked = $r; break; }
        }
        if ($linked) {
            $t = $this->later($t, 1, 5);
            $acc = $linked['account'];
            $this->history($case, 'Respondent Invitation Sent', 'Under Investigation', 'Under Investigation', 'Coordinator issued a case-specific invitation to the respondent.', $coordinator, $t);
            $this->audit($coordinator, 'Respondent Invitation Sent', 'Issued a case-specific invitation to ' . $acc['email'] . ' for respondent ' . $linked['first'] . ' ' . $linked['last'] . ' on ' . $caseNumber . '.', $t);
            $verified = $this->later($t, 0.1, 2, false);
            DB::table('complaint_respondents')->where('respondent_id', $linked['respondent_id'])->update(['invited_at' => $this->fmt($t), 'invitation_email' => $acc['email'],
                'invitation_verified_at' => $this->fmt($verified), 'account_id' => $acc['account_id']]);
            $this->notify($coordinator['account_id'], 'respondent_invitation_accepted', 'Respondent Successfully Linked', 'The Respondent for Case #' . $caseNumber . ' has successfully linked their account to DARIS.', $this->staffLink($id), $verified);
            $this->audit($acc, 'Respondent Invitation Accepted', 'Linked the respondent invitation for ' . $caseNumber . ' to this account.', $verified);
            $t = $this->later($verified, 0.2, 3);
            DB::table('complaint_respondents')->where('respondent_id', $linked['respondent_id'])->update(['released_at' => $this->fmt($t)]);
            $row += ['respondent_released_at' => $this->fmt($t), 'respondent_released_by_account_id' => $coordinator['account_id'],
                'respondent_visibility' => json_encode(['complaint_details' => true, 'incident' => true, 'hearings' => true, 'final_information' => mt_rand(0, 3) > 0])];
            $this->history($case, 'Forwarded to Respondent', 'Under Investigation', 'Under Investigation', 'Coordinator released the permitted case information to the respondent(s).', $coordinator, $t, ['assigned_coordinator_account_id' => $coordinator['account_id']]);
            $this->audit($coordinator, 'Case Forwarded to Respondent', 'Forwarded ' . $caseNumber . ' to verified Student account(s): ' . $linked['first'] . ' ' . $linked['last'] . '.', $t);
            $this->notifyHeads('respondent_case_released', 'Case Forwarded to Respondent', 'The permitted case information for ' . $caseNumber . ' was released to the respondent(s).', $this->staffLink($id), $t);
            $this->notify($acc['account_id'], 'respondent_case_released', 'Case Information Released', 'SDRU released the case information for ' . $caseNumber . ' to you. Please review it and submit your counter-statement.', $this->respondentLink($id), $t);
            $case['respondent'] = $acc;
            if (mt_rand(1, 100) <= 60) {
                $this->thread($coordinator, $acc, $this->later($t, 0.05, 1), [
                    [0, 'Good day ' . $acc['first_name'] . '. You can now view case ' . $caseNumber . ' in DARIS. Please submit your counter-statement within five (5) working days.'],
                    [1, 'Good day po. Ano po yung kailangan kong ilagay sa counter-statement?'],
                    [0, 'Explain your side of the incident in your own words, including the date, place and anyone who can support your statement.'],
                    [1, $this->pick(['Sige po, isusubmit ko po bago mag-Friday.', 'Okay po, salamat po sa paliwanag.'])],
                ], 3);
            }
            $awaiting = $path === 'under_investigation' && mt_rand(0, 1) === 0;
            if (!$awaiting) {
                $submitted = $this->later($t, 1, 5, false);
                $forward = mt_rand(1, 100) <= 55 && $case['complainant'];
                $csId = $this->ins('counter_statements', ['complaint_id' => $id, 'respondent_id' => $linked['respondent_id'], 'respondent_account_id' => $acc['account_id'],
                    'content' => $this->counterText($classification), 'draft_version' => mt_rand(1, 3), 'status' => 'Submitted', 'submitted_at' => $this->fmt($submitted),
                    'created_at' => $this->fmt($submitted->modify('-' . mt_rand(30, 600) . ' minutes')), 'updated_at' => $this->fmt($submitted)]);
                $this->ins('submission_versions', ['complaint_id' => $id, 'subject_type' => 'counter_statement', 'subject_id' => $csId, 'version_no' => 1,
                    'snapshot' => json_encode(SubmissionVersion::counterStatementSnapshot($csId), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'submitted_by_account_id' => $acc['account_id'], 'submitted_at' => $this->fmt($submitted), 'is_baseline' => 0, 'created_at' => $this->fmt($submitted)]);
                $this->history($case, 'Counter-Statement Submitted', 'Under Investigation', 'Under Investigation', 'Respondent submitted their counter-statement for case ' . $caseNumber . '.', $acc, $submitted);
                $this->audit($acc, 'Counter-Statement Submitted', 'Submitted a counter-statement for ' . $caseNumber . '.', $submitted);
                $this->notify($coordinator['account_id'], 'counter_statement_submitted', 'Counter-Statement Submitted', 'A counter-statement was submitted for ' . $caseNumber . '.', $this->staffLink($id), $submitted);
                $t = $this->later($submitted, 0.3, 3);
                $update = ['coordinator_action' => 'proceed_to_investigation', 'coordinator_action_by_account_id' => $coordinator['account_id'], 'coordinator_action_at' => $this->fmt($t)];
                if ($forward) {
                    $update['forwarded_at'] = $this->fmt($t);
                    $this->history($case, 'Counter-Statement Forwarded to Complainant', 'Under Investigation', 'Under Investigation', 'Forwarded the counter-statement of respondent #' . $linked['respondent_id'] . ' to the complainant for response on ' . $caseNumber . '.', $coordinator, $t);
                    $this->audit($coordinator, 'Counter-Statement Forwarded to Complainant', 'Forwarded the counter-statement of respondent #' . $linked['respondent_id'] . ' to the complainant for response on ' . $caseNumber . '.', $t);
                    $this->notify($case['complainant']['account_id'], 'counter_statement_forwarded', 'Counter-Statement Available', 'A counter-statement for case ' . $caseNumber . ' was forwarded to you. Please review it and submit your response.', $this->detailLink($id), $t);
                    $responded = $this->later($t, 0.5, 4, false);
                    $update += ['complaint_response_content' => 'I maintain my original statement. ' . $this->pick(['The screenshots I attached show the messages came from the respondent\'s account.',
                        'My witness can confirm that the respondent started the argument.', 'I am willing to attend a hearing to settle this properly.']),
                        'complaint_response_updated_at' => $this->fmt($responded), 'complaint_response_submitted_at' => $this->fmt($responded)];
                    $this->history($case, 'Complaint Response Submitted', 'Under Investigation', 'Under Investigation', 'The complainant submitted a response to the counter-statement on ' . $caseNumber . '.', $case['complainant'], $responded);
                    $this->notify($coordinator['account_id'], 'complaint_response_submitted', 'Complainant Response Submitted', 'The complainant responded to the counter-statement on ' . $caseNumber . '.', $this->staffLink($id), $responded);
                    $t = $this->later($responded, 0.3, 2);
                }
                DB::table('counter_statements')->where('counter_statement_id', $csId)->update($update);
                $this->history($case, 'Case Proceeded to Investigation', 'Under Investigation', 'Under Investigation', 'Proceeded to investigation after reviewing the counter-statement of respondent #' . $linked['respondent_id'] . ' on ' . $caseNumber . '.', $coordinator, $t);
                $this->audit($coordinator, 'Case Proceeded to Investigation', 'Proceeded to investigation after reviewing the counter-statement of respondent #' . $linked['respondent_id'] . ' on ' . $caseNumber . '.', $t);
                $this->samples['Counter-statement submitted'] ??= $caseNumber;
            } else {
                $this->samples['Awaiting respondent counter-statement'] ??= $caseNumber;
            }
        }

        // Hearings (staff schedule them; some are rescheduled).
        $closing = $reached('resolved') || $reached('escalated');
        // The first two open 2026 investigations have a hearing coming up; others may have one done.
        $upcoming = $path === 'under_investigation' && $spec['year'] === 2026 && ++$this->upcomingHearings <= 2;
        if ($upcoming || ($closing && mt_rand(1, 100) <= 65) || ($path === 'under_investigation' && mt_rand(1, 100) <= 60)) {
            $t = $this->hearings($case, $staff, $coordinator, $t, $upcoming);
        }
        if ($path === 'under_investigation') {
            return $this->finish($case, $row, $t, $respondentRows);
        }

        // ---- Escalation ---------------------------------------------------------------
        if (str_contains($path, 'escalated')) {
            $t = $this->later($t, 2, 10);
            $remarks = $this->pick(['Referred to the Committee on Decorum and Investigation (CODI) because the allegation falls under the Safe Spaces Act.',
                'Elevated to the Office of the Vice President for Student Affairs; the possible sanction is beyond SDRU authority.',
                'Endorsed to the University Legal Office for possible filing of a criminal complaint.']);
            [$approvalId, $t] = $this->approval($case, $coordinator, 'escalate', 'Escalate', ['remarks' => $remarks, 'case_action' => 'escalate', '_approval_files' => []], $t);
            $this->history($case, 'Escalated Case', 'Under Investigation', 'Escalated', $remarks, $coordinator, $t);
            $this->audit($head, 'Case Escalation', 'Marked case ' . $caseNumber . ' as escalated.', $t);
            $this->statusNotice($case, 'Escalated', $t);
            $case['status'] = 'Escalated';
            if ($path === 'archived_escalated') $t = $this->archive($case, $t, 40, 150);
            return $this->finish($case, $row, $t, $respondentRows);
        }

        // ---- Resolution (coordinator recommends, Head approves) -------------------------
        $t = $this->later($t, 2, 12);
        $reformation = str_contains($path, 'reformation');
        $outcome = $this->outcome($classification, $reformation);
        $this->history($case, 'Resolution Submitted for Head Approval', 'Under Investigation', 'Under Investigation', 'Outcome: ' . $outcome, $coordinator, $t);
        $this->audit($coordinator, 'Resolution Submitted', 'Submitted a resolution recommendation for ' . $caseNumber . ' to the SDRU Head.', $t);
        [$approvalId, $t] = $this->approval($case, $coordinator, 'resolve', 'Resolve', ['outcome' => $outcome, 'case_action' => 'resolve', '_approval_files' => []], $t, false);
        $this->history($case, 'Resolved', 'Under Investigation', 'Resolved', 'Outcome: ' . $outcome, $coordinator, $t);
        $this->audit($head, 'Case Resolution', 'Marked case ' . $caseNumber . ' as resolved.', $t);
        $this->statusNotice($case, 'Resolved', $t);
        if ($case['complainant'] && mt_rand(1, 100) <= 35) {
            $this->thread($coordinator, $case['complainant'], $t->modify('+' . mt_rand(5, 90) . ' minutes'), [
                [0, 'Case ' . $caseNumber . ' has been resolved and is now closed. You can view the outcome in DARIS.'],
                [1, $this->pick(['Thank you po sa tulong ng SDRU.', 'Noted po. Salamat po!', 'Okay po, thank you.'])],
            ], 1);
        }
        $case['status'] = 'Resolved';
        $row['outcome'] = $outcome;

        if (!$reformation) {
            $t = $t->modify('+' . mt_rand(2, 30) . ' minutes');
            $this->history($case, 'No Reformation Required', 'Resolved', 'Resolved', 'The SDRU Head decided that no reformation program is required for this case.', $head, $t);
            $row['reformation_decision'] = 'none';
            if ($path === 'archived_resolved') $t = $this->archive($case, $t, 14, 160);
            return $this->finish($case, $row, $t, $respondentRows);
        }

        // ---- Reformation ---------------------------------------------------------------
        $row['reformation_decision'] = 'required';
        $participant = $respondentRows[0];
        $pName = $participant['first'] . ' ' . $participant['last'];
        $t = $this->later($t, 0.1, 3);
        if ($path === 'for_reformation') $t = $this->atLeast($t, '2026-09-21');
        $partId = $this->ins('reformation_participants', ['complaint_id' => $id, 'participant_role' => 'respondent', 'respondent_id' => $participant['respondent_id'],
            'account_id' => $participant['account']['account_id'] ?? null, 'full_name' => $pName, 'status' => 'Assigned', 'assigned_by_account_id' => $head['account_id'], 'assigned_at' => $this->fmt($t)]);
        $this->history($case, 'Assigned Reformation Coordinator', 'Resolved', 'For Reformation', 'Participants: ' . $pName . ' (respondent)', $head, $t, ['reformation_coordinator_account_id' => $reformer['account_id']]);
        $this->audit($head, 'Reformation Assignment', 'Assigned reformation coordinator for ' . $caseNumber . ' (participants: ' . $pName . ' - respondent).', $t);
        $this->notify($reformer['account_id'], 'reformation_assigned', 'Reformation Case Assigned', 'You were assigned as the reformation coordinator for case ' . $caseNumber . '.', $this->staffLink($id), $t);
        if (!empty($participant['account'])) {
            $this->notify($participant['account']['account_id'], 'reformation_participant_assigned', 'Reformation Program', 'You are included in the reformation program for case ' . $caseNumber . '. The assigned reformation coordinator will contact you.', $this->respondentLink($id), $t);
        }
        $this->statusNotice($case, 'For Reformation', $t);
        $case['status'] = 'For Reformation';
        $row += ['assigned_reformation_coordinator_account_id' => $reformer['account_id'], 'reformation_referred_at' => $this->fmt($t)];
        if ($path === 'for_reformation') {
            return $this->finish($case, $row, $t, $respondentRows);
        }

        $t = $this->later($t, 1, 6);
        $this->history($case, 'Reformation Started', 'For Reformation', 'Reformation in Progress', 'The assigned reformation coordinator started the reformation process.', $reformer, $t, ['reformation_coordinator_account_id' => $reformer['account_id']]);
        $this->audit($reformer, 'Reformation Started', 'Started the reformation process for ' . $caseNumber . '.', $t);
        $this->notifyHeads('reformation_started', 'Reformation Started', 'The assigned coordinator started reformation for case ' . $caseNumber . '.', $this->staffLink($id), $t);
        $this->statusNotice($case, 'Reformation in Progress', $t);
        $case['status'] = 'Reformation in Progress';
        $row['reformation_started_at'] = $this->fmt($t);

        // Sessions every one to two weeks; the last one completes the participant.
        $ongoing = $path === 'reformation_in_progress';
        $sessions = $ongoing ? 99 : mt_rand(3, 6);
        $sessionDate = $this->later($t, 3, 8);
        if (!empty($participant['account']) && mt_rand(1, 100) <= 70) {
            $this->thread($reformer, $participant['account'], $t->modify('+' . mt_rand(10, 120) . ' minutes'), [
                [0, 'Hi ' . $participant['account']['first_name'] . ', your first reformation session for ' . $caseNumber . ' is on ' . $sessionDate->format('M d, Y') . ' at 2:00 PM, Guidance and Counseling Office.'],
                [1, 'Okay po, attend po ako.'],
            ], 1);
        }
        $done = 0;
        for ($s = 1; $s <= $sessions; $s++) {
            if ($sessionDate >= $this->now->modify('-1 day')) break;
            $last = !$ongoing && $s === $sessions;
            // Not capped at NOW: the next session date of an ongoing program is in the future.
            $next = $this->office($sessionDate->modify('+' . mt_rand(6, 15) . ' days'));
            $attendance = $last ? 'Attended' : $this->weighted(['Attended' => 82, 'Excused' => 8, 'Rescheduled' => 6, 'Absent' => 4]);
            $recordId = $this->ins('reformation_records', ['complaint_id' => $id, 'participant_id' => $partId, 'coordinator_account_id' => $reformer['account_id'],
                'activity' => $this->pick(['Counseling Session', 'Behavioral Check-in', 'Community Service', 'Follow-up Meeting', 'Guidance Session']),
                'progress_date' => $sessionDate->format('Y-m-d'), 'progress_status' => $last ? 'Completed' : ($s === 1 ? 'Pending' : 'Ongoing'), 'attendance' => $attendance,
                'remarks' => $this->sessionRemarks($attendance, $last), 'next_session_date' => $last ? null : ($next < $this->now->modify('+30 days') ? $next->format('Y-m-d') : null),
                'created_at' => $this->fmt($sessionDate->setTime(mt_rand(14, 17), mt_rand(0, 59)))]);
            if (mt_rand(1, 100) <= 25) $this->evidence($id, $reformer['account_id'], $sessionDate, 'Session attendance sheet ' . $s, $caseNumber, null, $recordId);
            $this->audit($reformer, 'Reformation Progress', 'Added a reformation session/progress update for ' . $caseNumber . '.', $sessionDate->setTime(mt_rand(14, 17), mt_rand(0, 59)));
            $done++;
            if ($s === 1) DB::table('reformation_participants')->where('participant_id', $partId)->update(['status' => 'In Progress']);
            $t = $sessionDate->setTime(17, 30);
            if ($last) {
                DB::table('reformation_participants')->where('participant_id', $partId)->update(['status' => 'Completed', 'completed_at' => $this->fmt($t),
                    'outcome' => 'Completed the required ' . $done . ' sessions; showed improved behavior and accountability.']);
            }
            $sessionDate = $next;
        }
        if ($ongoing) {
            return $this->finish($case, $row, $t, $respondentRows);
        }

        $t = $this->later($t, 1, 5);
        if ($path === 'awaiting_reformation') $t = $this->atLeast($t, '2026-10-05');
        $file = $this->placeholderFile('Final Reformation Report', $caseNumber, $pName);
        $this->ins('reformation_reports', ['complaint_id' => $id, 'participant_id' => $partId, 'coordinator_account_id' => $reformer['account_id'],
            'report_title' => 'Final Reformation Report - ' . $pName, 'original_filename' => 'Final_Reformation_Report_' . str_replace(' ', '_', $pName) . '.pdf'] + $file + ['created_at' => $this->fmt($t)]);
        $this->audit($reformer, 'Reformation Report Uploaded', 'Uploaded a reformation report for ' . $pName . ' (respondent) on ' . $caseNumber . '.', $t);
        $t = $t->modify('+' . mt_rand(5, 120) . ' minutes');
        $this->history($case, 'Reformation Report Submitted', 'Reformation in Progress', CaseRecord::STATUS_AWAITING_REFORMATION_APPROVAL, 'Forwarded the final reformation report to the SDRU Head.', $reformer, $t);
        $this->audit($reformer, 'Reformation Report Submitted', 'Forwarded the final reformation report of ' . $pName . ' (respondent) on ' . $caseNumber . ' to the SDRU Head.', $t);
        $case['status'] = CaseRecord::STATUS_AWAITING_REFORMATION_APPROVAL;
        if ($path === 'awaiting_reformation') {
            $this->approval($case, $reformer, 'reformation_report_submit', 'Review Reformation Report', ['case_action' => 'reformation_report_submit', '_approval_files' => []], $t, false, true);
            return $this->finish($case, $row, $t, $respondentRows);
        }
        [, $t] = $this->approval($case, $reformer, 'reformation_report_submit', 'Review Reformation Report', ['case_action' => 'reformation_report_submit', '_approval_files' => []], $t, false);
        if ($path === 'reformation_completed') $t = $this->atLeast($t, '2026-10-13');
        $this->history($case, 'Reformation Completed', CaseRecord::STATUS_AWAITING_REFORMATION_APPROVAL, 'Reformation Completed', 'The SDRU Head approved the final reformation report.', $head, $t, ['reformation_coordinator_account_id' => $reformer['account_id']]);
        $this->audit($head, 'Reformation Report Approved', 'Approved the final reformation report of ' . $pName . ' (respondent) for ' . $caseNumber . '.', $t);
        $this->notify($reformer['account_id'], 'reformation_report_approved', 'Reformation Report Approved', 'The SDRU Head approved the final reformation report of ' . $pName . ' (respondent) for case ' . $caseNumber . '.', $this->staffLink($id), $t);
        if ($case['complainant']) $this->notify($case['complainant']['account_id'], 'reformation_completed', 'Reformation Completed', 'The reformation for case ' . $caseNumber . ' has been completed.', $this->detailLink($id), $t);
        $case['status'] = 'Reformation Completed';
        $row['reformation_completed_at'] = $this->fmt($t);
        // Auto-archived by the system 7 days after the Head's approval (not yet, if that is still ahead).
        $archiveAt = $t->modify('+7 days')->setTime(0, mt_rand(5, 40));
        if ($path === 'reformation_completed' || $archiveAt > $this->now) {
            return $this->finish($case, $row, $t, $respondentRows);
        }
        $t = $archiveAt;
        $remarks = 'Archived automatically ' . CaseRecord::REFORMATION_AUTO_ARCHIVE_DAYS . ' days after the SDRU Head approved the reformation.';
        $this->history($case, 'Archived Case', 'Reformation Completed', 'Archived', $remarks, null, $t);
        $this->audit(null, 'Case Archival', 'Automatically archived case ' . $caseNumber . ': ' . $remarks, $t);
        $this->statusNotice($case, 'Archived', $t);
        $case['status'] = 'Archived';
        return $this->finish($case, $row, $t, $respondentRows);
    }

    private function finish(array $case, array $row, DateTimeImmutable $t, array $respondentRows): void
    {
        $update = array_diff_key($row, array_flip(['case_number', 'submitted_at', 'created_at']));
        $update['status'] = $case['status'];
        $update['updated_at'] = $this->fmt($t);
        DB::table('complaints')->where('complaint_id', $case['id'])->update($update);

        // Open cases: the complainant recently asked for an update (often still unread).
        $open = in_array($case['status'], ['Submitted', 'Returned for Revision', 'Verified', 'Under Investigation', 'For Reformation', 'Reformation in Progress', 'Awaiting Reformation Approval'], true);
        $contact = $case['coordinator'] ?? $case['staff'] ?? null;
        if ($open && $case['complainant'] && $contact) {
            $asked = $this->now->modify('-' . mt_rand(2, 96) . ' hours');
            if ($asked > $t) {
                $this->thread($case['complainant'], $contact, $asked, [
                    [0, $this->pick(['Good day po. May update na po ba sa case ' . $case['number'] . '?', 'Hello po, follow up lang po sa complaint ko (' . $case['number'] . ').',
                        'Good morning po. Kailan po kaya ang susunod na hakbang sa case ' . $case['number'] . '?'])],
                    [1, 'Good day. Your case is ' . strtolower(CaseRecord::statusLabel($case['status'], true)) . '. We will message you as soon as there is an update.'],
                ], mt_rand(1, 2));
            }
        }

        $label = [
            'submitted' => 'Pending Verification', 'returned' => 'Returned for Revision', 'verified' => 'Verified, coordinator assigned',
            'under_investigation' => 'Under Investigation', 'rejected' => 'Rejected', 'archived_rejected' => 'Archived after rejection',
            'escalated' => 'Escalated', 'archived_escalated' => 'Archived after escalation', 'resolved' => 'Resolved (no reformation)',
            'archived_resolved' => 'Archived after resolution', 'for_reformation' => 'For Reformation (not started)',
            'reformation_in_progress' => 'Reformation in Progress', 'awaiting_reformation' => 'Awaiting Reformation Approval',
            'reformation_completed' => 'Reformation Completed', 'archived_reformation' => 'Archived after reformation',
        ][$case['path']] ?? $case['path'];
        if ($case['status'] === 'Reformation Completed') $label = 'Reformation Completed';
        $this->samples[$label . ($case['online'] ? ' (online)' : ' (staff-encoded)')] ??= $case['number'];
    }

    /** Order of workflow stages each end state passes through. */
    private function reaches(string $path, string $stage): bool
    {
        $stages = [
            'submitted' => [], 'returned' => [], 'verified' => ['verified'], 'under_investigation' => ['verified', 'investigation'],
            'rejected' => [], 'archived_rejected' => [],
            'escalated' => ['verified', 'investigation', 'escalated'], 'archived_escalated' => ['verified', 'investigation', 'escalated'],
        ];
        $resolved = ['verified', 'investigation', 'resolved'];
        return in_array($stage, $stages[$path] ?? $resolved, true);
    }

    private function archive(array &$case, DateTimeImmutable $t, int $minDays, int $maxDays): DateTimeImmutable
    {
        $t = $this->later($t, $minDays, $maxDays);
        $this->history($case, 'Archived Case', $case['status'], 'Archived', $this->pick(['Case folder completed and filed.', 'All actions completed; record archived for safekeeping.', 'Closed case archived at the end of the semester.']), $this->acct['head'], $t);
        $this->audit($this->acct['head'], 'Case Archival', 'Archived case ' . $case['number'] . '.', $t);
        $this->statusNotice($case, 'Archived', $t);
        $case['status'] = 'Archived';
        return $t;
    }

    /** A coordinator request the Head reviews; returns [approval id, decision time]. */
    private function approval(array $case, array $requester, string $type, string $label, array $payload, DateTimeImmutable $t, bool $sameTimeRequest = true, bool $pending = false): array
    {
        $head = $this->acct['head'];
        $requested = $t;
        $approvalId = $this->ins('case_approvals', ['complaint_id' => $case['id'], 'requested_by_account_id' => $requester['account_id'], 'action_type' => $type,
            'action_label' => $label, 'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'status' => 'Pending', 'created_at' => $this->fmt($requested)]);
        $this->notifyHeads('case_action_approval_needed', 'Case Action Approval Needed', 'A coordinator submitted "' . $label . '" for case ' . $case['number'] . ' and is waiting for your review.',
            'cases/show/' . $case['id'] . '?approval_id=' . $approvalId, $requested);
        if ($pending) return [$approvalId, $requested];
        $decided = $this->later($requested, 0.1, 4);
        DB::table('case_approvals')->where('approval_id', $approvalId)->update(['status' => 'Approved', 'reviewed_by_account_id' => $head['account_id'], 'reviewed_at' => $this->fmt($decided)]);
        $this->audit($head, 'Case Activity Approval', 'Approved and executed ' . $label . ' for ' . $case['number'] . '.', $decided);
        $this->notify($requester['account_id'], 'case_action_approved', 'Case Action Approved', 'Your requested action "' . $label . '" for case ' . $case['number'] . ' was approved and executed.', $this->staffLink($case['id']), $decided);
        return [$approvalId, $decided];
    }

    private function hearings(array $case, array $staff, array $coordinator, DateTimeImmutable $t, bool $upcoming): DateTimeImmutable
    {
        $venue = $this->pick(['SDRU Conference Room, Student Affairs Building', 'Office of Student Affairs Function Hall', 'SDRU Office, Room 103', 'Online via Google Meet']);
        $type = str_starts_with($venue, 'Online') ? 'Online' : 'Face-to-face';
        $scheduledAt = $this->later($t, 1, 4);
        $when = $this->office($this->later($scheduledAt, 3, 9)->setTime(8, 0));
        if ($upcoming) {
            $when = $this->office($this->now->modify('+' . mt_rand(3, 16) . ' days'));
        }
        $reschedule = !$upcoming && mt_rand(1, 100) <= 22;
        $hearingId = $this->ins('hearings', ['complaint_id' => $case['id'], 'scheduled_by_account_id' => $staff['account_id'], 'hearing_datetime' => $this->fmt($when),
            'venue' => $venue, 'hearing_type' => $type, 'instructions' => 'Please bring a valid school ID and any supporting documents. Parents or guardians may accompany students.',
            'status' => 'Scheduled', 'created_at' => $this->fmt($scheduledAt), 'updated_at' => $this->fmt($scheduledAt)]);
        $this->audit($staff, 'Hearing Scheduling', 'Scheduled hearing for ' . $case['number'] . '.', $scheduledAt);
        $this->hearingNotice($case, 'hearing_scheduled', 'Hearing Scheduled', 'A hearing for case ' . $case['number'] . ' was scheduled on ' . $when->format('M d, Y h:i A') . '.', $scheduledAt, $coordinator);
        if ($case['complainant'] && mt_rand(1, 100) <= 55) {
            $this->thread($coordinator, $case['complainant'], $scheduledAt->modify('+' . mt_rand(10, 200) . ' minutes'), [
                [0, 'Hello ' . $case['complainant']['first_name'] . ', the hearing for ' . $case['number'] . ' is set on ' . $when->format('M d, Y \a\t g:i A') . ' at ' . $venue . '. Please bring your school ID.'],
                [1, $this->pick(['Noted po. Pwede po ba akong magsama ng parent?', 'Okay po, pupunta po ako. Salamat po.'])],
                [0, 'Yes, a parent or guardian may accompany you. Please arrive 15 minutes early.'],
            ], $upcoming ? 1 : 3);
        }
        if ($upcoming) {
            $this->samples['Upcoming hearing scheduled'] ??= $case['number'];
            return $scheduledAt;
        }
        if ($reschedule) {
            $cancelledAt = $this->later($scheduledAt, 0.5, 2);
            DB::table('hearings')->where('hearing_id', $hearingId)->update(['status' => 'Cancelled', 'remarks' => $this->pick(['Rescheduled at the request of the respondent\'s parent.',
                'Rescheduled because the complainant had a major examination.', 'Rescheduled due to a class suspension (typhoon signal no. 1).']), 'updated_at' => $this->fmt($cancelledAt)]);
            $this->audit($staff, 'Hearing Updates', 'Cancelled hearing for ' . $case['number'] . '.', $cancelledAt);
            $this->hearingNotice($case, 'hearing_cancelled', 'Hearing Cancelled', 'The hearing for case ' . $case['number'] . ' was marked as Cancelled.', $cancelledAt, $coordinator);
            $when = $this->office($this->later($when, 3, 8)->setTime(8, 0));
            $hearingId = $this->ins('hearings', ['complaint_id' => $case['id'], 'scheduled_by_account_id' => $staff['account_id'], 'hearing_datetime' => $this->fmt($when), 'venue' => $venue,
                'hearing_type' => $type, 'instructions' => 'Rescheduled hearing. Please bring a valid school ID.', 'status' => 'Scheduled', 'created_at' => $this->fmt($cancelledAt), 'updated_at' => $this->fmt($cancelledAt)]);
            $this->audit($staff, 'Hearing Scheduling', 'Scheduled hearing for ' . $case['number'] . '.', $cancelledAt->modify('+3 minutes'));
            $this->hearingNotice($case, 'hearing_scheduled', 'Hearing Scheduled', 'A hearing for case ' . $case['number'] . ' was scheduled on ' . $when->format('M d, Y h:i A') . '.', $cancelledAt->modify('+3 minutes'), $coordinator);
            $this->samples['Rescheduled hearing'] ??= $case['number'];
        }
        $completedAt = $this->atMost($when->modify('+' . mt_rand(60, 150) . ' minutes'), $this->now->modify('-1 hour'));
        DB::table('hearings')->where('hearing_id', $hearingId)->update(['status' => 'Completed', 'updated_at' => $this->fmt($completedAt),
            'remarks' => $this->pick(['Both parties attended and presented their statements. The respondent acknowledged part of the incident.',
                'Complainant, respondent and one witness attended. Parties agreed to observe the no-contact arrangement.',
                'Hearing concluded; the respondent\'s parent was present. Findings to be included in the resolution.'])]);
        $this->audit($staff, 'Hearing Updates', 'Marked hearing for ' . $case['number'] . ' as completed.', $completedAt);
        $this->hearingNotice($case, 'hearing_completed', 'Hearing Completed', 'The hearing for case ' . $case['number'] . ' was marked as Completed.', $completedAt, $coordinator);
        return $completedAt;
    }

    private function hearingNotice(array $case, string $type, string $title, string $message, DateTimeImmutable $at, array $coordinator): void
    {
        if ($case['complainant']) $this->notify($case['complainant']['account_id'], $type, $title, $message, $this->detailLink($case['id']), $at);
        if (!empty($case['respondent'])) $this->notify($case['respondent']['account_id'], $type, $title, $message, $this->respondentLink($case['id']), $at);
        $this->notify($coordinator['account_id'], $type, $title, $message, $this->staffLink($case['id']), $at);
    }

    // =====================================================================
    // Legacy (migrated) cases: historical record + migration review only
    // =====================================================================

    private function buildLegacyCase(array $spec): void
    {
        $year = $spec['year'];
        $status = $spec['status'];
        $classification = $this->classificationFor($status === 'Escalated' ? 'escalated' : 'resolved');
        $type = $this->weighted(['Student' => 72, 'Employee' => 16, 'Private Individual' => 12]);
        $complainant = $this->person(null, $type);
        $respondents = $this->respondentsFor($complainant, $classification, false, $year, false);
        $originalDate = $spec['date'];
        $incidentAt = $originalDate->modify('-' . mt_rand(0, 6) . ' days')->setTime(mt_rand(7, 20), $this->pick([0, 15, 30, 45]));
        $location = $this->locationFor($classification);
        [$details] = $this->narrative($classification, $location, $incidentAt);
        $number = sprintf('LGY-%d-%03d', $year, ++$this->legacySeq);
        $staff = mt_rand(0, 1) ? $this->acct['staff_existing'] : $this->acct['staff_liezel'];
        $head = $this->acct['head'];

        // Two migration batches; the newest records are still waiting for the Head's review.
        $review = 'Approved';
        if ($year === 2026 && $status === 'Under Investigation') {
            $migratedAt = $this->office($this->randomDate('2026-10-13', '2026-10-16'));
            $review = 'Pending Review';
        } elseif ($year <= 2024) {
            $migratedAt = $this->office($this->randomDate('2025-02-03', '2025-03-28'));
        } else {
            $migratedAt = $this->office($this->randomDate('2026-04-06', '2026-06-26'));
        }
        $returnedOnce = $review === 'Approved' && mt_rand(1, 100) <= 12;
        $resolutionDate = in_array($status, ['Resolved', 'Archived'], true) ? $originalDate->modify('+' . mt_rand(12, 75) . ' days') : null;
        if ($resolutionDate && $resolutionDate > $migratedAt) $resolutionDate = $migratedAt->modify('-' . mt_rand(3, 20) . ' days');
        $outcome = $resolutionDate ? $this->outcome($classification, mt_rand(0, 3) === 0) : ($status === 'Escalated' ? 'Endorsed to the Committee on Decorum and Investigation (CODI).' : null);
        $source = $this->pick(['Legacy SDRU case tracker (spreadsheet export)', 'Legacy SDRU case tracker (spreadsheet export)', 'Physical case folder', 'Logbook and case folder']);

        $row = ['case_number' => $number, 'complaint_title' => $classification, 'submitted_by_account_id' => $staff['account_id'], 'case_classification' => $classification,
            'incident_datetime' => $this->fmt($incidentAt), 'incident_location' => $location, 'complaint_details' => $details, 'status' => $status,
            'case_source' => 'Legacy', 'migration_review_status' => $review, 'original_case_date' => $originalDate->format('Y-m-d'),
            'legacy_outcome' => $outcome, 'action_taken' => $resolutionDate ? $this->pick(['Parents were informed and a conference was held.', 'Respondent submitted a signed apology letter.',
                'Respondent completed the assigned community service.', 'Both parties signed an agreement at the SDRU office.']) : null,
            'resolution_date' => $resolutionDate?->format('Y-m-d'), 'legacy_entry_source' => $source,
            'remarks_notes' => 'Synthetic demonstration record (fictional). Migrated from the legacy SDRU tracker; original record ID ' . $number . '.',
            'submitted_at' => $this->fmt($migratedAt), 'created_at' => $this->fmt($migratedAt), 'updated_at' => $this->fmt($migratedAt)] + $this->complainantColumns($complainant);
        $id = $this->ins('complaints', $row);
        foreach ($respondents as $r) $this->ins('complaint_respondents', $this->respondentColumns($r) + ['complaint_id' => $id, 'created_at' => $this->fmt($migratedAt)]);
        if (mt_rand(1, 100) <= 30 && $resolutionDate) {
            $this->ins('hearings', ['complaint_id' => $id, 'scheduled_by_account_id' => $staff['account_id'], 'hearing_datetime' => $this->fmt($this->office($originalDate->modify('+' . mt_rand(5, 12) . ' days'))),
                'venue' => 'SDRU Office (as recorded in the legacy file)', 'hearing_type' => 'Face-to-face', 'remarks' => 'Hearing recorded in the legacy case folder.', 'status' => 'Completed',
                'created_at' => $this->fmt($migratedAt), 'updated_at' => $this->fmt($migratedAt)]);
        }
        if (mt_rand(1, 100) <= 25) $this->evidence($id, $staff['account_id'], $migratedAt, 'Scanned case folder ' . $number, $number);

        $case = ['id' => $id, 'number' => $number, 'complainant' => null, 'online' => false, 'source' => 'Legacy', 'status' => $status];
        $this->history($case, 'Legacy Case Digitized', null, $status, 'Legacy case digitized into the system by staff.', $staff, $migratedAt);
        $this->audit($staff, 'Legacy Case Created', 'Digitized legacy case ' . $number . ' and submitted it for head approval.', $migratedAt);
        $payload = ['case_action' => 'legacy_case_create', 'details' => 'Migrated case ' . $number . ' (' . $classification . ') for ' . $complainant['name'] . ' was digitized by staff and is awaiting approval.'];
        $approvalId = $this->ins('case_approvals', ['complaint_id' => $id, 'requested_by_account_id' => $staff['account_id'], 'action_type' => 'legacy_case_create',
            'action_label' => 'Create Migrated Case: ' . $number, 'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'status' => 'Pending', 'created_at' => $this->fmt($migratedAt)]);
        $this->notifyHeads('case_action_approval_needed', 'Migrated Case Approval Needed', 'Staff digitized migrated case ' . $number . ' and is waiting for your approval.',
            'legacy-cases/show.php?id=' . $id . '&approval_id=' . $approvalId, $migratedAt);
        $t = $migratedAt;
        if ($review === 'Pending Review') {
            $this->samples['Migrated case awaiting Head review'] ??= $number;
            return;
        }
        if ($returnedOnce) {
            $t = $this->later($t, 1, 4);
            $instructions = 'Please add the respondent\'s college and the resolution date from the case folder.';
            DB::table('case_approvals')->where('approval_id', $approvalId)->update(['status' => 'Rejected', 'reviewed_by_account_id' => $head['account_id'], 'reviewed_at' => $this->fmt($t),
                'review_remarks' => "Sections: Respondents, Actions / Outcome\nInstructions: " . $instructions]);
            $this->history($case, 'Migrated Case Returned for Revision', $status, $status, 'Returned sections: Respondents, Actions / Outcome. Instructions: ' . $instructions, $head, $t);
            $this->audit($head, 'Legacy Case Review', 'Returned migrated case ' . $number . ' for revision.', $t);
            $this->notify($staff['account_id'], 'case_action_rejected', 'Migrated Case Returned for Revision', 'Your migrated case ' . $number . ' was returned for revision. Update: Respondents, Actions / Outcome. Instructions: ' . $instructions, 'legacy-cases/edit.php?id=' . $id, $t);
            $t = $this->later($t, 0.5, 3);
            $this->audit($staff, 'Legacy Case Updated', 'Updated legacy case ' . $number . ' and resubmitted it for head approval.', $t);
            $approvalId = $this->ins('case_approvals', ['complaint_id' => $id, 'requested_by_account_id' => $staff['account_id'], 'action_type' => 'legacy_case_create',
                'action_label' => 'Create Migrated Case: ' . $number, 'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'status' => 'Pending', 'created_at' => $this->fmt($t)]);
            $this->notifyHeads('case_action_approval_needed', 'Migrated Case Approval Needed', 'Staff digitized migrated case ' . $number . ' and is waiting for your approval.', 'legacy-cases/show.php?id=' . $id . '&approval_id=' . $approvalId, $t);
            $this->samples['Migrated case returned once, then approved'] ??= $number;
        }
        $t = $this->later($t, 0.5, 6);
        DB::table('case_approvals')->where('approval_id', $approvalId)->update(['status' => 'Approved', 'reviewed_by_account_id' => $head['account_id'], 'reviewed_at' => $this->fmt($t)]);
        $this->history($case, 'Migrated Case Approved', $status, $status, 'Migration review approved by the Head of SDRU.', $head, $t);
        $this->audit($head, 'Legacy Case Approval', 'Approved migrated case ' . $number . '.', $t);
        $this->notify($staff['account_id'], 'case_action_approved', 'Migrated Case Approved', 'Your migrated case ' . $number . ' was approved by the Head of SDRU.', 'legacy-cases/show.php?id=' . $id, $t);
        DB::table('complaints')->where('complaint_id', $id)->update(['updated_at' => $this->fmt($t)]);
        $this->samples['Migrated case (' . $status . ')'] ??= $number;
    }

    // =====================================================================
    // People, narratives and outcomes
    // =====================================================================

    private function person(?string $sex = null, string $type = 'Student'): array
    {
        $sex ??= mt_rand(1, 100) <= 52 ? 'Female' : 'Male';
        $first = $this->pick($sex === 'Male' ? self::MALE : self::FEMALE);
        $last = $this->pick(self::SURNAMES);
        $college = $this->weighted(self::COLLEGES);
        $year = mt_rand(1, 4);
        $p = ['first' => $first, 'last' => $last, 'name' => $first . ' ' . $last, 'sex' => $sex, 'type' => $type, 'college' => $college,
            'course' => $this->pick(Courses::forCollege($college)), 'section' => $year . '-' . mt_rand(1, 4), 'year_level' => (string) $year,
            'student_no' => sprintf('%02d-%05d', mt_rand(20, 25), mt_rand(10000, 99999)), 'age' => mt_rand(18, 23),
            'birthday' => sprintf('%d-%02d-%02d', mt_rand(2002, 2007), mt_rand(1, 12), mt_rand(1, 28))];
        if ($type === 'Employee') {
            $p += ['employee_no' => sprintf('EMP-%04d', mt_rand(1000, 9999)), 'department' => $college, 'position' => $this->pick(['Instructor I', 'Assistant Professor II', 'Laboratory Technician', 'Administrative Aide IV', 'Security Guard'])];
            $p['age'] = mt_rand(26, 58);
        }
        if ($type === 'Private Individual') {
            $p += ['relationship' => $this->pick(['Parent', 'Guardian', 'Resident near campus', 'Concessionaire'])];
            $p['age'] = mt_rand(30, 60);
        }
        return $p;
    }

    private function complainantAccount(array $person, DateTimeImmutable $at, bool $forceNew = false): array
    {
        if (!$forceNew && $this->students && mt_rand(1, 100) <= 18) {
            $account = $this->pick($this->students);
        } else {
            $account = $this->studentAccount($person, $at);
            $this->students[] = $account;
        }
        return $account;
    }

    private function personFromAccount(array $account, array $fallback): array
    {
        return ['first' => $account['first_name'], 'last' => $account['last_name'], 'name' => $account['first_name'] . ' ' . $account['last_name'],
            'sex' => $account['gender'], 'type' => 'Student', 'college' => $account['college'], 'course' => $account['course'], 'section' => $account['section'],
            'year_level' => explode('-', (string) $account['section'])[0], 'student_no' => $account['student_number'], 'email' => $account['email'],
            'contact' => $account['phone_number'], 'address' => $account['address'], 'birthday' => $account['birthday'], 'age' => $fallback['age']];
    }

    private function respondentsFor(array $complainant, string $classification, bool $online, int $year, bool $accounts = true): array
    {
        $count = $this->weighted([1 => 70, 2 => 24, 3 => 6]);
        $list = [];
        for ($i = 0; $i < $count; $i++) {
            $type = $classification === 'Plagiarism' ? 'Student' : $this->weighted(['Student' => 86, 'Employee' => 8, 'Others' => 6]);
            $r = $this->person(null, $type === 'Others' ? 'Student' : $type);
            $r['type'] = $type;
            if ($type === 'Student' && mt_rand(1, 100) <= 55) {
                $r['college'] = $complainant['college'] ?? $r['college'];
                $r['course'] = $complainant['course'] ?? $r['course'];
            }
            if ($online && $i === 0 && mt_rand(1, 100) <= 28) {
                $r['identity'] = 'unknown';
                $r['description'] = $this->pick(['Tall, short hair, wearing a white PE uniform shirt with a red lanyard.', 'Used an anonymous account with no profile photo; seems to know my class schedule.',
                    'Medium build, wearing a cap and a gray jacket; left on a black motorcycle.', 'Group of about four students from the same organization; one was called "Kuya Jun".']);
            }
            // The first student respondent of a case from 2024 on may have a DARIS account (some respondents appear in more than one case).
            if ($accounts && $i === 0 && $type === 'Student' && $year >= 2024 && mt_rand(1, 100) <= 55) {
                if ($this->respondentPool && mt_rand(1, 100) <= 15) {
                    $acc = $this->pick($this->respondentPool);
                    $r = array_merge($r, ['first' => $acc['first_name'], 'last' => $acc['last_name'], 'name' => $acc['first_name'] . ' ' . $acc['last_name'], 'sex' => $acc['gender'],
                        'college' => $acc['college'], 'course' => $acc['course'], 'section' => $acc['section'], 'student_no' => $acc['student_number']]);
                } else {
                    $acc = $this->studentAccount($r, new DateTimeImmutable($year . '-01-15 09:00:00', $this->tz));
                    $this->respondentPool[] = $acc;
                }
                $r['account'] = $acc;
                unset($r['identity'], $r['description']);
            }
            $list[] = $r;
        }
        return $list;
    }

    private function complainantColumns(array $p): array
    {
        $student = ($p['type'] ?? 'Student') === 'Student';
        return [
            'complainant_name' => $p['name'], 'complainant_gender' => $p['sex'], 'complainant_age' => $p['age'] ?? null, 'complainant_type' => $p['type'] ?? 'Student',
            'complainant_address' => $p['address'] ?? 'Science City of Muñoz, Nueva Ecija', 'complainant_email' => $p['email'] ?? null,
            'complainant_contact' => $p['contact'] ?? '09' . mt_rand(150000000, 999999999), 'complainant_birthday' => $p['birthday'] ?? null,
            'complainant_student_no' => $student ? $p['student_no'] : null, 'complainant_college' => $student ? $p['college'] : null,
            'complainant_course' => $student ? $p['course'] : null, 'complainant_section' => $student ? $p['section'] : null,
            'complainant_year_level' => $student ? $p['year_level'] : null,
            'complainant_employee_no' => $p['employee_no'] ?? null, 'complainant_department' => $p['department'] ?? null, 'complainant_position' => $p['position'] ?? null,
            'complainant_relationship' => $p['relationship'] ?? null,
        ];
    }

    private function respondentColumns(array $r): array
    {
        $unknown = ($r['identity'] ?? 'known') === 'unknown';
        return [
            'identity_status' => $unknown ? 'unknown' : 'known', 'identifying_description' => $r['description'] ?? null,
            'respondent_type' => $r['type'] === 'Others' ? 'Others' : $r['type'], 'respondent_type_other' => $r['type'] === 'Others' ? 'Non-student boarder' : null,
            'full_name' => $unknown ? '' : $r['first'] . ' ' . $r['last'], 'gender' => $r['sex'],
            'student_no' => $r['type'] === 'Student' && !$unknown ? $r['student_no'] : null, 'employee_no' => $r['employee_no'] ?? null,
            'college' => $r['college'], 'course_year' => $r['type'] === 'Student' ? $r['course'] . ' ' . $r['section'] : null,
            'year_level' => $r['type'] === 'Student' ? $r['year_level'] : null, 'position' => $r['position'] ?? null, 'age' => $r['age'],
            'office_department' => $r['department'] ?? null,
        ];
    }

    private function coordinatorFor(DateTimeImmutable $date): array
    {
        $weights = ['coord_existing' => 30, 'coord_ramon' => 28, 'coord_cristina' => 24];
        if ($date >= new DateTimeImmutable('2024-07-01', $this->tz)) $weights['coord_allan'] = 22;
        return $this->acct[$this->weighted($weights)];
    }

    private function classificationFor(string $path): string
    {
        if (str_contains($path, 'escalated')) return $this->pick(self::SERIOUS);
        if (str_contains($path, 'rejected')) return $this->pick(['Public Disturbance', 'Intimidation, Threat and Harassment', 'Cyberbullying', 'Forging, falsifying public documents, and misinterpretation of fact']);
        $weights = self::CLASSIFICATIONS;
        unset($weights['Attempted Rape']);
        return $this->weighted($weights);
    }

    private function locationFor(string $classification): string
    {
        return match ($classification) {
            'Cyberbullying' => $this->pick(['Online: class group chat (Messenger)', 'Online: Facebook confession page', 'Online: anonymous TikTok account']),
            'Plagiarism' => $this->pick(['Computer Laboratory 3, College of Engineering', 'Room 204, College of Arts and Social Sciences Building', 'Online: LMS submission portal']),
            'Bringing Intoxicating Beverages/Drinks within the University Premises' => $this->pick(['Men\'s Dormitory, Building C', 'CLSU Oval, during intramurals', 'Freedom Park near the Administration Building']),
            'Hazing' => $this->pick(['Boarding house area, Brgy. Bantug (off-campus, student organization activity)', 'Agricultural Science Building, 2nd floor', 'Fisheries laboratory building']),
            default => $this->pick(self::LOCATIONS),
        };
    }

    private function narrative(string $classification, string $location, DateTimeImmutable $at): array
    {
        $when = $at->format('F j, Y') . ' at around ' . $at->format('g:i A');
        $text = match ($classification) {
            'Cyberbullying' => $this->pick(["Since $when, I have been receiving insulting messages and edited photos of me posted on $location. The posts mock my appearance and were shared by classmates.",
                "On $when, a classmate posted a screenshot of my private chat on $location with captions calling me names. The post was shared more than fifty times before it was taken down."]),
            'Physical Assault' => $this->pick(["On $when at the $location, the respondent pushed me against the wall and punched my arm after an argument about a group project. A classmate pulled him away.",
                "On $when, during a misunderstanding at the $location, the respondent slapped me and threw my bag on the ground. I went to the university clinic afterwards."]),
            'Intimidation, Threat and Harassment' => $this->pick(["On $when at the $location, the respondent blocked my way and threatened to hurt me if I reported him to our adviser. He has followed me after class several times.",
                "Since $when, the respondent has been sending me threatening messages and waiting for me near the $location after my classes."]),
            'Public Disturbance' => $this->pick(["On $when, a group of students shouted, played loud music and threw plastic bottles at the $location while classes were ongoing. The guard asked them to stop twice.",
                "On $when at the $location, the respondents started a heated argument that turned into a shouting match, disrupting the activity of other students."]),
            'Bringing Intoxicating Beverages/Drinks within the University Premises' => "On $when, the respondents were seen drinking alcoholic beverages at the $location. Empty bottles were found and the dormitory staff took photos.",
            'Plagiarism' => "On $when, it was found that the respondent submitted a term paper at the $location that copied large parts of my work word for word. My draft was shared in our group folder two weeks earlier.",
            'Sexual Harassment' => "On $when at the $location, the respondent made unwelcome remarks about my body and touched my shoulder and back without consent even after I told him to stop.",
            'Forging, falsifying public documents, and misinterpretation of fact' => "On $when, the respondent submitted an excuse letter at the $location with a signature that was not from the issuing office, to justify absences in our class.",
            'Hazing' => "On $when at the $location, new members of a student organization were made to do physical exercises for hours, were shouted at and paddled as part of their initiation.",
            default => "On $when at the $location, the respondent committed acts that the complainant reported to the SDRU for appropriate action.",
        };
        return [$text, null];
    }

    private function outcome(string $classification, bool $reformation): string
    {
        if ($reformation) {
            return $this->pick(['Respondent found responsible; written reprimand and referral to a reformation program (counseling and community service).',
                'Respondent found responsible; suspension of three (3) school days and completion of a reformation program.',
                'Both parties agreed to a settlement; respondent to complete counseling sessions under the reformation program.']);
        }
        return match ($classification) {
            'Plagiarism' => 'Respondent found responsible; the paper was given a failing mark and the respondent submitted a written apology.',
            'Bringing Intoxicating Beverages/Drinks within the University Premises' => 'Respondents found responsible; written warning and parents were informed.',
            default => $this->pick(['Respondent found responsible; written reprimand and apology letter to the complainant.',
                'Amicable settlement; both parties signed an agreement at the SDRU office and committed to a no-contact arrangement.',
                'Case dismissed for insufficient evidence after the hearing; parties were reminded of the student code of conduct.',
                'Respondent found responsible; suspension of five (5) school days.']),
        };
    }

    private function updateText(string $type, array $respondent): string
    {
        return match ($type) {
            'clarification' => 'Called the complainant to clarify the sequence of events; the complainant confirmed the time and location in the complaint.',
            'administrative' => 'Requested the class schedule of the respondent from the Office of the Registrar to confirm their whereabouts.',
            'additional_evidence' => 'Received additional screenshots and photos from the complainant; attached to the case record.',
            default => $this->pick(['Interviewed the complainant and one witness; statements are consistent with the complaint.',
                'Met with ' . $respondent['first'] . ' ' . $respondent['last'] . ' and their adviser to explain the complaint and the process.',
                'Reviewed the CCTV log from the University Security Office for the reported time.',
                'Coordinated with the college adviser regarding the conduct of the respondent in class.']),
        };
    }

    private function counterText(string $classification): string
    {
        return $this->pick(['I admit that we had an argument, but I did not intend to hurt the complainant. I am willing to apologize and attend counseling.',
            'The incident did not happen the way it was described. I was in another class at that time, and my classmates can confirm this.',
            'I acknowledge my mistake and I am sorry for what happened. I hope we can settle this properly with the help of the SDRU.',
            'I only replied to messages that were first sent to me. I am attaching my own screenshots to show the full conversation.']);
    }

    private function sessionRemarks(string $attendance, bool $last): string
    {
        if ($last) return 'Final session: participant reflected on the incident and presented a personal behavior plan. Program requirements completed.';
        return match ($attendance) {
            'Absent' => 'Participant did not attend; the coordinator contacted the participant and their parent to reschedule.',
            'Excused' => 'Excused due to a scheduled examination; session moved to the following week.',
            'Rescheduled' => 'Session moved at the request of the participant\'s adviser.',
            default => $this->pick(['Discussed the incident and its effects on others; participant was cooperative.',
                'Completed four (4) hours of community service at the university nursery.', 'Participant shared improvements at home and in class; adviser feedback was positive.',
                'Worked on anger management exercises and a reflection paper.']),
        };
    }

    // =====================================================================
    // Records: history, audit, notifications, messages, files
    // =====================================================================

    private function history(array $case, string $action, ?string $previous, ?string $new, ?string $remarks, ?array $by, DateTimeImmutable $at, array $extra = []): void
    {
        $this->ins('case_history', ['complaint_id' => $case['id'], 'action' => $action, 'previous_status' => $previous, 'new_status' => $new, 'remarks' => $remarks,
            'created_by_account_id' => $by['account_id'] ?? null, 'created_at' => $this->fmt($at)] + $extra);
    }

    private function audit(?array $actor, string $action, string $description, DateTimeImmutable $at): void
    {
        $id = $actor['account_id'] ?? null;
        $this->ins('audit_logs', ['account_id' => $id, 'user_name' => $actor ? $this->name($actor) : 'System', 'user_role' => $actor['role'] ?? 'System',
            'action' => $action, 'description' => $description, 'ip_address' => $id ? ($this->actorIp[$id] ?? '10.20.1.15') : null,
            'user_agent' => $id ? self::UAS[$id % count(self::UAS)] : null, 'created_at' => $this->fmt($at)]);
        if ($id) {
            $day = $at->format('Y-m-d');
            if (!isset($this->activity[$id][$day]) || $at < $this->activity[$id][$day]) $this->activity[$id][$day] = $at;
            if (!isset($this->firstActivity[$id]) || $at < $this->firstActivity[$id]) $this->firstActivity[$id] = $at;
        }
    }

    /** One login per person per active day, a few minutes before their first action. */
    private function recordLogins(): void
    {
        foreach ($this->activity as $accountId => $days) {
            $account = (array) DB::table('accounts')->where('account_id', $accountId)->first();
            foreach ($days as $first) {
                $login = $first->modify('-' . mt_rand(2, 35) . ' minutes');
                $this->ins('audit_logs', ['account_id' => $accountId, 'user_name' => $this->name($account), 'user_role' => $account['role'], 'action' => 'User Login',
                    'description' => 'User logged in successfully.', 'ip_address' => $this->actorIp[$accountId] ?? '10.20.1.15',
                    'user_agent' => self::UAS[$accountId % count(self::UAS)], 'created_at' => $this->fmt($login)]);
            }
        }
    }

    private function notify(int $accountId, string $type, string $title, string $message, string $link, DateTimeImmutable $at): void
    {
        $age = ($this->now->getTimestamp() - $at->getTimestamp()) / 86400;
        $read = mt_rand(1, 100) <= ($age > 21 ? 94 : ($age > 3 ? 62 : 22));
        $readAt = $read ? $this->atMost($at->modify('+' . mt_rand(5, 2880) . ' minutes'), $this->now->modify('-5 minutes')) : null;
        $this->ins('notifications', ['account_id' => $accountId, 'type' => $type, 'title' => $title, 'message' => $message, 'link' => $link,
            'is_read' => $read ? 1 : 0, 'read_at' => $readAt ? $this->fmt($readAt) : null, 'created_at' => $this->fmt($at)]);
    }

    private function notifyHeads(string $type, string $title, string $message, string $link, DateTimeImmutable $at): void
    {
        foreach ($this->heads as $head) $this->notify((int) $head['account_id'], $type, $title, $message, $link, $at);
    }

    private function statusNotice(array $case, string $status, DateTimeImmutable $at, ?string $remarks = null): void
    {
        if (!$case['complainant']) return;
        $type = $status === 'Resolved' ? 'case_resolved' : 'case_status_updated';
        $title = match ($status) { 'Resolved' => 'Case Resolved', 'Escalated' => 'Case Escalated', default => 'Case Status Updated' };
        $this->notify($case['complainant']['account_id'], $type, $title, 'Case ' . $case['number'] . ' is now ' . CaseRecord::statusLabel($status, true) . '.'
            . ($remarks ? ' SDRU remarks: ' . $remarks : '') . ($status === 'Returned for Revision' ? ' Open the case to see what to correct and resubmit.' : ''), $this->detailLink($case['id']), $at);
        if (!empty($case['respondent'])) {
            $this->notify($case['respondent']['account_id'], $type, $title, 'Case ' . $case['number'] . ' status updated to ' . $status . '.', $this->respondentLink($case['id']), $at);
        }
    }

    /**
     * A direct conversation (DARIS threads are per pair of accounts, complaint_id 0).
     * $lines: [[0 = $a speaks | 1 = $b speaks, text], ...]; $take limits how many lines are used.
     */
    private function thread(array $a, array $b, DateTimeImmutable $start, array $lines, int $take): void
    {
        $key = min($a['account_id'], $b['account_id']) . '-' . max($a['account_id'], $b['account_id']);
        $t = $this->atMost($start, $this->now->modify('-30 minutes'));
        if (!isset($this->pairs[$key])) {
            $this->pairs[$key] = true;
            foreach ([[$a, $b], [$b, $a]] as [$x, $y]) {
                $this->ins('conversation_participants', ['complaint_id' => 0, 'account_id' => $x['account_id'], 'counterpart_account_id' => $y['account_id'], 'created_at' => $this->fmt($t)]);
            }
            $this->audit($a, 'Conversations Started', 'Started a conversation with ' . $this->name($b) . '.', $t);
        }
        foreach (array_slice($lines, 0, max(1, $take)) as $i => [$who, $text]) {
            if ($i > 0) $t = $this->atMost($t->modify('+' . ($who === 1 ? mt_rand(4, 600) : mt_rand(3, 240)) . ' minutes'), $this->now->modify('-3 minutes'));
            [$from, $to] = $who === 0 ? [$a, $b] : [$b, $a];
            $age = ($this->now->getTimestamp() - $t->getTimestamp()) / 86400;
            $read = mt_rand(1, 100) <= ($age > 14 ? 100 : ($age > 2 ? 65 : 30));
            $readAt = $read ? $this->atMost($t->modify('+' . mt_rand(1, 180) . ' minutes'), $this->now->modify('-1 minute')) : null;
            $this->ins('case_messages', ['complaint_id' => 0, 'sender_account_id' => $from['account_id'], 'receiver_account_id' => $to['account_id'], 'message' => $text,
                'is_read' => $read ? 1 : 0, 'read_at' => $readAt ? $this->fmt($readAt) : null, 'created_at' => $this->fmt($t), 'updated_at' => $this->fmt($readAt ?? $t)]);
            $this->audit($from, 'Messages Sent', 'Sent a direct message to ' . $this->name($to) . '.', $t);
            $this->notify($to['account_id'], 'message_received', 'New Message Received', 'You received a new message from ' . $this->name($from) . '.', 'messages/t/' . $from['account_id'], $t);
        }
    }

    private function baselineVersion(int $complaintId, int $authorId, DateTimeImmutable $at): void
    {
        $this->version($complaintId, $authorId, $at, 1, null);
    }

    private function version(int $complaintId, int $authorId, DateTimeImmutable $at, int $no, ?array $revisionRequest): void
    {
        $this->ins('submission_versions', ['complaint_id' => $complaintId, 'subject_type' => 'complaint', 'subject_id' => $complaintId, 'version_no' => $no,
            'snapshot' => json_encode(SubmissionVersion::complaintSnapshot($complaintId), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'submitted_by_account_id' => $authorId, 'submitted_at' => $this->fmt($at),
            'revision_request' => $revisionRequest ? json_encode($revisionRequest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'is_baseline' => 0, 'created_at' => $this->fmt($at)]);
    }

    private function evidence(int $complaintId, int $uploaderId, DateTimeImmutable $at, string $title, string $caseNumber, ?int $updateId = null, ?int $recordId = null): void
    {
        $file = $this->placeholderFile($title, $caseNumber, '');
        $this->ins('complaint_evidence', ['complaint_id' => $complaintId, 'update_id' => $updateId, 'reformation_record_id' => $recordId,
            'original_filename' => str_replace(' ', '_', $title) . '.pdf', 'stored_filename' => $file['stored_filename'], 'file_path' => $file['file_path'],
            'mime_type' => 'application/pdf', 'file_size' => $file['file_size'], 'uploaded_by_account_id' => $uploaderId, 'uploaded_at' => $this->fmt($at), 'storage_provider' => 'local']);
    }

    /** A one-page PDF that says it is synthetic demo content, so attachments open instead of 404ing. */
    private function placeholderFile(string $title, string $caseNumber, string $person): array
    {
        $dir = storage_path('app/' . self::FILE_DIR);
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        $name = 'demo-' . substr(hash('sha256', $caseNumber . '|' . $title . '|' . $person . '|' . mt_rand()), 0, 32) . '.pdf';
        $lines = ['DARIS - SYNTHETIC DEMONSTRATION DOCUMENT', 'Not a real university record.', '', $title, 'Case: ' . $caseNumber];
        if ($person !== '') $lines[] = 'Participant: ' . $person;
        $pdf = $this->pdf($lines);
        file_put_contents($dir . '/' . $name, $pdf);
        return ['stored_filename' => $name, 'file_path' => 'storage/' . self::FILE_DIR . '/' . $name, 'mime_type' => 'application/pdf', 'file_size' => strlen($pdf)];
    }

    private function pdf(array $lines): string
    {
        $text = "BT /F1 14 Tf 72 740 Td 18 TL\n";
        foreach ($lines as $line) $text .= '(' . str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line) . ") Tj T*\n";
        $text .= 'ET';
        $objects = ['<< /Type /Catalog /Pages 2 0 R >>', '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length ' . strlen($text) . " >>\nstream\n" . $text . "\nendstream", '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>'];
        $out = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $object) {
            $offsets[] = strlen($out);
            $out .= ($i + 1) . " 0 obj\n" . $object . "\nendobj\n";
        }
        $xref = strlen($out);
        $out .= 'xref' . "\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $offset) $out .= sprintf("%010d 00000 n \n", $offset);
        return $out . 'trailer << /Size ' . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF\n";
    }

    // =====================================================================
    // Time and randomness
    // =====================================================================

    private function fmt(DateTimeImmutable $t): string
    {
        return $t->format('Y-m-d H:i:s');
    }

    private function sampleDate(int $year): DateTimeImmutable
    {
        $month = $this->weighted(self::MONTH_WEIGHTS);
        $day = mt_rand(1, (int) (new DateTimeImmutable("$year-$month-01", $this->tz))->format('t'));
        $date = new DateTimeImmutable(sprintf('%d-%02d-%02d', $year, $month, $day), $this->tz);
        // Weekend dates move back to Friday, so office-hours intake never spills into the next year.
        while ((int) $date->format('N') >= 6) $date = $date->modify('-1 day');
        return (int) $date->format('Y') === $year ? $date : $date->modify('+3 days');
    }

    private function randomDate(string $from, string $to): DateTimeImmutable
    {
        $a = (new DateTimeImmutable($from, $this->tz))->getTimestamp();
        $b = (new DateTimeImmutable($to, $this->tz))->getTimestamp();
        return (new DateTimeImmutable('@' . mt_rand($a, $b)))->setTimezone($this->tz)->setTime(0, 0);
    }

    /** A weekday office-hours time on (or after) the given day. */
    private function office(DateTimeImmutable $day): DateTimeImmutable
    {
        while ((int) $day->format('N') >= 6) $day = $day->modify('+1 day');
        $hour = mt_rand(1, 100) <= 7 ? mt_rand(17, 18) : mt_rand(8, 16);
        return $day->setTime($hour, mt_rand(0, 59), mt_rand(0, 59));
    }

    /** Students file and respond at any hour, including evenings and weekends. */
    private function anyTime(DateTimeImmutable $day): DateTimeImmutable
    {
        return $day->setTime($this->weighted([7 => 3, 9 => 6, 11 => 7, 13 => 8, 15 => 8, 17 => 7, 19 => 9, 20 => 8, 21 => 7, 22 => 4]), mt_rand(0, 59), mt_rand(0, 59));
    }

    /** The next event: same day if the gap is short, otherwise a later working day. Never after NOW. */
    private function later(DateTimeImmutable $t, float $minDays, float $maxDays, bool $office = true): DateTimeImmutable
    {
        $days = $minDays + (mt_rand() / mt_getrandmax()) * ($maxDays - $minDays);
        if ($days < 0.5) {
            $next = $t->modify('+' . max(5, (int) round($days * 600)) . ' minutes');
        } else {
            $day = $t->modify('+' . max(1, (int) round($days)) . ' days');
            $next = $office ? $this->office($day) : $this->anyTime($day);
            if ($next <= $t) $next = $t->modify('+' . mt_rand(20, 240) . ' minutes');
        }
        $limit = $this->now->modify('-20 minutes');
        if ($next > $limit) {
            $next = $t->modify('+' . mt_rand(2, 15) . ' minutes');
            if ($next > $limit) $next = $limit;
        }
        return $next;
    }

    private function atLeast(DateTimeImmutable $t, string $date): DateTimeImmutable
    {
        $floor = $this->office(new DateTimeImmutable($date, $this->tz));
        return $t < $floor ? $this->atMost($floor, $this->now->modify('-20 minutes')) : $t;
    }

    private function atMost(DateTimeImmutable $t, DateTimeImmutable $limit): DateTimeImmutable
    {
        return $t > $limit ? $limit : $t;
    }

    private function pick(array $items)
    {
        $items = array_values($items);
        return $items[mt_rand(0, count($items) - 1)];
    }

    private function weighted(array $weights)
    {
        $roll = mt_rand(1, (int) array_sum($weights));
        foreach ($weights as $value => $weight) {
            if (($roll -= $weight) <= 0) return $value;
        }
        return array_key_last($weights);
    }

    private function name(array $account): string
    {
        return trim(($account['first_name'] ?? '') . ' ' . ($account['last_name'] ?? ''));
    }

    private function detailLink(int $id): string { return 'complaints/case_details.php?id=' . $id; }
    private function staffLink(int $id): string { return 'cases/show/' . $id; }
    private function respondentLink(int $id): string { return 'respondent/case_show.php?id=' . $id; }

    // =====================================================================
    // Report
    // =====================================================================

    private function report(): void
    {
        $q = fn (string $sql) => array_map(fn ($r) => (array) $r, DB::select($sql));
        $demoCases = 'complaint_id IN (SELECT row_id FROM ' . self::TRACK . " WHERE table_name = 'complaints')";
        $lines = ['DARIS synthetic demo dataset (' . self::DATABASE . ') - generated ' . now()->format('Y-m-d H:i') . ' with "now" = ' . self::NOW . '.',
            'All people, cases and messages are fictional. Development/demo use only; do not commit.', '',
            'DEMO PASSWORD for every @' . self::DOMAIN . ' account: ' . $this->password, '', 'DEMO ACCOUNTS'];
        foreach ($q('SELECT account_id, role, first_name, last_name, email FROM accounts WHERE account_id IN (SELECT row_id FROM ' . self::TRACK . " WHERE table_name = 'accounts') ORDER BY FIELD(role,'head-of-sdru','coordinator','reformation-coordinator','sdru-staff','student'), account_id") as $a) {
            $lines[] = str_pad($a['role'], 26) . str_pad($a['first_name'] . ' ' . $a['last_name'], 28) . $a['email'];
        }
        $lines[] = '';
        $lines[] = 'SAMPLE CASES';
        foreach ($this->samples as $scenario => $number) $lines[] = str_pad($scenario, 56) . $number;
        $path = storage_path('app/private/demo_credentials.txt');
        if (!is_dir(dirname($path))) mkdir(dirname($path), 0775, true);
        file_put_contents($path, implode(PHP_EOL, $lines) . PHP_EOL);

        $this->command?->table(['Source', 'Cases'], $q("SELECT case_source, COUNT(*) n FROM complaints WHERE $demoCases GROUP BY case_source"));
        $this->command?->table(['Year', 'Cases'], $q("SELECT YEAR(COALESCE(original_case_date, DATE(submitted_at))) y, COUNT(*) n FROM complaints WHERE $demoCases GROUP BY y ORDER BY y"));
        $this->command?->table(['Status', 'Cases'], $q("SELECT status, COUNT(*) n FROM complaints WHERE $demoCases GROUP BY status ORDER BY n DESC"));
        ksort($this->counts);
        $this->command?->table(['Table', 'Rows inserted'], array_map(fn ($k, $v) => [$k, $v], array_keys($this->counts), $this->counts));
        $this->command?->table(['Scenario', 'Sample case'], array_map(fn ($k, $v) => [$k, $v], array_keys($this->samples), $this->samples));
        $this->command?->info('Demo password and account list saved to ' . $path . ' (git-ignored).');
    }
}
