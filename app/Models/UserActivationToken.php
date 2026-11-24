<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserActivationToken extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'user_id',
        'token_hash',
        'expires_at',
        'used_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }
}
