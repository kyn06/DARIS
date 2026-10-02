<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Additive only:
 * - case_history.official_remarks: the SDRU reason shown to the complainant
 *   (returned / rejected). `remarks` keeps internal notes; existing rows are not
 *   changed and are never shown to complainants by this migration.
 * - counter_statements.revision_*: the official reason (and an internal note)
 *   for the latest "returned for revision" of a counter-statement.
 * - complaint_evidence.removed_at/removed_by: evidence taken out of a later
 *   version is kept (not deleted) so earlier versions still reference it.
 * - submission_versions: read-only snapshots (V1, V2, ...) of each formally
 *   submitted complaint and counter-statement.
 */
return new class extends Migration
{
    public function up(): void
    {
        $add = function (string $table, string $column, string $definition) {
            if (Schema::hasTable($table) && !Schema::hasColumn($table, $column)) {
                DB::statement("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
            }
        };
        $add('case_history', 'official_remarks', 'TEXT NULL AFTER remarks');
        $add('counter_statements', 'revision_official_remarks', 'TEXT NULL');
        $add('counter_statements', 'revision_internal_notes', 'TEXT NULL');
        $add('counter_statements', 'revision_requested_by_account_id', 'INT UNSIGNED NULL');
        $add('counter_statements', 'revision_requested_at', 'DATETIME NULL');
        $add('complaint_evidence', 'removed_at', 'DATETIME NULL');
        $add('complaint_evidence', 'removed_by_account_id', 'INT UNSIGNED NULL');

        if (!Schema::hasTable('submission_versions')) {
            Schema::create('submission_versions', function (Blueprint $table) {
                $table->increments('version_id');
                $table->unsignedInteger('complaint_id');
                $table->string('subject_type', 30); // complaint | counter_statement
                $table->unsignedInteger('subject_id');
                $table->unsignedInteger('version_no');
                $table->longText('snapshot');
                $table->unsignedInteger('submitted_by_account_id')->nullable();
                $table->dateTime('submitted_at');
                $table->text('revision_request')->nullable(); // JSON: who returned it, official remarks, when, fields
                $table->boolean('is_baseline')->default(false); // recorded from the stored record when history began
                $table->dateTime('created_at')->useCurrent();
                $table->unique(['subject_type', 'subject_id', 'version_no'], 'uq_submission_versions');
                $table->index('complaint_id', 'idx_submission_versions_complaint');
                $table->foreign('complaint_id', 'fk_submission_versions_complaint')->references('complaint_id')->on('complaints')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('submission_versions') && DB::table('submission_versions')->exists()) {
            throw new RuntimeException('Cannot roll back: submission_versions holds submission history that would be lost.');
        }
        Schema::dropIfExists('submission_versions');
        foreach ([['complaint_evidence', 'removed_by_account_id'], ['complaint_evidence', 'removed_at'], ['counter_statements', 'revision_requested_at'],
                     ['counter_statements', 'revision_requested_by_account_id'], ['counter_statements', 'revision_internal_notes'],
                     ['counter_statements', 'revision_official_remarks'], ['case_history', 'official_remarks']] as [$table, $column]) {
            if (Schema::hasColumn($table, $column)) DB::statement("ALTER TABLE `{$table}` DROP COLUMN `{$column}`");
        }
    }
};
