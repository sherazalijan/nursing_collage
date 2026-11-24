<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->unsignedInteger('capacity')->default(40);
            $table->string('room_type')->default('classroom');
            $table->string('location')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('timetable_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_offering_id')
                ->constrained()->restrictOnDelete();
            $table->foreignId('cohort_id')->nullable()
                ->constrained()->nullOnDelete();
            $table->foreignId('teacher_user_id')
                ->constrained('users')->restrictOnDelete();
            $table->foreignId('room_id')
                ->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('day_of_week');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->date('effective_from')->nullable();
            $table->date('effective_until')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();

            $table->index(['day_of_week', 'status']);
            $table->index(['teacher_user_id', 'day_of_week']);
            $table->index(['room_id', 'day_of_week']);
            $table->index(['cohort_id', 'day_of_week']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timetable_entries');
        Schema::dropIfExists('rooms');
    }
};
