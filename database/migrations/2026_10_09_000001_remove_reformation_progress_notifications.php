<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Reformation sessions/progress no longer notify the SDRU Head (only the forwarded
 * Reformation Report goes to the Head for review). Removes the old per-session
 * "Reformation Progress Updated" notifications. The sessions themselves and their
 * audit log entries are kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('notifications')->where('type', 'reformation_progress_updated')->delete();
    }

    public function down(): void
    {
        // The removed notifications were informational only and are not restored.
    }
};
