<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProvisioningJob extends Model
{
    protected $connection = 'central';

    protected $fillable = [
        'college_id',
        'status',
        'current_step',
        'completed_steps',
        'last_error',
        'attempts',
    ];

    protected function casts(): array
    {
        return [
            'completed_steps' => 'array',
        ];
    }

    public function college()
    {
        return $this->belongsTo(College::class);
    }
}
