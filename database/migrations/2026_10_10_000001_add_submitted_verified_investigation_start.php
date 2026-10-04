<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Complaint intake statuses:
 * - Every new complaint is stored as "Submitted" (shown to complainants as "Complaint Submitted"
 *   and to SDRU as "Pending Verification"). Staff-encoded complaints previously stored the label
 *   "Pending Verification" itself; those unverified rows (and their history entries) are
 *   renamed to "Submitted" so one stored status means one thing. No other case is changed.
 * - The Head's verification (assigning a discipline coordinator) sets "Verified"; the assigned
 *   coordinator's Start Investigation sets "Under Investigation" and records who/when below.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('complaints', 'investigation_started_at')) {
            DB::statement('ALTER TABLE `complaints` ADD COLUMN `investigation_started_at` DATETIME NULL AFTER `assigned_coordinator_account_id`');
        }
        if (!Schema::hasColumn('complaints', 'investigation_started_by_account_id')) {
            DB::statement('ALTER TABLE `complaints` ADD COLUMN `investigation_started_by_account_id` INT UNSIGNED NULL AFTER `investigation_started_at`');
        }
        DB::statement("ALTER TABLE `complaints` ALTER COLUMN `status` SET DEFAULT 'Submitted'");

        DB::table('complaints')->where('status', 'Pending Verification')->update(['status' => 'Submitted']);
        DB::table('case_history')->where('previous_status', 'Pending Verification')->update(['previous_status' => 'Submitted']);
        DB::table('case_history')->where('new_status', 'Pending Verification')->update(['new_status' => 'Submitted']);
    }

    public function down(): void
    {
        DB::table('complaints')->where('status', 'Submitted')->update(['status' => 'Pending Verification']);
        DB::table('complaints')->where('status', 'Verified')->update(['status' => 'Under Investigation']);
        DB::table('case_history')->where('previous_status', 'Submitted')->update(['previous_status' => 'Pending Verification']);
        DB::table('case_history')->where('new_status', 'Submitted')->update(['new_status' => 'Pending Verification']);
        DB::statement("ALTER TABLE `complaints` ALTER COLUMN `status` SET DEFAULT 'Under Investigation'");
        if (Schema::hasColumn('complaints', 'investigation_started_by_account_id')) DB::statement('ALTER TABLE `complaints` DROP COLUMN `investigation_started_by_account_id`');
        if (Schema::hasColumn('complaints', 'investigation_started_at')) DB::statement('ALTER TABLE `complaints` DROP COLUMN `investigation_started_at`');
    }
};
