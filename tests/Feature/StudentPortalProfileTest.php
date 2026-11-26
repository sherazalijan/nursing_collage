<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\AcademicTerm;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\ClinicalRotation;
use App\Models\Cohort;
use App\Models\College;
use App\Models\CollegeDomain;
use App\Models\CourseOffering;
use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\FeeRefund;
use App\Models\FeeStructure;
use App\Models\HospitalSite;
use App\Models\HospitalWard;
use App\Models\Program;
use App\Models\Role;
use App\Models\Student;
use App\Models\StudentFeeAssignment;
use App\Models\StudentStatusHistory;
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

class StudentPortalProfileTest extends TestCase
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
        $this->centralDbPath = "{$dir}/central_profile_{$token}.sqlite";
        $this->tenantDbPath = "{$dir}/tenant_profile_{$token}.sqlite";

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

    public function test_student_profile_displays_attendance_finance_rotations_disciplinary_notes_and_progression_history(): void
    {
        $college = $this->createCollege('Nursing College', 'nursing', 'nursing.test', $this->tenantDbPath);
        $this->connectTenant($this->tenantDbPath);

        $admin = $this->createTenantUser('College Admin', 'admin1', 'college_admin', 'admin@college.test');
        $studentUser = $this->createTenantUser('Ayesha Khan', 'ayesha1', 'student', 'ayesha@college.test');
        $teacherUser = $this->createTenantUser('Teacher One', 'teacher1', 'teacher', 'teacher@college.test');

        $program = Program::create([
            'code' => 'BSN',
            'name' => 'BS Nursing',
            'duration_semesters' => 8,
            'status' => 'active',
        ]);
        $session = AcademicSession::create([
            'name' => '2026',
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-12-31',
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
            'status' => 'active',
        ]);
        $subject = Subject::create([
            'code' => 'NSG201',
            'name' => 'Pediatric Nursing',
            'credit_hours' => 3,
            'status' => 'active',
        ]);
        $offering = CourseOffering::create([
            'offering_code' => 'NSG201-A',
            'academic_term_id' => $term->id,
            'subject_id' => $subject->id,
            'cohort_id' => $cohort->id,
            'section' => 'A',
            'status' => 'active',
        ]);

        $student = Student::create([
            'user_id' => $studentUser->id,
            'program_id' => $program->id,
            'cohort_id' => $cohort->id,
            'admission_number' => 'ADM-2026-009',
            'academic_status' => 'active',
            'disciplinary_notes' => 'Late submission warning issued in orientation week.',
        ]);

        // 4 attendance records: 2 present, 1 late, 1 absent => 3 / 4 = 75.0%
        $statuses = ['present', 'present', 'late', 'absent'];
        foreach ($statuses as $index => $status) {
            $attendanceSession = AttendanceSession::create([
                'course_offering_id' => $offering->id,
                'cohort_id' => $cohort->id,
                'title' => 'Lecture '.($index + 1),
                'session_type' => 'lecture',
                'attendance_date' => now()->subDays($index)->toDateString(),
                'starts_at' => '09:00:00',
                'ends_at' => '10:00:00',
                'late_after_minutes' => 15,
                'status' => 'closed',
                'created_by' => $admin->id,
            ]);

            AttendanceRecord::create([
                'attendance_session_id' => $attendanceSession->id,
                'student_id' => $student->id,
                'status' => $status,
                'method' => 'manual',
                'recorded_by' => $admin->id,
            ]);
        }

        // Finance: 15,000.00 billed, 10,000.00 gross posted - 1,500.00 approved refund = 8,500.00 paid, 6,500.00 outstanding
        $feeStructure = FeeStructure::create([
            'program_id' => $program->id,
            'cohort_id' => $cohort->id,
            'academic_session_id' => $session->id,
            'code' => 'FS-BSN-1',
            'name' => 'BSN Semester 1 Fee',
            'status' => 'active',
        ]);
        $assignment = StudentFeeAssignment::create([
            'student_id' => $student->id,
            'fee_structure_id' => $feeStructure->id,
            'academic_session_id' => $session->id,
            'assigned_by' => $admin->id,
            'status' => 'active',
        ]);
        $invoiceOne = FeeInvoice::create([
            'student_fee_assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'invoice_number' => 'INV-2026-001',
            'issue_date' => '2026-02-01',
            'due_date' => '2026-02-15',
            'subtotal' => 10000,
            'discount_amount' => 0,
            'fine_amount' => 0,
            'total_amount' => 10000,
            'status' => 'partial',
            'created_by' => $admin->id,
        ]);
        $invoiceTwo = FeeInvoice::create([
            'student_fee_assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'invoice_number' => 'INV-2026-002',
            'issue_date' => '2026-03-01',
            'due_date' => '2026-03-15',
            'subtotal' => 5000,
            'discount_amount' => 0,
            'fine_amount' => 0,
            'total_amount' => 5000,
            'status' => 'partial',
            'created_by' => $admin->id,
        ]);
        $paymentOne = FeePayment::create([
            'fee_invoice_id' => $invoiceOne->id,
            'receipt_number' => 'RCPT-001',
            'amount' => 8000,
            'payment_method' => 'bank_transfer',
            'received_by' => $admin->id,
            'received_at' => now(),
            'status' => 'posted',
        ]);
        FeePayment::create([
            'fee_invoice_id' => $invoiceTwo->id,
            'receipt_number' => 'RCPT-002',
            'amount' => 2000,
            'payment_method' => 'cash',
            'received_by' => $admin->id,
            'received_at' => now(),
            'status' => 'posted',
        ]);
        FeeRefund::create([
            'fee_payment_id' => $paymentOne->id,
            'amount' => 1500,
            'reason' => 'Excess deposit adjustment',
            'status' => 'approved',
            'requested_by' => $admin->id,
            'approved_by' => $admin->id,
            'processed_at' => now(),
        ]);
        // Pending refund must not reduce paid total.
        FeeRefund::create([
            'fee_payment_id' => $paymentOne->id,
            'amount' => 500,
            'reason' => 'Pending review',
            'status' => 'pending',
            'requested_by' => $admin->id,
        ]);

        // Clinical rotation record
        $site = HospitalSite::create([
            'code' => 'CTH',
            'name' => 'City Teaching Hospital',
            'status' => 'active',
        ]);
        $ward = HospitalWard::create([
            'hospital_site_id' => $site->id,
            'code' => 'PED-1',
            'name' => 'Pediatric Ward',
            'capacity' => 15,
            'status' => 'active',
        ]);
        $rotation = ClinicalRotation::create([
            'code' => 'ROT-PED-01',
            'course_offering_id' => $offering->id,
            'cohort_id' => $cohort->id,
            'hospital_site_id' => $site->id,
            'hospital_ward_id' => $ward->id,
            'starts_on' => '2026-10-01',
            'ends_on' => '2026-10-31',
            'max_students' => 10,
            'required_hours' => 120,
            'status' => 'active',
        ]);
        $rotation->students()->attach($student->id, [
            'assigned_at' => now(),
            'status' => 'active',
        ]);

        // Academic progression history
        StudentStatusHistory::create([
            'student_id' => $student->id,
            'from_status' => 'deferred',
            'to_status' => 'active',
            'reason' => 'Resumed after medical leave',
            'changed_by' => $admin->id,
            'changed_at' => '2026-09-15 10:30:00',
        ]);

        $authSession = ['tenant_uuid' => $college->tenant_uuid];

        // Non-student cannot access student profile.
        $this->withSession($authSession)->actingAs($teacherUser, 'tenant')
            ->get('http://nursing.test/my/profile')
            ->assertStatus(403);

        // Student sees all profile sections cleanly.
        $response = $this->withSession($authSession)->actingAs($studentUser, 'tenant')
            ->get('http://nursing.test/my/profile');

        $response->assertOk()
            ->assertViewHas('attendanceSummary', [
                'total' => 4,
                'present' => 3,
                'rate' => 75.0,
            ])
            ->assertViewHas('financeSummary', [
                'billed' => 15000.0,
                'paid' => 8500.0,
                'outstanding' => 6500.0,
                'invoice_count' => 2,
            ])
            ->assertSee('Attendance Summary')
            ->assertSee('75.0%')
            ->assertSee('Finance Summary')
            ->assertSee('PKR 15,000.00')
            ->assertSee('PKR 8,500.00')
            ->assertSee('PKR 6,500.00')
            ->assertSee('Clinical Rotation Records')
            ->assertSee('Pediatric Nursing')
            ->assertSee('ROT-PED-01')
            ->assertSee('City Teaching Hospital')
            ->assertSee('Pediatric Ward')
            ->assertSee('01 Oct 2026')
            ->assertSee('31 Oct 2026')
            ->assertSee('Academic Progression History')
            ->assertSee('15 Sep 2026 10:30')
            ->assertSee('Resumed after medical leave')
            ->assertSee('College Admin')
            ->assertSee('Disciplinary Notes')
            ->assertSee('Late submission warning issued in orientation week.')
            ->assertDontSee('name="disciplinary_notes"', false);
    }

    public function test_student_profile_handles_empty_records_gracefully(): void
    {
        $college = $this->createCollege('Nursing College', 'nursing', 'nursing.test', $this->tenantDbPath);
        $this->connectTenant($this->tenantDbPath);

        $studentUser = $this->createTenantUser('Bilal Raza', 'bilal1', 'student', 'bilal@college.test');

        Student::create([
            'user_id' => $studentUser->id,
            'academic_status' => 'active',
        ]);

        $response = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($studentUser, 'tenant')
            ->get('http://nursing.test/my/profile');

        $response->assertOk()
            ->assertViewHas('attendanceSummary', [
                'total' => 0,
                'present' => 0,
                'rate' => null,
            ])
            ->assertViewHas('financeSummary', [
                'billed' => 0.0,
                'paid' => 0.0,
                'outstanding' => 0.0,
                'invoice_count' => 0,
            ])
            ->assertSee('No clinical rotation records assigned.')
            ->assertSee('No academic status changes recorded.')
            ->assertSee('No disciplinary notes recorded.')
            ->assertSee('No documents on file.');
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
