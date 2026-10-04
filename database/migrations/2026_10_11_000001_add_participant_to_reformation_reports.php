<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * reformation_reports.participant_id: the reformation participant a report belongs to, chosen when
 * both the complainant and respondent(s) are in reformation. NULL for case-level reports (single-
 * participant cases and every report uploaded before this column existed). Existing rows are unchanged.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('reformation_reports', 'participant_id')) {
            DB::statement('ALTER TABLE `reformation_reports` ADD COLUMN `participant_id` INT UNSIGNED NULL AFTER `complaint_id`, ADD INDEX `idx_reformation_reports_participant` (`participant_id`)');
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('reformation_reports', 'participant_id')) {
            DB::statement('ALTER TABLE `reformation_reports` DROP INDEX `idx_reformation_reports_participant`, DROP COLUMN `participant_id`');
        }
    }
};
