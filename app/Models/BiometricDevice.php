<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BiometricDevice extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'name',
        'device_model',
        'serial_number',
        'ip_address',
        'port',
        'location',
        'api_key',
        'status',
        'last_heartbeat_at',
    ];

    protected function casts(): array
    {
        return [
            'last_heartbeat_at' => 'datetime',
            'port' => 'integer',
        ];
    }

    public function punchLogs()
    {
        return $this->hasMany(BiometricPunchLog::class, 'device_id');
    }

    public function attendances()
    {
        return $this->hasMany(StaffAttendance::class, 'biometric_device_id');
    }
}
