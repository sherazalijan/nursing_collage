<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantDatabase extends Model
{
    protected $connection = 'central';

    protected $fillable = [
        'college_id',
        'cluster',
        'database_name',
        'role_name',
        'encrypted_credentials',
        'schema_version',
        'status',
    ];

    public function college(): BelongsTo
    {
        return $this->belongsTo(College::class);
    }
}
