<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::connection('tenant')->create('library_books', function (Blueprint $table) {
            $table->id();
            $table->string('isbn', 40)->nullable()->unique();
            $table->string('title');
            $table->string('author')->nullable();
            $table->string('publisher')->nullable();
            $table->string('category')->nullable();
            $table->string('shelf_location')->nullable();
            $table->text('description')->nullable();
            $table->string('status')->default('active');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->index(['category', 'status']);
            $table->index('title');
        });

        Schema::connection('tenant')->create('library_copies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained('library_books')->cascadeOnDelete();
            $table->string('accession_number')->unique();
            $table->string('condition')->default('good');
            $table->string('status')->default('available');
            $table->timestamps();
            $table->index(['book_id', 'status']);
        });

        Schema::connection('tenant')->create('library_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('copy_id')->constrained('library_copies')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->unsignedBigInteger('issued_by')->nullable();
            $table->unsignedBigInteger('returned_to')->nullable();
            $table->timestamp('issued_at');
            $table->timestamp('due_at');
            $table->timestamp('returned_at')->nullable();
            $table->string('status')->default('issued');
            $table->decimal('daily_fine_rate', 10, 2)->default(20);
            $table->decimal('fine_amount', 12, 2)->default(0);
            $table->decimal('fine_paid_amount', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['student_id', 'status']);
            $table->index(['status', 'due_at']);
        });

        Schema::connection('tenant')->create('library_fine_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->constrained('library_loans')->cascadeOnDelete();
            $table->string('receipt_number')->unique();
            $table->decimal('amount', 12, 2);
            $table->unsignedBigInteger('received_by')->nullable();
            $table->timestamp('received_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection('tenant')->dropIfExists('library_fine_payments');
        Schema::connection('tenant')->dropIfExists('library_loans');
        Schema::connection('tenant')->dropIfExists('library_copies');
        Schema::connection('tenant')->dropIfExists('library_books');
    }
};
