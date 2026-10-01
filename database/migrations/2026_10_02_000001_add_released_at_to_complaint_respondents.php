<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Per-respondent release: a respondent may open a case only after it was
 * forwarded to them, not merely because the case was forwarded to someone
 * else earlier. Existing links on already-forwarded cases keep their access.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('complaint_respondents', 'released_at')) {
            Schema::table('complaint_respondents', function (Blueprint $table) {
                $table->dateTime('released_at')->nullable()->after('account_id');
            });

            DB::statement('UPDATE complaint_respondents r
                INNER JOIN complaints c ON c.complaint_id = r.complaint_id
                SET r.released_at = c.respondent_released_at
                WHERE r.account_id IS NOT NULL AND c.respondent_released_at IS NOT NULL');
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('complaint_respondents', 'released_at')) {
            Schema::table('complaint_respondents', function (Blueprint $table) {
                $table->dropColumn('released_at');
            });
        }
    }
};
