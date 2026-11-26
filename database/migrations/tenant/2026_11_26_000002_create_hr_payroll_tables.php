<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('staff_profiles', 'basic_salary')) {
                $table->decimal('basic_salary', 12, 2)->default(0);
            }
            if (! Schema::hasColumn('staff_profiles', 'allowances')) {
                $table->decimal('allowances', 12, 2)->default(0);
            }
            if (! Schema::hasColumn('staff_profiles', 'deductions')) {
                $table->decimal('deductions', 12, 2)->default(0);
            }
        });

        if (! Schema::hasTable('staff_payrolls')) {
            Schema::create('staff_payrolls', function (Blueprint $table) {
                $table->id();
                $table->foreignId('staff_profile_id')
                    ->constrained('staff_profiles')->cascadeOnDelete();
                $table->string('payroll_month', 7);
                $table->unsignedSmallInteger('working_days')->default(30);
                $table->decimal('basic_salary', 12, 2)->default(0);
                $table->decimal('allowances', 12, 2)->default(0);
                $table->decimal('gross_salary', 12, 2)->default(0);
                $table->decimal('absent_days', 6, 2)->default(0);
                $table->decimal('half_days', 6, 2)->default(0);
                $table->decimal('unpaid_leave_days', 6, 2)->default(0);
                $table->decimal('attendance_deduction', 12, 2)->default(0);
                $table->decimal('other_deductions', 12, 2)->default(0);
                $table->decimal('total_deductions', 12, 2)->default(0);
                $table->decimal('net_salary', 12, 2)->default(0);
                $table->string('status', 30)->default('processed');
                $table->text('notes')->nullable();
                $table->foreignId('processed_by')->nullable()
                    ->constrained('users')->nullOnDelete();
                $table->timestamp('processed_at')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();

                $table->unique(
                    ['staff_profile_id', 'payroll_month'],
                    'staff_payroll_month_unique'
                );
                $table->index(['payroll_month', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_payrolls');

        Schema::table('staff_profiles', function (Blueprint $table) {
            $columns = array_values(array_filter(
                ['basic_salary', 'allowances', 'deductions'],
                fn (string $column) => Schema::hasColumn('staff_profiles', $column)
            ));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
