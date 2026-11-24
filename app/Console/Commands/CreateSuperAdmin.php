<?php

namespace App\Console\Commands;

use App\Models\SuperAdmin;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class CreateSuperAdmin extends Command
{
    protected $signature = 'nexus:create-super-admin';
    protected $description = 'Create a NEXUS platform Super Admin';

    public function handle(): int
    {
        $name = $this->ask('Administrator name');
        $email = strtolower(trim($this->ask('Administrator email')));

        if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('A valid name and email are required.');
            return self::FAILURE;
        }

        if (SuperAdmin::where('email', $email)->exists()) {
            $this->error('A Super Admin with this email already exists.');
            return self::FAILURE;
        }

        $password = $this->secret('Password (minimum 12 characters)');
        $confirmation = $this->secret('Confirm password');

        if (!$password || strlen($password) < 12 || $password !== $confirmation) {
            $this->error('Passwords must match and contain at least 12 characters.');
            return self::FAILURE;
        }

        $admin = SuperAdmin::create([
            'public_id' => (string) Str::uuid(),
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'mfa_enabled' => false,
        ]);

        $this->info("Super Admin created: {$admin->email}");
        $this->warn('MFA is not enabled yet. Enable MFA before production use.');

        return self::SUCCESS;
    }
}
