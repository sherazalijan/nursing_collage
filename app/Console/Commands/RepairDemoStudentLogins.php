<?php

namespace App\Console\Commands;

use App\Models\College;
use App\Models\Student;
use App\Models\TenantDatabase;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class RepairDemoStudentLogins extends Command
{
    protected $signature = 'nexus:repair-demo-student-logins {college}';

    protected $description = 'Reset demo student passwords to their roll numbers';

    public function handle(): int
    {
        $college = College::where('slug', $this->argument('college'))->first();

        if (!$college || !$college->is_demo) {
            $this->error('College not found or is not marked as a demo tenant.');
            return self::FAILURE;
        }

        $record = TenantDatabase::where('college_id', $college->id)
            ->where('status', 'ready')
            ->first();

        if (!$record) {
            $this->error('Tenant database is unavailable.');
            return self::FAILURE;
        }

        $credentials = json_decode(
            Crypt::decryptString($record->encrypted_credentials),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        Config::set('database.connections.tenant.host', $credentials['host']);
        Config::set('database.connections.tenant.port', $credentials['port']);
        Config::set('database.connections.tenant.database', $credentials['database']);
        Config::set('database.connections.tenant.username', $credentials['username']);
        Config::set('database.connections.tenant.password', $credentials['password']);

        DB::purge('tenant');

        try {
            $uuid = DB::connection('tenant')
                ->table('tenant_meta')->where('id', 1)->value('tenant_uuid');

            if (!$uuid || !hash_equals($college->tenant_uuid, $uuid)) {
                $this->error('Tenant identity verification failed.');
                return self::FAILURE;
            }

            $students = Student::with(['user', 'identifiers'])->get();

            if ($students->isEmpty()) {
                $this->warn('No student records exist yet. Create a student admission first.');
                return self::SUCCESS;
            }

            $updated = 0;

            foreach ($students as $student) {
                $user = $student->user;
                $identifier = $student->identifiers->firstWhere('is_primary', true)
                    ?? $student->identifiers->first();

                if (!$user || !$identifier) {
                    $this->warn("Skipped student record #{$student->id}: missing user or roll number.");
                    continue;
                }

                $user->password = $identifier->value;
                $user->status = 'active';
                $user->must_change_password = true;
                $user->activated_at ??= now();
                $user->save();

                $this->line("Username: {$user->username} | Initial password: {$identifier->value}");
                $updated++;
            }

            $this->info("Updated {$updated} student login(s).");
            $this->info('Every student must change their password on first login.');

            return self::SUCCESS;
        } finally {
            DB::purge('tenant');
        }
    }
}
