<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_heads', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_mandatory')->default(true);
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('fee_structures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->nullable()
                ->constrained()->nullOnDelete();
            $table->foreignId('cohort_id')->nullable()
                ->constrained()->nullOnDelete();
            $table->foreignId('academic_session_id')->nullable()
                ->constrained()->nullOnDelete();
            $table->string('code')->unique();
            $table->string('name');
            $table->date('effective_from')->nullable();
            $table->date('effective_until')->nullable();
            $table->string('status')->default('draft');
            $table->timestamps();
        });

        Schema::create('fee_structure_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_structure_id')
                ->constrained()->cascadeOnDelete();
            $table->foreignId('fee_head_id')
                ->constrained()->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->timestamps();
            $table->unique(
                ['fee_structure_id', 'fee_head_id'],
                'fee_structure_head_unique'
            );
        });

        Schema::create('fee_structure_installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_structure_id')
                ->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('installment_number');
            $table->string('label');
            $table->date('due_date')->nullable();
            $table->decimal('percentage', 5, 2);
            $table->timestamps();
            $table->unique(
                ['fee_structure_id', 'installment_number'],
                'fee_installment_number_unique'
            );
        });

        Schema::create('student_scholarships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')
                ->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('award_type'); // fixed or percentage
            $table->decimal('value', 12, 2);
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->foreignId('approved_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('student_fee_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')
                ->constrained()->restrictOnDelete();
            $table->foreignId('fee_structure_id')
                ->constrained()->restrictOnDelete();
            $table->foreignId('academic_session_id')->nullable()
                ->constrained()->nullOnDelete();
            $table->foreignId('assigned_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->string('status')->default('active');
            $table->timestamps();

            $table->unique(
                ['student_id', 'fee_structure_id'],
                'student_fee_structure_unique'
            );
        });

        Schema::create('fee_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_fee_assignment_id')
                ->constrained()->restrictOnDelete();
            $table->foreignId('student_id')
                ->constrained()->restrictOnDelete();
            $table->foreignId('installment_id')->nullable()
                ->constrained('fee_structure_installments')->nullOnDelete();
            $table->string('invoice_number')->unique();
            $table->date('issue_date');
            $table->date('due_date');
            $table->decimal('subtotal', 12, 2);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('fine_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2);
            $table->string('status')->default('unpaid');
            $table->foreignId('created_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['student_id', 'status']);
        });

        Schema::create('fee_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_invoice_id')
                ->constrained()->cascadeOnDelete();
            $table->foreignId('fee_head_id')->nullable()
                ->constrained()->nullOnDelete();
            $table->string('description');
            $table->decimal('amount', 12, 2);
            $table->timestamps();
        });

        Schema::create('fee_invoice_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_invoice_id')
                ->constrained()->restrictOnDelete();
            $table->string('type'); // fine or discount
            $table->string('description');
            $table->decimal('amount', 12, 2);
            $table->foreignId('created_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('fee_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_invoice_id')
                ->constrained()->restrictOnDelete();
            $table->string('receipt_number')->unique();
            $table->decimal('amount', 12, 2);
            $table->string('payment_method');
            $table->string('reference')->nullable();
            $table->foreignId('received_by')
                ->constrained('users')->restrictOnDelete();
            $table->timestamp('received_at');
            $table->string('status')->default('posted');
            $table->timestamps();
        });

        Schema::create('fee_refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_payment_id')
                ->constrained()->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('reason');
            $table->string('status')->default('pending');
            $table->foreignId('requested_by')
                ->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_refunds');
        Schema::dropIfExists('fee_payments');
        Schema::dropIfExists('fee_invoice_adjustments');
        Schema::dropIfExists('fee_invoice_items');
        Schema::dropIfExists('fee_invoices');
        Schema::dropIfExists('student_fee_assignments');
        Schema::dropIfExists('student_scholarships');
        Schema::dropIfExists('fee_structure_installments');
        Schema::dropIfExists('fee_structure_items');
        Schema::dropIfExists('fee_structures');
        Schema::dropIfExists('fee_heads');
    }
};
