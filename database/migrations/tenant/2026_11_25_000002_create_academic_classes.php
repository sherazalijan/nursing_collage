<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_classes', function (Blueprint $table) {
            $table->id();
            $table->string('class_code')->unique();
            $table->string('name');
            $table->foreignId('program_id')->constrained('programs')->restrictOnDelete();
            $table->foreignId('academic_term_id')->constrained('academic_terms')->restrictOnDelete();
            $table->foreignId('cohort_id')->nullable()->constrained('cohorts')->nullOnDelete();
            $table->string('section', 30)->default('A');
            $table->unsignedInteger('capacity')->nullable();
            $table->string('room_label')->nullable();
            $table->string('status', 20)->default('active');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['program_id', 'academic_term_id']);
            $table->index(['cohort_id', 'section']);
            $table->index('status');
        });

        Schema::create('academic_class_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_class_id')->constrained('academic_classes')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->date('joined_on');
            $table->date('left_on')->nullable();
            $table->string('status', 20)->default('active');
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'status']);
            $table->index(['academic_class_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_class_memberships');
        Schema::dropIfExists('academic_classes');
    }
};
