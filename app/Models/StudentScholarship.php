<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentScholarship extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'student_id', 'name', 'award_type', 'value',
        'starts_on', 'ends_on', 'approved_by', 'status',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }
}
