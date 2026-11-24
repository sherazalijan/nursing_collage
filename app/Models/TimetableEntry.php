<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TimetableEntry extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'course_offering_id', 'cohort_id',
        'teacher_user_id', 'room_id',
        'day_of_week', 'starts_at', 'ends_at',
        'effective_from', 'effective_until', 'status',
    ];

    protected function casts(): array
    {
        return [
            'effective_from' => 'date',
            'effective_until' => 'date',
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

    public function teacher()
    {
        return $this->belongsTo(TenantUser::class, 'teacher_user_id');
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }
}
