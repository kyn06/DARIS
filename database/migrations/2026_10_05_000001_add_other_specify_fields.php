<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * "Specify" values for Other/Others choices. The chosen category stays
 * "Other"/"Others" in its existing column (so filters and statistics keep
 * working) and the user's specification is stored beside it.
 *
 * Additive only: existing rows keep NULL and are displayed as before.
 */
return new class extends Migration
{
    private const COLUMNS = [
        ['complaints', 'complainant_type_other', 'VARCHAR(100) NULL AFTER complainant_type'],
        ['complaints', 'complainant_relationship_other', 'VARCHAR(100) NULL AFTER complainant_relationship'],
        ['complaints', 'reporter_relationship_other', 'VARCHAR(100) NULL AFTER reporter_relationship'],
        ['complaint_respondents', 'respondent_type_other', 'VARCHAR(100) NULL AFTER respondent_type'],
        ['complaint_witnesses', 'person_type_other', 'VARCHAR(100) NULL AFTER person_type'],
    ];

    public function up(): void
    {
        foreach (self::COLUMNS as [$table, $column, $definition]) {
            if (Schema::hasTable($table) && !Schema::hasColumn($table, $column)) {
                DB::statement("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
            }
        }
    }

    public function down(): void
    {
        foreach (self::COLUMNS as [$table, $column]) {
            if (Schema::hasColumn($table, $column) && DB::table($table)->whereNotNull($column)->where($column, '<>', '')->exists()) {
                throw new RuntimeException("Cannot roll back: {$table}.{$column} holds specified values that would be lost.");
            }
        }
        foreach (self::COLUMNS as [$table, $column]) {
            if (Schema::hasColumn($table, $column)) {
                DB::statement("ALTER TABLE `{$table}` DROP COLUMN `{$column}`");
            }
        }
    }
};
