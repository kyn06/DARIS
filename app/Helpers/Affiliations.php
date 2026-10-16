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
 * Units inside a college or office (e.g. an academic department or a research
 * center) are recorded under the college or office they belong to.
 *
 * Values recorded before this list existed are never converted or removed:
 * forms show them as "previously recorded" and accept them unchanged
 * (same rule as App\Helpers\Sex). `php artisan daris:affiliations-report`
 * lists such values with a suggested match for review.
 */
class Affiliations
{
    public const PLACEHOLDER = 'Select College, Office, or Department';
    public const ERROR = 'Please select a college, office, or department from the list.';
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

    /** Every official name, in display order. */
    public static function all(): array
    {
        return array_merge(Colleges::all(), ...array_map('array_keys', array_values(self::UNITS)));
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
