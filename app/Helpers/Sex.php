<?php

namespace App\Helpers;

/**
 * The "Sex" field collected for complainants, respondents, witnesses and
 * accounts (stored in the existing `gender` / `complainant_gender` columns).
 *
 * New selections are limited to Male or Female. Values recorded before this
 * standard (e.g. "Prefer not to say") are never converted or removed: forms
 * show them as the current value and accept them unchanged.
 */
class Sex
{
    public const OPTIONS = ['Male', 'Female'];

    /** Observed sex of an unidentified person; '' means Unknown. */
    public const OBSERVED_OPTIONS = ['' => 'Unknown', 'Male' => 'Male', 'Female' => 'Female'];

    public static function isOption($value): bool
    {
        return in_array(trim((string) $value), self::OPTIONS, true);
    }

    /** A posted value is acceptable if it is blank, Male/Female, or the unchanged stored value. */
    public static function isAcceptable($value, $storedValue = null): bool
    {
        $value = trim((string) $value);

        return $value === '' || self::isOption($value)
            || ($storedValue !== null && $value === trim((string) $storedValue));
    }

    /** Male/Female or '' (anything else is not a valid new selection). */
    public static function normalize($value): string
    {
        $value = trim((string) $value);

        return self::isOption($value) ? $value : '';
    }

    /** True when a stored value predates the Male/Female standard. */
    public static function isLegacy($value): bool
    {
        $value = trim((string) $value);

        return $value !== '' && !self::isOption($value);
    }

    public static function display($value, string $empty = 'Not provided'): string
    {
        $value = trim((string) $value);

        return $value !== '' ? $value : $empty;
    }
}
