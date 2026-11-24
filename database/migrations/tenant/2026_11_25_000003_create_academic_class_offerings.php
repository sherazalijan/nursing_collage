<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_class_offerings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_class_id')
                ->constrained('academic_classes')
                ->cascadeOnDelete();
            $table->foreignId('course_offering_id')
                ->constrained('course_offerings')
                ->restrictOnDelete();
            $table->foreignId('assigned_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->unique(
                ['academic_class_id', 'course_offering_id'],
                'academic_class_offerings_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_class_offerings');
    }
};
