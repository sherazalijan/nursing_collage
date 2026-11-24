<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CourseResult extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'course_offering_id', 'student_id',
        'total_marks', 'total_possible', 'percentage',
        'grade', 'grade_points', 'is_pass', 'status',
        'submitted_by', 'submitted_at',
        'approved_by', 'approved_at', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'total_marks' => 'decimal:2',
            'total_possible' => 'decimal:2',
            'percentage' => 'decimal:2',
            'grade_points' => 'decimal:2',
            'is_pass' => 'boolean',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function offering()
    {
        return $this->belongsTo(CourseOffering::class, 'course_offering_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function approver()
    {
        return $this->belongsTo(TenantUser::class, 'approved_by');
    }
}
