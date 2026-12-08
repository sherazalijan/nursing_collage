<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('students', 'biometric_id')) {
            Schema::table('students', function (Blueprint $table) {
                $table->string('biometric_id', 50)->nullable()->unique()->after('admission_number');
            });
        }

        if (! Schema::hasColumn('biometric_punch_logs', 'student_id')) {
            Schema::table('biometric_punch_logs', function (Blueprint $table) {
                $table->foreignId('student_id')->nullable()->after('staff_profile_id')->constrained('students')->nullOnDelete();
                $table->index(['student_id', 'punched_at']);
            });
        }

        if (! Schema::hasColumn('attendance_records', 'biometric_device_id')) {
            Schema::table('attendance_records', function (Blueprint $table) {
                $table->foreignId('biometric_device_id')->nullable()->after('method')->constrained('biometric_devices')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('attendance_records', 'biometric_device_id')) {
            Schema::table('attendance_records', function (Blueprint $table) {
                $table->dropForeign(['biometric_device_id']);
                $table->dropColumn('biometric_device_id');
            });
        }

        if (Schema::hasColumn('biometric_punch_logs', 'student_id')) {
            Schema::table('biometric_punch_logs', function (Blueprint $table) {
                $table->dropForeign(['student_id']);
                $table->dropColumn('student_id');
            });
        }

        if (Schema::hasColumn('students', 'biometric_id')) {
            Schema::table('students', function (Blueprint $table) {
                $table->dropColumn('biometric_id');
            });
        }
    }
};
