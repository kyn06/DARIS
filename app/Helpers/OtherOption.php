<?php

namespace App\Helpers;

/**
 * "Other / Others (specify)" choices. The category stays "Other"/"Others" and
 * the specification is kept in a companion *_other column. Records saved
 * before specifications were required keep a blank specification and are not
 * forced to add one unless their category is changed.
 */
class OtherOption
{
    public const VALUES = ['Other', 'Others'];
    public const MAX_LENGTH = 100;

    public static function isOther($choice): bool
    {
        return in_array(trim((string) $choice), self::VALUES, true);
    }

    /** The specification to store: trimmed text for an Other choice, otherwise null. */
    public static function specified($choice, $specified): ?string
    {
        if (!self::isOther($choice)) return null;
        $specified = trim(preg_replace('/\s+/', ' ', (string) $specified));

        return $specified === '' ? null : mb_substr($specified, 0, self::MAX_LENGTH);
    }

    /**
     * Error message for a missing/too long specification, or null.
     * $stored = [choice, specified] of the saved record, when editing one: an
     * unchanged historical "Other" with no specification is accepted as is.
     */
    public static function error($choice, $specified, string $fieldLabel, ?array $stored = null): ?string
    {
        if (!self::isOther($choice)) return null;
        $specified = trim((string) $specified);
        if (mb_strlen($specified) > self::MAX_LENGTH) {
            return 'The specified ' . self::inSentence($fieldLabel) . ' must be ' . self::MAX_LENGTH . ' characters or fewer.';
        }
        if ($specified !== '') return null;
        if ($stored !== null && trim((string) ($stored[0] ?? '')) === trim((string) $choice) && trim((string) ($stored[1] ?? '')) === '') {
            return null;
        }

        return 'Please specify the ' . self::inSentence($fieldLabel) . '.';
    }

    /** "Relationship to CLSU" -> "relationship to CLSU" (acronyms keep their case). */
    private static function inSentence(string $label): string
    {
        return preg_replace_callback('/\b[\p{L}]+\b/u', fn ($word) => mb_strlen($word[0]) > 1 && mb_strtoupper($word[0]) === $word[0]
            ? $word[0] : mb_strtolower($word[0]), $label);
    }

    /** "Other: Alumni association", or the plain value when nothing was specified. */
    public static function label($choice, $specified = null, string $empty = ''): string
    {
        $choice = trim((string) $choice);
        $specified = trim((string) $specified);
        if ($choice === '') return $empty;

        return self::isOther($choice) && $specified !== '' ? $choice . ': ' . $specified : $choice;
    }
}
