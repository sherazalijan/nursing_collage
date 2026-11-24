<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->boolean('is_system')->default(true);
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('name');
            $table->string('username')->unique();
            $table->string('email')->nullable()->unique();
            $table->string('phone')->nullable();
            $table->string('password')->nullable();
            $table->string('status')->default('pending_activation');
            $table->boolean('must_change_password')->default(true);
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('user_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'role_id']);
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()
                ->constrained()->cascadeOnDelete();
            $table->string('program_name')->nullable();
            $table->string('cohort_name')->nullable();
            $table->date('enrollment_date')->nullable();
            $table->string('academic_status')->default('active');
            $table->timestamps();
        });

        Schema::create('student_identifiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')
                ->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->string('value');
            $table->string('normalized_value')->unique();
            $table->boolean('is_primary')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('parent_student_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_user_id')
                ->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')
                ->constrained()->cascadeOnDelete();
            $table->string('relationship')->nullable();
            $table->string('status')->default('pending');
            $table->foreignId('approved_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['parent_user_id', 'student_id']);
        });

        Schema::create('user_activation_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()
                ->constrained()->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });

        $roles = [
            ['college_admin', 'College Administrator'],
            ['teacher', 'Teacher'],
            ['student', 'Student'],
            ['parent', 'Parent'],
            ['accountant', 'Accountant'],
            ['librarian', 'Librarian'],
            ['hr', 'HR / Staff'],
            ['examination_controller', 'Examination Controller'],
            ['clinical_instructor', 'Clinical Instructor'],
            ['hospital_coordinator', 'Hospital Coordinator'],
            ['principal', 'Principal / Dean'],
            ['inspector', 'Inspector / Auditor'],
        ];

        foreach ($roles as [$slug, $name]) {
            DB::connection('tenant')->table('roles')->insert([
                'slug' => $slug,
                'name' => $name,
                'is_system' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_activation_tokens');
        Schema::dropIfExists('parent_student_links');
        Schema::dropIfExists('student_identifiers');
        Schema::dropIfExists('students');
        Schema::dropIfExists('user_roles');
        Schema::dropIfExists('users');
        Schema::dropIfExists('roles');
    }
};
