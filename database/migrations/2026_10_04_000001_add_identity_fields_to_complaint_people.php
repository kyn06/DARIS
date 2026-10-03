<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Unidentified respondents and witnesses: a person row may now record that the
 * person's identity is unknown, with an identifying description (appearance,
 * clothing, other observations). When SDRU identifies them later the row is
 * filled in and marked known; the original description is kept.
 *
 * Additive only: no existing value is converted, updated or deleted.
 */
return new class extends Migration
{
    private const TABLES = ['complaint_respondents', 'complaint_witnesses'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            $this->addColumn($table, 'identity_status', "VARCHAR(10) NOT NULL DEFAULT 'known' AFTER complaint_id");
            $this->addColumn($table, 'identifying_description', 'TEXT NULL AFTER identity_status');
            $this->addColumn($table, 'identified_at', 'DATETIME NULL AFTER identifying_description');
            $this->addColumn($table, 'identified_by_account_id', 'INT UNSIGNED NULL AFTER identified_at');

            $foreignKey = 'fk_' . $table . '_identified_by';
            if (Schema::hasColumn($table, 'identified_by_account_id') && !$this->hasForeignKey($table, $foreignKey)) {
                DB::statement("ALTER TABLE `{$table}` ADD CONSTRAINT `{$foreignKey}` FOREIGN KEY (identified_by_account_id) REFERENCES accounts (account_id)");
            }
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            if (DB::table($table)->where('identity_status', 'unknown')->orWhereNotNull('identifying_description')->exists()) {
                throw new RuntimeException("Cannot roll back: {$table} has unidentified persons or identifying descriptions that would be lost.");
            }
        }
        foreach (self::TABLES as $table) {
            $foreignKey = 'fk_' . $table . '_identified_by';
            if ($this->hasForeignKey($table, $foreignKey)) {
                DB::statement("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$foreignKey}`");
            }
            foreach (['identified_by_account_id', 'identified_at', 'identifying_description', 'identity_status'] as $column) {
                if (Schema::hasColumn($table, $column)) {
                    DB::statement("ALTER TABLE `{$table}` DROP COLUMN `{$column}`");
                }
            }
        }
    }

    private function addColumn(string $table, string $column, string $definition): void
    {
        if (Schema::hasTable($table) && !Schema::hasColumn($table, $column)) {
            DB::statement("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
        }
    }

    private function hasForeignKey(string $table, string $name): bool
    {
        return DB::selectOne('SELECT 1 AS found FROM information_schema.TABLE_CONSTRAINTS
                WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = ?',
            [$table, $name, 'FOREIGN KEY']) !== null;
    }
};
