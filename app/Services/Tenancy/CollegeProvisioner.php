<?php

namespace App\Services\Tenancy;

use App\Models\College;
use App\Models\ProvisioningJob;
use App\Models\TenantDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class CollegeProvisioner
{
    public function provision(string $name, string $slug, ?string $email = null): College
    {
        $uuid = (string) Str::uuid();
        $suffix = str_replace('-', '', $uuid);
        $databaseName = 'nexus_'.$suffix;
        $roleName = 'tenant_'.$suffix;
        $password = Str::random(48);

        $college = College::create([
            'tenant_uuid' => $uuid,
            'name' => $name,
            'slug' => $slug,
            'email' => $email,
            'status' => 'provisioning',
        ]);

        $job = ProvisioningJob::create([
            'college_id' => $college->id,
            'status' => 'running',
            'current_step' => 'creating_database',
            'completed_steps' => [],
            'attempts' => 1,
        ]);

        $credentials = [
            'host' => config('database.connections.central.host'),
            'port' => config('database.connections.central.port'),
            'database' => $databaseName,
            'username' => $roleName,
            'password' => $password,
        ];

        $record = TenantDatabase::create([
            'college_id' => $college->id,
            'database_name' => $databaseName,
            'role_name' => $roleName,
            'encrypted_credentials' => Crypt::encryptString(
                json_encode($credentials, JSON_THROW_ON_ERROR)
            ),
            'status' => 'provisioning',
        ]);

        try {
            $pdo = DB::connection('central')->getPdo();
            $quote = fn ($v) => '"'.str_replace('"', '""', $v).'"';

            $pdo->exec(
                "CREATE ROLE {$quote($roleName)} LOGIN PASSWORD ".
                $pdo->quote($password).
                ' NOSUPERUSER NOCREATEDB NOCREATEROLE'
            );

            $pdo->exec("CREATE DATABASE {$quote($databaseName)} OWNER {$quote($roleName)}");
            $pdo->exec(
                "REVOKE CONNECT, TEMP ON DATABASE {$quote($databaseName)} FROM PUBLIC"
            );
            $pdo->exec(
                "GRANT CONNECT ON DATABASE {$quote($databaseName)} TO {$quote($roleName)}"
            );

            Config::set('database.connections.tenant.host', $credentials['host']);
            Config::set('database.connections.tenant.port', $credentials['port']);
            Config::set('database.connections.tenant.database', $databaseName);
            Config::set('database.connections.tenant.username', $roleName);
            Config::set('database.connections.tenant.password', $password);

            DB::purge('tenant');

            $exitCode = Artisan::call('migrate', [
                '--database' => 'tenant',
                '--path' => 'database/migrations/tenant',
                '--force' => true,
            ]);

            if ($exitCode !== 0) {
                throw new RuntimeException(Artisan::output());
            }

            DB::connection('tenant')->table('tenant_meta')->insert([
                'id' => 1,
                'tenant_uuid' => $uuid,
                'college_name' => $name,
                'schema_version' => '1.0.0',
                'created_at' => now(),
            ]);

            DB::purge('tenant');

            // Apply the same restricted database privileges used by
            // the global tenant migration command.
            app(TenantDatabasePrivilegeManager::class)->harden(
                $databaseName,
                $roleName
            );

            $record->update(['status' => 'ready', 'schema_version' => '1.0.0']);
            $college->update(['status' => 'active', 'activated_at' => now()]);
            $job->update([
                'status' => 'completed',
                'current_step' => 'completed',
                'completed_steps' => [
                    'creating_database',
                    'running_migrations',
                    'registering_identity',
                ],
            ]);

            return $college->fresh();

        } catch (Throwable $e) {
            DB::purge('tenant');
            $record->update(['status' => 'failed']);
            $college->update(['status' => 'provisioning_failed']);
            $job->update([
                'status' => 'failed',
                'last_error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
