<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LibraryFinePayment extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'loan_id', 'receipt_number', 'amount', 'received_by', 'received_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'received_at' => 'datetime',
        ];
    }

    public function loan()
    {
        return $this->belongsTo(LibraryLoan::class, 'loan_id');
    }
}
