<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeacherAssignment extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'course_offering_id', 'teacher_user_id',
        'assigned_by', 'assignment_role',
    ];

    public function offering()
    {
        return $this->belongsTo(CourseOffering::class, 'course_offering_id');
    }

    public function teacher()
    {
        return $this->belongsTo(TenantUser::class, 'teacher_user_id');
    }

    public function assigner()
    {
        return $this->belongsTo(TenantUser::class, 'assigned_by');
    }
}
