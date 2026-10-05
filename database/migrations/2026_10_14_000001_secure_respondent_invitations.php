<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('complaint_respondents', 'invitation_email')) {
            Schema::table('complaint_respondents', function (Blueprint $table) {
                $table->string('invitation_email', 255)->nullable()->after('invitation_token');
            });
        }
        if (!Schema::hasColumn('complaint_respondents', 'invitation_verified_at')) {
            Schema::table('complaint_respondents', function (Blueprint $table) {
                $table->dateTime('invitation_verified_at')->nullable()->after('invitation_email');
            });
        }

        // Remove old case notifications addressed through direct account links.
        if (Schema::hasTable('notifications') && Schema::hasColumn('notifications', 'link')) {
            DB::statement("DELETE n FROM notifications n
                INNER JOIN complaint_respondents r ON r.account_id = n.account_id
                WHERE n.link LIKE CONCAT('%respondent/case_show.php?id=', r.complaint_id, '%')");
        }

        // Old respondent account links were created directly by staff or by email matching.
        // They must be re-verified through a case-specific invitation before they confer access.
        DB::table('complaint_respondents')->update([
            'account_id' => null,
            'released_at' => null,
            'invitation_verified_at' => null,
        ]);
        DB::table('complaint_respondents')->whereNotNull('invitation_token')->update(['invitation_email' => DB::raw('email')]);
        if (Schema::hasTable('accounts')) {
            DB::table('accounts')->where('role', 'respondent')->update(['role' => 'student']);
        }
        if (Schema::hasTable('reformation_participants')) {
            DB::table('reformation_participants')->where('participant_role', 'respondent')->update(['account_id' => null]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('complaint_respondents', 'invitation_verified_at')) {
            Schema::table('complaint_respondents', fn (Blueprint $table) => $table->dropColumn('invitation_verified_at'));
        }
        if (Schema::hasColumn('complaint_respondents', 'invitation_email')) {
            Schema::table('complaint_respondents', fn (Blueprint $table) => $table->dropColumn('invitation_email'));
        }
    }
};
