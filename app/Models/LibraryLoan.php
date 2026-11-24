<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LibraryLoan extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'copy_id', 'student_id', 'issued_by', 'returned_to',
        'issued_at', 'due_at', 'returned_at', 'status',
        'daily_fine_rate', 'fine_amount', 'fine_paid_amount', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'due_at' => 'datetime',
            'returned_at' => 'datetime',
            'daily_fine_rate' => 'decimal:2',
            'fine_amount' => 'decimal:2',
            'fine_paid_amount' => 'decimal:2',
        ];
    }

    public function copy()
    {
        return $this->belongsTo(LibraryCopy::class, 'copy_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function finePayments()
    {
        return $this->hasMany(LibraryFinePayment::class, 'loan_id');
    }

    public function getFineBalanceAttribute(): float
    {
        return max(0, (float) $this->fine_amount - (float) $this->fine_paid_amount);
    }
}
