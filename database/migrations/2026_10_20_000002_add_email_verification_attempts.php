<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('accounts', 'email_verification_attempts')) {
            DB::statement('ALTER TABLE `accounts` ADD COLUMN `email_verification_attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER `email_verification_expires_at`');
        }
    }

    public function down(): void
    {
        // Account authentication data is retained on rollback.
    }
};
