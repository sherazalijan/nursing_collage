<?php

namespace App\Models;

use App\Support\FinanceAmounts;
use Illuminate\Database\Eloquent\Model;

class FeeInvoice extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'student_fee_assignment_id', 'student_id', 'installment_id',
        'invoice_number', 'challan_type', 'bank_name', 'account_title',
        'account_number', 'branch_code', 'notes', 'issue_date', 'due_date',
        'subtotal', 'discount_amount', 'fine_amount',
        'total_amount', 'status', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'fine_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function assignment()
    {
        return $this->belongsTo(StudentFeeAssignment::class, 'student_fee_assignment_id');
    }

    public function installment()
    {
        return $this->belongsTo(FeeStructureInstallment::class, 'installment_id');
    }

    public function items()
    {
        return $this->hasMany(FeeInvoiceItem::class);
    }

    public function payments()
    {
        return $this->hasMany(FeePayment::class);
    }

    public function adjustments()
    {
        return $this->hasMany(FeeInvoiceAdjustment::class);
    }

    public function installmentChallans()
    {
        return $this->hasMany(FeeInstallmentChallan::class, 'fee_invoice_id')->latest();
    }

    public function getRefundedAmountAttribute(): float
    {
        return (float) FeeRefund::query()
            ->where('status', 'approved')
            ->whereHas('payment', fn ($query) =>
                $query->where('fee_invoice_id', $this->id)
                    ->where('status', 'posted')
            )
            ->sum('amount');
    }

    public function getPaidAmountAttribute(): float
    {
        $grossPayments = (float) $this->payments()
            ->where('status', 'posted')
            ->sum('amount');

        return FinanceAmounts::netPaid($grossPayments, $this->refunded_amount);
    }

    public function getBalanceAttribute(): float
    {
        return FinanceAmounts::balance($this->total_amount, $this->paid_amount);
    }
}
