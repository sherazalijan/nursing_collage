<?php

namespace App\Services\Tenancy;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class TenantDatabasePrivilegeManager
{
    public function harden(string $databaseName, string $runtimeRole): void
    {
        $adminRole = config('database.connections.central.username');

        $quote = fn (string $value) =>
            '"' . str_replace('"', '""', $value) . '"';

        $central = DB::connection('central')->getPdo();

        $central->exec(
            "ALTER DATABASE {$quote($databaseName)} OWNER TO {$quote($adminRole)}"
        );

        $central->exec(
            "REVOKE CONNECT, TEMP ON DATABASE {$quote($databaseName)} FROM PUBLIC"
        );

        $central->exec(
            "REVOKE ALL ON DATABASE {$quote($databaseName)} FROM {$quote($runtimeRole)}"
        );

        $central->exec(
            "GRANT CONNECT ON DATABASE {$quote($databaseName)} TO {$quote($runtimeRole)}"
        );

        Config::set('database.connections.tenant.host',
            config('database.connections.central.host'));
        Config::set('database.connections.tenant.port',
            config('database.connections.central.port'));
        Config::set('database.connections.tenant.database', $databaseName);
        Config::set('database.connections.tenant.username',
            config('database.connections.central.username'));
        Config::set('database.connections.tenant.password',
            config('database.connections.central.password'));

        DB::purge('tenant');

        $pdo = DB::connection('tenant')->getPdo();

        $pdo->exec(
            "REASSIGN OWNED BY {$quote($runtimeRole)} TO {$quote($adminRole)}"
        );

        $pdo->exec("REVOKE CREATE ON SCHEMA public FROM PUBLIC");
        $pdo->exec(
            "REVOKE CREATE ON SCHEMA public FROM {$quote($runtimeRole)}"
        );
        $pdo->exec(
            "GRANT USAGE ON SCHEMA public TO {$quote($runtimeRole)}"
        );

        $pdo->exec(
            "GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO {$quote($runtimeRole)}"
        );

        $pdo->exec(
            "GRANT USAGE, SELECT, UPDATE ON ALL SEQUENCES IN SCHEMA public TO {$quote($runtimeRole)}"
        );

        $pdo->exec(
            "ALTER DEFAULT PRIVILEGES FOR ROLE {$quote($adminRole)} IN SCHEMA public GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO {$quote($runtimeRole)}"
        );

        $pdo->exec(
            "ALTER DEFAULT PRIVILEGES FOR ROLE {$quote($adminRole)} IN SCHEMA public GRANT USAGE, SELECT, UPDATE ON SEQUENCES TO {$quote($runtimeRole)}"
        );

        $pdo->exec(
            "REVOKE ALL ON TABLE migrations FROM {$quote($runtimeRole)}"
        );

        $pdo->exec(
            "REVOKE ALL ON TABLE tenant_meta FROM {$quote($runtimeRole)}"
        );

        $pdo->exec(
            "GRANT SELECT ON TABLE tenant_meta TO {$quote($runtimeRole)}"
        );

        DB::purge('tenant');
    }
}
