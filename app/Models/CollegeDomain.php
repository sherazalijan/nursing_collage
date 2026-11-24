<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CollegeDomain extends Model
{
    protected $connection = 'central';

    protected $fillable = [
        'college_id',
        'hostname',
        'type',
        'verification_token',
        'is_primary',
        'tls_status',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    public function college()
    {
        return $this->belongsTo(College::class);
    }
}
