<?php

namespace App\Console\Commands;

use App\Models\TenantDatabase;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class HardenTenantDatabases extends Command
{
    protected $signature = 'nexus:harden-tenant-databases';

    protected $description = 'Restrict database connections to their assigned tenant roles';

    public function handle(): int
    {
        $pdo = DB::connection('central')->getPdo();

        $quote = fn (string $value) =>
            '"' . str_replace('"', '""', $value) . '"';

        $databases = TenantDatabase::where('status', 'ready')->get();

        foreach ($databases as $database) {
            $dbName = $quote($database->database_name);
            $roleName = $quote($database->role_name);

            $pdo->exec(
                "REVOKE CONNECT, TEMP ON DATABASE {$dbName} FROM PUBLIC"
            );

            $pdo->exec(
                "GRANT CONNECT ON DATABASE {$dbName} TO {$roleName}"
            );

            $this->line("Hardened: {$database->database_name}");
        }

        $this->info('Tenant database access restrictions applied.');

        return self::SUCCESS;
    }
}
