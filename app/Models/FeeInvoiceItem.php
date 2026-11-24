<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeeInvoiceItem extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'fee_invoice_id', 'fee_head_id', 'description', 'amount',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }

    public function feeHead()
    {
        return $this->belongsTo(FeeHead::class);
    }
}
