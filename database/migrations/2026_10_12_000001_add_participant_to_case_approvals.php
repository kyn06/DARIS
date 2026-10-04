<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * case_approvals.participant_id: the reformation participant a request is about (a participant's final
 * report forwarded to the Head when both the complainant and respondent(s) are in reformation). Scopes
 * "a newer request replaces an older one" to the same participant. NULL for every other request,
 * including all existing rows, whose behaviour is unchanged.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('case_approvals', 'participant_id')) {
            DB::statement('ALTER TABLE `case_approvals` ADD COLUMN `participant_id` INT UNSIGNED NULL AFTER `complaint_id`, ADD INDEX `idx_case_approvals_participant` (`participant_id`)');
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('case_approvals', 'participant_id')) {
            DB::statement('ALTER TABLE `case_approvals` DROP INDEX `idx_case_approvals_participant`, DROP COLUMN `participant_id`');
        }
    }
};
