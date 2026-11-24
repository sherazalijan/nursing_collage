<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentIdentifier extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'student_id', 'type', 'value', 'normalized_value',
        'is_primary', 'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}
