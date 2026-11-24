<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GradingRule extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'grade', 'min_percentage', 'max_percentage',
        'grade_points', 'is_pass', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'min_percentage' => 'decimal:2',
            'max_percentage' => 'decimal:2',
            'grade_points' => 'decimal:2',
            'is_pass' => 'boolean',
        ];
    }
}
