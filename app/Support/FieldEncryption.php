<?php

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Encryption at rest for personal information and confidential case text.
 *
 * Values in the columns listed in FIELDS are stored as "enc:v1:" + Laravel
 * Crypt (AES-256-CBC with a MAC, keyed by APP_KEY). The prefix makes every
 * operation idempotent: an encrypted value is never encrypted again, and
 * plaintext rows written before the migration still read normally, so the
 * migration can run in batches and resume after an interruption.
 *
 * Writes are encrypted by the query builder (App\Database\EncryptingQueryBuilder)
 * and reads are decrypted for every SELECT by the connection
 * (App\Database\DecryptsResults), including joined, aliased and GROUP_CONCAT
 * values. Raw "UPDATE ... SET col = ?" statements must call encrypt() on their
 * bindings themselves.
 *
 * Empty strings and NULL are stored as they are, so "IS NULL", "= ''" and
 * "TRIM(col) = ''" checks keep working. Categories used by filters and
 * reports (college, course, sex, person type, status, classification) and all
 * IDs, case numbers and dates outside these columns stay plain.
 */
final class FieldEncryption
{
    public const PREFIX = 'enc:v1:';

    /** Ciphertext token inside any string (Laravel payloads are base64). */
    private const TOKEN_PATTERN = '/enc:v1:[A-Za-z0-9+\/=]+/';

    public const FIELDS = [
        'complaints' => [
            'complainant_name', 'complainant_address', 'complainant_employee_no', 'complainant_student_no',
            'complainant_email', 'complainant_contact', 'complainant_birthday', 'complainant_purpose',
            'reporter_name', 'reporter_contact',
            'incident_location', 'complaint_details', 'action_taken', 'remarks_notes', 'outcome', 'legacy_outcome', 'respondent_visibility',
        ],
        'complaint_respondents' => [
            'full_name', 'identifying_description', 'birthday', 'student_no', 'employee_no',
            'contact_info', 'email', 'address', 'details', 'invitation_email',
        ],
        'complaint_witnesses' => [
            'full_name', 'identifying_description', 'birthday', 'student_no', 'employee_no',
            'contact_info', 'email', 'address', 'statement',
        ],
        'counter_statements' => ['content', 'complaint_response_content', 'revision_official_remarks', 'revision_internal_notes'],
        'case_updates' => ['details'],
        'case_history' => ['remarks', 'official_remarks'],
        'case_approvals' => ['payload', 'review_remarks'],
        'hearings' => ['remarks', 'instructions'],
        'reformation_records' => ['activity', 'remarks'],
        'reformation_participants' => ['full_name', 'outcome'],
        'reformation_reports' => ['report_title'],
        'complaint_drafts' => ['payload'],
        'legacy_case_drafts' => ['payload'],
        'submission_versions' => ['snapshot', 'revision_request'],
        'case_messages' => ['message'],
        // Google OAuth refresh tokens of personal connections (Calendar, Meet, Gmail, Drive).
        'user_google_connections' => ['refresh_token'],
    ];

    /**
     * Key/value tables where only some rows are secret: the value column is
     * encrypted only on rows whose key is listed (writers call protect()).
     */
    public const KEYED_FIELDS = [
        'system_settings' => [
            'key_column' => 'setting_key',
            'value_column' => 'setting_value',
            'keys' => ['google_calendar_refresh_token'],
        ],
    ];

    /** True when $key's value in $table must be encrypted (see KEYED_FIELDS). */
    public static function isKeyedSecret(string $table, string $key): bool
    {
        return in_array($key, self::KEYED_FIELDS[$table]['keys'] ?? [], true);
    }

    /** Every column that holds ciphertext, as [table => [columns]] (FIELDS plus KEYED_FIELDS value columns). */
    public static function allColumns(): array
    {
        $all = self::FIELDS;
        foreach (self::KEYED_FIELDS as $table => $spec) {
            $all[$table] = array_values(array_unique(array_merge($all[$table] ?? [], [$spec['value_column']])));
        }

        return $all;
    }

    private static bool $decryptReads = true;

    /**
     * Runs $callback with SELECT results returned exactly as stored. Only the
     * encryption command and its verification use this.
     */
    public static function raw(callable $callback)
    {
        $previous = self::$decryptReads;
        self::$decryptReads = false;
        try {
            return $callback();
        } finally {
            self::$decryptReads = $previous;
        }
    }

    public static function decryptsReads(): bool
    {
        return self::$decryptReads;
    }

    private static ?bool $columnsReady = null;

    /**
     * New writes are encrypted only when enabled AND every registered column is
     * wide enough for ciphertext; reads always decrypt. The DARIS connection is
     * not in strict mode, so MySQL would silently truncate ciphertext written to
     * a narrow column (an unreadable value). If the widening migration has not
     * run (or a column was added to FIELDS later), writes stay plaintext and a
     * warning names the columns, until "php artisan migrate" fixes the schema.
     */
    public static function enabled(): bool
    {
        if (!config('daris.field_encryption', false)) return false;

        return self::$columnsReady ??= self::columnsReady();
    }

    private static function columnsReady(): bool
    {
        $all = self::allColumns();
        $check = function () use ($all): array {
            $narrow = [];
            $database = DB::connection()->getDatabaseName();
            foreach (DB::select('SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ?', [$database]) as $column) {
                if (in_array($column->COLUMN_NAME, $all[$column->TABLE_NAME] ?? [], true)
                    && !in_array(strtolower($column->DATA_TYPE), ['mediumtext', 'longtext'], true)) {
                    $narrow[] = $column->TABLE_NAME . '.' . $column->COLUMN_NAME;
                }
            }

            return $narrow;
        };

        try {
            $narrow = Cache::remember('daris.field_encryption.narrow.' . md5(json_encode($all)), 600, $check);
        } catch (Throwable) {
            $narrow = $check();
        }
        if ($narrow) {
            Log::warning('DARIS: field encryption is on but these columns are too narrow, so new values are saved unencrypted until "php artisan migrate" runs: ' . implode(', ', $narrow));
            return false;
        }

        return true;
    }

    /** @return string[] */
    public static function columns(string $table): array
    {
        return self::FIELDS[self::baseTable($table)] ?? [];
    }

    /** "complaints as c" / "`complaints`" -> "complaints". */
    public static function baseTable(string $table): string
    {
        $table = trim(str_replace('`', '', $table));
        $table = preg_split('/\s+(?:as\s+)?/i', $table)[0];

        return strtolower(substr($table, strrpos($table, '.') === false ? 0 : strrpos($table, '.') + 1));
    }

    public static function isEncrypted($value): bool
    {
        return is_string($value) && str_starts_with($value, self::PREFIX);
    }

    /** Encrypts a non-empty string once; anything else is returned unchanged. */
    public static function encrypt($value)
    {
        if (!is_string($value) || $value === '' || self::isEncrypted($value)) {
            return $value;
        }

        return self::PREFIX . Crypt::encryptString($value);
    }

    /** encrypt() when writes are enabled, otherwise the value as it is. */
    public static function protect($value)
    {
        return self::enabled() ? self::encrypt($value) : $value;
    }

    /**
     * Plaintext for one stored value. A value that cannot be decrypted (for
     * example after an APP_KEY change) is returned unchanged rather than blanked,
     * so saving a form can never overwrite the stored ciphertext with "".
     */
    public static function decrypt($value)
    {
        if (!self::isEncrypted($value)) {
            return $value;
        }

        try {
            return Crypt::decryptString(substr($value, strlen(self::PREFIX)));
        } catch (DecryptException) {
            Log::warning('DARIS: an encrypted field could not be decrypted (check APP_KEY).');
            return $value;
        }
    }

    /** Decrypts every ciphertext token inside a string (single values, CONCAT and GROUP_CONCAT results). */
    public static function decryptTokens($value)
    {
        if (!is_string($value) || !str_contains($value, self::PREFIX)) {
            return $value;
        }
        if (self::isEncrypted($value) && preg_match(self::TOKEN_PATTERN, $value, $m) && $m[0] === $value) {
            return self::decrypt($value);
        }

        return preg_replace_callback(self::TOKEN_PATTERN, static fn ($m) => (string) self::decrypt($m[0]), $value);
    }

    /** Encrypts the registered columns present in one row of values for $table. */
    public static function protectRow(string $table, array $values): array
    {
        if (!self::enabled()) return $values;
        foreach (self::columns($table) as $column) {
            if (array_key_exists($column, $values)) {
                $values[$column] = self::encrypt($values[$column]);
            }
        }

        return $values;
    }

    /** Decrypts every string field of a fetched row (object or array). */
    public static function decryptRow($row)
    {
        if (is_object($row)) {
            foreach (get_object_vars($row) as $key => $value) {
                if (is_string($value) && str_contains($value, self::PREFIX)) {
                    $row->{$key} = self::decryptTokens($value);
                }
            }
        } elseif (is_array($row)) {
            foreach ($row as $key => $value) {
                if (is_string($value) && str_contains($value, self::PREFIX)) {
                    $row[$key] = self::decryptTokens($value);
                }
            }
        }

        return $row;
    }

    /** Case-insensitive "contains" used where SQL LIKE no longer works on ciphertext. */
    public static function contains($haystack, string $needle): bool
    {
        return $needle === '' || mb_stripos((string) $haystack, $needle) !== false;
    }
}
