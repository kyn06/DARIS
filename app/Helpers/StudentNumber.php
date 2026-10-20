<?php

namespace App\Helpers;

/**
 * CLSU student number format: two digits, a hyphen, four digits (e.g. 23-2639).
 * Used by every student number field.
 *
 * A number recorded before this rule existed is kept as long as it is posted
 * back unchanged (isAcceptable with the stored value), the same rule as
 * App\Helpers\EmployeeNumber, App\Helpers\Affiliations and App\Helpers\Sex.
 */
final class StudentNumber
{
    public const MAX_LENGTH = 7;
    public const EXAMPLE = '23-2639';
    public const ERROR_MESSAGE = 'Enter a valid student number: 2 digits, a hyphen, and 4 digits (e.g. 23-2639).';

    private const PATTERN = '/^\d{2}-\d{4}$/';

    /** The same rule for the HTML pattern attribute (anchored by the browser). */
    public const HTML_PATTERN = '[0-9]{2}-[0-9]{4}';

    public static function isValid($value): bool
    {
        return preg_match(self::PATTERN, trim((string) $value)) === 1;
    }

    /** Valid, or the unchanged previously stored value. */
    public static function isAcceptable($value, $storedValue = null): bool
    {
        $value = trim((string) $value);

        return self::isValid($value) || ($storedValue !== null && $value !== '' && $value === trim((string) $storedValue));
    }

    /**
     * Attributes for a student number <input>: the browser format check,
     * length limit, placeholder and message. Left off when the box holds a
     * number saved before the rule existed, so an untouched old value never
     * blocks the form (the server still rejects a changed invalid value).
     */
    public static function inputAttributes($currentValue = '', bool $withPlaceholder = true): string
    {
        $currentValue = trim((string) $currentValue);
        if ($currentValue !== '' && !self::isValid($currentValue)) {
            return 'maxlength="50"';
        }
        $message = e(self::ERROR_MESSAGE);

        return 'maxlength="' . self::MAX_LENGTH . '" pattern="' . self::HTML_PATTERN . '" title="' . $message
            . '" data-error-invalid="' . $message . '" autocomplete="off" spellcheck="false"'
            . ($withPlaceholder ? ' placeholder="e.g. ' . self::EXAMPLE . '"' : '');
    }
}
