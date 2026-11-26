<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_academic_transitions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('student_id')
                ->constrained('students')
                ->cascadeOnDelete();

            $table->foreignId('from_cohort_id')
                ->nullable()
                ->constrained('cohorts')
                ->nullOnDelete();

            $table->foreignId('to_cohort_id')
                ->nullable()
                ->constrained('cohorts')
                ->nullOnDelete();

            $table->foreignId('from_term_id')
                ->nullable()
                ->constrained('academic_terms')
                ->nullOnDelete();

            $table->foreignId('to_term_id')
                ->nullable()
                ->constrained('academic_terms')
                ->nullOnDelete();

            $table->string('transition_type', 30);
            $table->date('effective_on');
            $table->foreignId('approved_by')->nullable()
                ->constrained('users')->nullOnDelete();

            $table->string('reference_number')->nullable();
            $table->text('reason')->nullable();
            $table->text('remarks')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'effective_on']);
            $table->index(['transition_type', 'effective_on']);
            $table->index(['from_cohort_id', 'to_cohort_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_academic_transitions');
    }
};
