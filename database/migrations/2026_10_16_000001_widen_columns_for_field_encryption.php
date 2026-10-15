<?php

use App\Services\FieldEncryptionMigrator;
use Illuminate\Database\Migrations\Migration;

/**
 * Schema step for field encryption (App\Support\FieldEncryption): every
 * column that will hold ciphertext becomes MEDIUMTEXT (LONGTEXT stays), with
 * its NULL / NOT NULL rule unchanged. Ciphertext is about 1.8x the plaintext
 * plus ~175 bytes, so VARCHAR, DATE and TEXT columns cannot hold it.
 *
 * Only column types change: no data is read or rewritten here (existing rows
 * are encrypted later by "php artisan daris:encrypt-fields"), and no keys,
 * indexes or relationships are touched. Plaintext values, including DATE
 * values such as birthdays (stored as "YYYY-MM-DD"), convert losslessly.
 *
 * down() is intentionally a no-op: narrowing the columns again would truncate
 * encrypted values. Decrypt first (daris:encrypt-fields --decrypt) if needed.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new FieldEncryptionMigrator())->widenColumns();
    }

    public function down(): void
    {
        // Not reversible without truncating ciphertext; see the class comment.
    }
};
