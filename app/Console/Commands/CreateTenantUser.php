<?php

namespace App\Console\Commands;

use App\Services\Tenancy\TenantUserProvisioner;
use Illuminate\Console\Command;
use Throwable;

class CreateTenantUser extends Command
{
    protected $signature = 'nexus:create-tenant-user
        {college : College slug}
        {name : Full name}
        {username : Login username}
        {role : Role slug}
        {email? : Email address}
        {--identifier= : Student roll or file number}
        {--identifier-type=roll_number : roll_number or file_number}';

    protected $description = 'Create a college user with a one-time activation link';

    public function handle(TenantUserProvisioner $provisioner): int
    {
        try {
            $result = $provisioner->create(
                $this->argument('college'),
                $this->argument('name'),
                $this->argument('username'),
                $this->argument('role'),
                $this->argument('email'),
                $this->option('identifier'),
                $this->option('identifier-type')
            );

            $this->info('Account created. Password has not been set.');
            $this->line('Name: ' . $result['user']->name);
            $this->line('Username: ' . $result['user']->username);
            $this->line('Role: ' . $this->argument('role'));
            $this->newLine();
            $this->warn('One-time activation link (valid for 24 hours):');
            $this->line($result['activation_url']);

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
    }
}
