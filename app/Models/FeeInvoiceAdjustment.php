<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeeInvoiceAdjustment extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'fee_invoice_id', 'type', 'description',
        'amount', 'created_by',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    public function invoice()
    {
        return $this->belongsTo(FeeInvoice::class, 'fee_invoice_id');
    }

    public function creator()
    {
        return $this->belongsTo(TenantUser::class, 'created_by');
    }
}
