<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceSession extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'course_offering_id', 'academic_class_id', 'cohort_id', 'title',
        'session_type', 'attendance_date', 'starts_at',
        'ends_at', 'late_after_minutes', 'status',
        'qr_token_hash', 'qr_expires_at', 'qr_version',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
            'qr_expires_at' => 'datetime',
        ];
    }

    public function offering()
    {
        return $this->belongsTo(CourseOffering::class, 'course_offering_id');
    }

    public function cohort()
    {
        return $this->belongsTo(Cohort::class);
    }

    public function records()
    {
        return $this->hasMany(AttendanceRecord::class);
    }
}
