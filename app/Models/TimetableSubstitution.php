<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimetableSubstitution extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'timetable_entry_id',
        'original_teacher_id',
        'substitute_teacher_id',
        'substitution_date',
        'reason',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'substitution_date' => 'date',
        ];
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(TimetableEntry::class, 'timetable_entry_id');
    }

    public function originalTeacher(): BelongsTo
    {
        return $this->belongsTo(TenantUser::class, 'original_teacher_id');
    }

    public function substituteTeacher(): BelongsTo
    {
        return $this->belongsTo(TenantUser::class, 'substitute_teacher_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(TenantUser::class, 'created_by');
    }
}
