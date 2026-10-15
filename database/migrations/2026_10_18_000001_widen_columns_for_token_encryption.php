<?php

use App\Services\FieldEncryptionMigrator;
use Illuminate\Database\Migrations\Migration;

/**
 * Widens the columns added to field encryption after the first widening
 * migration ran: Google refresh tokens in user_google_connections.refresh_token
 * and system_settings.setting_value (encrypted only for the token row), plus
 * any other registered column still too narrow. Only column types change; no
 * data is read or rewritten, and already-wide columns are skipped.
 *
 * down() is intentionally a no-op (narrowing would truncate ciphertext).
 */
return new class extends Migration
{
    public function up(): void
    {
        (new FieldEncryptionMigrator())->widenColumns();
    }

    public function down(): void
    {
    }
};
