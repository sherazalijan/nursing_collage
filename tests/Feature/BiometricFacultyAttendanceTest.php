<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\AcademicTerm;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\BiometricDevice;
use App\Models\Cohort;
use App\Models\College;
use App\Models\CollegeDomain;
use App\Models\CourseOffering;
use App\Models\Program;
use App\Models\Role;
use App\Models\StaffAttendance;
use App\Models\StaffProfile;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Subject;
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
        $response->assertSee('Map Student to Biometric Machine ID');
    }

    public function test_student_biometric_attendance_works_alongside_manual_and_qr(): void
    {
        $env = $this->createTenantEnvironment('bio-student');
        $host = "{$env['college']->slug}.test";

        $studentRole = Role::firstOrCreate(['slug' => 'student'], ['name' => 'Student']);
        $studentUser = TenantUser::create([
            'public_id' => (string) Str::uuid(),
            'name' => 'Amina Bibi',
            'username' => 'bsn-2026-001',
            'email' => 'amina@bio-student.test',
            'password' => Hash::make('secret123'),
            'status' => 'active',
        ]);
        $studentUser->roles()->attach($studentRole->id);

        $program = Program::create(['code' => 'BSN', 'name' => 'BS Nursing', 'duration_semesters' => 8, 'status' => 'active']);
        $cohort = Cohort::create(['program_id' => $program->id, 'code' => 'BSN-26', 'name' => 'BSN 2026', 'starting_year' => 2026, 'status' => 'active']);
        $session = AcademicSession::create(['code' => '2026-27', 'name' => '2026-27', 'starts_on' => '2026-01-01', 'ends_on' => '2027-01-01', 'status' => 'active']);
        $term = AcademicTerm::create(['program_id' => $program->id, 'academic_session_id' => $session->id, 'semester_number' => 1, 'name' => 'Sem 1', 'status' => 'active']);
        $subject = Subject::create(['program_id' => $program->id, 'code' => 'ANAT-101', 'name' => 'Anatomy I', 'credit_hours' => 3, 'status' => 'active']);
        $offering = CourseOffering::create(['offering_code' => 'OFF-ANAT-101', 'academic_term_id' => $term->id, 'subject_id' => $subject->id, 'cohort_id' => $cohort->id, 'status' => 'active']);

        $student = Student::create([
            'user_id' => $studentUser->id,
            'program_id' => $program->id,
            'cohort_id' => $cohort->id,
            'academic_status' => 'active',
            'admission_date' => '2026-01-10',
        ]);

        StudentEnrollment::create([
            'student_id' => $student->id,
            'academic_term_id' => $term->id,
            'status' => 'active',
            'enrolled_at' => '2026-01-10',
        ]);

        $device = BiometricDevice::create([
            'name' => 'Student Campus Gate',
            'serial_number' => 'ZK-STU-001',
            'api_key' => 'stu-device-key-999',
            'status' => 'online',
        ]);

        // 1. Admin / Teacher maps student biometric ID on Student Biometric page
        $this->withSession($env['authSession'])
            ->actingAs($env['adminUser'], 'tenant')
            ->post("http://{$host}/attendance/biometric/map-student", [
                'student_id' => $student->id,
                'biometric_id' => '5001',
            ])
            ->assertSessionHas('status');

        $this->assertSame('5001', $student->fresh()->biometric_id);

        // 2. Live class attendance session is open (starts 09:00, late after 15 mins)
        $attSession = AttendanceSession::create([
            'course_offering_id' => $offering->id,
            'cohort_id' => $cohort->id,
            'title' => 'Morning Anatomy Lecture',
            'session_type' => 'lecture',
            'attendance_date' => '2026-12-08',
            'starts_at' => '09:00',
            'ends_at' => '10:00',
            'late_after_minutes' => 15,
            'status' => 'open',
            'created_by' => $env['adminUser']->id,
        ]);

        // 3. Student punches at biometric machine at 09:05 -> automatically marked Present via biometric!
        $this->withSession($env['authSession'])
            ->postJson("http://{$host}/api/biometric/push", [
                'api_key' => 'stu-device-key-999',
                'biometric_id' => '5001',
                'punched_at' => '2026-12-08 09:05:00',
                'verification_mode' => 'fingerprint',
            ])
            ->assertOk()
            ->assertJson(['status' => 'success', 'processed_count' => 1]);

        $record = AttendanceRecord::where('attendance_session_id', $attSession->id)
            ->where('student_id', $student->id)
            ->first();

        $this->assertNotNull($record);
        $this->assertSame('present', $record->status);
        $this->assertSame('biometric', $record->method);
        $this->assertSame($device->id, $record->biometric_device_id);

        // 4. Attendance roll call UI shows Bio badge alongside P/A switches & QR
        $this->withSession($env['authSession'])
            ->actingAs($env['adminUser'], 'tenant')
            ->get("http://{$host}/attendance/sessions/{$attSession->id}")
            ->assertOk()
            ->assertSee('📟 Bio')
            ->assertSee('Sync Biometric')
            ->assertSee('Student QR Code Check-in');

        // 5. Saving unchanged manual form preserves biometric method
        $this->withSession($env['authSession'])
            ->actingAs($env['adminUser'], 'tenant')
            ->post("http://{$host}/attendance/sessions/{$attSession->id}/manual", [
                'records' => [$student->id => 'present'],
            ])
            ->assertSessionHas('status');

        $this->assertSame('biometric', $record->fresh()->method);

        // 6. Late afternoon class started AFTER an earlier punch auto-pulls biometric punch cleanly
        $lateSession = AttendanceSession::create([
            'course_offering_id' => $offering->id,
            'cohort_id' => $cohort->id,
            'title' => 'Lab Session',
            'session_type' => 'lab',
            'attendance_date' => '2026-12-08',
            'starts_at' => '08:30',
            'ends_at' => '09:30',
            'late_after_minutes' => 15,
            'status' => 'open',
            'created_by' => $env['adminUser']->id,
        ]);

        $this->withSession($env['authSession'])
            ->actingAs($env['adminUser'], 'tenant')
            ->post("http://{$host}/attendance/sessions/{$lateSession->id}/sync-biometric")
            ->assertSessionHas('status');

        $lateRecord = AttendanceRecord::where('attendance_session_id', $lateSession->id)
            ->where('student_id', $student->id)
            ->first();

        $this->assertNotNull($lateRecord);
        $this->assertSame('late', $lateRecord->status); // 09:05 is > 08:30 + 15m
        $this->assertSame('biometric', $lateRecord->method);
    }
}
