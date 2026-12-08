<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceRecord extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'attendance_session_id', 'student_id', 'status',
        'method', 'biometric_device_id', 'check_in_at', 'recorded_by', 'remarks',
    ];

    protected function casts(): array
    {
        return ['check_in_at' => 'datetime'];
    }

    public function session()
    {
        return $this->belongsTo(AttendanceSession::class, 'attendance_session_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function biometricDevice()
    {
        return $this->belongsTo(BiometricDevice::class, 'biometric_device_id');
    }
}
