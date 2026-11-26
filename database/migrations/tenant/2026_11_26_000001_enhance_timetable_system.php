<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('timetable_entries', function (Blueprint $table) {
            $table->text('revision_notes')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
        });

        Schema::create('timetable_substitutions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('timetable_entry_id')
                ->constrained('timetable_entries')
                ->cascadeOnDelete();
            $table->foreignId('original_teacher_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('substitute_teacher_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->date('substitution_date');
            $table->string('reason', 500)->nullable();
            $table->string('status', 30)->default('active');
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['timetable_entry_id', 'substitution_date'], 'tt_sub_entry_date_idx');
            $table->index(['substitute_teacher_id', 'substitution_date'], 'tt_sub_teacher_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timetable_substitutions');

        Schema::table('timetable_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('published_by');
            $table->dropColumn(['revision_notes', 'published_at']);
        });
    }
};
