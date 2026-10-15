<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who uploaded each evidence file and, for files kept in Google Drive, whose
 * Drive holds it: drive_owner_account_id + drive_owner_connection ('personal'
 * = that account's own Google connection, 'office' = the shared office
 * connection that account set up). Downloads use the owner's connection, so
 * every authorized DARIS user can open a file kept in someone else's Drive.
 *
 * Nullable, no foreign keys (accounts are never deleted through these rows),
 * and existing rows are left as they are: NULL owner means a local file or a
 * Drive file stored before owners were recorded.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('complaint_evidence', function (Blueprint $table) {
            if (!Schema::hasColumn('complaint_evidence', 'uploaded_by_account_id')) {
                $table->unsignedInteger('uploaded_by_account_id')->nullable()->after('file_size');
            }
            if (!Schema::hasColumn('complaint_evidence', 'drive_owner_account_id')) {
                $table->unsignedInteger('drive_owner_account_id')->nullable()->after('drive_file_id');
                $table->index('drive_owner_account_id', 'idx_evidence_drive_owner');
            }
            if (!Schema::hasColumn('complaint_evidence', 'drive_owner_connection')) {
                $table->string('drive_owner_connection', 10)->nullable()->after('drive_owner_account_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('complaint_evidence', function (Blueprint $table) {
            if (Schema::hasColumn('complaint_evidence', 'drive_owner_connection')) $table->dropColumn('drive_owner_connection');
            if (Schema::hasColumn('complaint_evidence', 'drive_owner_account_id')) {
                $table->dropIndex('idx_evidence_drive_owner');
                $table->dropColumn('drive_owner_account_id');
            }
            if (Schema::hasColumn('complaint_evidence', 'uploaded_by_account_id')) $table->dropColumn('uploaded_by_account_id');
        });
    }
};
