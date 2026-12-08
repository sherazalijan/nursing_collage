<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BiometricPunchLog extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'device_id',
        'biometric_id',
        'staff_profile_id',
        'student_id',
        'punched_at',
        'punch_type',
        'verification_mode',
        'raw_payload',
        'synced_to_attendance',
    ];

    protected function casts(): array
    {
        return [
            'punched_at' => 'datetime',
            'raw_payload' => 'array',
            'synced_to_attendance' => 'boolean',
        ];
    }

    public function device()
    {
        return $this->belongsTo(BiometricDevice::class, 'device_id');
    }

    public function staffProfile()
    {
        return $this->belongsTo(StaffProfile::class, 'staff_profile_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }
}
