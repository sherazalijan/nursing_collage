<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('fee_notifications')) {
            Schema::create('fee_notifications', function (Blueprint $table) {
                $table->id();
                $table->string('title', 160);
                $table->text('message');
                $table->string('audience', 30)->default('all'); // all, unpaid, cohort
                $table->foreignId('cohort_id')->nullable()->constrained()->nullOnDelete();
                $table->date('due_date')->nullable();
                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['is_active', 'audience']);
            });
        }

        if (! Schema::hasTable('fee_installment_challans')) {
            Schema::create('fee_installment_challans', function (Blueprint $table) {
                $table->id();
                $table->foreignId('fee_invoice_id')->constrained('fee_invoices')->cascadeOnDelete();
                $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
                $table->string('voucher_number', 64)->unique();
                $table->string('installment_label', 120)->nullable();
                $table->decimal('amount_to_pay', 12, 2);
                $table->decimal('remaining_after_payment', 12, 2);
                $table->date('due_date');
                $table->string('status', 30)->default('pending'); // pending, proof_uploaded, paid, rejected, cancelled
                $table->string('proof_file_path')->nullable();
                $table->string('proof_original_name')->nullable();
                $table->string('proof_mime_type', 120)->nullable();
                $table->string('proof_reference', 150)->nullable();
                $table->string('proof_notes', 500)->nullable();
                $table->timestamp('proof_uploaded_at')->nullable();
                $table->foreignId('fee_payment_id')->nullable()->constrained('fee_payments')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('verified_at')->nullable();
                $table->string('rejection_reason', 255)->nullable();
                $table->timestamps();

                $table->index(['fee_invoice_id', 'status']);
                $table->index(['student_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_installment_challans');
        Schema::dropIfExists('fee_notifications');
    }
};
