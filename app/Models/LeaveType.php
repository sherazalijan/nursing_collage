<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveType extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'name', 'annual_allowance', 'is_paid', 'status',
    ];

    protected function casts(): array
    {
        return [
            'is_paid' => 'boolean',
            'status' => 'boolean',
        ];
    }
}
