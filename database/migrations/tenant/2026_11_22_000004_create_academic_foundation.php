<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->nullable()
                ->constrained()->nullOnDelete();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('award_title')->nullable();
            $table->unsignedSmallInteger('duration_semesters')->default(8);
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('academic_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status')->default('planned');
            $table->boolean('is_current')->default(false);
            $table->timestamps();
        });

        Schema::create('cohorts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')
                ->constrained()->restrictOnDelete();
            $table->string('code')->unique();
            $table->string('name');
            $table->unsignedSmallInteger('starting_year');
            $table->unsignedSmallInteger('expected_graduation_year')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('credit_hours', 5, 2)->default(0);
            $table->decimal('theory_hours', 6, 2)->default(0);
            $table->decimal('practical_hours', 6, 2)->default(0);
            $table->decimal('clinical_hours', 6, 2)->default(0);
            $table->string('delivery_type')->default('theory');
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('program_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')
                ->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')
                ->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('semester_number');
            $table->boolean('is_required')->default(true);
            $table->timestamps();

            $table->unique(
                ['program_id', 'subject_id', 'semester_number'],
                'program_subject_unique'
            );
        });

        Schema::create('academic_terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')
                ->constrained()->restrictOnDelete();
            $table->foreignId('academic_session_id')
                ->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('semester_number');
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->string('status')->default('planned');
            $table->timestamps();

            $table->unique(
                ['program_id', 'academic_session_id', 'semester_number'],
                'academic_term_unique'
            );
        });

        Schema::create('course_offerings', function (Blueprint $table) {
            $table->id();
            $table->string('offering_code')->unique();
            $table->foreignId('academic_term_id')
                ->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')
                ->constrained()->restrictOnDelete();
            $table->foreignId('cohort_id')->nullable()
                ->constrained()->nullOnDelete();
            $table->string('section')->default('A');
            $table->unsignedInteger('capacity')->nullable();
            $table->string('status')->default('planned');
            $table->timestamps();
        });

        Schema::create('teacher_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()
                ->constrained('users')->cascadeOnDelete();
            $table->foreignId('department_id')->nullable()
                ->constrained()->nullOnDelete();
            $table->string('employee_number')->unique();
            $table->string('designation')->nullable();
            $table->string('highest_qualification')->nullable();
            $table->string('employment_type')->default('full_time');
            $table->date('joining_date')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('teacher_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_offering_id')
                ->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_user_id')
                ->constrained('users')->restrictOnDelete();
            $table->foreignId('assigned_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->string('assignment_role')->default('lead');
            $table->timestamps();

            $table->unique(
                ['course_offering_id', 'teacher_user_id'],
                'teacher_offering_unique'
            );
        });

        Schema::create('student_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')
                ->constrained()->restrictOnDelete();
            $table->foreignId('academic_term_id')
                ->constrained()->restrictOnDelete();
            $table->date('enrolled_at')->nullable();
            $table->string('status')->default('enrolled');
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->unique(
                ['student_id', 'academic_term_id'],
                'student_term_unique'
            );
        });

        Schema::table('students', function (Blueprint $table) {
            $table->foreignId('program_id')->nullable()
                ->constrained('programs')->nullOnDelete();
            $table->foreignId('cohort_id')->nullable()
                ->constrained('cohorts')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cohort_id');
            $table->dropConstrainedForeignId('program_id');
        });

        Schema::dropIfExists('student_enrollments');
        Schema::dropIfExists('teacher_assignments');
        Schema::dropIfExists('teacher_profiles');
        Schema::dropIfExists('course_offerings');
        Schema::dropIfExists('academic_terms');
        Schema::dropIfExists('program_subjects');
        Schema::dropIfExists('subjects');
        Schema::dropIfExists('cohorts');
        Schema::dropIfExists('academic_sessions');
        Schema::dropIfExists('programs');
        Schema::dropIfExists('departments');
    }
};
