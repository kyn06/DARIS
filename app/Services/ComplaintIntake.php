<?php

namespace App\Services;

use App\Helpers\Colleges;
use App\Helpers\Courses;
use App\Helpers\PersonName;
use App\Helpers\PhoneNumber;
use Exception;
use Illuminate\Http\UploadedFile;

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
        if ($incident !== '' && strtotime($incident) !== false && strtotime($incident) > time()) {
            $fieldErrors['incident_datetime'] = 'Incident date cannot be in the future.';
        }

        if ($complainantType === 'Student') {
            foreach (['complainant_student_no' => 'Student number', 'complainant_college' => 'College', 'complainant_course' => 'Course', 'complainant_section' => 'Section'] as $fieldName => $label) {
                if (trim((string) ($post[$fieldName] ?? '')) === '') $fieldErrors[$fieldName] = $label . ' is required for student complainants.';
            }
            $validSections = array_merge(...array_values(Courses::sections()));
            if (!Colleges::contains($post['complainant_college'] ?? '')) $fieldErrors['complainant_college'] = 'Please select a valid college.';
            if (!Courses::belongsToCollege($post['complainant_course'] ?? '', $post['complainant_college'] ?? '')) {
                $fieldErrors['complainant_course'] = 'Please select a course offered by the selected college.';
            }
            if (!in_array($post['complainant_section'] ?? '', $validSections, true)) $fieldErrors['complainant_section'] = 'Please select a valid section.';
        } elseif ($complainantType === 'Employee') {
            foreach (['complainant_employee_no' => 'Employee number', 'complainant_department' => 'College, office, or department', 'complainant_position' => 'Position'] as $fieldName => $label) {
                if (trim((string) ($post[$fieldName] ?? '')) === '') $fieldErrors[$fieldName] = $label . ' is required for employee complainants.';
            }
        } elseif ($complainantType === 'Private Individual' && !in_array(trim((string) ($post['complainant_relationship'] ?? '')), ['', 'Parent', 'Guardian', 'Alumni', 'Visitor', 'Community Member', 'Other'], true)) {
            $fieldErrors['complainant_relationship'] = 'Please select a valid relationship to CLSU.';
        }

        if (!empty($post['complainant_gender']) && !in_array($post['complainant_gender'], ['Male', 'Female'], true)) {
            $fieldErrors['complainant_gender'] = 'Please select a valid complainant gender.';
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

        $hasEvidenceValue = trim((string) ($post['has_evidence'] ?? ''));
        if (!in_array($hasEvidenceValue, ['yes', 'no'], true)) {
            $errors[] = $staffAssisted
                ? 'Please indicate whether the complainant submitted supporting evidence.'
                : 'Please indicate whether you have supporting evidence to submit.';
        }
        if ($hasEvidenceValue !== 'yes') {
            $evidence = [];
        } elseif (!$evidence) {
            $errors[] = 'At least one supporting evidence file is required.';
        }

        $errors = array_merge($errors, self::validateRespondents($post), self::validateWitnesses($post), self::validateEvidenceFiles($evidence));

        return ['errors' => $errors, 'fields' => $fieldErrors];
    }

    /**
     * The complainant_* columns of a new complaint. For an online complaint,
     * $account is the signed-in student whose name/email are authoritative
     * when they file as a Student; staff-assisted complaints pass null.
     */
    public static function complainantRecord(array $post, ?array $account = null): array
    {
        $complainantType = in_array($post['complainant_type'] ?? '', self::COMPLAINANT_TYPES, true) ? $post['complainant_type'] : 'Student';
        $isStudentComplainant = $complainantType === 'Student';
        $useAccount = $isStudentComplainant && $account !== null;

        return [
            'complainant_type' => $complainantType,
            'complainant_name' => PersonName::normalize($useAccount ? ($account['first_name'] . ' ' . $account['last_name']) : ($post['complainant_name'] ?? '')),
            'complainant_gender' => self::normalizedGender($post['complainant_gender'] ?? ($useAccount ? ($account['gender'] ?? '') : '')),
            'complainant_age' => (int) ($post['complainant_age'] ?? 0),
            'complainant_relationship' => $complainantType === 'Private Individual' ? trim((string) ($post['complainant_relationship'] ?? '')) : '',
            'complainant_employee_no' => $complainantType === 'Employee' ? trim((string) ($post['complainant_employee_no'] ?? '')) : '',
            'complainant_department' => $complainantType === 'Employee' ? trim((string) ($post['complainant_department'] ?? '')) : '',
            'complainant_position' => $complainantType === 'Employee' ? trim((string) ($post['complainant_position'] ?? '')) : '',
            'complainant_affiliation' => $complainantType === 'Others' ? trim((string) ($post['complainant_affiliation'] ?? '')) : '',
            'complainant_purpose' => $complainantType === 'Others' ? trim((string) ($post['complainant_purpose'] ?? '')) : '',
            'complainant_student_no' => $isStudentComplainant ? trim((string) ($post['complainant_student_no'] ?? '')) : '',
            'complainant_email' => $useAccount ? trim((string) $account['email']) : trim((string) ($post['complainant_email'] ?? '')),
            'complainant_contact' => PhoneNumber::normalize($post['complainant_contact'] ?? '') ?? '',
            'complainant_college' => $isStudentComplainant ? trim((string) ($post['complainant_college'] ?? '')) : '',
            'complainant_course' => $isStudentComplainant ? Courses::canonical($post['complainant_course'] ?? '') : '',
            'complainant_year_level' => $isStudentComplainant ? Courses::yearLevel(trim((string) ($post['complainant_section'] ?? ''))) : '',
            'complainant_section' => $isStudentComplainant ? trim((string) ($post['complainant_section'] ?? '')) : '',
            'complainant_course_year' => $isStudentComplainant ? trim((string) ($post['complainant_course_year'] ?? '')) : '',
        ];
    }

    public static function normalizeRespondents(array $post): array
    {
        $respondents = [];
        if (!empty($post['respondent_unknown'])) {
            return $respondents;
        }

        foreach ((array) ($post['respondent_name'] ?? []) as $index => $name) {
            $name = PersonName::normalize($name);
            if ($name === '') {
                continue;
            }

            $type = trim((string) ($post['respondent_type'][$index] ?? ''));
            if (!in_array($type, self::PERSON_TYPES, true)) $type = 'Student';
            $isStudent = $type === 'Student';
            $course = $isStudent ? trim((string) ($post['respondent_course'][$index] ?? '')) : '';
            $section = $isStudent ? trim((string) ($post['respondent_section'][$index] ?? '')) : '';
            $courseYear = Courses::combine($course, $section);
            if ($courseYear === '' && ($course !== '' || $section !== '')) {
                $courseYear = trim($course . ' | ' . $section, ' |');
            }

            $respondents[] = [
                'respondent_type' => $type,
                'full_name' => $name,
                'gender' => self::normalizedGender($post['respondent_gender'][$index] ?? ''),
                'age' => self::personAge($post['respondent_age'][$index] ?? ''),
                'student_no' => $isStudent ? trim((string) ($post['respondent_student_no'][$index] ?? '')) : '',
                'employee_no' => trim((string) ($post['respondent_employee_no'][$index] ?? '')),
                'college' => $isStudent ? trim((string) ($post['respondent_college'][$index] ?? '')) : '',
                'office_department' => trim((string) ($post['respondent_department'][$index] ?? '')),
                'course_year' => $courseYear,
                'position' => trim((string) ($post['respondent_position'][$index] ?? '')),
                'affiliation' => trim((string) ($post['respondent_affiliation'][$index] ?? '')),
                'contact_info' => PhoneNumber::normalize($post['respondent_contact'][$index] ?? '') ?? '',
                'email' => trim((string) ($post['respondent_email'][$index] ?? '')),
                'address' => trim((string) ($post['respondent_address'][$index] ?? '')),
                'details' => trim((string) ($post['respondent_details'][$index] ?? '')),
            ];
        }

        return $respondents;
    }

    public static function normalizeWitnesses(array $post): array
    {
        $witnesses = [];
        if (!empty($post['witness_none'])) {
            return $witnesses;
        }

        foreach ((array) ($post['witness_name'] ?? []) as $index => $name) {
            $name = PersonName::normalize($name);
            if ($name === '') {
                continue;
            }

            $type = trim((string) ($post['witness_type'][$index] ?? ''));
            if (!in_array($type, self::PERSON_TYPES, true)) $type = 'Student';
            $isStudent = $type === 'Student';
            $course = $isStudent ? trim((string) ($post['witness_course'][$index] ?? '')) : '';
            $section = $isStudent ? trim((string) ($post['witness_section'][$index] ?? '')) : '';
            $courseYear = Courses::combine($course, $section);
            if ($courseYear === '' && ($course !== '' || $section !== '')) {
                $courseYear = trim($course . ' | ' . $section, ' |');
            }

            $witnesses[] = [
                'person_type' => $type,
                'full_name' => $name,
                'gender' => self::normalizedGender($post['witness_gender'][$index] ?? ''),
                'age' => self::personAge($post['witness_age'][$index] ?? ''),
                'student_no' => $isStudent ? trim((string) ($post['witness_student_no'][$index] ?? '')) : '',
                'contact_info' => PhoneNumber::normalize($post['witness_contact'][$index] ?? '') ?? '',
                'email' => trim((string) ($post['witness_email'][$index] ?? '')),
                'address' => trim((string) ($post['witness_address'][$index] ?? '')),
                'statement' => trim((string) ($post['witness_statement'][$index] ?? '')),
                'employee_no' => trim((string) ($post['witness_employee_no'][$index] ?? '')),
                'college' => $isStudent ? trim((string) ($post['witness_college'][$index] ?? '')) : '',
                'office_department' => trim((string) ($post['witness_department'][$index] ?? '')),
                'position' => trim((string) ($post['witness_position'][$index] ?? '')),
                'affiliation' => trim((string) ($post['witness_affiliation'][$index] ?? '')),
                'course_year' => $courseYear,
            ];
        }

        return $witnesses;
    }

    public static function validateRespondents(array $post): array
    {
        if (!empty($post['respondent_unknown'])) {
            return [];
        }
        if (!array_filter(array_map('trim', (array) ($post['respondent_name'] ?? [])), 'strlen')) {
            return ['At least one respondent is required, or select "I don\'t know the respondent".'];
        }

        $errors = [];
        foreach ((array) ($post['respondent_name'] ?? []) as $index => $name) {
            if (trim((string) $name) === '') continue;
            $type = trim((string) ($post['respondent_type'][$index] ?? '')) ?: 'Student';
            if (!in_array($type, self::PERSON_TYPES, true)) {
                $errors[] = 'Please select a valid respondent type.';
                continue;
            }
            $errors = array_merge($errors, self::validatePerson($post, 'respondent', $index, ucfirst(strtolower($type)) . ' respondent'));
        }

        return $errors;
    }

    public static function validateWitnesses(array $post): array
    {
        if (!empty($post['witness_none'])) {
            return [];
        }
        if (!array_filter(array_map('trim', (array) ($post['witness_name'] ?? [])), 'strlen')) {
            return ['At least one witness is required, or select "I don\'t have a witness".'];
        }

        $errors = [];
        foreach ((array) ($post['witness_name'] ?? []) as $index => $name) {
            if (trim((string) $name) === '') continue;
            $type = trim((string) ($post['witness_type'][$index] ?? '')) ?: 'Student';
            if (!in_array($type, self::PERSON_TYPES, true)) {
                $errors[] = 'Please select a valid witness type.';
                continue;
            }
            $errors = array_merge($errors, self::validatePerson($post, 'witness', $index, ucfirst(strtolower($type)) . ' witness'));
        }

        return $errors;
    }

    private static function validatePerson(array $post, string $prefix, $index, string $label): array
    {
        $errors = [];
        $typeField = $prefix === 'witness' ? 'witness_type' : 'respondent_type';
        if (trim((string) ($post[$typeField][$index] ?? '')) === 'Student') {
            $college = trim((string) ($post[$prefix . '_college'][$index] ?? ''));
            $course = trim((string) ($post[$prefix . '_course'][$index] ?? ''));
            if ($college !== '' && !Colleges::contains($college)) {
                $errors[] = 'Please select a valid college for each ' . $label . '.';
            }
            if ($course !== '' && !Courses::belongsToCollege($course, $college)) {
                $errors[] = 'Please select a course offered by the selected college for each ' . $label . '.';
            }
        }

        $gender = trim((string) ($post[$prefix . '_gender'][$index] ?? ''));
        if ($gender !== '' && !in_array($gender, ['Male', 'Female'], true)) {
            $errors[] = 'Please select a valid gender for each ' . $label . '.';
        }
        $age = trim((string) ($post[$prefix . '_age'][$index] ?? ''));
        if ($age !== '' && self::personAge($age) === null) {
            $errors[] = 'Please enter a valid age (1 to 120) for each ' . $label . '.';
        }
        $email = trim((string) ($post[$prefix . '_email'][$index] ?? ''));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address for each ' . $label . '.';
        }

        return $errors;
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
        $errors = [];
        foreach ($files as $file) {
            $name = (string) $file->getClientOriginalName();
            if ($name === '') continue;

            if ($file->getError() !== UPLOAD_ERR_OK) {
                $errors[] = $name . ' could not be uploaded.';
                continue;
            }
            if (!$file->isValid()) {
                $errors[] = $name . ' is not a valid uploaded file.';
                continue;
            }
            if ((int) $file->getSize() > FileUploadService::MAX_BYTES) {
                $errors[] = $name . ' exceeds the 5MB file limit.';
            }
            if (!in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), FileUploadService::ALLOWED_EXTENSIONS, true)) {
                $errors[] = $name . ' has an invalid file type.';
                continue;
            }
            if (!in_array(mime_content_type($file->getRealPath()), FileUploadService::ALLOWED_MIME_TYPES, true)) {
                $errors[] = $name . ' has an invalid file content type.';
            }
        }

        return $errors;
    }

    /**
     * Complaint evidence is always kept in local storage. $docType tags the
     * rows (e.g. 'intake_document' for a scanned letter or intake form).
     *
     * @param UploadedFile[] $files
     */
    public static function saveEvidenceFiles(array $files, ?string $docType = null): array
    {
        $uploadDir = FileUploadService::storagePath('storage/evidence');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $savedFiles = [];
        foreach ($files as $file) {
            $name = (string) $file->getClientOriginalName();
            if ($name === '') continue;
            if (!$file->isValid()) {
                throw new Exception('Invalid uploaded file.');
            }

            $size = (int) $file->getSize();
            $storedFilename = now()->format('YmdHis') . '_' . bin2hex(random_bytes(12)) . '.' . strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $file->move($uploadDir, $storedFilename);
            $destination = $uploadDir . DIRECTORY_SEPARATOR . $storedFilename;

            $saved = [
                'original_filename' => basename($name),
                'stored_filename' => $storedFilename,
                'file_path' => 'storage/evidence/' . $storedFilename,
                'mime_type' => mime_content_type($destination),
                'file_size' => $size,
            ];
            if ($docType !== null) {
                $saved['doc_type'] = $docType;
            }
            $savedFiles[] = $saved;
        }

        return $savedFiles;
    }
}
