<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeeStructureItem extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'fee_structure_id', 'fee_head_id', 'amount',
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
