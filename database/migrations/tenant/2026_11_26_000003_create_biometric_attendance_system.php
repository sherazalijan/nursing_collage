<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Registered biometric devices (ZKTeco, Anviz, Hikvision, etc.)
        Schema::create('biometric_devices', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('device_model')->nullable();
            $table->string('serial_number')->unique();
            $table->string('ip_address')->nullable();
            $table->integer('port')->default(4370);
            $table->string('location')->nullable();
            $table->string('api_key', 64)->unique();
            $table->string('status')->default('online'); // online, offline, inactive
            $table->timestamp('last_heartbeat_at')->nullable();
            $table->timestamps();
        });

        // Add biometric user mapping on staff profiles
        Schema::table('staff_profiles', function (Blueprint $table) {
            $table->string('biometric_id')->nullable()->unique()->after('employee_number');
        });

        // Raw biometric punch logs for complete auditability
        Schema::create('biometric_punch_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->nullable()->constrained('biometric_devices')->nullOnDelete();
            $table->string('biometric_id');
            $table->foreignId('staff_profile_id')->nullable()->constrained('staff_profiles')->nullOnDelete();
            $table->timestamp('punched_at');
            $table->string('punch_type')->default('check_in'); // check_in, check_out, auto
            $table->string('verification_mode')->default('fingerprint'); // fingerprint, face, card, password
            $table->json('raw_payload')->nullable();
            $table->boolean('synced_to_attendance')->default(false);
            $table->timestamps();

            $table->index(['biometric_id', 'punched_at']);
            $table->index(['staff_profile_id', 'punched_at']);
        });

        // Enhance staff_attendances to record biometric device source
        Schema::table('staff_attendances', function (Blueprint $table) {
            $table->string('recorded_via')->default('manual')->after('status'); // manual, biometric, qr
            $table->foreignId('biometric_device_id')->nullable()->after('recorded_via')->constrained('biometric_devices')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('staff_attendances', function (Blueprint $table) {
            $table->dropForeign(['biometric_device_id']);
            $table->dropColumn(['biometric_device_id', 'recorded_via']);
        });

        Schema::dropIfExists('biometric_punch_logs');

        Schema::table('staff_profiles', function (Blueprint $table) {
            $table->dropColumn('biometric_id');
        });

        Schema::dropIfExists('biometric_devices');
    }
};
