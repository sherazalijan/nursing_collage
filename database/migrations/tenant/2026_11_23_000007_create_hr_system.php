<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()
                ->constrained('users')->restrictOnDelete();
            $table->foreignId('department_id')->nullable()
                ->constrained()->nullOnDelete();
            $table->string('employee_number')->unique();
            $table->string('designation')->nullable();
            $table->string('highest_qualification')->nullable();
            $table->string('employment_type')->default('full_time');
            $table->date('joining_date')->nullable();
            $table->string('emergency_contact')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('staff_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_profile_id')
                ->constrained()->cascadeOnDelete();
            $table->date('attendance_date');
            $table->string('shift')->default('day');
            $table->string('status');
            $table->time('check_in')->nullable();
            $table->time('check_out')->nullable();
            $table->text('remarks')->nullable();
            $table->foreignId('recorded_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(
                ['staff_profile_id', 'attendance_date', 'shift'],
                'staff_attendance_day_unique'
            );
        });

        Schema::create('leave_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedSmallInteger('annual_allowance')->nullable();
            $table->boolean('is_paid')->default(true);
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::create('staff_leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_profile_id')
                ->constrained()->cascadeOnDelete();
            $table->foreignId('leave_type_id')
                ->constrained()->restrictOnDelete();
            $table->date('from_date');
            $table->date('to_date');
            $table->unsignedSmallInteger('days');
            $table->text('reason');
            $table->string('status')->default('pending');
            $table->foreignId('reviewed_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();

            $table->index(['staff_profile_id', 'status']);
        });

        foreach ([
            ['Annual Leave', 14, true],
            ['Casual Leave', 10, true],
            ['Sick Leave', 10, true],
            ['Study Leave', 10, false],
            ['Unpaid Leave', null, false],
        ] as [$name, $allowance, $paid]) {
            DB::connection('tenant')->table('leave_types')->insert([
                'name' => $name,
                'annual_allowance' => $allowance,
                'is_paid' => $paid,
                'status' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_leave_requests');
        Schema::dropIfExists('leave_types');
        Schema::dropIfExists('staff_attendances');
        Schema::dropIfExists('staff_profiles');
    }
};
