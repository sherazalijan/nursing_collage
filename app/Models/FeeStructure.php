<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeeStructure extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'program_id', 'cohort_id', 'academic_session_id',
        'code', 'name', 'effective_from', 'effective_until', 'status',
    ];

    protected function casts(): array
    {
        return [
            'effective_from' => 'date',
            'effective_until' => 'date',
        ];
    }

    public function items()
    {
        return $this->hasMany(FeeStructureItem::class);
    }

    public function installments()
    {
        return $this->hasMany(FeeStructureInstallment::class)
            ->orderBy('installment_number');
    }
}
