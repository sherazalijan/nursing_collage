<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffAttendance extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'staff_profile_id', 'attendance_date', 'shift',
        'status', 'check_in', 'check_out',
        'remarks', 'recorded_by', 'recorded_via', 'biometric_device_id',
    ];

    protected function casts(): array
    {
        return ['attendance_date' => 'date'];
    }

    public function staff()
    {
        return $this->belongsTo(StaffProfile::class, 'staff_profile_id');
    }

    public function biometricDevice()
    {
        return $this->belongsTo(BiometricDevice::class, 'biometric_device_id');
    }
}
