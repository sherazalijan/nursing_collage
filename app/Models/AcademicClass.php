<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcademicClass extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'class_code',
        'name',
        'program_id',
        'academic_term_id',
        'cohort_id',
        'section',
        'capacity',
        'room_label',
        'class_teacher_user_id',
        'status',
        'created_by',
    ];

    public function program()
    {
        return $this->belongsTo(Program::class);
    }

    public function term()
    {
        return $this->belongsTo(AcademicTerm::class, 'academic_term_id');
    }

    public function cohort()
    {
        return $this->belongsTo(Cohort::class);
    }

    public function classTeacher()
    {
        return $this->belongsTo(TenantUser::class, 'class_teacher_user_id');
    }

    public function memberships()
    {
        return $this->hasMany(AcademicClassMembership::class);
    }

    public function courseOfferings()
    {
        return $this->belongsToMany(CourseOffering::class, 'academic_class_offerings', 'academic_class_id', 'course_offering_id');
    }
}
