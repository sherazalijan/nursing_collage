<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hospital_sites', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('address')->nullable();
            $table->string('contact_person')->nullable();
            $table->string('contact_phone')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('hospital_wards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hospital_site_id')->constrained()->cascadeOnDelete();
            $table->string('code');
            $table->string('name');
            $table->unsignedInteger('capacity');
            $table->string('specialty')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
            $table->unique(['hospital_site_id', 'code']);
        });

        Schema::create('hospital_preceptors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hospital_site_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hospital_ward_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('designation')->nullable();
            $table->string('qualification')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('registration_number')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('clinical_rotations', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('course_offering_id')->constrained()->restrictOnDelete();
            $table->foreignId('cohort_id')->constrained()->restrictOnDelete();
            $table->foreignId('hospital_site_id')->constrained()->restrictOnDelete();
            $table->foreignId('hospital_ward_id')->constrained()->restrictOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->unsignedInteger('max_students');
            $table->decimal('required_hours', 8, 2)->default(0);
            $table->string('status')->default('planned');
            $table->text('objectives')->nullable();
            $table->timestamps();
        });

        Schema::create('clinical_rotation_students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinical_rotation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->timestamp('assigned_at')->useCurrent();
            $table->string('status')->default('active');
            $table->timestamps();
            $table->unique(['clinical_rotation_id', 'student_id']);
        });

        Schema::create('clinical_rotation_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinical_rotation_id')->constrained()->cascadeOnDelete();
            $table->date('session_date');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->foreignId('instructor_user_id')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->foreignId('preceptor_id')->nullable()
                ->constrained('hospital_preceptors')->nullOnDelete();
            $table->string('status')->default('scheduled');
            $table->timestamps();
        });

        Schema::create('clinical_attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinical_rotation_session_id')
                ->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->string('status');
            $table->time('check_in')->nullable();
            $table->time('check_out')->nullable();
            $table->text('remarks')->nullable();
            $table->foreignId('recorded_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(
                ['clinical_rotation_session_id', 'student_id'],
                'clinical_attendance_student_unique'
            );
        });

        Schema::create('clinical_log_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinical_rotation_id')->constrained()->restrictOnDelete();
            $table->foreignId('clinical_rotation_session_id')->nullable()
                ->constrained()->nullOnDelete();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->date('log_date');
            $table->decimal('hours', 5, 2);
            $table->text('activity_summary');
            $table->text('reflection')->nullable();
            $table->text('supervisor_feedback')->nullable();
            $table->string('status')->default('submitted');
            $table->foreignId('reviewed_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['student_id', 'status']);
        });

        Schema::create('clinical_competencies', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('category');
            $table->text('description')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('student_competency_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->foreignId('clinical_rotation_id')->constrained()->restrictOnDelete();
            $table->foreignId('competency_id')->constrained('clinical_competencies')->restrictOnDelete();
            $table->foreignId('assessor_user_id')->constrained('users')->restrictOnDelete();
            $table->unsignedSmallInteger('rating')->nullable();
            $table->text('evidence_summary')->nullable();
            $table->string('status')->default('needs_practice');
            $table->foreignId('signed_off_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('signed_off_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_competency_assessments');
        Schema::dropIfExists('clinical_competencies');
        Schema::dropIfExists('clinical_log_entries');
        Schema::dropIfExists('clinical_attendance_records');
        Schema::dropIfExists('clinical_rotation_sessions');
        Schema::dropIfExists('clinical_rotation_students');
        Schema::dropIfExists('clinical_rotations');
        Schema::dropIfExists('hospital_preceptors');
        Schema::dropIfExists('hospital_wards');
        Schema::dropIfExists('hospital_sites');
    }
};
