<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeeStructureInstallment extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'fee_structure_id', 'installment_number',
        'label', 'due_date', 'percentage',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'percentage' => 'decimal:2',
        ];
    }
}
