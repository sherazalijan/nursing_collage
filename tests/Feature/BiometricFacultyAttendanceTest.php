<?php

namespace Tests\Feature;

use App\Models\BiometricDevice;
use App\Models\College;
use App\Models\CollegeDomain;
use App\Models\Role;
use App\Models\StaffAttendance;
use App\Models\StaffProfile;
use App\Models\TenantDatabase;
use App\Models\TenantUser;
use App\Services\Tenancy\TenantConnectionManager;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class BiometricFacultyAttendanceTest extends TestCase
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
        $this->centralDbPath = "{$dir}/bio_central_{$token}.sqlite";
        $this->tenantDbPath = "{$dir}/bio_tenant_{$token}.sqlite";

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

        DB::purge('central');
        DB::purge('tenant');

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

        foreach ([$this->centralDbPath, $this->tenantDbPath] as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }

        parent::tearDown();
    }

    private function createTenantEnvironment(string $slug = 'apex-nursing'): array
    {
        $uuid = (string) Str::uuid();

        $college = College::create([
            'tenant_uuid' => $uuid,
            'name' => 'Apex College of Nursing',
            'slug' => $slug,
            'status' => 'active',
            'timezone' => 'Asia/Karachi',
            'locale' => 'en',
        ]);

        TenantDatabase::create([
            'college_id' => $college->id,
            'database_name' => $this->tenantDbPath,
            'role_name' => 'role_'.$slug,
            'encrypted_credentials' => Crypt::encryptString(json_encode([
                'host' => '127.0.0.1',
                'port' => '5433',
                'database' => $this->tenantDbPath,
                'username' => 'test',
                'password' => 'test',
            ], JSON_THROW_ON_ERROR)),
            'schema_version' => '1.0.0',
            'status' => 'ready',
        ]);

        CollegeDomain::create([
            'college_id' => $college->id,
            'hostname' => "{$slug}.test",
            'type' => 'custom',
            'is_primary' => true,
            'verified_at' => now(),
        ]);

        Config::set('database.connections.tenant.database', $this->tenantDbPath);
        DB::purge('tenant');

        DB::connection('tenant')->table('tenant_meta')->insert([
            'id' => 1,
            'tenant_uuid' => $uuid,
            'college_name' => 'Apex College of Nursing',
            'schema_version' => '1.0.0',
            'created_at' => now(),
        ]);

        $adminRole = Role::firstOrCreate(
            ['slug' => 'college_admin'],
            ['name' => 'College Administrator']
        );
        $teacherRole = Role::firstOrCreate(
            ['slug' => 'teacher'],
            ['name' => 'Faculty / Teacher']
        );

        $adminUser = TenantUser::create([
            'public_id' => (string) Str::uuid(),
            'name' => 'College Admin',
            'username' => 'admin_bio',
            'email' => 'admin@apex.localhost',
            'password' => Hash::make('password123'),
            'status' => 'active',
        ]);
        $adminUser->roles()->attach($adminRole->id);

        $facultyUser = TenantUser::create([
            'public_id' => (string) Str::uuid(),
            'name' => 'Dr. Fatima Zahra',
            'username' => 'fatima_faculty',
            'email' => 'fatima@apex.localhost',
            'password' => Hash::make('password123'),
            'status' => 'active',
        ]);
        $facultyUser->roles()->attach($teacherRole->id);

        $facultyProfile = StaffProfile::create([
            'user_id' => $facultyUser->id,
            'employee_number' => 'FAC-001',
            'designation' => 'Assistant Professor',
            'employment_type' => 'full_time',
            'status' => 'active',
            'biometric_id' => '101',
            'basic_salary' => 85000,
        ]);

        $authSession = ['tenant_uuid' => $uuid];

        return compact('college', 'adminUser', 'facultyUser', 'facultyProfile', 'authSession');
    }

    public function test_register_biometric_device_and_map_staff(): void
    {
        $env = $this->createTenantEnvironment();
        $host = "{$env['college']->slug}.test";

        $response = $this->withSession($env['authSession'])->actingAs($env['adminUser'], 'tenant')
            ->post("http://{$host}/admin/hr/biometric/devices", [
                'name' => 'Faculty Entrance ZKTeco',
                'device_model' => 'SilkBio-101TC',
                'serial_number' => 'ZK-FAC-998811',
                'ip_address' => '192.168.1.105',
                'port' => 4370,
                'location' => 'Faculty Wing Main Door',
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('biometric_devices', [
            'name' => 'Faculty Entrance ZKTeco',
            'serial_number' => 'ZK-FAC-998811',
        ], 'tenant');

        $device = BiometricDevice::where('serial_number', 'ZK-FAC-998811')->first();
        $this->assertNotEmpty($device->api_key);
    }

    public function test_biometric_push_punches_creates_log_and_synchronizes_faculty_attendance(): void
    {
        $env = $this->createTenantEnvironment();
        $host = "{$env['college']->slug}.test";

        $device = BiometricDevice::create([
            'name' => 'Main Gate Biometric',
            'serial_number' => 'ZK-GATE-01',
            'api_key' => 'test-device-api-key-12345',
            'status' => 'online',
        ]);

        // Morning punch at 08:30 AM
        $punchTime = Carbon::parse('2026-11-26 08:30:00');

        $payload = [
            'api_key' => 'test-device-api-key-12345',
            'punches' => [
                [
                    'biometric_id' => '101', // Dr. Fatima Zahra
                    'punched_at' => $punchTime->toDateTimeString(),
                    'punch_type' => 'check_in',
                    'verification_mode' => 'fingerprint',
                ]
            ],
        ];

        $response = $this->withSession($env['authSession'])->postJson("http://{$host}/api/biometric/push", $payload);

        $response->assertOk();
        $response->assertJson([
            'status' => 'success',
            'processed_count' => 1,
            'device_recognized' => true,
        ]);

        // Raw punch log recorded and marked synced
        $this->assertDatabaseHas('biometric_punch_logs', [
            'biometric_id' => '101',
            'staff_profile_id' => $env['facultyProfile']->id,
            'synced_to_attendance' => 1,
        ], 'tenant');

        // Staff attendance generated automatically
        $attendance = StaffAttendance::where('staff_profile_id', $env['facultyProfile']->id)
            ->whereDate('attendance_date', '2026-11-26')
            ->first();

        $this->assertNotNull($attendance);
        $this->assertEquals('present', $attendance->status);
        $this->assertEquals('08:30:00', $attendance->check_in);
        $this->assertEquals('biometric', $attendance->recorded_via);
        $this->assertEquals($device->id, $attendance->biometric_device_id);

        // Afternoon check-out punch at 04:30 PM
        $checkoutTime = Carbon::parse('2026-11-26 16:30:00');
        $this->withSession($env['authSession'])->postJson("http://{$host}/api/biometric/push", [
            'api_key' => 'test-device-api-key-12345',
            'punches' => [
                [
                    'biometric_id' => '101',
                    'punched_at' => $checkoutTime->toDateTimeString(),
                    'punch_type' => 'check_out',
                    'verification_mode' => 'face',
                ]
            ],
        ])->assertOk();

        // Check that check_out was recorded on the same day's attendance
        $attendance = StaffAttendance::where('staff_profile_id', $env['facultyProfile']->id)
            ->whereDate('attendance_date', '2026-11-26')
            ->first();

        $this->assertNotNull($attendance);
        $this->assertEquals('08:30:00', $attendance->check_in);
        $this->assertEquals('16:30:00', $attendance->check_out);
    }

    public function test_biometric_device_ui_page_loads_for_admin(): void
    {
        $env = $this->createTenantEnvironment();
        $host = "{$env['college']->slug}.test";

        $response = $this->withSession($env['authSession'])->actingAs($env['adminUser'], 'tenant')
            ->get("http://{$host}/admin/hr/biometric");

        $response->assertOk();
        $response->assertSee('Biometric Device &amp; Faculty Attendance', false);
        $response->assertSee('Register Biometric Device');
        $response->assertSee('Map Faculty to Biometric Machine ID');
    }
}
