<?php

namespace App\Services;

use App\Support\FieldEncryption;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Encrypts (or decrypts) the existing values of the FieldEncryption columns,
 * for "php artisan daris:encrypt-fields".
 *
 * Safe to stop and re-run: values already carrying the "enc:v1:" prefix are
 * skipped, so nothing is ever encrypted twice. Rows are processed in primary
 * key order, one locked batch per transaction, and every new ciphertext is
 * decrypted again and compared with the original before it is written.
 * Writes use raw UPDATE statements so the query builder's own encryption
 * cannot interfere (for example while decrypting), and auto-updating
 * timestamps (updated_at ... ON UPDATE CURRENT_TIMESTAMP) keep their values.
 */
class FieldEncryptionMigrator
{
    public function __construct(private int $batchSize = 200)
    {
        $this->batchSize = max(1, min(2000, $batchSize));
    }

    /** Columns that are still too narrow for ciphertext (run the migration first). */
    public function narrowColumns(): array
    {
        $database = DB::connection()->getDatabaseName();
        $narrow = [];
        foreach ($this->presentColumns(FieldEncryption::allColumns()) as $table => $columns) {
            foreach ($columns as $column) {
                $type = DB::selectOne('SELECT DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
                    [$database, $table, $column])->DATA_TYPE ?? null;
                if ($type !== null && !in_array(strtolower($type), ['mediumtext', 'longtext'], true)) $narrow[] = "$table.$column ($type)";
            }
        }

        return $narrow;
    }

    /** @return array<string, array{plaintext: int, encrypted: int}> keyed "table.column" */
    public function status(): array
    {
        $prefix = FieldEncryption::PREFIX . '%';

        return FieldEncryption::raw(function () use ($prefix) {
            $status = [];
            foreach ($this->tables() as $table => $columns) {
                foreach ($columns as $column) {
                    $row = DB::selectOne("SELECT
                            SUM(`$column` IS NOT NULL AND `$column` <> '' AND `$column` NOT LIKE ?) AS plaintext,
                            SUM(`$column` LIKE ?) AS encrypted
                        FROM `$table`", [$prefix, $prefix]);
                    $status["$table.$column"] = ['plaintext' => (int) $row->plaintext, 'encrypted' => (int) $row->encrypted];
                }
            }
            foreach ($this->keyedTables() as $table => $spec) {
                [$value, $key] = [$spec['value_column'], $spec['key_column']];
                $in = implode(', ', array_fill(0, count($spec['keys']), '?'));
                $row = DB::selectOne("SELECT
                        SUM(`$value` IS NOT NULL AND `$value` <> '' AND `$value` NOT LIKE ?) AS plaintext,
                        SUM(`$value` LIKE ?) AS encrypted
                    FROM `$table` WHERE `$key` IN ($in)", [$prefix, $prefix, ...$spec['keys']]);
                $status["$table.$value (" . implode(', ', $spec['keys']) . ')'] = ['plaintext' => (int) $row->plaintext, 'encrypted' => (int) $row->encrypted];
            }

            return $status;
        });
    }

    /**
     * @param  callable(string $table, int $changedRows): void|null  $progress
     * @return array<string, int> rows changed per table
     */
    public function run(bool $decrypt = false, ?callable $progress = null): array
    {
        $changed = [];
        foreach ($this->tables() as $table => $columns) {
            $changed[$table] = $this->processTable($table, $columns, $decrypt);
            if ($progress) $progress($table, $changed[$table]);
        }
        foreach ($this->keyedTables() as $table => $spec) {
            $changed[$table] = ($changed[$table] ?? 0) + $this->processKeyed($table, $spec, $decrypt);
            if ($progress) $progress($table . ' (' . implode(', ', $spec['keys']) . ')', $changed[$table]);
        }

        return $changed;
    }

    /** Registered tables and the columns that exist in this database. */
    private function tables(): array
    {
        return $this->presentColumns(FieldEncryption::FIELDS);
    }

    /** [table => columns] limited to tables and columns that exist here. */
    private function presentColumns(array $fields): array
    {
        $tables = [];
        foreach ($fields as $table => $columns) {
            if (!Schema::hasTable($table)) continue;
            $present = array_values(array_filter($columns, fn ($column) => Schema::hasColumn($table, $column)));
            if ($present) $tables[$table] = $present;
        }

        return $tables;
    }

    /** KEYED_FIELDS whose table and columns exist here. */
    private function keyedTables(): array
    {
        return array_filter(FieldEncryption::KEYED_FIELDS, fn ($spec, $table) => Schema::hasTable($table)
            && Schema::hasColumn($table, $spec['key_column']) && Schema::hasColumn($table, $spec['value_column']), ARRAY_FILTER_USE_BOTH);
    }

    /**
     * Makes every ciphertext column MEDIUMTEXT (LONGTEXT stays), keeping its
     * NULL / NOT NULL rule. Only column types change. Used by the widening
     * migrations; safe to run again (already wide columns are skipped).
     */
    public function widenColumns(): void
    {
        $database = DB::connection()->getDatabaseName();
        foreach ($this->presentColumns(FieldEncryption::allColumns()) as $table => $columns) {
            $changes = [];
            foreach ($columns as $column) {
                $info = DB::selectOne('SELECT DATA_TYPE, IS_NULLABLE FROM information_schema.COLUMNS
                        WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$database, $table, $column]);
                if (!$info || in_array(strtolower($info->DATA_TYPE), ['mediumtext', 'longtext'], true)) continue;
                $changes[] = 'MODIFY `' . $column . '` MEDIUMTEXT ' . ($info->IS_NULLABLE === 'YES' ? 'NULL' : 'NOT NULL');
            }
            if ($changes) {
                DB::statement('ALTER TABLE `' . $table . '` ' . implode(', ', $changes));
            }
        }
    }

    /** Encrypts (or decrypts) the value of the listed keys only, e.g. one secret in system_settings. */
    private function processKeyed(string $table, array $spec, bool $decrypt): int
    {
        [$keyColumn, $valueColumn] = [$spec['key_column'], $spec['value_column']];
        $keep = implode('', array_map(fn ($column) => ", `$column` = `$column`", $this->autoUpdatedColumns($table)));

        return DB::transaction(function () use ($table, $spec, $keyColumn, $valueColumn, $keep, $decrypt) {
            $in = implode(', ', array_fill(0, count($spec['keys']), '?'));
            $rows = FieldEncryption::raw(fn () => DB::select("SELECT `$keyColumn` AS k, `$valueColumn` AS v FROM `$table` WHERE `$keyColumn` IN ($in) FOR UPDATE", $spec['keys']));
            $changed = 0;
            foreach ($rows as $row) {
                $new = $decrypt ? $this->decryptValue($row->v, "$table.{$row->k}") : $this->encryptValue($row->v, "$table.{$row->k}");
                if ($new === $row->v) continue;
                DB::update("UPDATE `$table` SET `$valueColumn` = ?$keep WHERE `$keyColumn` = ?", [$new, $row->k]);
                $changed++;
            }

            return $changed;
        });
    }

    private function primaryKey(string $table): string
    {
        $keys = DB::select("SHOW KEYS FROM `$table` WHERE Key_name = 'PRIMARY'");
        if (count($keys) !== 1) throw new RuntimeException("Table $table needs a single-column primary key.");

        return $keys[0]->Column_name;
    }

    /**
     * Columns MySQL/MariaDB would re-stamp on any UPDATE ("ON UPDATE
     * CURRENT_TIMESTAMP", e.g. updated_at). Encrypting a value is not a change
     * to the record, so these are written back unchanged ("col = col").
     */
    private function autoUpdatedColumns(string $table): array
    {
        return array_map(fn ($row) => $row->COLUMN_NAME, DB::select(
            "SELECT COLUMN_NAME FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND LOWER(EXTRA) LIKE '%on update%'",
            [DB::connection()->getDatabaseName(), $table]
        ));
    }

    private function processTable(string $table, array $columns, bool $decrypt): int
    {
        $key = $this->primaryKey($table);
        $select = implode(', ', array_map(fn ($column) => "`$column`", $columns));
        $keep = implode('', array_map(fn ($column) => ", `$column` = `$column`", $this->autoUpdatedColumns($table)));
        $lastId = 0;
        $changed = 0;

        do {
            $count = DB::transaction(function () use ($table, $key, $select, $keep, $columns, $decrypt, &$lastId, &$changed) {
                $rows = FieldEncryption::raw(fn () => DB::select(
                    "SELECT `$key` AS __id, $select FROM `$table` WHERE `$key` > ? ORDER BY `$key` LIMIT {$this->batchSize} FOR UPDATE",
                    [$lastId]
                ));

                foreach ($rows as $row) {
                    $lastId = $row->__id;
                    $updates = [];
                    foreach ($columns as $column) {
                        $value = $row->{$column};
                        $new = $decrypt ? $this->decryptValue($value, "$table.$column") : $this->encryptValue($value, "$table.$column");
                        if ($new !== $value) $updates[$column] = $new;
                    }
                    if (!$updates) continue;

                    $set = implode(', ', array_map(fn ($column) => "`$column` = ?", array_keys($updates)));
                    DB::update("UPDATE `$table` SET $set$keep WHERE `$key` = ?", [...array_values($updates), $row->__id]);
                    $changed++;
                }

                return count($rows);
            });
        } while ($count === $this->batchSize);

        return $changed;
    }

    private function encryptValue($value, string $field)
    {
        if (!is_string($value) || $value === '' || FieldEncryption::isEncrypted($value)) return $value;

        $encrypted = FieldEncryption::encrypt($value);
        if (FieldEncryption::decrypt($encrypted) !== $value) {
            throw new RuntimeException("Encryption check failed for $field; nothing in this batch was written.");
        }

        return $encrypted;
    }

    private function decryptValue($value, string $field)
    {
        if (!FieldEncryption::isEncrypted($value)) return $value;

        $plain = FieldEncryption::decrypt($value);
        if (FieldEncryption::isEncrypted($plain)) {
            throw new RuntimeException("A value in $field could not be decrypted with the current APP_KEY; nothing in this batch was written.");
        }

        return $plain;
    }
}
