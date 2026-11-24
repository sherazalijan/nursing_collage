<?php

namespace App\Console\Commands;

use App\Models\College;
use App\Models\CollegeDomain;
use Illuminate\Console\Command;

class RegisterLocalTenantDomain extends Command
{
    protected $signature = 'nexus:register-local-domain {slug}';

    protected $description = 'Register a local .localhost domain for a college';

    public function handle(): int
    {
        $college = College::where('slug', $this->argument('slug'))->first();

        if (!$college) {
            $this->error('College not found.');
            return self::FAILURE;
        }

        $hostname = $college->slug . '.localhost';

        $existing = CollegeDomain::where('hostname', $hostname)->first();

        if ($existing && $existing->college_id !== $college->id) {
            $this->error('This hostname belongs to another college.');
            return self::FAILURE;
        }

        CollegeDomain::updateOrCreate(
            ['hostname' => $hostname],
            [
                'college_id' => $college->id,
                'type' => 'subdomain',
                'is_primary' => true,
                'tls_status' => 'local',
                'verified_at' => now(),
            ]
        );

        $this->info("Local tenant domain registered: {$hostname}");

        return self::SUCCESS;
    }
}
