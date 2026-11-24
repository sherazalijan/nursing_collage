<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeePayment extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'fee_invoice_id', 'receipt_number', 'amount',
        'payment_method', 'reference', 'received_by',
        'received_at', 'status',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'received_at' => 'datetime',
        ];
    }

    public function invoice()
    {
        return $this->belongsTo(FeeInvoice::class, 'fee_invoice_id');
    }

    public function refunds()
    {
        return $this->hasMany(FeeRefund::class, 'fee_payment_id');
    }
}
