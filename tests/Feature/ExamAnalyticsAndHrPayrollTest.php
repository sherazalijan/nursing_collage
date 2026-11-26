<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\AcademicTerm;
use App\Models\AssessmentComponent;
use App\Models\AssessmentMark;
use App\Models\Cohort;
use App\Models\College;
use App\Models\CollegeDomain;
use App\Models\CourseOffering;
use App\Models\CourseResult;
use App\Models\Department;
use App\Models\LeaveType;
use App\Models\Program;
use App\Models\Role;
use App\Models\StaffAttendance;
use App\Models\StaffLeaveRequest;
use App\Models\StaffPayroll;
use App\Models\StaffProfile;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\TenantDatabase;
use App\Models\TenantUser;
use App\Services\Tenancy\TenantConnectionManager;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class ExamAnalyticsAndHrPayrollTest extends TestCase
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
        $this->centralDbPath = "{$dir}/ea_hr_central_{$token}.sqlite";
        $this->tenantDbPath = "{$dir}/ea_hr_tenant_{$token}.sqlite";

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

    public function test_examination_analytics_endpoint_computes_merit_subject_grades_and_missing_marks(): void
    {
        $college = $this->createCollege('Nursing College', 'nursing', 'nursing.test', $this->tenantDbPath);
        $this->connectTenant($this->tenantDbPath);

        $admin = $this->createTenantUser('College Admin', 'admin1', 'college_admin');
        $controller = $this->createTenantUser('Exam Controller', 'exam1', 'examination_controller');
        $principal = $this->createTenantUser('Principal User', 'principal1', 'principal');
        $teacher = $this->createTenantUser('Teacher User', 'teacher1', 'teacher');

        $program = Program::create(['code' => 'BSN', 'name' => 'BS Nursing', 'duration_semesters' => 8, 'status' => 'active']);
        $session = AcademicSession::create([
            'name' => '2026-2030',
            'starts_on' => '2026-01-01',
            'ends_on' => '2030-12-31',
            'status' => 'active',
            'is_current' => true,
        ]);
        $cohort = Cohort::create([
            'program_id' => $program->id,
            'code' => 'BSN-26',
            'name' => 'Batch 2026',
            'starting_year' => 2026,
            'status' => 'active',
        ]);
        $term = AcademicTerm::create([
            'program_id' => $program->id,
            'academic_session_id' => $session->id,
            'semester_number' => 1,
            'starts_on' => '2026-01-10',
            'ends_on' => '2026-06-30',
            'status' => 'active',
        ]);
        $anatomy = Subject::create(['code' => 'ANAT101', 'name' => 'Anatomy & Physiology', 'credit_hours' => 3, 'status' => 'active']);
        $pharma = Subject::create(['code' => 'PHARM102', 'name' => 'Pharmacology', 'credit_hours' => 3, 'status' => 'active']);

        $offeringAnatomy = CourseOffering::create([
            'offering_code' => 'ANAT101-A',
            'academic_term_id' => $term->id,
            'subject_id' => $anatomy->id,
            'cohort_id' => $cohort->id,
            'section' => 'A',
            'status' => 'active',
            'assessment_mode' => 'raw',
        ]);

        $offeringPharma = CourseOffering::create([
            'offering_code' => 'PHARM102-A',
            'academic_term_id' => $term->id,
            'subject_id' => $pharma->id,
            'cohort_id' => $cohort->id,
            'section' => 'A',
            'status' => 'active',
            'assessment_mode' => 'raw',
        ]);

        $midterm = AssessmentComponent::create([
            'course_offering_id' => $offeringAnatomy->id,
            'name' => 'Midterm',
            'component_type' => 'midterm',
            'max_marks' => 40,
            'sort_order' => 1,
        ]);
        $final = AssessmentComponent::create([
            'course_offering_id' => $offeringAnatomy->id,
            'name' => 'Final Exam',
            'component_type' => 'final',
            'max_marks' => 60,
            'sort_order' => 2,
        ]);

        $userAlice = $this->createTenantUser('Alice Topper', 'roll_alice', 'student');
        $userBob = $this->createTenantUser('Bob Partial', 'roll_bob', 'student');
        $userCara = $this->createTenantUser('Cara Missing', 'roll_cara', 'student');

        $alice = Student::create(['user_id' => $userAlice->id, 'program_id' => $program->id, 'cohort_id' => $cohort->id, 'academic_status' => 'active']);
        $bob = Student::create(['user_id' => $userBob->id, 'program_id' => $program->id, 'cohort_id' => $cohort->id, 'academic_status' => 'active']);
        $cara = Student::create(['user_id' => $userCara->id, 'program_id' => $program->id, 'cohort_id' => $cohort->id, 'academic_status' => 'active']);

        foreach ([$alice, $bob, $cara] as $student) {
            StudentEnrollment::create([
                'student_id' => $student->id,
                'academic_term_id' => $term->id,
                'enrolled_at' => '2026-01-15',
                'status' => 'enrolled',
            ]);
        }

        // Alice has marks in both components (38 + 56 = 94 / 100); Bob has only Midterm (22 / 40); Cara has none.
        AssessmentMark::create(['assessment_component_id' => $midterm->id, 'student_id' => $alice->id, 'marks_obtained' => 38]);
        AssessmentMark::create(['assessment_component_id' => $final->id, 'student_id' => $alice->id, 'marks_obtained' => 56]);
        AssessmentMark::create(['assessment_component_id' => $midterm->id, 'student_id' => $bob->id, 'marks_obtained' => 22]);

        // Approved/published official results for Alice (Pass A+) and Bob (Fail F in Pharmacology).
        CourseResult::create([
            'course_offering_id' => $offeringAnatomy->id,
            'student_id' => $alice->id,
            'total_marks' => 94,
            'total_possible' => 100,
            'percentage' => 94.00,
            'grade' => 'A+',
            'grade_points' => 4.00,
            'is_pass' => true,
            'status' => 'published',
        ]);
        CourseResult::create([
            'course_offering_id' => $offeringPharma->id,
            'student_id' => $bob->id,
            'total_marks' => 38,
            'total_possible' => 100,
            'percentage' => 38.00,
            'grade' => 'F',
            'grade_points' => 0.00,
            'is_pass' => false,
            'status' => 'approved',
        ]);

        $authSession = ['tenant_uuid' => $college->tenant_uuid];

        // Teacher cannot access the dedicated analytics endpoint.
        $this->withSession($authSession)->actingAs($teacher, 'tenant')
            ->get('http://nursing.test/admin/examinations/analytics')
            ->assertStatus(403);

        // Examination Controller, Principal, and Admin can access analytics.
        foreach ([$admin, $controller, $principal] as $authorizedUser) {
            $response = $this->withSession($authSession)->actingAs($authorizedUser, 'tenant')
                ->get('http://nursing.test/admin/examinations/analytics')
                ->assertOk()
                ->assertViewIs('admin.examinations.analytics')
                ->assertSee('Alice Topper')
                ->assertSee('Anatomy &amp; Physiology', false)
                ->assertSee('Pharmacology')
                ->assertSee('A+')
                ->assertSee('Bob Partial')
                ->assertSee('Cara Missing')
                ->assertSee('Partial marks')
                ->assertSee('No marks entered');

            $analytics = $response->viewData('examAnalytics');

            // Official pass/fail and grade distribution counts
            $this->assertSame(2, $analytics['total']);
            $this->assertSame(1, $analytics['pass']);
            $this->assertSame(1, $analytics['fail']);
            $this->assertSame(2, $analytics['grade_distribution']->count());

            // Component top students ranked by total marks across all components
            $this->assertSame($alice->id, $analytics['component_top_students']->first()['student']->id);
            $this->assertEquals(94.0, $analytics['component_top_students']->first()['total_marks']);

            // Missing marks detection: Bob missing Final Exam (1), Cara missing Midterm & Final Exam (2) -> total 3 missing entries
            $this->assertSame(3, $analytics['missing_marks_count']);
            $missingByStudentId = $analytics['missing_marks']->keyBy(fn ($row) => $row['student']->id);
            $this->assertFalse($missingByStudentId->has($alice->id));
            $this->assertSame(['Final Exam'], $missingByStudentId->get($bob->id)['missing_components']);
            $this->assertSame(['Midterm', 'Final Exam'], $missingByStudentId->get($cara->id)['missing_components']);
        }

        // Search filter works cleanly on SQLite (no Postgres-only ilike failure).
        $filtered = $this->withSession($authSession)->actingAs($admin, 'tenant')
            ->get('http://nursing.test/admin/examinations/analytics?search=Cara')
            ->assertOk();

        $this->assertSame(2, $filtered->viewData('examAnalytics')['missing_marks_count']);
        $this->assertSame(0, $filtered->viewData('examAnalytics')['total']);
    }

    public function test_hr_payroll_processing_attendance_deductions_and_payslip_pdf(): void
    {
        $college = $this->createCollege('Nursing College', 'nursing', 'nursing.test', $this->tenantDbPath);
        $this->connectTenant($this->tenantDbPath);

        $hrUser = $this->createTenantUser('HR Manager', 'hr1', 'hr');
        $teacherUser = $this->createTenantUser('Senior Lecturer', 'lec1', 'teacher');
        $otherTeacher = $this->createTenantUser('Clinical Instructor', 'lec2', 'clinical_instructor');
        $department = Department::create(['code' => 'NSG', 'name' => 'Nursing Sciences', 'status' => 'active']);

        $authSession = ['tenant_uuid' => $college->tenant_uuid];

        // Non-HR users cannot access payroll.
        $this->withSession($authSession)->actingAs($teacherUser, 'tenant')
            ->get('http://nursing.test/admin/hr/payroll')
            ->assertStatus(403);

        // Create staff profile with salary structure via HR endpoint.
        $this->withSession($authSession)->actingAs($hrUser, 'tenant')
            ->post('http://nursing.test/admin/hr/profiles', [
                'user_id' => $teacherUser->id,
                'department_id' => $department->id,
                'employee_number' => 'EMP-1001',
                'designation' => 'Senior Lecturer',
                'employment_type' => 'full_time',
                'basic_salary' => 60000,
                'allowances' => 10000,
                'deductions' => 2000,
            ])
            ->assertRedirect();

        $this->connectTenant($this->tenantDbPath);
        $staffA = StaffProfile::where('employee_number', 'EMP-1001')->firstOrFail();

        $staffB = StaffProfile::create([
            'user_id' => $otherTeacher->id,
            'department_id' => $department->id,
            'employee_number' => 'EMP-1002',
            'designation' => 'Clinical Instructor',
            'employment_type' => 'full_time',
            'basic_salary' => 45000,
            'allowances' => 5000,
            'deductions' => 0,
            'status' => 'active',
        ]);

        // Record November 2026 (30 days) attendance & unpaid leave for Staff A:
        // 1 absent day + 1 half day + 2 approved unpaid leave days = 3.5 deductible days.
        // Daily rate = 60000 / 30 = 2000 -> attendance deduction = 3.5 * 2000 = 7000.
        // Plus 1 paid Annual Leave (should NOT be deducted).
        StaffAttendance::create([
            'staff_profile_id' => $staffA->id,
            'attendance_date' => '2026-11-05',
            'shift' => 'day',
            'status' => 'absent',
        ]);
        StaffAttendance::create([
            'staff_profile_id' => $staffA->id,
            'attendance_date' => '2026-11-06',
            'shift' => 'day',
            'status' => 'half_day',
        ]);

        $unpaidLeaveType = LeaveType::where('is_paid', false)->firstOrFail();
        $paidLeaveType = LeaveType::where('is_paid', true)->firstOrFail();

        StaffLeaveRequest::create([
            'staff_profile_id' => $staffA->id,
            'leave_type_id' => $unpaidLeaveType->id,
            'from_date' => '2026-11-10',
            'to_date' => '2026-11-11',
            'days' => 2,
            'reason' => 'Personal unpaid leave',
            'status' => 'approved',
        ]);
        StaffLeaveRequest::create([
            'staff_profile_id' => $staffA->id,
            'leave_type_id' => $paidLeaveType->id,
            'from_date' => '2026-11-15',
            'to_date' => '2026-11-15',
            'days' => 1,
            'reason' => 'Annual paid leave',
            'status' => 'approved',
        ]);

        // View payroll dashboard.
        $this->withSession($authSession)->actingAs($hrUser, 'tenant')
            ->get('http://nursing.test/admin/hr/payroll?month=2026-11')
            ->assertOk()
            ->assertViewIs('admin.hr.payroll')
            ->assertSee('Senior Lecturer')
            ->assertSee('EMP-1001');

        // Process November 2026 payroll for all active staff.
        $this->withSession($authSession)->actingAs($hrUser, 'tenant')
            ->post('http://nursing.test/admin/hr/payroll/process', [
                'month' => '2026-11',
                'notes' => 'November monthly cycle',
            ])
            ->assertRedirect('http://nursing.test/admin/hr/payroll?month=2026-11');

        $this->connectTenant($this->tenantDbPath);
        $payrollA = StaffPayroll::where('staff_profile_id', $staffA->id)
            ->where('payroll_month', '2026-11')
            ->firstOrFail();

        $this->assertEquals(60000.00, (float) $payrollA->basic_salary);
        $this->assertEquals(10000.00, (float) $payrollA->allowances);
        $this->assertEquals(70000.00, (float) $payrollA->gross_salary);
        $this->assertEquals(1.0, (float) $payrollA->absent_days);
        $this->assertEquals(1.0, (float) $payrollA->half_days);
        $this->assertEquals(2.0, (float) $payrollA->unpaid_leave_days);
        $this->assertEquals(7000.00, (float) $payrollA->attendance_deduction);
        $this->assertEquals(2000.00, (float) $payrollA->other_deductions);
        $this->assertEquals(9000.00, (float) $payrollA->total_deductions);
        $this->assertEquals(61000.00, (float) $payrollA->net_salary);
        $this->assertSame('processed', $payrollA->status);

        $payrollB = StaffPayroll::where('staff_profile_id', $staffB->id)
            ->where('payroll_month', '2026-11')
            ->firstOrFail();
        $this->assertEquals(50000.00, (float) $payrollB->net_salary);

        // Mark Staff A payroll as paid and verify re-processing leaves paid record immutable.
        $this->withSession($authSession)->actingAs($hrUser, 'tenant')
            ->post("http://nursing.test/admin/hr/payroll/{$payrollA->id}/paid")
            ->assertRedirect('http://nursing.test/admin/hr/payroll?month=2026-11');

        $this->connectTenant($this->tenantDbPath);
        $this->assertSame('paid', $payrollA->fresh()->status);

        $this->withSession($authSession)->actingAs($hrUser, 'tenant')
            ->post('http://nursing.test/admin/hr/payroll/process', [
                'month' => '2026-11',
                'salaries' => [
                    $staffA->id => ['basic_salary' => 99999, 'allowances' => 0, 'deductions' => 0],
                ],
            ])
            ->assertRedirect();

        $this->connectTenant($this->tenantDbPath);
        $this->assertEquals(61000.00, (float) $payrollA->fresh()->net_salary);

        // Generate and download PDF payslip.
        $pdfResponse = $this->withSession($authSession)->actingAs($hrUser, 'tenant')
            ->get("http://nursing.test/admin/hr/payroll/payslip/{$staffA->id}/2026-11")
            ->assertOk();

        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());

        // Invalid month format returns 422; unknown staff returns 404.
        $this->withSession($authSession)->actingAs($hrUser, 'tenant')
            ->get("http://nursing.test/admin/hr/payroll/payslip/{$staffA->id}/invalid")
            ->assertStatus(422);

        $this->withSession($authSession)->actingAs($hrUser, 'tenant')
            ->get('http://nursing.test/admin/hr/payroll/payslip/99999/2026-11')
            ->assertStatus(404);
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
