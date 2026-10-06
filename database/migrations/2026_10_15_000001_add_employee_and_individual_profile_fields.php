<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('accounts')) return;

        Schema::table('accounts', function (Blueprint $table) {
            if (!Schema::hasColumn('accounts', 'employee_number')) $table->string('employee_number', 50)->nullable();
            if (!Schema::hasColumn('accounts', 'department')) $table->string('department', 255)->nullable();
            if (!Schema::hasColumn('accounts', 'position')) $table->string('position', 255)->nullable();
            if (!Schema::hasColumn('accounts', 'relationship_to_clsu')) $table->string('relationship_to_clsu', 255)->nullable();
        });
        if (Schema::hasTable('complaints')) {
            Schema::table('complaints', function (Blueprint $table) {
                if (!Schema::hasColumn('complaints', 'complainant_address')) $table->text('complainant_address')->nullable();
                if (!Schema::hasColumn('complaints', 'complainant_birthday')) $table->date('complainant_birthday')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Keep profile data intact when rolling back application code.
    }
};
