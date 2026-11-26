<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_offerings', function (Blueprint $table) {
            $table->string('assessment_mode')->default('weighted');
        });

        Schema::create('grading_rules', function (Blueprint $table) {
            $table->id();
            $table->string('grade', 20)->unique();
            $table->decimal('min_percentage', 5, 2);
            $table->decimal('max_percentage', 5, 2);
            $table->decimal('grade_points', 5, 2)->nullable();
            $table->boolean('is_pass')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('assessment_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_offering_id')
                ->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('component_type');
            $table->decimal('max_marks', 8, 2);
            $table->decimal('weight_percentage', 5, 2)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->date('assessment_date')->nullable();
            $table->timestamps();

            $table->unique(
                ['course_offering_id', 'name'],
                'assessment_component_unique'
            );
        });

        Schema::create('assessment_marks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_component_id')
                ->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')
                ->constrained()->restrictOnDelete();
            $table->decimal('marks_obtained', 8, 2);
            $table->text('remarks')->nullable();
            $table->foreignId('entered_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('entered_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['assessment_component_id', 'student_id'],
                'assessment_student_mark_unique'
            );
        });

        Schema::create('course_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_offering_id')
                ->constrained()->restrictOnDelete();
            $table->foreignId('student_id')
                ->constrained()->restrictOnDelete();
            $table->decimal('total_marks', 9, 2);
            $table->decimal('total_possible', 9, 2);
            $table->decimal('percentage', 6, 2);
            $table->string('grade', 20)->nullable();
            $table->decimal('grade_points', 5, 2)->nullable();
            $table->boolean('is_pass')->default(false);
            $table->string('status')->default('draft');
            $table->foreignId('submitted_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('approved_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['course_offering_id', 'student_id'],
                'course_student_result_unique'
            );
        });

        // Database-level protection: published results cannot be changed or deleted.
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::unprepared(<<<'SQL'
                CREATE OR REPLACE FUNCTION nexus_prevent_published_result_mutation()
                RETURNS TRIGGER AS $$
                BEGIN
                    IF OLD.status = 'published' THEN
                        RAISE EXCEPTION 'Published examination results are immutable.';
                    END IF;

                    IF TG_OP = 'DELETE' THEN
                        RETURN OLD;
                    END IF;

                    RETURN NEW;
                END;
                $$ LANGUAGE plpgsql;

                CREATE TRIGGER nexus_published_result_immutable
                BEFORE UPDATE OR DELETE ON course_results
                FOR EACH ROW
                EXECUTE FUNCTION nexus_prevent_published_result_mutation();
            SQL);

            // Prevent changing marks after results have been approved or published.
            DB::unprepared(<<<'SQL'
                CREATE OR REPLACE FUNCTION nexus_protect_locked_assessment_marks()
                RETURNS TRIGGER AS $$
                DECLARE
                    target_component BIGINT;
                    target_student BIGINT;
                BEGIN
                    IF TG_OP = 'DELETE' THEN
                        target_component := OLD.assessment_component_id;
                        target_student := OLD.student_id;
                    ELSE
                        target_component := NEW.assessment_component_id;
                        target_student := NEW.student_id;
                    END IF;

                    IF EXISTS (
                        SELECT 1
                        FROM assessment_components c
                        JOIN course_results r
                          ON r.course_offering_id = c.course_offering_id
                        WHERE c.id = target_component
                          AND r.student_id = target_student
                          AND r.status IN ('approved', 'published')
                    ) THEN
                        RAISE EXCEPTION 'Marks are locked after result approval.';
                    END IF;

                    IF TG_OP = 'DELETE' THEN
                        RETURN OLD;
                    END IF;

                    RETURN NEW;
                END;
                $$ LANGUAGE plpgsql;

                CREATE TRIGGER nexus_assessment_marks_locked
                BEFORE INSERT OR UPDATE OR DELETE ON assessment_marks
                FOR EACH ROW
                EXECUTE FUNCTION nexus_protect_locked_assessment_marks();
            SQL);
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS nexus_assessment_marks_locked ON assessment_marks');
            DB::unprepared('DROP FUNCTION IF EXISTS nexus_protect_locked_assessment_marks()');
            DB::unprepared('DROP TRIGGER IF EXISTS nexus_published_result_immutable ON course_results');
            DB::unprepared('DROP FUNCTION IF EXISTS nexus_prevent_published_result_mutation()');
        }

        Schema::dropIfExists('course_results');
        Schema::dropIfExists('assessment_marks');
        Schema::dropIfExists('assessment_components');
        Schema::dropIfExists('grading_rules');

        Schema::table('course_offerings', function (Blueprint $table) {
            $table->dropColumn('assessment_mode');
        });
    }
};
