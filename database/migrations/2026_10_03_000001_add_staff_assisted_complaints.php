<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Staff-assisted complaint submission: complaints received outside DARIS
 * (walk-in, letter, email, referral) and encoded by SDRU staff.
 *
 * - complaints.submitted_by_account_id keeps meaning "the complainant's own
 *   account"; it becomes nullable because an encoded complaint has no
 *   complainant account until a verified link is made.
 * - encoded_by_account_id records the staff member who encoded it.
 * - complaint_account_links holds hashed one-time claim codes and in-app
 *   link requests the complainant must confirm.
 *
 * Every step checks first, matching the guarded style of the other migrations.
 */
return new class extends Migration
{
    public function up(): void
    {
        $submitter = DB::selectOne("SHOW COLUMNS FROM complaints LIKE 'submitted_by_account_id'");
        if ($submitter && strtoupper((string) $submitter->Null) === 'NO') {
            DB::statement('ALTER TABLE complaints MODIFY COLUMN submitted_by_account_id INT UNSIGNED NULL');
        }

        $this->addColumn('complaints', 'encoded_by_account_id', 'INT UNSIGNED NULL AFTER submitted_by_account_id');
        $this->addColumn('complaints', 'intake_channel', 'VARCHAR(30) NULL AFTER case_source');
        $this->addColumn('complaints', 'intake_channel_other', 'VARCHAR(255) NULL AFTER intake_channel');
        $this->addColumn('complaints', 'referring_office', 'VARCHAR(255) NULL AFTER intake_channel_other');
        $this->addColumn('complaints', 'reported_on_behalf', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER referring_office');
        $this->addColumn('complaints', 'reporter_name', 'VARCHAR(255) NULL AFTER reported_on_behalf');
        $this->addColumn('complaints', 'reporter_relationship', 'VARCHAR(100) NULL AFTER reporter_name');
        $this->addColumn('complaints', 'reporter_contact', 'VARCHAR(50) NULL AFTER reporter_relationship');
        $this->addColumn('complaints', 'received_at', 'DATETIME NULL AFTER reporter_contact');
        $this->addColumn('complaints', 'complainant_linked_at', 'DATETIME NULL AFTER received_at');

        if (Schema::hasColumn('complaints', 'encoded_by_account_id') && !$this->hasForeignKey('complaints', 'fk_complaints_encoded_by')) {
            DB::statement('ALTER TABLE complaints ADD CONSTRAINT fk_complaints_encoded_by FOREIGN KEY (encoded_by_account_id) REFERENCES accounts (account_id)');
        }

        DB::statement("CREATE TABLE IF NOT EXISTS complaint_account_links (
                link_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                complaint_id INT UNSIGNED NOT NULL,
                link_type VARCHAR(20) NOT NULL DEFAULT 'claim_code',
                code_hash CHAR(64) NULL,
                invited_account_id INT UNSIGNED NULL,
                issued_by_account_id INT UNSIGNED NULL,
                issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                expires_at DATETIME NOT NULL,
                failed_attempts INT UNSIGNED NOT NULL DEFAULT 0,
                used_at DATETIME NULL,
                used_by_account_id INT UNSIGNED NULL,
                revoked_at DATETIME NULL,
                PRIMARY KEY (link_id),
                KEY idx_complaint_account_links_complaint (complaint_id),
                KEY idx_complaint_account_links_invited (invited_account_id),
                CONSTRAINT fk_complaint_account_links_complaint FOREIGN KEY (complaint_id) REFERENCES complaints (complaint_id) ON DELETE CASCADE,
                CONSTRAINT fk_complaint_account_links_invited FOREIGN KEY (invited_account_id) REFERENCES accounts (account_id),
                CONSTRAINT fk_complaint_account_links_issuer FOREIGN KEY (issued_by_account_id) REFERENCES accounts (account_id),
                CONSTRAINT fk_complaint_account_links_user FOREIGN KEY (used_by_account_id) REFERENCES accounts (account_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(): void
    {
        // Restoring NOT NULL would require inventing a submitter for every
        // staff-assisted complaint that is still unlinked, so refuse instead.
        if (DB::table('complaints')->whereNull('submitted_by_account_id')->exists()) {
            throw new RuntimeException('Cannot roll back: some staff-assisted complaints are not linked to a complainant account yet.');
        }

        Schema::dropIfExists('complaint_account_links');
        if ($this->hasForeignKey('complaints', 'fk_complaints_encoded_by')) {
            DB::statement('ALTER TABLE complaints DROP FOREIGN KEY fk_complaints_encoded_by');
        }
        foreach (['complainant_linked_at', 'received_at', 'reporter_contact', 'reporter_relationship', 'reporter_name',
                     'reported_on_behalf', 'referring_office', 'intake_channel_other', 'intake_channel', 'encoded_by_account_id'] as $column) {
            if (Schema::hasColumn('complaints', $column)) {
                DB::statement("ALTER TABLE complaints DROP COLUMN `{$column}`");
            }
        }
        DB::statement('ALTER TABLE complaints MODIFY COLUMN submitted_by_account_id INT UNSIGNED NOT NULL');
    }

    private function addColumn(string $table, string $column, string $definition): void
    {
        if (Schema::hasTable($table) && !Schema::hasColumn($table, $column)) {
            DB::statement("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
        }
    }

    private function hasForeignKey(string $table, string $name): bool
    {
        return DB::selectOne('SELECT 1 AS found FROM information_schema.TABLE_CONSTRAINTS
                WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = ?',
            [$table, $name, 'FOREIGN KEY']) !== null;
    }
};
