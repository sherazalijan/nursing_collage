<?php

namespace App\Console\Commands;

use App\Services\Tenancy\CollegeProvisioner;
use Illuminate\Console\Command;
use Throwable;

class ProvisionCollege extends Command
{
    protected $signature = 'nexus:provision-college {name} {slug} {email?}';

    protected $description = 'Create an isolated nursing college database';

    public function handle(CollegeProvisioner $provisioner): int
    {
        try {
            $college = $provisioner->provision(
                $this->argument('name'),
                $this->argument('slug'),
                $this->argument('email')
            );

            $this->info("Provisioned: {$college->name}");
            $this->info("Tenant UUID: {$college->tenant_uuid}");

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
    }
}
