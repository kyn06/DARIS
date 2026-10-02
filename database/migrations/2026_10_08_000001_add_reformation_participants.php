<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reformation per participant (additive only):
 * - reformation_participants: who must undergo reformation on a case (the
 *   complainant and/or specific respondents), chosen by the SDRU Head when
 *   assigning reformation, with their own progress and outcome.
 * - reformation_records.participant_id: the participant a session/activity is for
 *   (NULL on records made before participants existed).
 * - complaints.reformation_decision: 'none' or 'required', set by the Head.
 * Existing cases and records are not changed.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('reformation_participants')) {
            Schema::create('reformation_participants', function (Blueprint $table) {
                $table->increments('participant_id');
                $table->unsignedInteger('complaint_id');
                $table->string('participant_role', 20); // complainant | respondent
                $table->unsignedInteger('respondent_id')->nullable();
                $table->unsignedInteger('account_id')->nullable(); // the person's DARIS account, if any
                $table->string('full_name', 255);
                $table->string('status', 30)->default('Assigned'); // Assigned | In Progress | Completed
                $table->text('outcome')->nullable();
                $table->unsignedInteger('assigned_by_account_id')->nullable();
                $table->dateTime('assigned_at');
                $table->dateTime('completed_at')->nullable();
                $table->index('complaint_id', 'idx_reformation_participants_complaint');
                $table->unique(['complaint_id', 'participant_role', 'respondent_id'], 'uq_reformation_participant');
                $table->foreign('complaint_id', 'fk_reformation_participants_complaint')->references('complaint_id')->on('complaints')->cascadeOnDelete();
            });
        }
        if (Schema::hasTable('reformation_records') && !Schema::hasColumn('reformation_records', 'participant_id')) {
            DB::statement('ALTER TABLE `reformation_records` ADD COLUMN `participant_id` INT UNSIGNED NULL AFTER `complaint_id`');
        }
        if (!Schema::hasColumn('complaints', 'reformation_decision')) {
            DB::statement('ALTER TABLE `complaints` ADD COLUMN `reformation_decision` VARCHAR(20) NULL');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('reformation_participants') && DB::table('reformation_participants')->exists()) {
            throw new RuntimeException('Cannot roll back: reformation_participants holds reformation assignments that would be lost.');
        }
        Schema::dropIfExists('reformation_participants');
        if (Schema::hasColumn('reformation_records', 'participant_id')) DB::statement('ALTER TABLE `reformation_records` DROP COLUMN `participant_id`');
        if (Schema::hasColumn('complaints', 'reformation_decision')) DB::statement('ALTER TABLE `complaints` DROP COLUMN `reformation_decision`');
    }
};
