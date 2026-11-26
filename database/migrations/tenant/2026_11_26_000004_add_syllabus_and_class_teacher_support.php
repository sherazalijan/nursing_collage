<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add syllabus description and syllabus PDF file path to course_offerings
        Schema::table('course_offerings', function (Blueprint $table) {
            $table->text('syllabus_summary')->nullable()->after('capacity');
            $table->string('syllabus_file_path')->nullable()->after('syllabus_summary');
            $table->string('syllabus_file_name')->nullable()->after('syllabus_file_path');
        });

        // Add primary teacher assignment directly to academic_classes for easy management
        Schema::table('academic_classes', function (Blueprint $table) {
            $table->foreignId('class_teacher_user_id')->nullable()->after('room_label')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('academic_classes', function (Blueprint $table) {
            $table->dropForeign(['class_teacher_user_id']);
            $table->dropColumn('class_teacher_user_id');
        });

        Schema::table('course_offerings', function (Blueprint $table) {
            $table->dropColumn(['syllabus_summary', 'syllabus_file_path', 'syllabus_file_name']);
        });
    }
};
