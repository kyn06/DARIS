<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Terms of Service / Privacy Notice acknowledgment, recorded once per account
 * (and again when config('daris.terms_version') changes).
 *
 * Additive only: existing accounts keep NULL and are asked to acknowledge on
 * their next sign-in.
 */
return new class extends Migration
{
    private const COLUMNS = [
        ['accounts', 'terms_accepted_version', 'VARCHAR(20) NULL AFTER google_linked_at'],
        ['accounts', 'terms_accepted_at', 'DATETIME NULL AFTER terms_accepted_version'],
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
        if (Schema::hasColumn('accounts', 'terms_accepted_at') && DB::table('accounts')->whereNotNull('terms_accepted_at')->exists()) {
            throw new RuntimeException('Cannot roll back: accounts.terms_accepted_at holds acknowledgment records that would be lost.');
        }
        foreach (array_reverse(self::COLUMNS) as [$table, $column]) {
            if (Schema::hasColumn($table, $column)) {
                DB::statement("ALTER TABLE `{$table}` DROP COLUMN `{$column}`");
            }
        }
    }
};
