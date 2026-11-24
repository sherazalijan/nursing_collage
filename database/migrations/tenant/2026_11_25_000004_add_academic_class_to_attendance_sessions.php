<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('attendance_sessions', function (Blueprint $table) {
            $table->foreignId('academic_class_id')
                ->nullable()
                ->constrained('academic_classes')
                ->nullOnDelete();
            $table->index(['academic_class_id', 'attendance_date']);
        });
    }

    public function down(): void
    {
        Schema::table('attendance_sessions', function (Blueprint $table) {
            $table->dropIndex(['academic_class_id', 'attendance_date']);
            $table->dropConstrainedForeignId('academic_class_id');
        });
    }
};
