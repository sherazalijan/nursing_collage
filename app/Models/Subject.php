<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'code', 'name', 'description', 'credit_hours',
        'theory_hours', 'practical_hours', 'clinical_hours',
        'delivery_type', 'status',
    ];

    protected function casts(): array
    {
        return [
            'credit_hours' => 'decimal:2',
            'theory_hours' => 'decimal:2',
            'practical_hours' => 'decimal:2',
            'clinical_hours' => 'decimal:2',
        ];
    }

    public function programs()
    {
        return $this->belongsToMany(
            Program::class,
            'program_subjects'
        )->withPivot(['semester_number', 'is_required'])
         ->withTimestamps();
    }

    public function offerings()
    {
        return $this->hasMany(CourseOffering::class);
    }
}
