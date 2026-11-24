<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssessmentComponent extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'course_offering_id', 'name', 'component_type',
        'max_marks', 'weight_percentage', 'sort_order',
        'assessment_date',
    ];

    protected function casts(): array
    {
        return [
            'max_marks' => 'decimal:2',
            'weight_percentage' => 'decimal:2',
            'assessment_date' => 'date',
        ];
    }

    public function offering()
    {
        return $this->belongsTo(CourseOffering::class, 'course_offering_id');
    }

    public function marks()
    {
        return $this->hasMany(AssessmentMark::class);
    }
}
