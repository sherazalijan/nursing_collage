<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeeInvoice extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'student_fee_assignment_id', 'student_id', 'installment_id',
        'invoice_number', 'issue_date', 'due_date',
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

    public function getPaidAmountAttribute(): float
    {
        return (float) $this->payments()
            ->where('status', 'posted')->sum('amount');
    }

    public function getBalanceAttribute(): float
    {
        return max(0, (float) $this->total_amount - $this->paid_amount);
    }
}
