<?php

namespace Tests\Feature;

use App\Models\College;
use App\Models\CollegeDomain;
use App\Models\ParentStudentLink;
use App\Models\Role;
use App\Models\Student;
use App\Models\StudentIdentifier;
use App\Models\TenantDatabase;
use App\Models\TenantUser;
use App\Services\Tenancy\ParentAccessService;
use App\Services\Tenancy\TenantConnectionManager;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AutomaticParentAccessTest extends TestCase
{
    private string $centralDbPath;
    private string $tenantDbPath;

    protected function setUp(): void
    {
        parent::setUp();

        $dir = storage_path('framework/testing');
        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $token = Str::random(8);
        $this->centralDbPath = "{$dir}/central_parent_{$token}.sqlite";
        $this->tenantDbPath = "{$dir}/tenant_parent_{$token}.sqlite";

        touch($this->centralDbPath);
        touch($this->tenantDbPath);

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', $this->centralDbPath);
        Config::set('database.connections.central', [
            'driver' => 'sqlite',
            'database' => $this->centralDbPath,
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
        Config::set('database.connections.tenant', [
            'driver' => 'sqlite',
            'database' => $this->tenantDbPath,
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);

        $this->app->bind(TenantConnectionManager::class, function () {
            return new class extends TenantConnectionManager
            {
                public function connect(array $database): void
                {
                    Config::set('database.connections.tenant.driver', 'sqlite');
                    Config::set('database.connections.tenant.database', $database['database']);
                    DB::purge('tenant');
                    DB::reconnect('tenant');
                    DB::connection('tenant')->select('SELECT 1');
                }
            };
        });

        Artisan::call('migrate', [
            '--database' => 'central',
            '--path' => 'database/migrations/central',
            '--force' => true,
        ]);

        Config::set('database.connections.tenant.database', $this->tenantDbPath);
        DB::purge('tenant');
        Artisan::call('migrate', [
            '--database' => 'tenant',
            '--path' => 'database/migrations/tenant',
            '--force' => true,
        ]);
    }

    protected function tearDown(): void
    {
        DB::purge('central');
        DB::purge('tenant');

        if (file_exists($this->centralDbPath)) {
            @unlink($this->centralDbPath);
        }
        if (file_exists($this->tenantDbPath)) {
            @unlink($this->tenantDbPath);
        }

        parent::tearDown();
    }

    private function createTenantEnvironment(): array
    {
        $tenantUuid = (string) Str::uuid();

        $college = College::create([
            'tenant_uuid' => $tenantUuid,
            'name' => 'Demo Nursing College',
            'slug' => 'demo',
            'status' => 'active',
            'is_demo' => true,
        ]);

        CollegeDomain::create([
            'college_id' => $college->id,
            'hostname' => 'demo.localhost',
            'type' => 'subdomain',
            'is_primary' => true,
            'verified_at' => now(),
        ]);

        TenantDatabase::create([
            'college_id' => $college->id,
            'cluster' => 'local',
            'database_name' => $this->tenantDbPath,
            'role_name' => 'tester',
            'encrypted_credentials' => Crypt::encryptString(json_encode([
                'driver' => 'sqlite',
                'database' => $this->tenantDbPath,
                'host' => '127.0.0.1',
                'port' => '5432',
                'username' => 'test',
                'password' => 'test',
            ])),
            'schema_version' => '1.0.0',
            'status' => 'ready',
        ]);

        Config::set('database.connections.tenant.database', $this->tenantDbPath);
        DB::purge('tenant');
        DB::connection('tenant')->table('tenant_meta')->insert([
            'id' => 1,
            'tenant_uuid' => $tenantUuid,
            'college_name' => 'Demo Nursing College',
            'schema_version' => '1.0.0',
            'created_at' => now(),
        ]);

        $adminRole = Role::firstOrCreate(['slug' => 'college_admin'], ['name' => 'College Admin']);
        $studentRole = Role::firstOrCreate(['slug' => 'student'], ['name' => 'Student']);
        $parentRole = Role::firstOrCreate(['slug' => 'parent'], ['name' => 'Parent']);

        $adminUser = TenantUser::create([
            'public_id' => (string) Str::uuid(),
            'name' => 'Demo Administrator',
            'username' => 'admin_demo',
            'email' => 'admin@demo.localhost',
            'password' => 'Password123!',
            'status' => 'active',
        ]);
        $adminUser->roles()->attach($adminRole->id);

        return [$college, $adminUser, $studentRole, $parentRole];
    }

    public function test_automatic_parent_provisioning_service(): void
    {
        [$college, $adminUser, $studentRole, $parentRole] = $this->createTenantEnvironment();

        $studentUser = TenantUser::create([
            'public_id' => (string) Str::uuid(),
            'name' => 'Amina Noor',
            'username' => 'bsn-2025-001',
            'email' => 'amina@demo.localhost',
            'password' => 'Password123!',
            'status' => 'active',
        ]);
        $studentUser->roles()->attach($studentRole->id);

        $student = Student::create([
            'user_id' => $studentUser->id,
            'admission_number' => 'ADM-2025-01',
            'father_name' => 'Noor Muhammad',
            'father_phone' => '03001234567',
            'emergency_contact_relation' => 'Father',
            'academic_status' => 'active',
        ]);

        StudentIdentifier::create([
            'student_id' => $student->id,
            'type' => 'roll_number',
            'value' => 'BSN-2025-001',
            'normalized_value' => 'bsn2025001',
            'is_primary' => true,
        ]);

        $service = app(ParentAccessService::class);
        $link = $service->autoProvisionParentForStudent($student, $adminUser->id);

        $this->assertNotNull($link);
        $this->assertEquals('approved', $link->status);
        $this->assertEquals('Father', $link->relationship);
        $this->assertEquals($student->id, $link->student_id);

        $parentUser = TenantUser::find($link->parent_user_id);
        $this->assertNotNull($parentUser);
        $this->assertEquals('Noor Muhammad', $parentUser->name);
        $this->assertEquals('03001234567', $parentUser->phone);
        $this->assertTrue($parentUser->roles()->where('slug', 'parent')->exists());
    }

    public function test_auto_link_all_route(): void
    {
        [$college, $adminUser, $studentRole, $parentRole] = $this->createTenantEnvironment();

        for ($i = 1; $i <= 3; $i++) {
            $u = TenantUser::create([
                'public_id' => (string) Str::uuid(),
                'name' => "Student {$i}",
                'username' => "std-2025-00{$i}",
                'password' => 'Password123!',
                'status' => 'active',
            ]);
            $u->roles()->attach($studentRole->id);

            Student::create([
                'user_id' => $u->id,
                'admission_number' => "ADM-00{$i}",
                'father_name' => "Parent of Student {$i}",
                'father_phone' => "0300100000{$i}",
                'academic_status' => 'active',
            ]);
        }

        $this->assertEquals(0, ParentStudentLink::count());

        $response = $this->actingAs($adminUser, 'tenant')
            ->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->post('http://demo.localhost:8000/admin/parent-access/auto-link');

        $response->assertSessionHas('status');
        $this->assertEquals(3, ParentStudentLink::where('status', 'approved')->count());
    }

    public function test_admin_users_index_shows_students_and_parent_links(): void
    {
        [$college, $adminUser, $studentRole, $parentRole] = $this->createTenantEnvironment();

        $stdUser = TenantUser::create([
            'public_id' => (string) Str::uuid(),
            'name' => 'Fatima Khattak',
            'username' => 'bsn-2025-099',
            'email' => 'fatima@demo.localhost',
            'password' => 'Password123!',
            'status' => 'active',
        ]);
        $stdUser->roles()->attach($studentRole->id);

        $student = Student::create([
            'user_id' => $stdUser->id,
            'admission_number' => 'ADM-099',
            'father_name' => 'Mohammad Khattak',
            'father_phone' => '+923001234567',
            'academic_status' => 'active',
        ]);

        $response = $this->actingAs($adminUser, 'tenant')
            ->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->get('http://demo.localhost:8000/admin/users?role=student');

        $response->assertOk();
        $response->assertSee('Fatima Khattak');
        $response->assertSee('bsn-2025-099');
        $response->assertSee('Mohammad Khattak');
        $response->assertSee('WhatsApp');
    }
}
