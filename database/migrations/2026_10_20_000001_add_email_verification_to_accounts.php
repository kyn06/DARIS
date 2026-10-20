<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('accounts', 'email_verified_at')) {
            DB::statement('ALTER TABLE `accounts` ADD COLUMN `email_verified_at` DATETIME NULL AFTER `email`');
        }
        if (!Schema::hasColumn('accounts', 'email_verification_token_hash')) {
            DB::statement('ALTER TABLE `accounts` ADD COLUMN `email_verification_token_hash` CHAR(64) NULL AFTER `email_verified_at`');
        }
        if (!Schema::hasColumn('accounts', 'email_verification_expires_at')) {
            DB::statement('ALTER TABLE `accounts` ADD COLUMN `email_verification_expires_at` DATETIME NULL AFTER `email_verification_token_hash`');
        }

        // Preserve access for accounts that existed before verification was introduced.
        DB::table('accounts')->whereNull('email_verified_at')->update(['email_verified_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        // Account authentication data is retained on rollback.
    }
};
