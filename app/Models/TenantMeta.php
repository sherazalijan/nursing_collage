<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TenantMeta extends Model
{
    protected $connection = 'tenant';
    protected $table = 'tenant_meta';
    public $timestamps = false;

    protected $guarded = ['*'];
}
