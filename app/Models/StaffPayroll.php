<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffPayroll extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'staff_profile_id',
        'payroll_month',
        'working_days',
        'basic_salary',
        'allowances',
        'gross_salary',
        'absent_days',
        'half_days',
        'unpaid_leave_days',
        'attendance_deduction',
        'other_deductions',
        'total_deductions',
        'net_salary',
        'status',
        'notes',
        'processed_by',
        'processed_at',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'working_days' => 'integer',
            'basic_salary' => 'decimal:2',
            'allowances' => 'decimal:2',
            'gross_salary' => 'decimal:2',
            'absent_days' => 'decimal:2',
            'half_days' => 'decimal:2',
            'unpaid_leave_days' => 'decimal:2',
            'attendance_deduction' => 'decimal:2',
            'other_deductions' => 'decimal:2',
            'total_deductions' => 'decimal:2',
            'net_salary' => 'decimal:2',
            'processed_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function staff()
    {
        return $this->belongsTo(StaffProfile::class, 'staff_profile_id');
    }

    public function processor()
    {
        return $this->belongsTo(TenantUser::class, 'processed_by');
    }
}
