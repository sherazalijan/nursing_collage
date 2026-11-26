<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\AcademicTerm;
use App\Models\AttendanceSession;
use App\Models\Cohort;
use App\Models\College;
use App\Models\CollegeDomain;
use App\Models\CourseOffering;
use App\Models\CourseResult;
use App\Models\Department;
use App\Models\Program;
use App\Models\Role;
use App\Models\Student;
use App\Models\StudentAcademicTransition;
use App\Models\StudentDocument;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\TenantDatabase;
use App\Models\TenantUser;
use App\Services\Tenancy\TenantConnectionManager;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PhaseOneStabilizationTest extends TestCase
{
    private string $centralDbPath;

    private string $tenantADbPath;

    private string $tenantBDbPath;

    protected function setUp(): void
    {
        parent::setUp();

        $dir = storage_path('framework/testing');
        if (! is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $token = Str::random(8);
        $this->centralDbPath = "{$dir}/central_{$token}.sqlite";
        $this->tenantADbPath = "{$dir}/tenant_a_{$token}.sqlite";
        $this->tenantBDbPath = "{$dir}/tenant_b_{$token}.sqlite";

        touch($this->centralDbPath);
        touch($this->tenantADbPath);
        touch($this->tenantBDbPath);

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
            'database' => $this->tenantADbPath,
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);

        // Use a SQLite-compatible connection manager so ResolveTenant runs end-to-end.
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

        foreach ([$this->tenantADbPath, $this->tenantBDbPath] as $path) {
            Config::set('database.connections.tenant.database', $path);
            DB::purge('tenant');
            Artisan::call('migrate', [
                '--database' => 'tenant',
                '--path' => 'database/migrations/tenant',
                '--force' => true,
            ]);
        }
    }

    protected function tearDown(): void
    {
        DB::purge('central');
        DB::purge('tenant');

        foreach ([$this->centralDbPath, $this->tenantADbPath, $this->tenantBDbPath] as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }

        parent::tearDown();
    }

    public function test_tenant_resolution_and_cross_tenant_session_isolation(): void
    {
        $collegeA = $this->createCollege('College A', 'college-a', 'a.college.test', $this->tenantADbPath);
        $collegeB = $this->createCollege('College B', 'college-b', 'b.college.test', $this->tenantBDbPath);

        // Unknown host returns 404.
        $this->get('http://unknown.college.test/login')->assertStatus(404);

        // Suspended college returns 403.
        $collegeB->update(['status' => 'suspended']);
        $this->get('http://b.college.test/login')->assertStatus(403);
        $collegeB->update(['status' => 'active']);

        // Create an active admin in College A and verify login + tenant isolation against College B.
        $this->connectTenant($this->tenantADbPath);
        $adminA = $this->createTenantUser('Admin A', 'admin_a', 'college_admin');

        $this->get('http://a.college.test/login')
            ->assertOk()
            ->assertSee('College A');

        $this->withSession([
            'tenant_uuid' => $collegeA->tenant_uuid,
        ])->actingAs($adminA, 'tenant')
            ->get('http://a.college.test/admin/academics/lifecycle')
            ->assertOk();

        $this->withSession([
            'tenant_uuid' => $collegeA->tenant_uuid,
        ])->actingAs($adminA, 'tenant')
            ->get('http://b.college.test/admin/academics/lifecycle')
            ->assertRedirect(route('tenant.login'));
    }

    public function test_academic_lifecycle_preview_promote_transfer_and_class_offerings(): void
    {
        $college = $this->createCollege('Nursing College', 'nursing', 'nursing.test', $this->tenantADbPath);
        $this->connectTenant($this->tenantADbPath);

        $admin = $this->createTenantUser('College Admin', 'admin1', 'college_admin');
        $studentUser = $this->createTenantUser('Student One', 'std001', 'student');

        $department = Department::create([
            'code' => 'NSG',
            'name' => 'Nursing',
            'status' => 'active',
        ]);
        $program = Program::create([
            'department_id' => $department->id,
            'code' => 'BSN',
            'name' => 'BS Nursing',
            'duration_semesters' => 8,
            'status' => 'active',
        ]);
        $session = AcademicSession::create([
            'name' => '2026-2027',
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-12-31',
            'status' => 'active',
            'is_current' => true,
        ]);
        $cohort1 = Cohort::create([
            'program_id' => $program->id,
            'code' => 'BSN-2026',
            'name' => 'Batch 2026',
            'starting_year' => 2026,
            'status' => 'active',
        ]);
        $cohort2 = Cohort::create([
            'program_id' => $program->id,
            'code' => 'BSN-2026-B',
            'name' => 'Batch 2026 B',
            'starting_year' => 2026,
            'status' => 'active',
        ]);
        $term1 = AcademicTerm::create([
            'program_id' => $program->id,
            'academic_session_id' => $session->id,
            'semester_number' => 1,
            'status' => 'active',
        ]);
        $term2 = AcademicTerm::create([
            'program_id' => $program->id,
            'academic_session_id' => $session->id,
            'semester_number' => 2,
            'status' => 'planned',
        ]);
        $subject = Subject::create([
            'code' => 'ANAT101',
            'name' => 'Anatomy I',
            'credit_hours' => 3,
            'status' => 'active',
        ]);
        $offering = CourseOffering::create([
            'offering_code' => 'ANAT101-S1',
            'academic_term_id' => $term1->id,
            'subject_id' => $subject->id,
            'cohort_id' => $cohort1->id,
            'section' => 'A',
            'capacity' => 50,
            'status' => 'active',
        ]);

        $student = Student::create([
            'user_id' => $studentUser->id,
            'program_id' => $program->id,
            'cohort_id' => $cohort1->id,
            'admission_number' => 'ADM-001',
            'academic_status' => 'active',
        ]);

        StudentEnrollment::create([
            'student_id' => $student->id,
            'academic_term_id' => $term1->id,
            'enrolled_at' => '2026-01-10',
            'status' => 'enrolled',
        ]);

        CourseResult::create([
            'course_offering_id' => $offering->id,
            'student_id' => $student->id,
            'total_marks' => 85,
            'total_possible' => 100,
            'percentage' => 85,
            'grade' => 'A',
            'grade_points' => 4.0,
            'is_pass' => true,
            'status' => 'published',
        ]);

        $classId = DB::connection('tenant')->table('academic_classes')->insertGetId([
            'class_code' => 'BSN-S1-A',
            'name' => 'BSN Sem 1 A',
            'program_id' => $program->id,
            'academic_term_id' => $term1->id,
            'cohort_id' => $cohort1->id,
            'section' => 'A',
            'capacity' => 40,
            'status' => 'active',
            'created_by' => $admin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $authSession = ['tenant_uuid' => $college->tenant_uuid];

        // 1. AcademicClassController returns st.id (not users.id) and Class Subjects/Attendance render without layouts.app error.
        $this->withSession($authSession)->actingAs($admin, 'tenant')
            ->get("http://nursing.test/admin/academics/classes?class_id={$classId}")
            ->assertOk()
            ->assertViewHas('availableStudents', fn ($list) => (int) $list->first()->id === (int) $student->id);

        $this->withSession($authSession)->actingAs($admin, 'tenant')
            ->get("http://nursing.test/admin/academics/classes/{$classId}/subjects")
            ->assertOk()
            ->assertSee('Anatomy I');

        $this->withSession($authSession)->actingAs($admin, 'tenant')
            ->post("http://nursing.test/admin/academics/classes/{$classId}/subjects", [
                'course_offering_id' => $offering->id,
            ])
            ->assertRedirect();

        $this->assertSame(
            $admin->id,
            (int) DB::connection('tenant')->table('academic_class_offerings')->value('assigned_by')
        );

        $this->withSession($authSession)->actingAs($admin, 'tenant')
            ->get("http://nursing.test/admin/academics/classes/{$classId}/attendance")
            ->assertOk()
            ->assertSee('Class Attendance');

        // 2. Lifecycle index search (previously failed on missing student_number column and missing transition connection).
        $this->withSession($authSession)->actingAs($admin, 'tenant')
            ->get('http://nursing.test/admin/academics/lifecycle?search=ADM-001')
            ->assertOk()
            ->assertSee('Student One');

        // 3. Promotion preview route works & reports student eligible.
        $this->withSession($authSession)->actingAs($admin, 'tenant')
            ->post('http://nursing.test/admin/academics/lifecycle/preview', [
                'student_ids' => [$student->id],
                'target_term_id' => $term2->id,
            ])
            ->assertOk()
            ->assertSee('Eligible');

        // 4. Promotion executes on tenant connection and records tenant approved_by.
        $this->withSession($authSession)->actingAs($admin, 'tenant')
            ->post('http://nursing.test/admin/academics/lifecycle/promote', [
                'student_ids' => [$student->id],
                'target_term_id' => $term2->id,
                'effective_on' => '2026-06-01',
                'reason' => 'Passed semester 1',
            ])
            ->assertRedirect(route('tenant.admin.academics.lifecycle'));

        $this->connectTenant($this->tenantADbPath);
        $transition = StudentAcademicTransition::query()->first();
        $this->assertNotNull($transition);
        $this->assertSame('tenant', $transition->getConnectionName());
        $this->assertSame($admin->id, (int) $transition->approved_by);
        $this->assertSame('semester_promotion', $transition->transition_type);

        // 5. Cohort transfer executes cleanly on tenant connection.
        $this->withSession($authSession)->actingAs($admin, 'tenant')
            ->post('http://nursing.test/admin/academics/lifecycle/transfer', [
                'student_ids' => [$student->id],
                'target_cohort_id' => $cohort2->id,
                'effective_on' => '2026-06-05',
                'reason' => 'Schedule transfer',
            ])
            ->assertRedirect(route('tenant.admin.academics.lifecycle'));

        $this->connectTenant($this->tenantADbPath);
        $this->assertSame($cohort2->id, (int) Student::findOrFail($student->id)->cohort_id);
    }

    public function test_student_profile_document_upload_qr_class_check_and_role_access(): void
    {
        Storage::fake('local');

        $college = $this->createCollege('Nursing College', 'nursing', 'nursing.test', $this->tenantADbPath);
        $this->connectTenant($this->tenantADbPath);

        $admin = $this->createTenantUser('College Admin', 'admin1', 'college_admin', 'admin@college.test');
        $otherUser = $this->createTenantUser('Other User', 'other1', 'teacher', 'taken@college.test');
        $teacher = $this->createTenantUser('Teacher One', 'teacher1', 'teacher', 'teacher@college.test');
        $coordinator = $this->createTenantUser('Coordinator One', 'coord1', 'hospital_coordinator', 'coord@college.test');
        $studentUserA = $this->createTenantUser('Student A', 'stda', 'student', 'stda@college.test');
        $studentUserB = $this->createTenantUser('Student B', 'stdb', 'student', 'stdb@college.test');

        $program = Program::create(['code' => 'BSN', 'name' => 'BS Nursing', 'duration_semesters' => 8, 'status' => 'active']);
        $session = AcademicSession::create(['name' => '2026', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'status' => 'active', 'is_current' => true]);
        $cohort = Cohort::create(['program_id' => $program->id, 'code' => 'C1', 'name' => 'Cohort 1', 'starting_year' => 2026, 'status' => 'active']);
        $term = AcademicTerm::create(['program_id' => $program->id, 'academic_session_id' => $session->id, 'semester_number' => 1, 'status' => 'active']);
        $subject = Subject::create(['code' => 'NSG101', 'name' => 'Fundamentals', 'credit_hours' => 3, 'status' => 'active']);
        $offering = CourseOffering::create([
            'offering_code' => 'NSG101-A',
            'academic_term_id' => $term->id,
            'subject_id' => $subject->id,
            'cohort_id' => $cohort->id,
            'section' => 'A',
            'status' => 'active',
        ]);

        $studentA = Student::create(['user_id' => $studentUserA->id, 'program_id' => $program->id, 'cohort_id' => $cohort->id, 'academic_status' => 'active']);
        $studentB = Student::create(['user_id' => $studentUserB->id, 'program_id' => $program->id, 'cohort_id' => $cohort->id, 'academic_status' => 'active']);

        StudentEnrollment::create(['student_id' => $studentA->id, 'academic_term_id' => $term->id, 'status' => 'enrolled']);
        StudentEnrollment::create(['student_id' => $studentB->id, 'academic_term_id' => $term->id, 'status' => 'enrolled']);

        $classId = DB::connection('tenant')->table('academic_classes')->insertGetId([
            'class_code' => 'BSN-A',
            'name' => 'Section A',
            'program_id' => $program->id,
            'academic_term_id' => $term->id,
            'cohort_id' => $cohort->id,
            'section' => 'A',
            'capacity' => 30,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Only Student A belongs to Section A; Student B is in the same cohort/term but NOT in Section A.
        DB::connection('tenant')->table('academic_class_memberships')->insert([
            'academic_class_id' => $classId,
            'student_id' => $studentA->id,
            'joined_on' => now()->toDateString(),
            'status' => 'active',
            'added_by' => $admin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $qrToken = Str::random(64);
        $attendanceSession = AttendanceSession::create([
            'course_offering_id' => $offering->id,
            'cohort_id' => $cohort->id,
            'academic_class_id' => $classId,
            'created_by' => $admin->id,
            'title' => 'Section A Lecture',
            'session_type' => 'lecture',
            'attendance_date' => now()->toDateString(),
            'starts_at' => '09:00:00',
            'ends_at' => '10:00:00',
            'late_after_minutes' => 15,
            'status' => 'open',
            'qr_token_hash' => hash('sha256', $qrToken),
            'qr_expires_at' => now()->addMinutes(5),
        ]);

        $authSession = ['tenant_uuid' => $college->tenant_uuid];

        // Student profile update validates email uniqueness cleanly instead of crashing with DB unique violation.
        $this->withSession($authSession)->actingAs($admin, 'tenant')
            ->put("http://nursing.test/admin/students/{$studentA->id}", [
                'name' => 'Student A Updated',
                'email' => $otherUser->email,
                'academic_status' => 'active',
            ])
            ->assertSessionHasErrors('email');

        // Document upload records tenant user id as uploaded_by.
        $this->withSession($authSession)->actingAs($admin, 'tenant')
            ->post("http://nursing.test/admin/students/{$studentA->id}/documents", [
                'document_type' => 'transcript',
                'document' => UploadedFile::fake()->create('transcript.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect();

        $this->connectTenant($this->tenantADbPath);
        $this->assertSame($admin->id, (int) StudentDocument::query()->first()->uploaded_by);

        // QR scan respects academic_class_id membership.
        $this->withSession($authSession)->actingAs($studentUserB, 'tenant')
            ->get("http://nursing.test/attendance/scan/{$attendanceSession->id}/{$qrToken}")
            ->assertStatus(403);

        $this->withSession($authSession)->actingAs($studentUserA, 'tenant')
            ->get("http://nursing.test/attendance/scan/{$attendanceSession->id}/{$qrToken}")
            ->assertOk();

        // Teacher can view scoped examinations index, but cannot mutate grading rules.
        $this->withSession($authSession)->actingAs($teacher, 'tenant')
            ->get('http://nursing.test/admin/examinations')
            ->assertOk();

        $this->withSession($authSession)->actingAs($teacher, 'tenant')
            ->post('http://nursing.test/admin/examinations/grading-rules', [
                'grade' => 'A',
                'min_percentage' => 80,
                'max_percentage' => 100,
            ])
            ->assertStatus(403);

        // Hospital coordinator can access clinical management without 403.
        $this->withSession($authSession)->actingAs($coordinator, 'tenant')
            ->get('http://nursing.test/admin/clinical')
            ->assertOk();
    }

    public function test_read_only_mode_and_oversight_roles_with_shared_layout(): void
    {
        $college = $this->createCollege('Nursing College', 'nursing', 'nursing.test', $this->tenantADbPath);
        $this->connectTenant($this->tenantADbPath);

        $principal = $this->createTenantUser('Principal User', 'principal1', 'principal');
        $hod = $this->createTenantUser('HOD User', 'hod1', 'hod');
        $inspector = $this->createTenantUser('Inspector User', 'inspector1', 'inspector');

        $department = Department::create([
            'code' => 'NSG',
            'name' => 'Nursing',
            'head_user_id' => $hod->id,
            'status' => 'active',
        ]);

        $this->assertSame($hod->id, (int) $department->head->id);

        $authSession = ['tenant_uuid' => $college->tenant_uuid];

        foreach ([$principal, $hod, $inspector] as $oversightUser) {
            $this->withSession($authSession)->actingAs($oversightUser, 'tenant')
                ->get('http://nursing.test/dashboard')
                ->assertOk()
                ->assertSee('Academic reports')
                ->assertSee('Attendance analytics');

            $this->withSession($authSession)->actingAs($oversightUser, 'tenant')
                ->get('http://nursing.test/admin/academics/reports')
                ->assertOk();

            $this->withSession($authSession)->actingAs($oversightUser, 'tenant')
                ->get('http://nursing.test/admin/examinations')
                ->assertOk()
                ->assertDontSee('Add grading rule');

            $this->withSession($authSession)->actingAs($oversightUser, 'tenant')
                ->post('http://nursing.test/admin/academics/departments', [
                    'code' => 'NEW',
                    'name' => 'Blocked Dept',
                ])
                ->assertStatus(403);
        }

        // Switch college to read_only mode: GET succeeds with badge, POST writes are blocked, logout still works.
        $college->update(['status' => 'read_only']);

        $this->withSession($authSession)->actingAs($principal, 'tenant')
            ->get('http://nursing.test/dashboard')
            ->assertOk()
            ->assertSee('Read-only mode');

        $this->withSession($authSession)->actingAs($principal, 'tenant')
            ->post('http://nursing.test/staff/leave', [])
            ->assertStatus(403);

        $this->withSession($authSession)->actingAs($principal, 'tenant')
            ->post('http://nursing.test/logout')
            ->assertRedirect(route('tenant.login'));
    }

    private function createCollege(string $name, string $slug, string $hostname, string $dbPath): College
    {
        $uuid = (string) Str::uuid();

        $college = College::create([
            'tenant_uuid' => $uuid,
            'name' => $name,
            'slug' => $slug,
            'status' => 'active',
            'timezone' => 'Asia/Karachi',
            'locale' => 'en',
        ]);

        TenantDatabase::create([
            'college_id' => $college->id,
            'database_name' => $dbPath,
            'role_name' => 'role_'.$slug,
            'encrypted_credentials' => Crypt::encryptString(json_encode([
                'host' => '127.0.0.1',
                'port' => '5433',
                'database' => $dbPath,
                'username' => 'test',
                'password' => 'test',
            ], JSON_THROW_ON_ERROR)),
            'schema_version' => '1.0.0',
            'status' => 'ready',
        ]);

        CollegeDomain::create([
            'college_id' => $college->id,
            'hostname' => $hostname,
            'type' => 'custom',
            'is_primary' => true,
            'verified_at' => now(),
        ]);

        Config::set('database.connections.tenant.database', $dbPath);
        DB::purge('tenant');
        DB::connection('tenant')->table('tenant_meta')->insert([
            'id' => 1,
            'tenant_uuid' => $uuid,
            'college_name' => $name,
            'schema_version' => '1.0.0',
            'created_at' => now(),
        ]);

        return $college;
    }

    private function connectTenant(string $dbPath): void
    {
        Config::set('database.connections.tenant.database', $dbPath);
        DB::purge('tenant');
        DB::reconnect('tenant');
    }

    private function createTenantUser(string $name, string $username, string $roleSlug, ?string $email = null): TenantUser
    {
        $user = TenantUser::create([
            'public_id' => (string) Str::uuid(),
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'password' => Hash::make('Password12345'),
            'status' => 'active',
            'must_change_password' => false,
            'activated_at' => now(),
        ]);

        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();
        $user->roles()->attach($role->id);

        return $user;
    }
}
