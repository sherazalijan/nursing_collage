<?php

namespace App\Services\Tenancy;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TenantConnectionManager
{
    public function connect(array $database): void
    {
        foreach (['host', 'port', 'database', 'username', 'password'] as $key) {
            if (!isset($database[$key]) || $database[$key] === '') {
                throw new RuntimeException("Missing tenant database configuration: {$key}");
            }
        }

        Config::set('database.connections.tenant.host', $database['host']);
        Config::set('database.connections.tenant.port', $database['port']);
        Config::set('database.connections.tenant.database', $database['database']);
        Config::set('database.connections.tenant.username', $database['username']);
        Config::set('database.connections.tenant.password', $database['password']);

        DB::purge('tenant');
        DB::reconnect('tenant');

        DB::connection('tenant')->select('SELECT 1');
    }

    public function disconnect(): void
    {
        DB::purge('tenant');
    }
}
