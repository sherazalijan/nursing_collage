<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\Cohort;
use App\Models\College;
use App\Models\CollegeDomain;
use App\Models\CourseOffering;
use App\Models\FeeHead;
use App\Models\FeeInvoice;
use App\Models\FeeStructure;
use App\Models\ParentStudentLink;
use App\Models\Program;
use App\Models\Role;
use App\Models\Student;
use App\Models\Subject;
use App\Models\AcademicTerm;
use App\Models\TenantDatabase;
use App\Models\TenantUser;
use App\Services\Tenancy\TenantConnectionManager;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class UsabilityEnhancementsTest extends TestCase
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
        $this->centralDbPath = "{$dir}/central_ux_{$token}.sqlite";
        $this->tenantDbPath = "{$dir}/tenant_ux_{$token}.sqlite";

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

        foreach ([$this->centralDbPath, $this->tenantDbPath] as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }

        parent::tearDown();
    }

    private function bootstrapTenant(): array
    {
        $uuid = (string) Str::uuid();
        $college = College::create([
            'tenant_uuid' => $uuid,
            'name' => 'Demo Nursing College',
            'slug' => 'demo',
            'status' => 'active',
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
            'tenant_uuid' => $uuid,
            'college_name' => 'Demo Nursing College',
            'schema_version' => '1.0.0',
            'created_at' => now(),
        ]);

        return [$college];
    }

    public function test_accountant_can_bulk_assign_fee_structure_to_entire_cohort(): void
    {
        [$college] = $this->bootstrapTenant();

        $accRole = Role::firstOrCreate(['slug' => 'accountant'], ['name' => 'Accountant']);
        $stdRole = Role::firstOrCreate(['slug' => 'student'], ['name' => 'Student']);

        $accountant = TenantUser::create([
            'public_id' => (string) Str::uuid(),
            'name' => 'Accountant User',
            'username' => 'accountant_demo',
            'password' => 'Password123!',
            'status' => 'active',
        ]);
        $accountant->roles()->attach($accRole->id);

        $program = Program::create(['code' => 'BSN', 'name' => 'BS Nursing', 'duration_semesters' => 8, 'status' => 'active']);
        $session = AcademicSession::create(['name' => '2025-2029', 'starts_on' => '2025-01-01', 'ends_on' => '2029-12-31', 'status' => 'active', 'is_current' => true]);
        $cohort = Cohort::create(['program_id' => $program->id, 'code' => 'BSN-2025', 'name' => 'BSN 2025', 'starting_year' => 2025, 'expected_graduation_year' => 2029, 'status' => 'active']);

        for ($i = 1; $i <= 3; $i++) {
            $u = TenantUser::create([
                'public_id' => (string) Str::uuid(),
                'name' => "Student {$i}",
                'username' => "bsn-{$i}",
                'password' => 'Password123!',
                'status' => 'active',
            ]);
            $u->roles()->attach($stdRole->id);
            Student::create([
                'user_id' => $u->id,
                'program_id' => $program->id,
                'cohort_id' => $cohort->id,
                'academic_status' => 'active',
            ]);
        }

        $head = FeeHead::create(['code' => 'TUIT', 'name' => 'Tuition Fee', 'is_mandatory' => true]);
        $structure = FeeStructure::create([
            'code' => 'FS-2025',
            'name' => 'Semester 1 Fee',
            'program_id' => $program->id,
            'cohort_id' => $cohort->id,
            'academic_session_id' => $session->id,
            'status' => 'active',
        ]);
        $structure->items()->create(['fee_head_id' => $head->id, 'amount' => 60000]);
        $structure->installments()->create(['installment_number' => 1, 'label' => 'Full Term', 'percentage' => 100]);

        $response = $this->actingAs($accountant, 'tenant')
            ->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->post('http://demo.localhost:8000/admin/finance/assignments/bulk', [
                'cohort_id' => $cohort->id,
                'fee_structure_id' => $structure->id,
            ]);

        $response->assertSessionHas('status');
        $this->assertEquals(3, FeeInvoice::count());

        // Second run skips all 3 cleanly
        $second = $this->actingAs($accountant, 'tenant')
            ->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->post('http://demo.localhost:8000/admin/finance/assignments/bulk', [
                'cohort_id' => $cohort->id,
                'fee_structure_id' => $structure->id,
            ]);

        $second->assertSessionHas('status', 'Bulk fee challans generated: 0 student(s) billed, 3 skipped (already assigned).');
        $this->assertEquals(3, FeeInvoice::count());
    }

    public function test_parent_portal_shows_attendance_fee_and_results_and_dashboard_shows_quick_actions(): void
    {
        [$college] = $this->bootstrapTenant();

        $parentRole = Role::firstOrCreate(['slug' => 'parent'], ['name' => 'Parent']);
        $stdRole = Role::firstOrCreate(['slug' => 'student'], ['name' => 'Student']);

        $parentUser = TenantUser::create([
            'public_id' => (string) Str::uuid(),
            'name' => 'Mohammad Khattak',
            'username' => 'parent_1',
            'password' => 'Password123!',
            'status' => 'active',
        ]);
        $parentUser->roles()->attach($parentRole->id);

        $studentUser = TenantUser::create([
            'public_id' => (string) Str::uuid(),
            'name' => 'Ayesha Khattak',
            'username' => 'bsn-2025-0001',
            'password' => 'Password123!',
            'status' => 'active',
        ]);
        $studentUser->roles()->attach($stdRole->id);

        $program = Program::create(['code' => 'BSN', 'name' => 'BS Nursing', 'duration_semesters' => 8, 'status' => 'active']);
        $session = AcademicSession::create(['name' => '2025-2029', 'starts_on' => '2025-01-01', 'ends_on' => '2029-12-31', 'status' => 'active', 'is_current' => true]);
        $cohort = Cohort::create(['program_id' => $program->id, 'code' => 'BSN-2025', 'name' => 'BSN 2025', 'starting_year' => 2025, 'expected_graduation_year' => 2029, 'status' => 'active']);
        $term = AcademicTerm::create(['program_id' => $program->id, 'academic_session_id' => $session->id, 'semester_number' => 1, 'status' => 'active']);
        $subject = Subject::create(['code' => 'ANAT-101', 'name' => 'Anatomy I', 'credit_hours' => 3, 'status' => 'active']);
        $offering = CourseOffering::create(['offering_code' => 'ANAT-A', 'academic_term_id' => $term->id, 'subject_id' => $subject->id, 'cohort_id' => $cohort->id, 'section' => 'A', 'status' => 'active']);

        $student = Student::create([
            'user_id' => $studentUser->id,
            'program_id' => $program->id,
            'cohort_id' => $cohort->id,
            'academic_status' => 'active',
        ]);

        ParentStudentLink::create([
            'parent_user_id' => $parentUser->id,
            'student_id' => $student->id,
            'relationship' => 'Father',
            'status' => 'approved',
            'approved_at' => now(),
        ]);

        $attSession = AttendanceSession::create([
            'course_offering_id' => $offering->id,
            'cohort_id' => $cohort->id,
            'title' => 'Lecture 1',
            'session_type' => 'lecture',
            'attendance_date' => today(),
            'starts_at' => '09:00:00',
            'ends_at' => '10:00:00',
            'late_after_minutes' => 15,
            'status' => 'open',
            'created_by' => $studentUser->id,
        ]);
        AttendanceRecord::create([
            'attendance_session_id' => $attSession->id,
            'student_id' => $student->id,
            'status' => 'present',
            'method' => 'manual',
        ]);

        $dash = $this->actingAs($parentUser, 'tenant')
            ->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->get('http://demo.localhost:8000/dashboard');
        $dash->assertOk()->assertSee('Child results, attendance & fees');

        $portal = $this->actingAs($parentUser, 'tenant')
            ->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->get('http://demo.localhost:8000/parent/results');
        $portal->assertOk()
            ->assertSee('Ayesha Khattak')
            ->assertSee('100%')
            ->assertSee('Outstanding Fee Balance');
    }
}
