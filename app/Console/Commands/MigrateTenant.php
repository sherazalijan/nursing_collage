<?php

namespace App\Console\Commands;

use App\Models\College;
use App\Models\TenantDatabase;
use App\Services\Tenancy\TenantDatabasePrivilegeManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Throwable;

class MigrateTenant extends Command
{
    protected $signature = 'nexus:migrate-tenant {slug?}';

    protected $description = 'Run tenant migrations and apply restricted database privileges';

    public function handle(TenantDatabasePrivilegeManager $privileges): int
    {
        $query = TenantDatabase::with('college')->where('status', 'ready');

        if ($slug = $this->argument('slug')) {
            $query->whereHas('college', fn ($q) => $q->where('slug', $slug));
        }

        $databases = $query->get();

        if ($databases->isEmpty()) {
            $this->error('No ready tenant databases found.');
            return self::FAILURE;
        }

        $failed = false;

        foreach ($databases as $record) {
            try {
                $credentials = json_decode(
                    Crypt::decryptString($record->encrypted_credentials),
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                );

                Config::set('database.connections.tenant.host', $credentials['host']);
                Config::set('database.connections.tenant.port', $credentials['port']);
                Config::set('database.connections.tenant.database', $record->database_name);
                Config::set('database.connections.tenant.username',
                    config('database.connections.central.username'));
                Config::set('database.connections.tenant.password',
                    config('database.connections.central.password'));

                DB::purge('tenant');

                $exitCode = Artisan::call('migrate', [
                    '--database' => 'tenant',
                    '--path' => 'database/migrations/tenant',
                    '--force' => true,
                ]);

                $this->line(Artisan::output());

                if ($exitCode !== 0) {
                    throw new \RuntimeException('Tenant migration failed.');
                }

                $privileges->harden(
                    $record->database_name,
                    $record->role_name
                );

                $this->info("Migrated and secured: {$record->college->name}");

            } catch (Throwable $e) {
                DB::purge('tenant');
                $failed = true;
                $this->error(
                    "{$record->database_name}: {$e->getMessage()}"
                );
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
