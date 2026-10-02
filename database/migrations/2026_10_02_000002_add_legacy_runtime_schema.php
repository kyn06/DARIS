<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The schema changes the native PHP DARIS applied at runtime ("ensureSchema"
 * guards in its models, services and controllers), as one guarded migration.
 * Every step checks first, so it is safe on a database the legacy system has
 * already upgraded and on an older one; definitions are copied from legacy.
 * Nothing is dropped or rewritten, and down() deliberately does nothing: the
 * legacy application creates the same columns and tables itself.
 */
return new class extends Migration
{
    public function up(): void
    {
        // web/models/Case.php ensureReformationWorkflowSchema()
        $this->addColumn('complaints', 'reformation_started_at', 'DATETIME NULL AFTER assigned_reformation_coordinator_account_id');
        $this->addColumn('complaints', 'reformation_referred_at', 'DATETIME NULL AFTER reformation_started_at');
        // web/controllers/CaseController.php + LegacyCaseController.php
        $this->addColumn('complaints', 'migration_review_status', 'VARCHAR(30) NULL AFTER status');

        // web/models/User.php ensureAuthSchema()
        $this->addColumn('accounts', 'google_sub', 'VARCHAR(255) NULL DEFAULT NULL AFTER auth_provider');
        $this->addColumn('accounts', 'google_linked_at', 'DATETIME NULL DEFAULT NULL AFTER google_sub');
        $this->addColumn('accounts', 'password_reset_token_hash', 'CHAR(64) NULL DEFAULT NULL AFTER password_hash');
        $this->addColumn('accounts', 'password_reset_expires_at', 'DATETIME NULL DEFAULT NULL AFTER password_reset_token_hash');
        $this->addColumn('accounts', 'password_reset_requested_at', 'DATETIME NULL DEFAULT NULL AFTER password_reset_expires_at');
        $this->addColumn('accounts', 'password_reset_request_count', 'INT UNSIGNED NULL DEFAULT NULL AFTER password_reset_requested_at');
        if (Schema::hasColumn('accounts', 'google_sub') && !$this->hasIndex('accounts', 'uq_accounts_google_sub')) {
            DB::statement('ALTER TABLE accounts ADD UNIQUE KEY uq_accounts_google_sub (google_sub)');
        }

        // web/models/CaseApproval.php ensureSchema()
        $this->addColumn('case_approvals', 'stale_reason_code', 'VARCHAR(60) NULL AFTER review_remarks');
        $status = DB::selectOne("SHOW COLUMNS FROM case_approvals LIKE 'status'");
        if ($status && stripos((string) $status->Type, 'Superseded') === false) {
            DB::statement("ALTER TABLE case_approvals MODIFY COLUMN `status` ENUM('Pending','Approved','Rejected','Superseded') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending'");
        }

        // web/models/CounterStatement.php ensureDraftVersionColumn()
        $this->addColumn('counter_statements', 'draft_version', 'INT UNSIGNED NOT NULL DEFAULT 0 AFTER content');

        // web/models/ReformationRecord.php ensureColumns()
        $this->addColumn('reformation_records', 'attendance', "VARCHAR(50) NOT NULL DEFAULT 'Attended' AFTER progress_status");
        $this->addColumn('reformation_records', 'next_session_date', 'DATE NULL AFTER remarks');

        // web/services/FileUploadService.php ensureStorageColumns()
        $this->addColumn('complaint_evidence', 'storage_provider', "VARCHAR(30) NOT NULL DEFAULT 'local'");
        $this->addColumn('complaint_evidence', 'drive_file_id', 'VARCHAR(255) NULL');
        $this->addColumn('complaint_evidence', 'drive_web_view_link', 'TEXT NULL');

        // web/models/ComplaintDraft.php ensureTable()
        DB::statement("CREATE TABLE IF NOT EXISTS complaint_drafts (
                draft_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                account_id INT UNSIGNED NOT NULL,
                submission_token VARCHAR(64) NOT NULL,
                payload LONGTEXT NOT NULL,
                version INT UNSIGNED NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (draft_id),
                UNIQUE KEY uq_complaint_drafts_account (account_id),
                CONSTRAINT fk_complaint_drafts_account FOREIGN KEY (account_id) REFERENCES accounts (account_id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // web/models/LegacyCaseDraft.php ensureTable()
        DB::statement("CREATE TABLE IF NOT EXISTS legacy_case_drafts (
                draft_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                account_id INT UNSIGNED NOT NULL,
                payload LONGTEXT NOT NULL,
                version INT UNSIGNED NOT NULL DEFAULT 1,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (draft_id),
                UNIQUE KEY uq_legacy_case_drafts_account (account_id),
                CONSTRAINT fk_legacy_case_drafts_account FOREIGN KEY (account_id) REFERENCES accounts (account_id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // web/services/GoogleCalendarService.php ensurePerUserTable()
        DB::statement("CREATE TABLE IF NOT EXISTS user_google_connections (
                account_id    INT UNSIGNED NOT NULL,
                refresh_token TEXT NULL,
                email         VARCHAR(255) NULL,
                `sub`         VARCHAR(255) NULL,
                created_at    DATETIME NULL,
                updated_at    DATETIME NULL,
                PRIMARY KEY (account_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->addColumn('user_google_connections', 'sub', 'VARCHAR(255) NULL DEFAULT NULL AFTER email');
    }

    public function down(): void
    {
        // Intentionally empty: these columns/tables belong to DARIS itself (the legacy
        // application creates them too) and dropping them would destroy records.
    }

    private function addColumn(string $table, string $column, string $definition): void
    {
        if (Schema::hasTable($table) && !Schema::hasColumn($table, $column)) {
            DB::statement("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
        }
    }

    private function hasIndex(string $table, string $index): bool
    {
        return DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$index]) !== [];
    }
};
