<?php

namespace App\Helpers;

/**
 * CLSU employee number format: 4 to 20 letters, digits and hyphens, with at
 * least one digit, starting and ending with a letter or digit
 * (e.g. 2019-0123, EMP-1234). Used by every employee number field.
 *
 * A number recorded before this rule existed is kept as long as it is posted
 * back unchanged (isAcceptable with the stored value), the same rule as
 * App\Helpers\Affiliations and App\Helpers\Sex.
 */
final class EmployeeNumber
{
    public const MAX_LENGTH = 20;
    public const ERROR_MESSAGE = 'Enter a valid employee number: 4-20 letters, digits, or hyphens, with at least one digit (e.g. 2019-0123).';

    private const PATTERN = '/^(?=[A-Za-z0-9-]*\d)[A-Za-z0-9][A-Za-z0-9-]{2,18}[A-Za-z0-9]$/';

    /** The same rule for the HTML pattern attribute (anchored by the browser). */
    public const HTML_PATTERN = '(?=[A-Za-z0-9\-]*[0-9])[A-Za-z0-9][A-Za-z0-9\-]{2,18}[A-Za-z0-9]';

    public static function isValid($value): bool
    {
        return preg_match(self::PATTERN, trim((string) $value)) === 1;
    }

    /**
     * Attributes for an employee number <input>: the browser format check,
     * length limit and message. Left off when the box holds a number saved
     * before the rule existed, so an untouched old value never blocks the
     * form (the server still rejects a changed invalid value).
     */
    public static function inputAttributes($currentValue = ''): string
    {
        $currentValue = trim((string) $currentValue);
        if ($currentValue !== '' && !self::isValid($currentValue)) {
            return 'maxlength="50"';
        }
        $message = e(self::ERROR_MESSAGE);

        return 'maxlength="' . self::MAX_LENGTH . '" pattern="' . e(self::HTML_PATTERN) . '" title="' . $message
            . '" data-error-invalid="' . $message . '" autocomplete="off" spellcheck="false"';
    }

    /** Valid, or the unchanged previously stored value. */
    public static function isAcceptable($value, $storedValue = null): bool
    {
        $value = trim((string) $value);

        return self::isValid($value) || ($storedValue !== null && $value !== '' && $value === trim((string) $storedValue));
    }
}
