<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Evidence links: URLs (a Facebook post, a Google Drive folder, ...) recorded
 * as evidence references beside the uploaded files of a complaint. They are
 * removed with their complaint, like complaint_evidence rows.
 *
 * Additive only: existing evidence files are not touched.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('complaint_evidence_links')) {
            return;
        }

        Schema::create('complaint_evidence_links', function (Blueprint $table) {
            $table->increments('link_id');
            $table->unsignedInteger('complaint_id');
            $table->string('url', 2048);
            $table->string('host', 255)->nullable();
            $table->unsignedInteger('added_by_account_id')->nullable();
            $table->dateTime('added_at')->useCurrent();
            $table->index('complaint_id', 'idx_evidence_links_complaint');
            $table->foreign('complaint_id', 'fk_evidence_links_complaint')->references('complaint_id')->on('complaints')->cascadeOnDelete();
            $table->foreign('added_by_account_id', 'fk_evidence_links_account')->references('account_id')->on('accounts')->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('complaint_evidence_links') && DB::table('complaint_evidence_links')->exists()) {
            throw new RuntimeException('Cannot roll back: complaint_evidence_links holds recorded evidence links that would be lost.');
        }
        Schema::dropIfExists('complaint_evidence_links');
    }
};
