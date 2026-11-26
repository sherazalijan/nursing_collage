<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CourseOffering extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'offering_code', 'academic_term_id', 'subject_id',
        'cohort_id', 'section', 'capacity', 'status',
        'assessment_mode',
        'syllabus_summary', 'syllabus_file_path', 'syllabus_file_name',
    ];

    public function term()
    {
        return $this->belongsTo(AcademicTerm::class, 'academic_term_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function cohort()
    {
        return $this->belongsTo(Cohort::class);
    }

    public function teachers()
    {
        return $this->belongsToMany(
            TenantUser::class,
            'teacher_assignments',
            'course_offering_id',
            'teacher_user_id'
        )->withPivot(['assignment_role', 'assigned_by'])
         ->withTimestamps();
    }

    public function assessmentComponents()
    {
        return $this->hasMany(AssessmentComponent::class);
    }

    public function results()
    {
        return $this->hasMany(CourseResult::class);
    }
}
