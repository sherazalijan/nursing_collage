<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Program extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'department_id', 'code', 'name', 'award_title',
        'duration_semesters', 'status',
    ];

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function cohorts()
    {
        return $this->hasMany(Cohort::class);
    }

    public function subjects()
    {
        return $this->belongsToMany(
            Subject::class,
            'program_subjects'
        )->withPivot(['semester_number', 'is_required'])
         ->withTimestamps();
    }

    public function terms()
    {
        return $this->hasMany(AcademicTerm::class);
    }
}
