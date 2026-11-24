<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeeRefund extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'fee_payment_id', 'amount', 'reason',
        'status', 'requested_by', 'approved_by', 'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'processed_at' => 'datetime',
        ];
    }

    public function payment()
    {
        return $this->belongsTo(FeePayment::class, 'fee_payment_id');
    }

    public function requester()
    {
        return $this->belongsTo(TenantUser::class, 'requested_by');
    }

    public function approver()
    {
        return $this->belongsTo(TenantUser::class, 'approved_by');
    }
}
