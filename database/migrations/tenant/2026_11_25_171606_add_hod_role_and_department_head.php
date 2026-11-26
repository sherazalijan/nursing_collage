<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('departments', 'head_user_id')) {
            Schema::table('departments', function (Blueprint $table) {
                $table->foreignId('head_user_id')->nullable()
                    ->after('name')
                    ->constrained('users')->nullOnDelete();
            });
        }

        DB::connection('tenant')->table('roles')->insertOrIgnore([
            'slug' => 'hod',
            'name' => 'Head of Department',
            'is_system' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('departments', 'head_user_id')) {
            Schema::table('departments', function (Blueprint $table) {
                $table->dropConstrainedForeignId('head_user_id');
            });
        }

        DB::connection('tenant')->table('roles')->where('slug', 'hod')->delete();
    }
};
