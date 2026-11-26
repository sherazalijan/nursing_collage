<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TimetableEntry extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'course_offering_id', 'cohort_id',
        'teacher_user_id', 'room_id',
        'day_of_week', 'starts_at', 'ends_at',
        'effective_from', 'effective_until', 'status',
        'revision_notes', 'published_at', 'published_by',
    ];

    protected function casts(): array
    {
        return [
            'effective_from' => 'date',
            'effective_until' => 'date',
            'published_at' => 'datetime',
        ];
    }

    public function offering(): BelongsTo
    {
        return $this->belongsTo(CourseOffering::class, 'course_offering_id');
    }

    public function cohort(): BelongsTo
    {
        return $this->belongsTo(Cohort::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(TenantUser::class, 'teacher_user_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(TenantUser::class, 'published_by');
    }

    public function substitutions(): HasMany
    {
        return $this->hasMany(TimetableSubstitution::class, 'timetable_entry_id')
            ->orderByDesc('substitution_date');
    }
}
