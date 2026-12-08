<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class FeeNotification extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'title',
        'message',
        'audience',
        'cohort_id',
        'due_date',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function cohort()
    {
        return $this->belongsTo(Cohort::class);
    }

    public function creator()
    {
        return $this->belongsTo(TenantUser::class, 'created_by');
    }

    /**
     * Fetch active website notifications relevant to the logged-in student.
     */
    public static function activeForStudent(?Student $student): Collection
    {
        if (! $student || ! Schema::connection('tenant')->hasTable('fee_notifications')) {
            return collect();
        }

        $hasUnpaidInvoices = FeeInvoice::query()
            ->where('student_id', $student->id)
            ->whereIn('status', ['unpaid', 'partial'])
            ->exists();

        return static::query()
            ->where('is_active', true)
            ->where(function ($query) use ($student, $hasUnpaidInvoices) {
                $query->where('audience', 'all');

                if ($student->cohort_id) {
                    $query->orWhere(function ($q) use ($student) {
                        $q->where('audience', 'cohort')
                            ->where('cohort_id', $student->cohort_id);
                    });
                }

                if ($hasUnpaidInvoices) {
                    $query->orWhere('audience', 'unpaid');
                }
            })
            ->latest()
            ->get();
    }
}
