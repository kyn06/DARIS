<?php

namespace App\Services;

use App\Helpers\Affiliations;
use App\Helpers\Colleges;
use App\Helpers\Courses;
use App\Helpers\EmployeeNumber;
use App\Helpers\EvidenceLinks;
use App\Helpers\OtherOption;
use App\Helpers\PersonName;
use App\Helpers\PhoneNumber;
use App\Helpers\Sex;
use App\Helpers\StudentNumber;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Complaint form rules shared by the complainant's online form and the SDRU
 * staff "Encode Complaint" form: validation, normalisation of the complainant,
 * respondents and witnesses, and evidence upload checks/storage.
 *
 * Staff-assisted mode differs only where the complainant is not the signed-in
 * user: identity fields come from the form, and an email OR a contact number
 * is enough (a walk-in complainant may have no email).
 */
class ComplaintIntake
{
    public const COMPLAINANT_TYPES = ['Student', 'Employee', 'Private Individual', 'Others'];
    public const PERSON_TYPES = ['Student', 'Employee', 'Private Individual', 'Other'];

    /** @param UploadedFile[] $evidence */
    /**
     * The incident date/time posted by the complaint forms: "Y-m-d\TH:i", also accepted with the 12-hour time the
     * date/time picker displays ("Y-m-d\Th:i AM"). Null when it cannot be read.
     */
    public static function incidentTimestamp($value): ?int
    {
        $value = trim((string) $value);
        if ($value === '') return null;
        $timestamp = strtotime(preg_replace('/^(\d{4}-\d{2}-\d{2})T/', '$1 ', $value));

        return $timestamp === false ? null : $timestamp;
    }

    public static function validateComplaint(array $post, array $evidence, bool $staffAssisted = false): array
    {
        $errors = [];
        $fieldErrors = [];
        $complainantType = trim((string) ($post['complainant_type'] ?? ''));

        if (!in_array($complainantType, self::COMPLAINANT_TYPES, true)) {
            $fieldErrors['complainant_type'] = 'Please select a valid complainant type.';
        }

        $requiredFields = [
            'complainant_name' => 'Complainant name is required.',
            'complainant_email' => 'Complainant email is required.',
            'complainant_contact' => 'Complainant contact number is required.',
            'incident_datetime' => 'Incident date and time is required.',
            'incident_location' => 'Incident location is required.',
            'complaint_details' => 'Complaint details are required.',
        ];
        if ($staffAssisted) {
            unset($requiredFields['complainant_email'], $requiredFields['complainant_contact']);
        }
        foreach ($requiredFields as $fieldName => $message) {
            if (empty(trim((string) ($post[$fieldName] ?? '')))) {
                $fieldErrors[$fieldName] = $message;
            }
        }
        if (!$staffAssisted) {
            if (trim((string) ($post['complainant_address'] ?? '')) === '') $fieldErrors['complainant_address'] = 'Complainant address is required.';
            $birthday = trim((string) ($post['complainant_birthday'] ?? ''));
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthday) || $birthday > date('Y-m-d')) $fieldErrors['complainant_birthday'] = 'Please enter a valid date of birth.';
        }

        $contact = trim((string) ($post['complainant_contact'] ?? ''));
        if ($staffAssisted) {
            if ($contact === '' && trim((string) ($post['complainant_email'] ?? '')) === '') {
                $fieldErrors['complainant_contact'] = 'Record at least a contact number or an email so SDRU can reach the complainant.';
            } elseif ($contact !== '' && !PhoneNumber::isValid($contact, true)) {
                $fieldErrors['complainant_contact'] = PhoneNumber::ERROR_MESSAGE;
            }
        } elseif (!PhoneNumber::isValid($contact, true)) {
            $fieldErrors['complainant_contact'] = PhoneNumber::ERROR_MESSAGE;
        }

        $incident = trim((string) ($post['incident_datetime'] ?? ''));
        if ($incident !== '') {
            // An unreadable value is an error, never saved (it used to become 1970-01-01).
            $incidentAt = self::incidentTimestamp($incident);
            if ($incidentAt === null) {
                $fieldErrors['incident_datetime'] = 'Please enter a valid incident date and time.';
            } elseif ($incidentAt > time()) {
                $fieldErrors['incident_datetime'] = 'Incident date cannot be in the future.';
            }
        }

        if ($complainantType === 'Student') {
            foreach (['complainant_student_no' => 'Student number', 'complainant_college' => 'College', 'complainant_course' => 'Course', 'complainant_section' => 'Year & Section'] as $fieldName => $label) {
                if (trim((string) ($post[$fieldName] ?? '')) === '') $fieldErrors[$fieldName] = $label . ' is required for student complainants.';
            }
            if (!Colleges::contains($post['complainant_college'] ?? '')) $fieldErrors['complainant_college'] = 'Please select a valid college.';
            if (!Courses::belongsToCollege($post['complainant_course'] ?? '', $post['complainant_college'] ?? '')) {
                $fieldErrors['complainant_course'] = 'Please select a course offered by the selected college.';
            }
            $section = trim((string) ($post['complainant_section'] ?? ''));
            if ($section !== '' && !Courses::isValidSection($section)) $fieldErrors['complainant_section'] = Courses::SECTION_ERROR;
            // Staff type the number; an online complaint copies the account's saved number (checked in Settings).
            if ($staffAssisted && !isset($fieldErrors['complainant_student_no']) && !StudentNumber::isValid($post['complainant_student_no'] ?? '')) {
                $fieldErrors['complainant_student_no'] = StudentNumber::ERROR_MESSAGE;
            }
        } elseif ($complainantType === 'Employee') {
            foreach (['complainant_employee_no' => 'Employee number', 'complainant_department' => 'College, office, or department', 'complainant_position' => 'Position'] as $fieldName => $label) {
                if (trim((string) ($post[$fieldName] ?? '')) === '') $fieldErrors[$fieldName] = $label . ' is required for employee complainants.';
            }
            // Staff choose from the standard list; an online complaint copies the account's saved value (checked in Settings).
            if ($staffAssisted && !isset($fieldErrors['complainant_department']) && !Affiliations::contains($post['complainant_department'] ?? '')) {
                $fieldErrors['complainant_department'] = Affiliations::ERROR;
            }
            if ($staffAssisted && !isset($fieldErrors['complainant_employee_no']) && !EmployeeNumber::isValid($post['complainant_employee_no'] ?? '')) {
                $fieldErrors['complainant_employee_no'] = EmployeeNumber::ERROR_MESSAGE;
            }
        } elseif ($complainantType === 'Private Individual' && strlen(trim((string) ($post['complainant_relationship'] ?? ''))) > 255) {
            $fieldErrors['complainant_relationship'] = 'Relationship to CLSU must be 255 characters or fewer.';
        }
        if ($complainantType === 'Others' && ($error = OtherOption::error('Others', $post['complainant_type_other'] ?? '', 'Complainant Type'))) {
            $fieldErrors['complainant_type_other'] = $error;
        }

        if (!empty($post['complainant_gender']) && !Sex::isOption($post['complainant_gender'])) {
            $fieldErrors['complainant_gender'] = 'Please select the complainant\'s sex (Male or Female).';
        }

        $age = trim((string) ($post['complainant_age'] ?? ''));
        if ($age === '') {
            $fieldErrors['complainant_age'] = 'Complainant age is required.';
        } elseif (!ctype_digit($age) || (int) $age < 1 || (int) $age > 120) {
            $fieldErrors['complainant_age'] = 'Please enter a valid complainant age (1 to 120).';
        }

        if (!empty($post['complainant_email']) && !filter_var($post['complainant_email'], FILTER_VALIDATE_EMAIL)) {
            $fieldErrors['complainant_email'] = 'Please enter a valid complainant email address.';
        }

        $evidenceErrors = [];
        $hasEvidenceValue = trim((string) ($post['has_evidence'] ?? ''));
        if (!in_array($hasEvidenceValue, ['yes', 'no'], true)) {
            $evidenceErrors[] = $staffAssisted
                ? 'Please indicate whether the complainant submitted supporting evidence.'
                : 'Please indicate whether you have supporting evidence to submit.';
        }
        // The same messages grouped by form section, so a form can show each one in its section.
        $sections = array_filter([
            'respondents' => self::validateRespondents($post),
            'witnesses' => self::validateWitnesses($post),
            'evidence' => array_merge($evidenceErrors, self::validateSupportingEvidence($post, $evidence)),
        ]);
        $errors = array_merge($errors, ...array_values($sections));

        return ['errors' => $errors, 'fields' => $fieldErrors, 'sections' => $sections];
    }

    /**
     * The complainant_* columns of a new complaint. For an online complaint,
     * $account is the signed-in complainant whose saved details are
     * authoritative; staff-assisted complaints pass null.
     */
    /** Complainant details every signed-in complainant supplies in Settings, so the complaint form cannot edit them. */
    public const ACCOUNT_PROFILE_FIELDS = [
        'complainant_name' => 'Full name', 'complainant_gender' => 'Sex', 'complainant_age' => 'Birthday (for your age)',
        'complainant_birthday' => 'Birthday', 'complainant_address' => 'Address', 'complainant_email' => 'Email', 'complainant_contact' => 'Phone number',
    ];

    /** Complainant fields a student complainant cannot edit on the complaint form: they come from Settings. */
    public const STUDENT_PROFILE_FIELDS = [
        'complainant_student_no' => 'Student number', 'complainant_college' => 'College',
        'complainant_course' => 'Course/Program', 'complainant_section' => 'Year & Section',
    ] + self::ACCOUNT_PROFILE_FIELDS;

    /** Employee specifics; relationship to CLSU stays optional on the complaint form. */
    public const EMPLOYEE_PROFILE_FIELDS = [
        'complainant_employee_no' => 'Employee number', 'complainant_department' => 'College, office, or department',
        'complainant_position' => 'Position',
    ] + self::ACCOUNT_PROFILE_FIELDS;

    /** A private individual has no role-specific details beyond the shared ones. */
    public const PRIVATE_INDIVIDUAL_PROFILE_FIELDS = self::ACCOUNT_PROFILE_FIELDS;

    /** The locked complainant fields for a complainant type, keyed by field name with their form label. */
    public static function profileFields(string $complainantType): array
    {
        return match ($complainantType) {
            'Employee' => self::EMPLOYEE_PROFILE_FIELDS,
            'Private Individual' => self::PRIVATE_INDIVIDUAL_PROFILE_FIELDS,
            default => self::STUDENT_PROFILE_FIELDS,
        };
    }

    /**
     * The signed-in complainant's own details, as saved in Settings, in the shape
     * of the complaint form. Used to display them read-only and to replace
     * whatever was posted, so the form cannot override them.
     *
     * Every complainant_* key the form knows is present, so a post or draft
     * cannot smuggle in a detail belonging to another complainant type.
     *
     * @return array{values: array<string, string>, missing: string[]}
     */
    public static function accountProfileComplainant(array $account, string $complainantType = 'Student'): array
    {
        $birthday = trim((string) ($account['birthday'] ?? ''));
        $age = '';
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthday) && strtotime($birthday) !== false && $birthday <= date('Y-m-d')) {
            $age = (string) (new \DateTime($birthday))->diff(new \DateTime('today'))->y;
        }
        $shared = [
            'complainant_name' => trim(($account['first_name'] ?? '') . ' ' . ($account['last_name'] ?? '')),
            'complainant_gender' => trim((string) ($account['gender'] ?? '')),
            'complainant_age' => $age,
            'complainant_birthday' => $birthday,
            'complainant_address' => trim((string) ($account['address'] ?? '')),
            'complainant_email' => trim((string) ($account['email'] ?? '')),
            'complainant_contact' => trim((string) ($account['phone_number'] ?? '')),
        ];
        $values = array_merge([
            'complainant_student_no' => '', 'complainant_college' => '', 'complainant_course' => '', 'complainant_section' => '',
            'complainant_employee_no' => '', 'complainant_department' => '', 'complainant_position' => '',
            'complainant_relationship' => '',
        ], $shared);

        if ($complainantType === 'Student') {
            $values['complainant_student_no'] = trim((string) ($account['student_number'] ?? ''));
            $values['complainant_college'] = trim((string) ($account['college'] ?? ''));
            $values['complainant_course'] = Courses::canonical($account['course'] ?? '');
            $values['complainant_section'] = trim((string) ($account['section'] ?? ''));
        } elseif ($complainantType === 'Employee') {
            $values['complainant_employee_no'] = trim((string) ($account['employee_number'] ?? ''));
            $values['complainant_department'] = trim((string) ($account['department'] ?? ''));
            $values['complainant_position'] = trim((string) ($account['position'] ?? ''));
        } else {
            $values['complainant_relationship'] = trim((string) ($account['relationship_to_clsu'] ?? ''));
        }

        $missing = [];
        foreach (self::profileFields($complainantType) as $field => $label) {
            if ($values[$field] === '' || ($field === 'complainant_age' && (int) $values[$field] < 1)) $missing[] = $label;
        }

        return ['values' => $values, 'missing' => $missing];
    }

    public static function complainantRecord(array $post, ?array $account = null): array
    {
        $complainantType = in_array($post['complainant_type'] ?? '', self::COMPLAINANT_TYPES, true) ? $post['complainant_type'] : 'Student';
        $isStudentComplainant = $complainantType === 'Student';
        // An online complaint is filed by a signed-in complainant, so the account
        // is the authority for their name and email whatever their role is.
        $useAccount = $account !== null;
        $course = Courses::canonical($post['complainant_course'] ?? '');
        $section = Courses::normalizeSection($post['complainant_section'] ?? '');

        return [
            'complainant_type' => $complainantType,
            'complainant_name' => PersonName::normalize($useAccount ? ($account['first_name'] . ' ' . $account['last_name']) : ($post['complainant_name'] ?? '')),
            'complainant_gender' => self::normalizedGender($post['complainant_gender'] ?? ($useAccount ? ($account['gender'] ?? '') : '')),
            'complainant_age' => (int) ($post['complainant_age'] ?? 0),
            'complainant_birthday' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($post['complainant_birthday'] ?? '')) ? $post['complainant_birthday'] : null,
            'complainant_address' => trim((string) ($post['complainant_address'] ?? '')),
            'complainant_type_other' => OtherOption::specified($complainantType, $post['complainant_type_other'] ?? ''),
            'complainant_relationship' => $complainantType === 'Private Individual' ? trim((string) ($post['complainant_relationship'] ?? '')) : '',
            'complainant_relationship_other' => null,
            'complainant_employee_no' => $complainantType === 'Employee' ? trim((string) ($post['complainant_employee_no'] ?? '')) : '',
            'complainant_department' => $complainantType === 'Employee' ? trim((string) ($post['complainant_department'] ?? '')) : '',
            'complainant_position' => $complainantType === 'Employee' ? trim((string) ($post['complainant_position'] ?? '')) : '',
            'complainant_affiliation' => $complainantType === 'Others' ? trim((string) ($post['complainant_affiliation'] ?? '')) : '',
            'complainant_purpose' => $complainantType === 'Others' ? trim((string) ($post['complainant_purpose'] ?? '')) : '',
            'complainant_student_no' => $isStudentComplainant ? trim((string) ($post['complainant_student_no'] ?? '')) : '',
            'complainant_email' => $useAccount ? trim((string) $account['email']) : trim((string) ($post['complainant_email'] ?? '')),
            'complainant_contact' => PhoneNumber::normalize($post['complainant_contact'] ?? '') ?? '',
            'complainant_college' => $isStudentComplainant ? trim((string) ($post['complainant_college'] ?? '')) : '',
            'complainant_course' => $isStudentComplainant ? $course : '',
            'complainant_year_level' => $isStudentComplainant ? Courses::yearLevel($section) : '',
            'complainant_section' => $isStudentComplainant ? $section : '',
            'complainant_course_year' => $isStudentComplainant ? Courses::combine($course, $section) : '',
        ];
    }

    // ---- Respondents and witnesses -------------------------------------------------
    //
    // Each person item posts its fields under its own key, e.g. respondent_name[3],
    // so the fields of one person always stay together even when hidden fields
    // are disabled (and therefore not submitted). Older list-style posts
    // (respondent_name[]) use keys 0..n and are read the same way.
    //
    // A person is either "known" or "unknown" (unidentified): an unknown person has
    // no name, an optional identifying description and an optional observed sex.

    public const IDENTITY_KNOWN = 'known';
    public const IDENTITY_UNKNOWN = 'unknown';
    public const UNIDENTIFIED_TYPE = 'Unidentified';
    public const DESCRIPTION_MAX_LENGTH = 2000;
    public const WITNESS_MODES = ['none', 'known', 'unknown'];

    /** Keys of the person items posted for $prefix ('respondent' or 'witness'), in form order. */
    private static function personKeys(array $post, string $prefix): array
    {
        $keys = [];
        foreach (['identity', 'id', 'name', 'type', 'description'] as $field) {
            foreach (array_keys((array) ($post[$prefix . '_' . $field] ?? [])) as $key) {
                $keys[(string) $key] = $key;
            }
        }

        return array_values($keys);
    }

    private static function identityAt(array $post, string $prefix, $key): string
    {
        return ($post[$prefix . '_identity'][$key] ?? '') === self::IDENTITY_UNKNOWN ? self::IDENTITY_UNKNOWN : self::IDENTITY_KNOWN;
    }

    private static function postedValue(array $post, string $field, $key): string
    {
        return trim((string) ($post[$field][$key] ?? ''));
    }

    /** 'none', 'known' or 'unknown'; the old "no witness" checkbox maps to 'none'. */
    public static function witnessMode(array $post): string
    {
        $mode = (string) ($post['witness_mode'] ?? '');
        if (in_array($mode, self::WITNESS_MODES, true)) return $mode;

        return !empty($post['witness_none']) ? 'none' : 'known';
    }

    public static function normalizeRespondents(array $post): array
    {
        $keys = self::personKeys($post, 'respondent');
        // Forms from before identity tracking only sent the "I don't know the respondent" checkbox.
        if (!$keys && !empty($post['respondent_unknown'])) {
            return [self::unknownPerson('respondent', 0, '', '')];
        }

        $respondents = [];
        foreach ($keys as $key) {
            $id = (int) ($post['respondent_id'][$key] ?? 0);
            if (self::identityAt($post, 'respondent', $key) === self::IDENTITY_UNKNOWN) {
                $respondents[] = self::unknownPerson('respondent', $id,
                    self::postedValue($post, 'respondent_description', $key), self::postedValue($post, 'respondent_observed_sex', $key));
                continue;
            }

            $name = PersonName::normalize($post['respondent_name'][$key] ?? '');
            if ($name === '') {
                continue;
            }

            $type = self::postedValue($post, 'respondent_type', $key);
            if (!in_array($type, self::PERSON_TYPES, true)) $type = 'Student';
            $isStudent = $type === 'Student';
            [$courseYear, $section] = self::courseYear($post, 'respondent', $key, $isStudent);

            $respondents[] = [
                'respondent_id' => $id,
                'identity_status' => self::IDENTITY_KNOWN,
                'respondent_type' => $type,
                'respondent_type_other' => OtherOption::specified($type, self::postedValue($post, 'respondent_type_other', $key)),
                'full_name' => $name,
                'gender' => self::personSex($post, 'respondent', $key, $id),
                'age' => self::personAge($post['respondent_age'][$key] ?? ''),
                'student_no' => $isStudent ? self::postedValue($post, 'respondent_student_no', $key) : '',
                'employee_no' => self::postedValue($post, 'respondent_employee_no', $key),
                'college' => $isStudent ? self::postedValue($post, 'respondent_college', $key) : '',
                'office_department' => self::postedValue($post, 'respondent_department', $key),
                'course_year' => $courseYear,
                'year_level' => $isStudent ? Courses::yearLevel($section) : '',
                'position' => self::postedValue($post, 'respondent_position', $key),
                'affiliation' => self::postedValue($post, 'respondent_affiliation', $key),
                'contact_info' => PhoneNumber::normalize($post['respondent_contact'][$key] ?? '') ?? '',
                'email' => self::postedValue($post, 'respondent_email', $key),
                'address' => self::postedValue($post, 'respondent_address', $key),
                'details' => self::postedValue($post, 'respondent_details', $key),
            ];
        }

        return $respondents;
    }

    public static function normalizeWitnesses(array $post): array
    {
        if (self::witnessMode($post) === 'none') {
            return [];
        }

        $witnesses = [];
        foreach (self::personKeys($post, 'witness') as $key) {
            $id = (int) ($post['witness_id'][$key] ?? 0);
            $statement = self::postedValue($post, 'witness_statement', $key);
            if (self::identityAt($post, 'witness', $key) === self::IDENTITY_UNKNOWN) {
                $witnesses[] = ['statement' => $statement] + self::unknownPerson('witness', $id,
                    self::postedValue($post, 'witness_description', $key), self::postedValue($post, 'witness_observed_sex', $key));
                continue;
            }

            $name = PersonName::normalize($post['witness_name'][$key] ?? '');
            if ($name === '') {
                continue;
            }

            $type = self::postedValue($post, 'witness_type', $key);
            if (!in_array($type, self::PERSON_TYPES, true)) $type = 'Student';
            $isStudent = $type === 'Student';
            [$courseYear, $section] = self::courseYear($post, 'witness', $key, $isStudent);

            $witnesses[] = [
                'witness_id' => $id,
                'identity_status' => self::IDENTITY_KNOWN,
                'person_type' => $type,
                'person_type_other' => OtherOption::specified($type, self::postedValue($post, 'witness_type_other', $key)),
                'full_name' => $name,
                'gender' => self::personSex($post, 'witness', $key, $id),
                'age' => self::personAge($post['witness_age'][$key] ?? ''),
                'student_no' => $isStudent ? self::postedValue($post, 'witness_student_no', $key) : '',
                'contact_info' => PhoneNumber::normalize($post['witness_contact'][$key] ?? '') ?? '',
                'email' => self::postedValue($post, 'witness_email', $key),
                'address' => self::postedValue($post, 'witness_address', $key),
                'statement' => $statement,
                'employee_no' => self::postedValue($post, 'witness_employee_no', $key),
                'college' => $isStudent ? self::postedValue($post, 'witness_college', $key) : '',
                'office_department' => self::postedValue($post, 'witness_department', $key),
                'position' => self::postedValue($post, 'witness_position', $key),
                'affiliation' => self::postedValue($post, 'witness_affiliation', $key),
                'course_year' => $courseYear,
                'year_level' => $isStudent ? Courses::yearLevel($section) : '',
            ];
        }

        return $witnesses;
    }

    /** An unidentified person: no name or contact details, only what was observed. */
    private static function unknownPerson(string $prefix, int $id, string $description, string $observedSex): array
    {
        $isWitness = $prefix === 'witness';

        return [
            $isWitness ? 'witness_id' : 'respondent_id' => $id,
            'identity_status' => self::IDENTITY_UNKNOWN,
            'identifying_description' => mb_substr($description, 0, self::DESCRIPTION_MAX_LENGTH) ?: null,
            $isWitness ? 'person_type' : 'respondent_type' => self::UNIDENTIFIED_TYPE,
            $isWitness ? 'person_type_other' : 'respondent_type_other' => null,
            'full_name' => '',
            'gender' => self::normalizedGender($observedSex),
            'age' => null,
            'student_no' => '', 'employee_no' => '', 'college' => '', 'office_department' => '', 'course_year' => '',
            'year_level' => '', 'position' => '', 'affiliation' => '', 'contact_info' => '', 'email' => '', 'address' => '',
        ] + ($isWitness ? ['statement' => ''] : ['details' => '']);
    }

    /** ["Course | Year & Section", normalized section] for a student person. */
    private static function courseYear(array $post, string $prefix, $key, bool $isStudent): array
    {
        if (!$isStudent) return ['', ''];
        $course = Courses::canonical(self::postedValue($post, $prefix . '_course', $key));
        $section = Courses::normalizeSection(self::postedValue($post, $prefix . '_section', $key));
        $courseYear = Courses::combine($course, $section);
        if ($courseYear === '' && ($course !== '' || $section !== '')) {
            $courseYear = trim($course . ' | ' . $section, ' |');
        }

        return [$courseYear, $section];
    }

    public static function validateRespondents(array $post): array
    {
        if (!self::normalizeRespondents($post)) {
            return ['Add at least one respondent. If you do not know who the respondent is, choose "Unknown respondent" and describe them.'];
        }

        $errors = [];
        foreach (self::personKeys($post, 'respondent') as $key) {
            $errors = array_merge($errors, self::validatePerson($post, 'respondent', $key));
        }

        return array_values(array_unique($errors));
    }

    public static function validateWitnesses(array $post): array
    {
        $mode = self::witnessMode($post);
        if ($mode === 'none') {
            return [];
        }
        if (!self::normalizeWitnesses($post)) {
            return [$mode === 'unknown'
                ? 'Add the unknown witness, or choose "No Witness".'
                : 'Add at least one witness, or choose "No Witness" or "Unknown Witness".'];
        }

        $errors = [];
        foreach (self::personKeys($post, 'witness') as $key) {
            $errors = array_merge($errors, self::validatePerson($post, 'witness', $key));
        }

        return array_values(array_unique($errors));
    }

    private static function validatePerson(array $post, string $prefix, $key): array
    {
        $errors = [];
        $noun = $prefix === 'witness' ? 'witness' : 'respondent';

        if (self::identityAt($post, $prefix, $key) === self::IDENTITY_UNKNOWN) {
            if (mb_strlen(self::postedValue($post, $prefix . '_description', $key)) > self::DESCRIPTION_MAX_LENGTH) {
                $errors[] = 'Keep each identifying description under ' . self::DESCRIPTION_MAX_LENGTH . ' characters.';
            }
            if (!Sex::isAcceptable(self::postedValue($post, $prefix . '_observed_sex', $key))) {
                $errors[] = 'Please choose Male, Female or Unknown as the observed sex of each unknown ' . $noun . '.';
            }
            return $errors;
        }

        if (self::postedValue($post, $prefix . '_name', $key) === '') {
            return [];
        }
        $type = self::postedValue($post, $prefix . '_type', $key) ?: 'Student';
        if (!in_array($type, self::PERSON_TYPES, true)) {
            return ['Please select a valid ' . $noun . ' type.'];
        }
        $label = ucfirst(strtolower($type)) . ' ' . $noun;
        $storedType = self::storedPersonType($prefix, (int) ($post[$prefix . '_id'][$key] ?? 0));
        if ($error = OtherOption::error($type, self::postedValue($post, $prefix . '_type_other', $key), ucfirst($noun) . ' Type', $storedType)) {
            $errors[] = $error;
        }

        if ($type === 'Student') {
            $college = self::postedValue($post, $prefix . '_college', $key);
            $course = self::postedValue($post, $prefix . '_course', $key);
            $section = self::postedValue($post, $prefix . '_section', $key);
            if ($college !== '' && !Colleges::contains($college)) {
                $errors[] = 'Please select a valid college for each ' . $label . '.';
            }
            if ($course !== '' && !Courses::belongsToCollege($course, $college)) {
                $errors[] = 'Please select a course offered by the selected college for each ' . $label . '.';
            }
            if ($section !== '' && !Courses::isValidSection($section)) {
                $errors[] = 'Year & Section for each ' . $label . ': ' . Courses::SECTION_ERROR;
            }
            $studentNumber = self::postedValue($post, $prefix . '_student_no', $key);
            $storedStudentNumber = self::storedColumn($prefix, (int) ($post[$prefix . '_id'][$key] ?? 0), 'student_no');
            if ($studentNumber !== '' && !StudentNumber::isAcceptable($studentNumber, $storedStudentNumber)) {
                $errors[] = 'Student number for each ' . $label . ': ' . StudentNumber::ERROR_MESSAGE;
            }
        }

        if ($type === 'Employee') {
            $department = self::postedValue($post, $prefix . '_department', $key);
            $storedDepartment = self::storedColumn($prefix, (int) ($post[$prefix . '_id'][$key] ?? 0), 'office_department');
            if ($department !== '' && !Affiliations::isAcceptable($department, $storedDepartment)) {
                $errors[] = 'Please select a college, office, or department from the list for each ' . $label . '.';
            }
            $employeeNumber = self::postedValue($post, $prefix . '_employee_no', $key);
            $storedEmployeeNumber = self::storedColumn($prefix, (int) ($post[$prefix . '_id'][$key] ?? 0), 'employee_no');
            if ($employeeNumber !== '' && !EmployeeNumber::isAcceptable($employeeNumber, $storedEmployeeNumber)) {
                $errors[] = 'Employee number for each ' . $label . ': ' . EmployeeNumber::ERROR_MESSAGE;
            }
        }

        $storedSex = self::storedSex($prefix, (int) ($post[$prefix . '_id'][$key] ?? 0));
        if (!Sex::isAcceptable(self::postedValue($post, $prefix . '_gender', $key), $storedSex)) {
            $errors[] = 'Please select Male or Female as the sex of each ' . $label . '.';
        }
        $age = self::postedValue($post, $prefix . '_age', $key);
        if ($age !== '' && self::personAge($age) === null) {
            $errors[] = 'Please enter a valid age (1 to 120) for each ' . $label . '.';
        }
        $email = self::postedValue($post, $prefix . '_email', $key);
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address for each ' . $label . '.';
        }

        return $errors;
    }

    /** Male/Female, or the person's previously recorded value when it was posted back unchanged. */
    private static function personSex(array $post, string $prefix, $key, int $id): string
    {
        $posted = self::postedValue($post, $prefix . '_gender', $key);
        if (Sex::isOption($posted)) return $posted;
        $stored = self::storedSex($prefix, $id);

        return $stored !== null && Sex::isLegacy($stored) && $posted === trim($stored) ? $stored : '';
    }

    /** [type, specified type] of an existing respondent/witness row (null for a new person). */
    private static function storedPersonType(string $prefix, int $id): ?array
    {
        if ($id <= 0) return null;
        $isWitness = $prefix === 'witness';
        $row = DB::table($isWitness ? 'complaint_witnesses' : 'complaint_respondents')->where($prefix . '_id', $id)
            ->first([$isWitness ? 'person_type as type' : 'respondent_type as type', $isWitness ? 'person_type_other as other' : 'respondent_type_other as other']);

        return $row ? [(string) $row->type, (string) $row->other] : null;
    }

    /** The stored sex of an existing respondent/witness row (null for a new person). */
    private static function storedSex(string $prefix, int $id): ?string
    {
        return self::storedColumn($prefix, $id, 'gender');
    }

    /** One stored column of an existing respondent/witness row (null for a new person). */
    private static function storedColumn(string $prefix, int $id, string $column): ?string
    {
        if ($id <= 0) return null;
        $value = DB::table($prefix === 'witness' ? 'complaint_witnesses' : 'complaint_respondents')
            ->where($prefix . '_id', $id)->value($column);

        return $value === null ? null : (string) $value;
    }

    public static function personAge($value): ?int
    {
        $value = trim((string) $value);
        if (!ctype_digit($value)) {
            return null;
        }
        $age = (int) $value;

        return ($age >= 1 && $age <= 120) ? $age : null;
    }

    public static function normalizedGender($value): string
    {
        $value = trim((string) $value);
        return in_array($value, ['Male', 'Female'], true) ? $value : '';
    }

    /** @param UploadedFile[] $files */
    public static function validateEvidenceFiles(array $files): array
    {
        return FileUploadService::filesErrors($files);
    }

    /**
     * Complaint evidence, under random file names. With an uploader it is
     * stored through FileUploadService::saveToEvidence() (the Drive owner for
     * that uploader and case, or the server); without one it stays on the
     * server. $docType tags the rows.
     *
     * @param UploadedFile[] $files
     */
    public static function saveEvidenceFiles(array $files, ?string $docType = null, int $uploaderAccountId = 0, ?int $complaintId = null): array
    {
        if ($uploaderAccountId > 0) {
            return FileUploadService::saveToEvidence($files, $uploaderAccountId, $complaintId, $docType);
        }

        return array_map(function (array $saved) {
            if ($saved['doc_type'] === null) unset($saved['doc_type']);
            return $saved;
        }, FileUploadService::storeAllLocally($files, $docType));
    }

    /**
     * Supporting evidence of a new complaint: files and/or links. When the
     * complainant answered "Yes", at least one of them is required.
     *
     * @param UploadedFile[] $files
     */
    public static function validateSupportingEvidence(array $post, array $files): array
    {
        if (trim((string) ($post['has_evidence'] ?? '')) !== 'yes') return [];
        $links = EvidenceLinks::fromInput($post['evidence_links'] ?? []);
        $files = array_filter($files, fn (UploadedFile $file) => (string) $file->getClientOriginalName() !== '');
        $errors = array_merge(FileUploadService::filesErrors($files), $links['errors']);
        if (!$files && !$links['urls'] && !$links['errors']) {
            $errors[] = 'Attach at least one supporting evidence file or add an evidence link.';
        }

        return $errors;
    }
}
