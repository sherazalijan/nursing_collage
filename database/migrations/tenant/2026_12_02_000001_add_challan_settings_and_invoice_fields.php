<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('finance_challan_settings')) {
            Schema::create('finance_challan_settings', function (Blueprint $table) {
                $table->id();
                $table->string('default_challan_type', 120)->default('Semester Tuition Fee Challan');
                $table->string('bank_name', 160)->default('National Bank of Pakistan (NBP)');
                $table->string('account_title', 190)->nullable();
                $table->string('account_number', 100)->default('0142-0045892103');
                $table->string('branch_code', 40)->nullable()->default('0142');
                $table->string('iban', 60)->nullable();
                $table->decimal('late_fee_amount', 10, 2)->default(500.00);
                $table->text('instructions')->nullable();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        Schema::table('fee_invoices', function (Blueprint $table) {
            if (! Schema::hasColumn('fee_invoices', 'challan_type')) {
                $table->string('challan_type', 120)->nullable()->after('invoice_number');
            }
            if (! Schema::hasColumn('fee_invoices', 'bank_name')) {
                $table->string('bank_name', 160)->nullable()->after('challan_type');
            }
            if (! Schema::hasColumn('fee_invoices', 'account_title')) {
                $table->string('account_title', 190)->nullable()->after('bank_name');
            }
            if (! Schema::hasColumn('fee_invoices', 'account_number')) {
                $table->string('account_number', 100)->nullable()->after('account_title');
            }
            if (! Schema::hasColumn('fee_invoices', 'branch_code')) {
                $table->string('branch_code', 40)->nullable()->after('account_number');
            }
            if (! Schema::hasColumn('fee_invoices', 'notes')) {
                $table->text('notes')->nullable()->after('branch_code');
            }
        });
    }

    public function down(): void
    {
        Schema::table('fee_invoices', function (Blueprint $table) {
            foreach (['challan_type', 'bank_name', 'account_title', 'account_number', 'branch_code', 'notes'] as $col) {
                if (Schema::hasColumn('fee_invoices', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::dropIfExists('finance_challan_settings');
    }
};
