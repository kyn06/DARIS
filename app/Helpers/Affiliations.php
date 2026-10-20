<?php

namespace App\Helpers;

/**
 * The standard "College/Office/Department" choices for employees (accounts,
 * employee complainants, respondents and witnesses). Stored as the full
 * official name in the existing department / office_department columns.
 *
 * Source: the CLSU website (clsu.edu.ph), checked 2026-10-16:
 *   academic-affairs/colleges, academic-affairs/schools, about-us/offices,
 *   academic-affairs/offices, administrative-services/offices, business-affairs/divisions.
 * Colleges come from App\Helpers\Colleges so students and employees share one list.
 * A college's academic departments (academic-affairs/colleges and each college
 * page, checked 2026-10-20) are stored as "Department of X, College of Y"; a
 * college may also be recorded without a department. Other units inside a
 * college or office (e.g. a research center) are recorded under it.
 *
 * Forms pick a value in two steps (components/forms/affiliation-select):
 * a college or office category first, then that college's department or the
 * specific office. picker() and locate() describe those two steps.
 *
 * Values recorded before this list existed are never converted or removed:
 * forms show them as "previously recorded" and accept them unchanged
 * (same rule as App\Helpers\Sex). `php artisan daris:affiliations-report`
 * lists such values with a suggested match for review.
 */
class Affiliations
{
    public const PLACEHOLDER = 'Select College, Institute, or Office';
    public const ERROR = 'Please select a college, office, or department from the list.';
    public const DEPARTMENT_ERROR = 'Please select your department under the chosen college.';
    public const MAX_LENGTH = 255;

    /** Group label => [official name => abbreviation used by CLSU, or null]. */
    private const UNITS = [
        'Institute and Schools' => [
            'Institute of Graduate Studies' => null,
            'University Science High School' => 'USHS',
            'Agricultural Science and Technology School' => 'ASTS',
        ],
        'Office of the President and Vice Presidents' => [
            'Office of the University President' => 'OUP',
            'International Affairs Office' => null,
            'Strategic Communication Office' => null,
            'Gender and Development Office' => null,
            'Office of the Vice President for Academic Affairs' => 'OVPAA',
            'Office of the Vice President for Research and Extension' => 'OVPRE',
            'Office of the Vice President for Business Affairs Program' => 'OVPBAP',
            'Office of the Vice President for Administration' => 'OVPAd',
        ],
        'Academic Affairs Offices' => [
            'Office of Admissions' => 'OAD',
            'Office of Student Affairs' => 'OSA',
            'Expanded Tertiary Education Equivalency and Accreditation Program' => 'ETEEAP',
            'National Service Training Program' => 'NSTP',
            'Cultural Affairs Office' => null,
            'Sports Development Office' => null,
            'Library and Information Services Office' => null,
            'Testing and Evaluation Services Office' => 'TESO',
            'Office of Learning Outcomes and Innovation' => null,
        ],
        'Administrative Services Offices' => [
            'Administrative Services Office' => 'AdSO',
            'Auxiliary Services Office' => 'AuxSO',
            'Financial Management Services Office' => 'FMSO',
            'Human Resource Management and Development Office' => 'HRMDO',
            'Management Information Systems Office' => 'MISO',
            'Strategic Planning and Infrastructure Management Office' => 'SPIMO',
        ],
        'Business Affairs Offices' => [
            'Crop Production Office' => null,
            'Animal Production Office' => null,
            'Business Development Office' => null,
            'Economic Zone and Enterpriser Development Office' => null,
        ],
    ];

    /** College => its academic departments, as named on the CLSU website. */
    private const DEPARTMENTS = [
        'College of Agriculture' => ['Soil Science', 'Agricultural Extension Education', 'Animal Science', 'Agri-Management', 'Crop Science', 'Crop Protection'],
        'College of Arts and Social Sciences' => ['Psychology', 'English and Humanities', 'Communication and Development Studies', 'Filipino', 'Social Sciences'],
        'College of Business and Accountancy' => ['Accountancy', 'Business'],
        'College of Education' => ['Elementary Education', 'Secondary Education', 'Advanced Studies in Education'],
        'College of Engineering' => ['Agricultural and Biosystems Engineering', 'Civil Engineering', 'Information Technology', 'Engineering Science'],
        'College of Fisheries' => ['Aquaculture', 'Aquatic Post Harvest', 'Aquatic Resources, Ecology and Management'],
        'College of Home Science and Industry' => ['Fashion and Textile Technology', 'Food Technology', 'Hospitality and Tourism'],
        'College of Science' => ['Biological Sciences', 'Chemistry', 'Environmental Science and Meteorology', 'Mathematics and Physics', 'Statistics'],
        'College of Veterinary Science and Medicine' => ['Basic Veterinary Sciences', 'Veterinary Paraclinical Sciences', 'Veterinary Clinical Sciences'],
    ];

    /** First-step key of an office category (keeps it apart from unit names). */
    public const CATEGORY_PREFIX = 'group:';

    /** The stored value for a department of a college. */
    public static function departmentValue(string $college, string $department): string
    {
        return 'Department of ' . $department . ', ' . $college;
    }

    /** Stored department value => label, for one college (empty when it has none). */
    public static function departmentsFor(string $college): array
    {
        $options = [];
        foreach (self::DEPARTMENTS[$college] ?? [] as $department) {
            $options[self::departmentValue($college, $department)] = 'Department of ' . $department;
        }

        return $options;
    }

    /**
     * The two-step choice: 'main' lists the first dropdown (each college, then
     * each office category); 'sub' maps a first-step value to its second
     * dropdown (kind 'department' = optional, 'office' = required).
     */
    public static function picker(): array
    {
        $main = [];
        $sub = [];
        foreach (Colleges::all() as $college) {
            $main[] = ['value' => $college, 'label' => $college, 'group' => 'Colleges', 'keywords' => preg_replace('/^College of /', '', $college)];
            $departments = self::departmentsFor($college);
            if ($departments) {
                $sub[$college] = [
                    'kind' => 'department',
                    'label' => 'Department',
                    'placeholder' => 'Select Department (optional)',
                    'options' => array_map(fn ($value, $label) => ['value' => $value, 'label' => $label, 'keywords' => ''], array_keys($departments), $departments),
                ];
            }
        }
        foreach (self::UNITS as $group => $units) {
            $key = self::CATEGORY_PREFIX . $group;
            $isInstitutes = $group === 'Institute and Schools';
            $main[] = ['value' => $key, 'label' => $group, 'group' => 'Institutes and Offices', 'keywords' => ''];
            $sub[$key] = [
                'kind' => 'office',
                'label' => $isInstitutes ? 'Institute / School' : 'Specific Office',
                'placeholder' => $isInstitutes ? 'Select Institute or School' : 'Select Office',
                'options' => array_map(fn ($name, $abbreviation) => [
                    'value' => $name,
                    'label' => $abbreviation ? $name . ' (' . $abbreviation . ')' : $name,
                    'keywords' => (string) $abbreviation,
                ], array_keys($units), $units),
            ];
        }

        return ['main' => $main, 'sub' => $sub];
    }

    /**
     * Where a stored value sits in the two-step choice: ['main' => first-step
     * value, 'sub' => second-step value or ''], or null when blank or legacy.
     */
    public static function locate($value): ?array
    {
        $value = trim((string) $value);
        if ($value === '') return null;
        if (Colleges::contains($value)) return ['main' => $value, 'sub' => ''];
        foreach (self::DEPARTMENTS as $college => $departments) {
            if (isset(self::departmentsFor($college)[$value])) return ['main' => $college, 'sub' => $value];
        }
        foreach (self::UNITS as $group => $units) {
            if (array_key_exists($value, $units)) return ['main' => self::CATEGORY_PREFIX . $group, 'sub' => $value];
        }

        return null;
    }

    /** True for a college on its own when it has departments to choose from (forms that require the department). */
    public static function needsDepartment($value): bool
    {
        $value = trim((string) $value);

        return Colleges::contains($value) && self::departmentsFor($value) !== [];
    }

    /** Readable label for a stored value ("Name (ABBR)" for units with an abbreviation). */
    public static function label($value): string
    {
        $value = trim((string) $value);
        foreach (self::UNITS as $units) {
            if (!empty($units[$value])) return $value . ' (' . $units[$value] . ')';
        }

        return $value;
    }

    /**
     * Grouped choices for a select: group label => list of
     * ['value' => official name, 'label' => shown text, 'keywords' => extra search terms].
     */
    public static function groups(): array
    {
        $groups = ['Colleges' => []];
        foreach (Colleges::all() as $college) {
            $groups['Colleges'][] = ['value' => $college, 'label' => $college, 'keywords' => preg_replace('/^College of /', '', $college)];
        }
        foreach (self::UNITS as $group => $units) {
            foreach ($units as $name => $abbreviation) {
                $groups[$group][] = [
                    'value' => $name,
                    'label' => $abbreviation ? $name . ' (' . $abbreviation . ')' : $name,
                    'keywords' => (string) $abbreviation,
                ];
            }
        }

        return $groups;
    }

    /** Every storable value, in display order: colleges, their departments, then units. */
    public static function all(): array
    {
        $departments = [];
        foreach (Colleges::all() as $college) {
            $departments = array_merge($departments, array_keys(self::departmentsFor($college)));
        }

        return array_merge(Colleges::all(), $departments, ...array_map('array_keys', array_values(self::UNITS)));
    }

    public static function contains($value): bool
    {
        return in_array(trim((string) $value), self::all(), true);
    }

    /** A posted value is acceptable if it is on the list, or is the unchanged stored value. */
    public static function isAcceptable($value, $storedValue = null): bool
    {
        $value = trim((string) $value);

        return self::contains($value) || ($storedValue !== null && $value !== '' && $value === trim((string) $storedValue));
    }

    /** True when a stored value is not on the list (recorded as free text before it existed). */
    public static function isLegacy($value): bool
    {
        $value = trim((string) $value);

        return $value !== '' && !self::contains($value);
    }

    /**
     * The official name a free-text value clearly refers to, or null when it
     * is not an unambiguous match. Matches the name, its abbreviation,
     * "Name (ABBR)" and a college without "College of", ignoring case,
     * spacing and punctuation. Used only to suggest mappings for review.
     */
    public static function suggest($value): ?string
    {
        $needle = self::comparable($value);
        if ($needle === '') return null;
        $matches = [];
        foreach (self::groups() as $options) {
            foreach ($options as $option) {
                $candidates = [$option['value'], $option['label']];
                if ($option['keywords'] !== '') $candidates[] = $option['keywords'];
                foreach ($candidates as $candidate) {
                    if (self::comparable($candidate) === $needle) $matches[$option['value']] = true;
                }
            }
        }

        return count($matches) === 1 ? array_key_first($matches) : null;
    }

    private static function comparable($value): string
    {
        $value = strtolower(trim((string) $value));
        $value = preg_replace('/[^a-z0-9]+/', ' ', str_replace('&', ' and ', $value));

        return trim(preg_replace('/\s+/', ' ', $value));
    }
}
