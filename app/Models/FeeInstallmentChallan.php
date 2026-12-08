<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeeInstallmentChallan extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'fee_invoice_id',
        'student_id',
        'voucher_number',
        'installment_label',
        'amount_to_pay',
        'remaining_after_payment',
        'due_date',
        'status',
        'proof_file_path',
        'proof_original_name',
        'proof_mime_type',
        'proof_reference',
        'proof_notes',
        'proof_uploaded_at',
        'fee_payment_id',
        'created_by',
        'verified_by',
        'verified_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'amount_to_pay' => 'decimal:2',
            'remaining_after_payment' => 'decimal:2',
            'due_date' => 'date',
            'proof_uploaded_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function invoice()
    {
        return $this->belongsTo(FeeInvoice::class, 'fee_invoice_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function payment()
    {
        return $this->belongsTo(FeePayment::class, 'fee_payment_id');
    }

    public function creator()
    {
        return $this->belongsTo(TenantUser::class, 'created_by');
    }

    public function verifier()
    {
        return $this->belongsTo(TenantUser::class, 'verified_by');
    }
}
