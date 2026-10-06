<?php

namespace App\Helpers;



class ProfileCompletion {
    public static function isStudentAccount(array $user) {
        return self::roleKey($user) === 'student';
    }

    public static function isPortalAccount(array $user) {
        return in_array(self::roleKey($user), ['student', 'employee', 'private-individual'], true);
    }

    public static function isEmployeeAccount(array $user) {
        return self::roleKey($user) === 'employee';
    }

    public static function isPrivateIndividualAccount(array $user) {
        return self::roleKey($user) === 'private-individual';
    }

    public static function roleKey($user) {
        return strtolower(str_replace(['_', ' '], '-', (string) ($user['role'] ?? '')));
    }

    public static function requiredFields(array $user = []) {
        $fields = [
            'first_name' => 'First name',
            'last_name' => 'Last name',
            'phone_number' => 'Phone number',
            'gender' => 'Sex',
            'address' => 'Address',
            'student_number' => 'Student number',
            'college' => 'College',
            'course' => 'Course',
            'section' => 'Year & Section',
            'birthday' => 'Birthday',
        ];
        if (self::isEmployeeAccount($user)) {
            unset($fields['student_number'], $fields['college'], $fields['course'], $fields['section']);
            $fields += ['employee_number' => 'Employee number', 'department' => 'College/Office/Department', 'position' => 'Position'];
        } elseif (self::isPrivateIndividualAccount($user)) {
            unset($fields['student_number'], $fields['college'], $fields['course'], $fields['section']);
            $fields += ['relationship_to_clsu' => 'Relationship to CLSU'];
        }
        return $fields;
    }

    public static function missingFields(array $user) {
        $missing = [];

        foreach (self::requiredFields($user) as $field => $label) {
            if (trim((string) ($user[$field] ?? '')) === '') {
                $missing[] = $label;
            }
        }

        if (!self::isStudentAccount($user)) {
            if ((string) ($user['auth_provider'] ?? '') === 'google' && empty($user['password_hash'])) $missing[] = 'Password';
            return $missing;
        }

        $college = trim((string) ($user['college'] ?? ''));
        $course = trim((string) ($user['course'] ?? ''));
        $section = trim((string) ($user['section'] ?? ''));

        if ($college !== '' && !Colleges::contains($college) && !in_array('College', $missing, true)) {
            $missing[] = 'College';
        }
        if ($course !== '' && !Courses::belongsToCollege($course, $college) && !in_array('Course', $missing, true)) {
            $missing[] = 'Course';
        }
        if ($section !== '' && !Courses::isValidSection($section) && !in_array('Year & Section', $missing, true)) {
            $missing[] = 'Year & Section';
        }

        if ((string) ($user['auth_provider'] ?? '') === 'google' && empty($user['password_hash'])) {
            $missing[] = 'Password';
        }

        return $missing;
    }

    public static function isComplete(array $user) {
        return count(self::missingFields($user)) === 0;
    }
}
