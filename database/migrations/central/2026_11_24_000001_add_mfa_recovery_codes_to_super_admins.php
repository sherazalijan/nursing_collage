<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::connection('central')->hasColumn('super_admins', 'mfa_recovery_codes')) {
            Schema::connection('central')->table('super_admins', function (Blueprint $table) {
                $table->json('mfa_recovery_codes')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::connection('central')->hasColumn('super_admins', 'mfa_recovery_codes')) {
            Schema::connection('central')->table('super_admins', function (Blueprint $table) {
                $table->dropColumn('mfa_recovery_codes');
            });
        }
    }
};
