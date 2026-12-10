<?php

namespace Tests\Feature;

use App\Models\AcademicClass;
use App\Models\AcademicClassMembership;
use App\Models\AcademicSession;
use App\Models\AcademicTerm;
use App\Models\AssessmentComponent;
use App\Models\AssessmentMark;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\BiometricPunchLog;
use App\Models\ClinicalRotation;
use App\Models\Cohort;
use App\Models\College;
use App\Models\CollegeDomain;
use App\Models\CourseOffering;
use App\Models\CourseResult;
use App\Models\Department;
use App\Models\FeeHead;
use App\Models\FeeInvoice;
use App\Models\FeeInvoiceAdjustment;
use App\Models\FeePayment;
use App\Models\FeeStructure;
use App\Models\FinanceChallanSetting;
use App\Models\HospitalSite;
use App\Models\HospitalWard;
use App\Models\Program;
use App\Models\Role;
use App\Models\Room;
use App\Models\StaffAttendance;
use App\Models\StaffProfile;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\StudentFeeAssignment;
use App\Models\StudentIdentifier;
use App\Models\Subject;
use App\Models\SuperAdmin;
use App\Models\TeacherAssignment;
use App\Models\TenantDatabase;
use App\Models\TenantUser;
use App\Models\TimetableEntry;
use App\Services\Tenancy\TenantConnectionManager;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class BulkClassAndChallanCustomizationTest extends TestCase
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
        $this->centralDbPath = "{$dir}/central_bulk_{$token}.sqlite";
        $this->tenantDbPath = "{$dir}/tenant_bulk_{$token}.sqlite";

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

    public function test_bulk_csv_import_and_manual_creation_assign_students_to_selected_classes_and_sections(): void
    {
        $college = $this->createCollege('Demo Nursing College', 'demo', 'demo.test', $this->tenantDbPath);
        $this->connectTenant($this->tenantDbPath);

        $admin = $this->createTenantUser('College Admin', 'admin_demo', 'college_admin');
        [$classA, $classB] = $this->createAcademicClasses($admin->id);

        $csv = implode("\n", [
            'name,role,identifier,father_name,father_phone,class_code',
            'Ayesha Khan,student,BSN-2025-101,Tariq Khan,+923001112233,',
            'Hira Malik,student,BSN-2025-102,Salman Malik,+923004445566,BSN-2025-S1-B',
        ]);

        $file = UploadedFile::fake()->createWithContent('students.csv', $csv);

        $previewResponse = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->post('http://demo.test/admin/users/import/preview', [
                'file' => $file,
                'default_academic_class_id' => $classA->id,
            ]);

        $previewResponse->assertOk();
        $previewResponse->assertSee('Target Class & Section');
        $previewResponse->assertSee('BSN Semester 1 — Section A (Sec A)');
        $previewResponse->assertSee('BSN Semester 1 — Section B (Sec B)');

        $confirmResponse = $this->actingAs($admin, 'tenant')
            ->post('http://demo.test/admin/users/import/confirm');

        $confirmResponse->assertOk();

        $student1 = Student::whereHas('user', fn ($q) => $q->where('name', 'Ayesha Khan'))->firstOrFail();
        $student2 = Student::whereHas('user', fn ($q) => $q->where('name', 'Hira Malik'))->firstOrFail();

        $this->assertTrue(
            AcademicClassMembership::where('academic_class_id', $classA->id)
                ->where('student_id', $student1->id)
                ->where('status', 'active')
                ->exists()
        );

        $this->assertTrue(
            AcademicClassMembership::where('academic_class_id', $classB->id)
                ->where('student_id', $student2->id)
                ->where('status', 'active')
                ->exists()
        );

        // Also test manual single student creation directly into Section B
        $manualResponse = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->post('http://demo.test/admin/users', [
                'name' => 'Zainab Bibi',
                'role' => 'student',
                'identifier' => 'BSN-2025-103',
                'identifier_type' => 'roll_number',
                'father_name' => 'Imran Ali',
                'academic_class_id' => $classB->id,
            ]);

        $manualResponse->assertRedirect();
        $student3 = Student::whereHas('user', fn ($q) => $q->where('name', 'Zainab Bibi'))->firstOrFail();
        $this->assertTrue(
            AcademicClassMembership::where('academic_class_id', $classB->id)
                ->where('student_id', $student3->id)
                ->where('status', 'active')
                ->exists()
        );

        // Verify class & section directory filters & All-in-One display
        $secAResponse = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->get("http://demo.test/admin/users?role=student&academic_class_id={$classA->id}");
        $secAResponse->assertOk();
        $secAResponse->assertSee('Ayesha Khan');
        $secAResponse->assertDontSee('Hira Malik');

        $secBResponse = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->get('http://demo.test/admin/users?role=student&section=B');
        $secBResponse->assertOk();
        $secBResponse->assertSee('Hira Malik');
        $secBResponse->assertSee('Zainab Bibi');
        $secBResponse->assertDontSee('Ayesha Khan');
        $secBResponse->assertSee('All Data');
        $secBResponse->assertSee('Att:');
        $secBResponse->assertSee('Fee:');
        $secBResponse->assertSee('Results:');
        $secBResponse->assertSee('parent.bsn-2025-102@demo.nexus.local');
    }

    public function test_accountant_can_customize_bank_challan_settings_and_edit_invoice_challan_type_and_account(): void
    {
        $college = $this->createCollege('Demo Nursing College', 'demo', 'demo.test', $this->tenantDbPath);
        $this->connectTenant($this->tenantDbPath);

        $accountant = $this->createTenantUser('Accountant Demo', 'accountant_demo', 'accountant');
        $studentUser = $this->createTenantUser('Nadia Iqbal', 'bsn-2025-201', 'student');

        $program = Program::create([
            'code' => 'BSN',
            'name' => 'BS Nursing (Generic)',
            'duration_semesters' => 8,
            'status' => 'active',
        ]);

        $cohort = Cohort::create([
            'program_id' => $program->id,
            'code' => 'BSN-2025',
            'name' => 'BSN Batch 2025',
            'starting_year' => 2025,
            'status' => 'active',
        ]);

        $student = Student::create([
            'user_id' => $studentUser->id,
            'program_id' => $program->id,
            'cohort_id' => $cohort->id,
            'academic_status' => 'active',
            'admission_date' => now()->toDateString(),
        ]);

        $feeHead = FeeHead::create([
            'code' => 'TUITION',
            'name' => 'Tuition Fee',
            'is_mandatory' => true,
        ]);

        $structure = FeeStructure::create([
            'code' => 'BSN-SEM1',
            'name' => 'BSN Semester 1',
            'program_id' => $program->id,
            'cohort_id' => $cohort->id,
            'status' => 'active',
        ]);

        $structure->items()->create([
            'fee_head_id' => $feeHead->id,
            'amount' => 45000,
        ]);

        $installment = $structure->installments()->create([
            'installment_number' => 1,
            'label' => 'Installment 1',
            'due_date' => now()->addDays(14)->toDateString(),
            'percentage' => 100,
        ]);

        $assignment = StudentFeeAssignment::create([
            'student_id' => $student->id,
            'fee_structure_id' => $structure->id,
            'assigned_by' => $accountant->id,
            'status' => 'active',
        ]);

        $invoice = FeeInvoice::create([
            'invoice_number' => 'CH-2026-9901',
            'student_fee_assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'installment_id' => $installment->id,
            'challan_type' => 'Tuition Fee',
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(14)->toDateString(),
            'subtotal' => 45000,
            'discount_amount' => 0,
            'fine_amount' => 0,
            'total_amount' => 45000,
            'status' => 'unpaid',
            'created_by' => $accountant->id,
        ]);

        $invoice->items()->create([
            'fee_head_id' => $feeHead->id,
            'description' => 'Tuition Fee',
            'amount' => 45000,
        ]);

        // 1. Update college-wide bank/challan defaults
        $settingsResponse = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($accountant, 'tenant')
            ->post('http://demo.test/admin/finance/challan-settings', [
                'default_challan_type' => 'Semester Fee',
                'bank_name' => 'Meezan Bank Limited',
                'account_title' => 'Demo Nursing College Official',
                'account_number' => '0301-0109988776',
                'branch_code' => '0301',
                'iban' => 'PK36MEZN0003010109988776',
                'late_fee_amount' => 750,
                'instructions' => "Present challan at Meezan Bank.\nUpload paid slip in portal.",
            ]);

        $settingsResponse->assertRedirect();
        $savedSettings = FinanceChallanSetting::first();
        $this->assertNotNull($savedSettings);
        $this->assertSame('Meezan Bank Limited', $savedSettings->bank_name);
        $this->assertSame('0301-0109988776', $savedSettings->account_number);

        // 2. Override a specific invoice's challan type & bank account
        $editResponse = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($accountant, 'tenant')
            ->patch("http://demo.test/admin/finance/invoices/{$invoice->id}", [
                'challan_type' => 'Hostel & Clinical Fee',
                'due_date' => now()->addDays(21)->toDateString(),
                'bank_name' => 'HBL Islamic Banking',
                'account_number' => '1122-79005544-03',
                'branch_code' => '1122',
                'notes' => 'Hostel wing B deposit counter only.',
            ]);

        $editResponse->assertRedirect();

        // 3. Render the 3-copy printable challan and confirm customized details replace defaults
        $challanResponse = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($accountant, 'tenant')
            ->get("http://demo.test/admin/finance/invoices/{$invoice->id}/challan");

        $challanResponse->assertOk();
        $challanResponse->assertSee('Hostel &amp; Clinical Fee', false);
        $challanResponse->assertSee('HBL Islamic Banking');
        $challanResponse->assertSee('1122-79005544-03');
        $challanResponse->assertSee('1122');
        $challanResponse->assertSee('Hostel wing B deposit counter only.');
        $challanResponse->assertSee('+750 Late Fee');
        $challanResponse->assertSee('PKR 45,750.00');
    }

    public function test_platform_super_admin_can_issue_and_view_college_admin_credentials(): void
    {
        $college = $this->createCollege('Testing Phase College', 'testing-phase', 'testing-phase.test', $this->tenantDbPath);

        $superAdmin = SuperAdmin::create([
            'public_id' => (string) Str::uuid(),
            'name' => 'Platform Admin',
            'email' => 'platform_test@nexus.local',
            'password' => Hash::make('SuperSecret123!'),
            'mfa_enabled' => true,
        ]);

        $session = [
            'platform_mfa_admin_id' => $superAdmin->id,
            'platform_mfa_verified_at' => now()->toIso8601String(),
        ];

        // Initially no College Admin exists in fresh tenant DB
        $showBefore = $this->withSession($session)
            ->actingAs($superAdmin, 'platform')
            ->get("http://localhost/platform/colleges/{$college->id}");

        $showBefore->assertOk();
        $showBefore->assertSee('No College Admin account exists yet.');

        // Issue College Admin credentials directly from Platform UI
        $issueResponse = $this->withSession($session)
            ->actingAs($superAdmin, 'platform')
            ->followingRedirects()
            ->post("http://localhost/platform/colleges/{$college->id}/admin-credentials", [
                'username' => 'admin',
                'password' => 'Testing@2026',
            ]);

        $issueResponse->assertOk();
        $issueResponse->assertSee('College Admin Login &amp; Password Ready', false);
        $issueResponse->assertSee('Testing@2026');
        $issueResponse->assertSee('Existing Admin Usernames');

        $this->connectTenant($this->tenantDbPath);
        $createdAdmin = TenantUser::where('username', 'admin')->first();
        $this->assertNotNull($createdAdmin);
        $this->assertTrue(Hash::check('Testing@2026', $createdAdmin->password));
        $this->assertTrue($createdAdmin->hasRole('college_admin'));
    }

    public function test_email_username_starter_password_forced_first_login_change_and_user_updates(): void
    {
        $college = $this->createCollege('Demo Nursing College', 'demo', 'demo.test', $this->tenantDbPath);
        $this->connectTenant($this->tenantDbPath);

        $admin = $this->createTenantUser('College Admin', 'admin_demo', 'college_admin');

        // 1. Admin creates a Teacher using Email only (username auto-synced to email, starter pwd 12345678)
        $createRes = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->post('http://demo.test/admin/users', [
                'name' => 'Dr. Fatima Noor',
                'role' => 'teacher',
                'email' => 'fatima@nursing.edu',
            ]);

        $createRes->assertRedirect();
        $createRes->assertSessionHas('temporary_password', '12345678');
        $createRes->assertSessionHas('created_username', 'fatima@nursing.edu');

        $teacher = TenantUser::where('email', 'fatima@nursing.edu')->firstOrFail();
        $this->assertSame('fatima@nursing.edu', $teacher->username);
        $this->assertTrue((bool) $teacher->must_change_password);
        $this->assertTrue(Hash::check('12345678', $teacher->password));

        // 2. Teacher logs in with Email + 12345678 and is forced to /account/change-password
        $loginRes = $this->post('http://demo.test/login', [
            'identifier' => 'fatima@nursing.edu',
            'password' => '12345678',
        ]);
        $loginRes->assertRedirect(route('tenant.password.change'));

        // Cannot bypass change-password to reach dashboard directly
        $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($teacher, 'tenant')
            ->get('http://demo.test/dashboard')
            ->assertRedirect(route('tenant.password.change'));

        // Change password cleanly
        $pwRes = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($teacher, 'tenant')
            ->post('http://demo.test/account/change-password', [
                'current_password' => '12345678',
                'password' => 'MyNewPass2026',
                'password_confirmation' => 'MyNewPass2026',
            ]);
        $pwRes->assertRedirect(route('tenant.dashboard'));

        $teacher->refresh();
        $this->assertFalse((bool) $teacher->must_change_password);
        $this->assertTrue(Hash::check('MyNewPass2026', $teacher->password));

        // 3. Admin creates a student & checks auto-parent uses email + 12345678 + must_change_password
        $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->post('http://demo.test/admin/users', [
                'name' => 'Sana Tariq',
                'role' => 'student',
                'email' => 'sana@nursing.edu',
                'identifier' => 'BSN-2026-010',
                'identifier_type' => 'roll_number',
                'father_name' => 'Tariq Mahmood',
            ])->assertRedirect();

        $studentUser = TenantUser::where('email', 'sana@nursing.edu')->firstOrFail();
        $this->assertSame('sana@nursing.edu', $studentUser->username);
        $this->assertTrue((bool) $studentUser->must_change_password);

        $parentLink = $studentUser->student->parentLinks()->with('parent')->first();
        $this->assertNotNull($parentLink?->parent);
        $this->assertStringContainsString('@', $parentLink->parent->username);
        $this->assertSame($parentLink->parent->username, $parentLink->parent->email);
        $this->assertTrue((bool) $parentLink->parent->must_change_password);
        $this->assertTrue(Hash::check('12345678', $parentLink->parent->password));

        // 4. Admin can change user role/email & reset password back to 12345678
        $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->post("http://demo.test/admin/users/{$teacher->id}/update", [
                'name' => 'Dr. Fatima HOD',
                'email' => 'hod.fatima@nursing.edu',
                'role' => 'hod',
                'status' => 'active',
                'sync_username_to_email' => '1',
            ])->assertRedirect();

        $teacher->refresh();
        $this->assertSame('hod.fatima@nursing.edu', $teacher->username);
        $this->assertTrue($teacher->hasRole('hod'));

        $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->post("http://demo.test/admin/users/{$teacher->id}/reset-password")
            ->assertRedirect()
            ->assertSessionHas('temporary_password', '12345678');

        $teacher->refresh();
        $this->assertTrue((bool) $teacher->must_change_password);
        $this->assertTrue(Hash::check('12345678', $teacher->password));
    }

    public function test_academic_express_setup_and_step_by_step_guide_sections(): void
    {
        $college = $this->createCollege('Demo Nursing College', 'demo', 'demo.test', $this->tenantDbPath);
        $this->connectTenant($this->tenantDbPath);

        $admin = $this->createTenantUser('College Admin', 'admin_demo', 'college_admin');

        // 1-Click Express Academic Setup creates Program + Session + Cohort + Term + Section A & B Classes
        $setupRes = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->post('http://demo.test/admin/academics/quick-setup', [
                'program_code' => 'BSN',
                'program_name' => 'Bachelor of Science in Nursing',
                'duration_semesters' => 8,
                'session_name' => '2026-2027',
                'starting_year' => 2026,
                'semester_number' => 1,
                'sections' => 'A, B',
                'class_capacity' => 55,
            ]);

        $setupRes->assertRedirect(route('tenant.admin.academics.index'));

        $this->assertTrue(AcademicClass::where('class_code', 'BSN-2026-S1-A')->exists());
        $this->assertTrue(AcademicClass::where('class_code', 'BSN-2026-S1-B')->exists());

        // Revamped Academic Wizard loads cleanly
        $academicsRes = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->get('http://demo.test/admin/academics');
        $academicsRes->assertOk();
        $academicsRes->assertSee('Academic Setup &amp; Structure Wizard', false);
        $academicsRes->assertSee('Express 1-Click Academic Setup');

        // Interactive Step-by-Step Guide shows organized sections for Admin, HR, Faculty, Finance, Student & Parent
        $guideRes = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->get('http://demo.test/guide');
        $guideRes->assertOk();
        $guideRes->assertSee('Section 1 — College Admin Master Sequence');
        $guideRes->assertSee('Section 2 — HR &amp; Payroll Department Step-by-Step Guide', false);
        $guideRes->assertSee('Section 3 — Every Faculty Member &amp; Teacher Step-by-Step Guide', false);
        $guideRes->assertSee('12345678');
    }

    public function test_security_hardening_biometric_auth_admin_self_guard_and_guide_links(): void
    {
        $college = $this->createCollege('Demo Nursing College', 'demo', 'demo.test', $this->tenantDbPath);
        $this->connectTenant($this->tenantDbPath);

        $admin = $this->createTenantUser('College Admin', 'admin_demo', 'college_admin');
        $teacher = $this->createTenantUser('Teacher With Profile', 'teacher@demo.test', 'teacher');
        $studentUser = $this->createTenantUser('Student User', 'student@demo.test', 'student');

        StaffProfile::create([
            'user_id' => $teacher->id,
            'employee_number' => 'FAC-SEC-01',
            'employment_type' => 'full_time',
            'status' => 'active',
        ]);

        // 1. Biometric push endpoint rejects missing/invalid API keys with 401 and inserts 0 logs
        $this->postJson('http://demo.test/api/biometric/push', [
            'biometric_id' => '101',
        ])->assertStatus(401);

        $this->postJson('http://demo.test/api/biometric/push', [
            'api_key' => 'forged-invalid-key',
            'biometric_id' => '101',
        ])->assertStatus(401);

        $this->assertSame(0, BiometricPunchLog::count());

        // 2. Staff with profile and Student can open /guide without RouteNotFoundException
        $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($teacher, 'tenant')
            ->get('http://demo.test/guide')
            ->assertOk()
            ->assertSee(route('tenant.staff.leave.index'));

        $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($studentUser, 'tenant')
            ->get('http://demo.test/guide')
            ->assertOk()
            ->assertSee(route('tenant.student.finance'));

        // 3. Admin cannot self-suspend or strip own college_admin role
        $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->post("http://demo.test/admin/users/{$admin->id}/update", [
                'name' => 'College Admin',
                'email' => $admin->email,
                'role' => 'teacher',
                'status' => 'active',
            ])->assertSessionHasErrors('user_update');

        $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->post("http://demo.test/admin/users/{$admin->id}/update", [
                'name' => 'College Admin',
                'email' => $admin->email,
                'role' => 'college_admin',
                'status' => 'suspended',
            ])->assertSessionHasErrors('user_update');

        $admin->refresh();
        $this->assertSame('active', $admin->status);
        $this->assertTrue($admin->hasRole('college_admin'));

        // 4. User required to change password can still sign out cleanly
        $teacher->update(['must_change_password' => true]);
        $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($teacher, 'tenant')
            ->post('http://demo.test/logout')
            ->assertRedirect(route('tenant.login'));
    }

    public function test_quick_semester_fee_assignment_and_simple_fine_section(): void
    {
        $college = $this->createCollege('Demo College', 'demo', 'demo.test', $this->tenantDbPath);
        $this->connectTenant($this->tenantDbPath);

        $accountant = $this->createTenantUser('Accountant User', 'accountant', 'accountant');
        [$classA, $classB] = $this->createAcademicClasses($accountant->id);

        $studentUser1 = $this->createTenantUser('Ayesha Khan', 'bsn-2025-301', 'student');
        $student1 = Student::create([
            'user_id' => $studentUser1->id,
            'program_id' => $classA->program_id,
            'cohort_id' => $classA->cohort_id,
            'academic_status' => 'active',
            'admission_date' => now()->toDateString(),
        ]);
        StudentIdentifier::create([
            'student_id' => $student1->id,
            'type' => 'roll_no',
            'value' => 'BSN-2025-301',
            'normalized_value' => 'bsn2025301',
            'is_primary' => true,
        ]);
        AcademicClassMembership::create([
            'academic_class_id' => $classA->id,
            'student_id' => $student1->id,
            'status' => 'active',
            'joined_on' => now()->toDateString(),
        ]);

        $studentUser2 = $this->createTenantUser('Bilal Ahmed', 'bsn-2025-302', 'student');
        $student2 = Student::create([
            'user_id' => $studentUser2->id,
            'program_id' => $classB->program_id,
            'cohort_id' => $classB->cohort_id,
            'academic_status' => 'active',
            'admission_date' => now()->toDateString(),
        ]);
        AcademicClassMembership::create([
            'academic_class_id' => $classB->id,
            'student_id' => $student2->id,
            'status' => 'active',
            'joined_on' => now()->toDateString(),
        ]);

        // 1. Finance dashboard renders simplified Quick Assign & Fine sections
        $indexResponse = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($accountant, 'tenant')
            ->get('http://demo.test/admin/finance');

        $indexResponse->assertOk();
        $indexResponse->assertSee('Quick Assign Fee');
        $indexResponse->assertSee('Fine (Simple Student Fine Entry)');

        // 2. Quick-assign semester fee to whole academic term
        $termAssignResponse = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($accountant, 'tenant')
            ->post('http://demo.test/admin/finance/quick-assign', [
                'target_scope' => 'academic_term',
                'academic_term_id' => $classA->academic_term_id,
                'fee_title' => 'Semester 1 Tuition Fee',
                'amount' => 55000,
                'due_date' => now()->addDays(14)->toDateString(),
            ]);

        $termAssignResponse->assertRedirect();
        $termAssignResponse->assertSessionHasNoErrors();

        $this->assertSame(1, FeeInvoice::where('student_id', $student1->id)->where('total_amount', 55000)->count());
        $this->assertSame(1, FeeInvoice::where('student_id', $student2->id)->where('total_amount', 55000)->count());

        // 3. Quick-assign fee to all active students at once without manual structure setup
        $allAssignResponse = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($accountant, 'tenant')
            ->post('http://demo.test/admin/finance/quick-assign', [
                'target_scope' => 'all',
                'fee_title' => 'Annual Lab Charge',
                'amount' => 5000,
                'due_date' => now()->addDays(21)->toDateString(),
            ]);

        $allAssignResponse->assertRedirect();
        $allAssignResponse->assertSessionHasNoErrors();

        $this->assertSame(1, FeeInvoice::where('student_id', $student1->id)->where('total_amount', 5000)->count());
        $this->assertSame(1, FeeInvoice::where('student_id', $student2->id)->where('total_amount', 5000)->count());

        // 4. Add a simple student fine by roll number + amount + description
        $fineResponse = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($accountant, 'tenant')
            ->post('http://demo.test/admin/finance/fines/quick', [
                'student_lookup' => 'BSN-2025-301',
                'amount' => 750,
                'description' => 'Late Fee Penalty',
                'due_date' => now()->addDays(7)->toDateString(),
            ]);

        $fineResponse->assertRedirect();
        $fineResponse->assertSessionHasNoErrors();

        $fineInvoice = FeeInvoice::where('student_id', $student1->id)
            ->where('challan_type', 'Fine / Penalty Challan')
            ->first();
        $this->assertNotNull($fineInvoice);
        $this->assertSame(0.0, (float) $fineInvoice->subtotal);
        $this->assertSame(750.0, (float) $fineInvoice->fine_amount);
        $this->assertSame(750.0, (float) $fineInvoice->total_amount);
        $this->assertSame('Late Fee Penalty', $fineInvoice->notes);

        $fineAdjustment = FeeInvoiceAdjustment::where('fee_invoice_id', $fineInvoice->id)
            ->where('type', 'fine')
            ->first();
        $this->assertNotNull($fineAdjustment);
        $this->assertSame(750.0, (float) $fineAdjustment->amount);

        // 5. Recent Fines section renders fine and challan renders cleanly
        $afterFineIndex = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($accountant, 'tenant')
            ->get('http://demo.test/admin/finance');

        $afterFineIndex->assertOk();
        $afterFineIndex->assertSee('Late Fee Penalty');
        $afterFineIndex->assertSee('750');

        $fineChallan = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($accountant, 'tenant')
            ->get("http://demo.test/admin/finance/invoices/{$fineInvoice->id}/challan");

        $fineChallan->assertOk();
        $fineChallan->assertSee('Fine / Penalty Challan');
        $fineChallan->assertSee('PKR 750.00');
    }

    public function test_easy_bulk_import_supports_quick_paste_auto_roll_numbers_and_human_headers(): void
    {
        $college = $this->createCollege('Demo College', 'demo', 'demo.test', $this->tenantDbPath);
        $this->connectTenant($this->tenantDbPath);

        $admin = $this->createTenantUser('College Admin', 'admin_demo', 'college_admin');
        [$classA] = $this->createAcademicClasses($admin->id);

        // 1. Import page & simple 4-column template download work cleanly
        $page = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->get('http://demo.test/admin/users/import');

        $page->assertOk();
        $page->assertSee('Easy Bulk Student');
        $page->assertSee('Copy & Paste from Excel');

        $simpleTemplate = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->get('http://demo.test/admin/users/import/template?mode=simple');

        $simpleTemplate->assertOk();
        $csvContent = $simpleTemplate->streamedContent();
        $this->assertStringContainsString('Name,"Roll Number","Father Name","Father Phone"', $csvContent);

        // 2. Quick Paste mode (no file, no role column, 1 student with roll no + 1 with just Name!)
        $pasted = implode("\n", [
            'Amina Khan, BSN-2026-901, Mohammad Khan, 03001122334',
            'Zara Bibi',
        ]);

        $pastePreview = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->post('http://demo.test/admin/users/import/preview', [
                'default_role' => 'student',
                'default_academic_class_id' => $classA->id,
                'pasted_rows' => $pasted,
            ]);

        $pastePreview->assertOk();
        $pastePreview->assertSee('Amina Khan');
        $pastePreview->assertSee('BSN-2026-901');
        $pastePreview->assertSee('Zara Bibi');
        $pastePreview->assertSee('Auto');

        $pasteConfirm = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->post('http://demo.test/admin/users/import/confirm');

        $pasteConfirm->assertOk();
        $pasteConfirm->assertSee('2 accounts created');

        $zara = Student::whereHas('user', fn ($q) => $q->where('name', 'Zara Bibi'))->firstOrFail();
        $this->assertTrue(
            StudentIdentifier::where('student_id', $zara->id)->where('value', 'like', 'STD-%')->exists()
        );
        $this->assertTrue(
            AcademicClassMembership::where('academic_class_id', $classA->id)
                ->where('student_id', $zara->id)
                ->where('status', 'active')
                ->exists()
        );

        // 3. Messy Excel CSV with extra column ("Sr. No."), plain English headers, semicolon delimiter, DOB DD/MM/YYYY, and trailing empty line
        $messyCsv = implode("\n", [
            'Sr. No.;Student Name;Roll No;Father Name;Mobile;DOB',
            '1;Maryam Noor;BSN-2026-902;Tariq Noor;03015566778;14/05/2006',
            ';;;;;',
        ]);

        $messyFile = UploadedFile::fake()->createWithContent('college_list.csv', $messyCsv);

        $messyPreview = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->post('http://demo.test/admin/users/import/preview', [
                'default_role' => 'student',
                'default_academic_class_id' => $classA->id,
                'file' => $messyFile,
            ]);

        $messyPreview->assertOk();
        $messyPreview->assertSee('Maryam Noor');
        $messyPreview->assertSee('BSN-2026-902');
        $messyPreview->assertSee('1 valid rows ready');

        $messyConfirm = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->post('http://demo.test/admin/users/import/confirm');

        $messyConfirm->assertOk();
        $messyConfirm->assertSee('1 accounts created');

        $maryam = Student::whereHas('user', fn ($q) => $q->where('name', 'Maryam Noor'))->firstOrFail();
        $this->assertSame('2006-05-14', $maryam->date_of_birth?->toDateString());
        $this->assertSame('Tariq Noor', $maryam->father_name);
    }

    public function test_fast_multi_semester_subject_and_inline_teacher_assignment(): void
    {
        $college = $this->createCollege('Demo College', 'demo', 'demo.test', $this->tenantDbPath);
        $this->connectTenant($this->tenantDbPath);

        $admin = $this->createTenantUser('College Admin', 'admin_demo', 'college_admin');
        $teacher = $this->createTenantUser('Dr. Nadia', 'nadia.teacher', 'teacher');
        [$classA] = $this->createAcademicClasses($admin->id);

        $term1 = AcademicTerm::findOrFail($classA->academic_term_id);
        $term2 = AcademicTerm::create([
            'program_id' => $term1->program_id,
            'academic_session_id' => $term1->academic_session_id,
            'semester_number' => 2,
            'status' => 'active',
        ]);

        // 1. Simplified UI removes old clunky manual offering/mapping forms
        $page = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->get('http://demo.test/admin/academics');

        $page->assertOk();
        $page->assertSee('Add Subject & Pick Semester(s)');
        $page->assertSee('Subjects — Assign Teacher');
        $page->assertDontSee('Credit Hours');
        $page->assertDontSee('Map Subject to Program Semester');
        $page->assertDontSee('Create Course Offering');

        // 2. Create 1 subject and add to BOTH Semester 1 & Semester 2 + assign teacher at once (no code needed!)
        $quickRes = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->post('http://demo.test/admin/academics/quick-subject', [
                'name' => 'Anatomy & Physiology',
                'credit_hours' => 3,
                'academic_term_ids' => [$term1->id, $term2->id],
                'teacher_user_id' => $teacher->id,
            ]);

        $quickRes->assertRedirect(route('tenant.admin.academics.index'));
        $quickRes->assertSessionHasNoErrors();

        $subject = Subject::where('name', 'Anatomy & Physiology')->firstOrFail();
        $this->assertSame('ANAT-101', $subject->code);

        $offerings = CourseOffering::where('subject_id', $subject->id)->get();
        $this->assertCount(2, $offerings);

        foreach ($offerings as $offering) {
            $this->assertTrue(
                TeacherAssignment::where('course_offering_id', $offering->id)
                    ->where('teacher_user_id', $teacher->id)
                    ->exists()
            );
        }

        // Auto-linked to Section A & B classes in Semester 1
        $this->assertTrue(
            DB::connection('tenant')
                ->table('academic_class_offerings')
                ->where('academic_class_id', $classA->id)
                ->exists()
        );

        // 3. Create another subject in Semester 1 only without teacher, add Semester 2 later, then click inline Assign Teacher button
        $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->post('http://demo.test/admin/academics/quick-subject', [
                'name' => 'Pharmacology',
                'academic_term_ids' => [$term1->id],
            ])
            ->assertRedirect();

        $pharma = Subject::where('name', 'Pharmacology')->firstOrFail();

        $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->post("http://demo.test/admin/academics/subjects/{$pharma->id}/add-semesters", [
                'academic_term_ids' => [$term2->id],
            ])
            ->assertRedirect();

        $this->assertSame(2, CourseOffering::where('subject_id', $pharma->id)->count());

        $pharmaSem2Offering = CourseOffering::where('subject_id', $pharma->id)
            ->where('academic_term_id', $term2->id)
            ->firstOrFail();

        $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->post("http://demo.test/admin/academics/offerings/{$pharmaSem2Offering->id}/quick-teacher", [
                'teacher_user_id' => $teacher->id,
            ])
            ->assertRedirect();

        $this->assertTrue(
            TeacherAssignment::where('course_offering_id', $pharmaSem2Offering->id)
                ->where('teacher_user_id', $teacher->id)
                ->exists()
        );

        // 4. Inline remove teacher button works cleanly
        $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->delete("http://demo.test/admin/academics/offerings/{$pharmaSem2Offering->id}/teachers/{$teacher->id}")
            ->assertRedirect();

        $this->assertFalse(
            TeacherAssignment::where('course_offering_id', $pharmaSem2Offering->id)
                ->where('teacher_user_id', $teacher->id)
                ->exists()
        );

        // 5. Full list of subjects shows every subject in the college
        $afterPage = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->get('http://demo.test/admin/academics');
        $afterPage->assertOk();
        $afterPage->assertSee('All Subjects List (2)');
        $afterPage->assertSee('Anatomy & Physiology');
        $afterPage->assertSee('Pharmacology');
    }

    public function test_teacher_can_create_manage_and_grade_quizzes_and_assignments_in_own_portal(): void
    {
        $college = $this->createCollege('Demo College', 'demo', 'demo.test', $this->tenantDbPath);
        $this->connectTenant($this->tenantDbPath);

        $admin = $this->createTenantUser('College Admin', 'admin_demo', 'college_admin');
        $teacher = $this->createTenantUser('Dr. Nadia', 'nadia.teacher', 'teacher');
        $otherTeacher = $this->createTenantUser('Prof. Tariq', 'tariq.teacher', 'teacher');
        [$classA] = $this->createAcademicClasses($admin->id);

        $subjectOwned = Subject::create([
            'code' => 'ANAT-101',
            'name' => 'Anatomy I',
            'credit_hours' => 3,
            'delivery_type' => 'theory',
        ]);
        $subjectOther = Subject::create([
            'code' => 'MICR-102',
            'name' => 'Microbiology',
            'credit_hours' => 3,
            'delivery_type' => 'theory',
        ]);

        $ownedOffering = CourseOffering::create([
            'offering_code' => 'BSN-S1-ANAT-A',
            'academic_term_id' => $classA->academic_term_id,
            'subject_id' => $subjectOwned->id,
            'section' => 'A',
            'status' => 'active',
        ]);
        $otherOffering = CourseOffering::create([
            'offering_code' => 'BSN-S1-MICR-A',
            'academic_term_id' => $classA->academic_term_id,
            'subject_id' => $subjectOther->id,
            'section' => 'A',
            'status' => 'active',
        ]);

        TeacherAssignment::create([
            'course_offering_id' => $ownedOffering->id,
            'teacher_user_id' => $teacher->id,
            'assignment_role' => 'lead',
            'assigned_by' => $admin->id,
        ]);
        TeacherAssignment::create([
            'course_offering_id' => $otherOffering->id,
            'teacher_user_id' => $otherTeacher->id,
            'assignment_role' => 'lead',
            'assigned_by' => $admin->id,
        ]);

        $studentUser = $this->createTenantUser('Ayesha Khan', 'bsn-2026-001', 'student');
        $student = Student::create([
            'user_id' => $studentUser->id,
            'program_id' => $classA->program_id,
            'cohort_id' => $classA->cohort_id,
            'academic_status' => 'active',
            'admission_date' => now()->toDateString(),
        ]);
        StudentEnrollment::create([
            'student_id' => $student->id,
            'academic_term_id' => $classA->academic_term_id,
            'enrolled_at' => now()->toDateString(),
            'status' => 'active',
        ]);

        // 1. Teacher dashboard & sidebar show Quizzes & assignments link and creation form
        $dash = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($teacher, 'tenant')
            ->get('http://demo.test/dashboard');
        $dash->assertOk();
        $dash->assertSee('Quizzes &amp; assignments', false);

        $portal = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($teacher, 'tenant')
            ->get('http://demo.test/admin/examinations');
        $portal->assertOk();
        $portal->assertSee('Create Quiz, Assignment or Assessment');
        $portal->assertSee('Anatomy I');
        $portal->assertDontSee('Microbiology');

        // 2. Teacher creates a Quiz (10 marks) and Assignment (20 marks) without needing weighted mode
        $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($teacher, 'tenant')
            ->post('http://demo.test/admin/examinations/components', [
                'course_offering_id' => $ownedOffering->id,
                'component_type' => 'quiz',
                'name' => 'Quiz 1',
                'max_marks' => 10,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($teacher, 'tenant')
            ->post('http://demo.test/admin/examinations/components', [
                'course_offering_id' => $ownedOffering->id,
                'component_type' => 'assignment',
                'name' => 'Assignment 1',
                'max_marks' => 20,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $quiz = AssessmentComponent::where('course_offering_id', $ownedOffering->id)->where('name', 'Quiz 1')->firstOrFail();
        $assignment = AssessmentComponent::where('course_offering_id', $ownedOffering->id)->where('name', 'Assignment 1')->firstOrFail();
        $this->assertSame('quiz', $quiz->component_type);
        $this->assertSame('assignment', $assignment->component_type);

        // 3. Teacher cannot create a quiz for another teacher's course
        $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($teacher, 'tenant')
            ->post('http://demo.test/admin/examinations/components', [
                'course_offering_id' => $otherOffering->id,
                'component_type' => 'quiz',
                'name' => 'Unauthorized Quiz',
                'max_marks' => 10,
            ])
            ->assertForbidden();

        // 4. Teacher enters marks for active enrolled student on Quiz 1 & can delete Quiz before approval
        $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($teacher, 'tenant')
            ->post("http://demo.test/assessments/{$quiz->id}/marks", [
                'marks' => [
                    $student->id => 8.5,
                ],
            ])
            ->assertRedirect();

        $this->assertSame(
            8.5,
            (float) AssessmentMark::where('assessment_component_id', $quiz->id)->where('student_id', $student->id)->value('marks_obtained')
        );

        $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($teacher, 'tenant')
            ->delete("http://demo.test/admin/examinations/components/{$assignment->id}")
            ->assertRedirect();

        $this->assertNull(AssessmentComponent::find($assignment->id));
    }

    public function test_mobile_views_prevent_pinch_and_input_auto_zoom(): void
    {
        $college = $this->createCollege('Demo College', 'demo', 'demo.test', $this->tenantDbPath);
        $this->connectTenant($this->tenantDbPath);

        $admin = $this->createTenantUser('College Admin', 'admin_demo', 'college_admin');
        $teacher = $this->createTenantUser('Teacher Mobile', 'teacher_mobile', 'teacher');

        $loginRes = $this->get('http://demo.test/login');
        $loginRes->assertOk();
        $loginRes->assertSee('maximum-scale=1.0, user-scalable=no', false);
        $loginRes->assertSee('font-size: 16px !important', false);

        $dashRes = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($teacher, 'tenant')
            ->get('http://demo.test/dashboard');
        $dashRes->assertOk();
        $dashRes->assertSee('maximum-scale=1.0, user-scalable=no', false);
        $dashRes->assertSee('touch-action: manipulation', false);

        $financeRes = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->get('http://demo.test/admin/finance');
        $financeRes->assertOk();
        $financeRes->assertSee('maximum-scale=1.0, user-scalable=no', false);

        $platformLoginRes = $this->get('http://localhost/platform/login');
        $platformLoginRes->assertOk();
        $platformLoginRes->assertSee('maximum-scale=1.0, user-scalable=no', false);
    }

    public function test_pagination_uses_compact_buttons_without_giant_tailwind_svg_arrows(): void
    {
        $college = $this->createCollege('Demo College', 'demo', 'demo.test', $this->tenantDbPath);
        $this->connectTenant($this->tenantDbPath);

        $admin = $this->createTenantUser('College Admin', 'admin_demo', 'college_admin');

        for ($i = 1; $i <= 26; $i++) {
            $this->createTenantUser("Student {$i}", "student_{$i}", 'student');
        }

        $page1 = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->get('http://demo.test/admin/users');

        $page1->assertOk();
        $page1->assertSee('nx-pag');
        $page1->assertSee('Next →');
        $page1->assertSee('Showing');
        $page1->assertDontSee('w-5 h-5');

        $page2 = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->get('http://demo.test/admin/users?page=2');

        $page2->assertOk();
        $page2->assertSee('← Prev');
        $page2->assertDontSee('w-5 h-5');
    }

    public function test_student_and_faculty_attendance_pa_switches_qr_and_biometric(): void
    {
        $college = $this->createCollege('Demo College', 'demo', 'demo.test', $this->tenantDbPath);
        $this->connectTenant($this->tenantDbPath);

        $admin = $this->createTenantUser('College Admin', 'admin_demo', 'college_admin');
        $teacher1 = $this->createTenantUser('Dr. Nadia', 'nadia.teacher', 'teacher');
        $teacher2 = $this->createTenantUser('Prof. Tariq', 'tariq.teacher', 'teacher');
        [$classA] = $this->createAcademicClasses($admin->id);

        $subject = Subject::create([
            'code' => 'ANAT-101',
            'name' => 'Anatomy I',
            'credit_hours' => 3,
            'delivery_type' => 'theory',
        ]);
        $offering = CourseOffering::create([
            'offering_code' => 'BSN-S1-ANAT-A',
            'academic_term_id' => $classA->academic_term_id,
            'subject_id' => $subject->id,
            'section' => 'A',
            'status' => 'active',
        ]);
        TeacherAssignment::create([
            'course_offering_id' => $offering->id,
            'teacher_user_id' => $teacher1->id,
            'assignment_role' => 'lead',
            'assigned_by' => $admin->id,
        ]);

        $stuUser1 = $this->createTenantUser('Ayesha Khan', 'bsn-2026-001', 'student');
        $stu1 = Student::create([
            'user_id' => $stuUser1->id,
            'program_id' => $classA->program_id,
            'cohort_id' => $classA->cohort_id,
            'academic_status' => 'active',
            'admission_date' => now()->toDateString(),
        ]);
        StudentEnrollment::create([
            'student_id' => $stu1->id,
            'academic_term_id' => $classA->academic_term_id,
            'enrolled_at' => now()->toDateString(),
            'status' => 'active',
        ]);

        $stuUser2 = $this->createTenantUser('Bilal Ahmed', 'bsn-2026-002', 'student');
        $stu2 = Student::create([
            'user_id' => $stuUser2->id,
            'program_id' => $classA->program_id,
            'cohort_id' => $classA->cohort_id,
            'academic_status' => 'active',
            'admission_date' => now()->toDateString(),
        ]);
        StudentEnrollment::create([
            'student_id' => $stu2->id,
            'academic_term_id' => $classA->academic_term_id,
            'enrolled_at' => now()->toDateString(),
            'status' => 'active',
        ]);

        // 1. Teacher opens Attendance in 1 click (only Subject required) and lands straight on P/A switch + QR view
        $startRes = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($teacher1, 'tenant')
            ->post('http://demo.test/attendance/sessions', [
                'course_offering_id' => $offering->id,
                'attendance_date' => now()->toDateString(),
            ]);

        $session = AttendanceSession::latest('id')->firstOrFail();
        $startRes->assertRedirect("http://demo.test/attendance/sessions/{$session->id}");

        $showRes = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($teacher1, 'tenant')
            ->get("http://demo.test/attendance/sessions/{$session->id}");

        $showRes->assertOk();
        $showRes->assertSee('Manual Roll Call (P / A Switch)');
        $showRes->assertSee('Student QR Code Check-in');
        $showRes->assertSee('Ayesha Khan');
        $showRes->assertSee('Bilal Ahmed');

        // 2. Teacher submits P / A records for active enrolled students
        $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($teacher1, 'tenant')
            ->post("http://demo.test/attendance/sessions/{$session->id}/manual", [
                'records' => [
                    $stu1->id => 'present',
                    $stu2->id => 'absent',
                ],
            ])
            ->assertRedirect();

        $this->assertSame('present', AttendanceRecord::where('attendance_session_id', $session->id)->where('student_id', $stu1->id)->value('status'));
        $this->assertSame('absent', AttendanceRecord::where('attendance_session_id', $session->id)->where('student_id', $stu2->id)->value('status'));

        // 3. Rotating QR code works cleanly
        $qrRes = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($teacher1, 'tenant')
            ->postJson("http://demo.test/attendance/sessions/{$session->id}/qr");
        $qrRes->assertOk()->assertJsonStructure(['scan_url', 'valid_for_seconds']);

        // 3b. Attendance index groups sessions Semester-wise & shows uploaded count
        $attIdx = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($teacher1, 'tenant')
            ->get('http://demo.test/attendance');
        $attIdx->assertOk()
            ->assertSee('Semester 1')
            ->assertSee('2 uploaded');

        // 3c. Teacher/Admin views Semester-wise analytics & full detailed Low Attendance list (Bilal = 0% < 75%)
        $anaRes = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($teacher1, 'tenant')
            ->get("http://demo.test/admin/attendance/analytics?academic_term_id={$classA->academic_term_id}&threshold=75");
        $anaRes->assertOk()
            ->assertSee('Semester-Wise Attendance')
            ->assertSee('Full List of Students With Low Attendance')
            ->assertSee('Bilal Ahmed')
            ->assertSee('Semester 1');

        // 3d. Low-only printable list and CSV contain Bilal Ahmed (0%) and exclude Ayesha Khan (100%)
        $lowPrint = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($teacher1, 'tenant')
            ->get("http://demo.test/admin/attendance/analytics/print?academic_term_id={$classA->academic_term_id}&threshold=75&low_only=1");
        $lowPrint->assertOk()
            ->assertSee('Bilal Ahmed')
            ->assertDontSee('Ayesha Khan');

        $lowCsv = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($teacher1, 'tenant')
            ->get("http://demo.test/admin/attendance/analytics/export?academic_term_id={$classA->academic_term_id}&threshold=75&low_only=1");
        $lowCsv->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        // 3e. Student portal shows Semester-wise attendance standing
        $stuPortalRes = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($stuUser1, 'tenant')
            ->get('http://demo.test/my/attendance');
        $this->assertSame(200, $stuPortalRes->status(), 'Redirected to: '.($stuPortalRes->headers->get('Location') ?? 'none'));
        $stuPortalRes->assertSee('Semester-Wise Attendance Standing')
            ->assertSee('Semester 1')
            ->assertSee('100%');

        // 3f. Teacher saves & uploads with after_save=close in 1 click
        $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($teacher1, 'tenant')
            ->post("http://demo.test/attendance/sessions/{$session->id}/manual", [
                'after_save' => 'close',
                'records' => [
                    $stu1->id => 'present',
                    $stu2->id => 'absent',
                ],
            ])
            ->assertSessionHas('status');
        $this->assertSame('closed', $session->fresh()->status);

        // 4. Faculty / Staff Attendance (Manual P/A switches + Biometric shortcut)
        $staff1 = StaffProfile::create([
            'user_id' => $teacher1->id,
            'employee_number' => 'FAC-001',
            'designation' => 'Lecturer',
            'employment_type' => 'full_time',
            'status' => 'active',
        ]);
        $staff2 = StaffProfile::create([
            'user_id' => $teacher2->id,
            'employee_number' => 'FAC-002',
            'designation' => 'Professor',
            'employment_type' => 'full_time',
            'status' => 'active',
        ]);

        $hrRes = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->get('http://demo.test/admin/hr');
        $hrRes->assertOk();
        $hrRes->assertSee('Faculty & Staff Attendance (Manual P/A & Biometric)');
        $hrRes->assertSee('Dr. Nadia');
        $hrRes->assertSee('Prof. Tariq');
        $hrRes->assertSee('Biometric Machine');

        $today = now()->toDateString();
        $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->post('http://demo.test/admin/hr/attendance/bulk', [
                'attendance_date' => $today,
                'shift' => 'day',
                'records' => [
                    $staff1->id => 'present',
                    $staff2->id => 'absent',
                ],
            ])
            ->assertRedirect("http://demo.test/admin/hr?date={$today}");

        $this->assertSame('present', StaffAttendance::where('staff_profile_id', $staff1->id)->whereDate('attendance_date', $today)->value('status'));
        $this->assertSame('absent', StaffAttendance::where('staff_profile_id', $staff2->id)->whereDate('attendance_date', $today)->value('status'));
    }

    public function test_semester_wise_folders_and_cumulative_multi_semester_rollup_across_modules(): void
    {
        $college = $this->createCollege('Demo College', 'demo', 'demo.test', $this->tenantDbPath);
        $this->connectTenant($this->tenantDbPath);

        $admin = $this->createTenantUser('Admin Demo', 'admin.demo10', 'college_admin');
        $teacher = $this->createTenantUser('Instructor Khan', 'teacher10', 'teacher');
        $studentUser = $this->createTenantUser('Sara Student', 'bsn-s10', 'student');

        [$classA, $classB] = $this->createAcademicClasses($admin->id);
        $term1 = AcademicTerm::findOrFail($classA->academic_term_id);
        $program = Program::findOrFail($classA->program_id);
        $cohort = Cohort::findOrFail($classA->cohort_id);
        $session = AcademicSession::findOrFail($term1->academic_session_id);

        $term2 = AcademicTerm::create([
            'program_id' => $program->id,
            'academic_session_id' => $session->id,
            'semester_number' => 2,
            'starts_on' => '2025-07-01',
            'ends_on' => '2025-12-31',
            'status' => 'active',
        ]);

        $classSem2 = AcademicClass::create([
            'class_code' => 'BSN-2025-S2-A',
            'name' => 'BSN Semester 2 — Section A',
            'program_id' => $program->id,
            'academic_term_id' => $term2->id,
            'cohort_id' => $cohort->id,
            'section' => 'A',
            'capacity' => 60,
            'status' => 'active',
            'created_by' => $admin->id,
        ]);

        $student = Student::create([
            'user_id' => $studentUser->id,
            'program_id' => $program->id,
            'cohort_id' => $cohort->id,
            'admission_date' => '2025-01-10',
            'academic_status' => 'active',
        ]);

        AcademicClassMembership::create([
            'academic_class_id' => $classA->id,
            'student_id' => $student->id,
            'joined_on' => now()->toDateString(),
            'status' => 'active',
            'assigned_by' => $admin->id,
        ]);
        AcademicClassMembership::create([
            'academic_class_id' => $classSem2->id,
            'student_id' => $student->id,
            'joined_on' => now()->toDateString(),
            'status' => 'active',
            'assigned_by' => $admin->id,
        ]);

        StudentEnrollment::create([
            'student_id' => $student->id,
            'academic_term_id' => $term1->id,
            'enrolled_at' => now()->toDateString(),
            'status' => 'active',
        ]);
        StudentEnrollment::create([
            'student_id' => $student->id,
            'academic_term_id' => $term2->id,
            'enrolled_at' => now()->toDateString(),
            'status' => 'active',
        ]);

        $subject1 = Subject::create([
            'code' => 'ANAT-101',
            'name' => 'Anatomy I',
            'credit_hours' => 3,
            'delivery_type' => 'theory',
        ]);
        $subject2 = Subject::create([
            'code' => 'PHARM-201',
            'name' => 'Pharmacology II',
            'credit_hours' => 3,
            'delivery_type' => 'theory',
        ]);

        $offering1 = CourseOffering::create([
            'academic_term_id' => $term1->id,
            'subject_id' => $subject1->id,
            'section' => 'A',
            'offering_code' => 'BSN-S1-ANAT',
            'status' => 'active',
        ]);
        $offering2 = CourseOffering::create([
            'academic_term_id' => $term2->id,
            'subject_id' => $subject2->id,
            'section' => 'A',
            'offering_code' => 'BSN-S2-PHARM',
            'status' => 'active',
        ]);

        CourseResult::create([
            'course_offering_id' => $offering1->id,
            'student_id' => $student->id,
            'total_marks' => 80,
            'total_possible' => 100,
            'percentage' => 80,
            'grade' => 'A',
            'grade_points' => 3.7,
            'is_pass' => true,
            'status' => 'published',
            'published_at' => now(),
        ]);
        CourseResult::create([
            'course_offering_id' => $offering2->id,
            'student_id' => $student->id,
            'total_marks' => 90,
            'total_possible' => 100,
            'percentage' => 90,
            'grade' => 'A+',
            'grade_points' => 4.0,
            'is_pass' => true,
            'status' => 'published',
            'published_at' => now(),
        ]);

        $room = Room::create([
            'code' => 'LH-1',
            'name' => 'Lecture Hall 1',
            'capacity' => 60,
            'room_type' => 'classroom',
            'status' => 'active',
        ]);
        TimetableEntry::create([
            'course_offering_id' => $offering1->id,
            'cohort_id' => $cohort->id,
            'teacher_user_id' => $teacher->id,
            'room_id' => $room->id,
            'day_of_week' => 1,
            'starts_at' => '09:00',
            'ends_at' => '10:00',
            'status' => 'published',
        ]);
        TimetableEntry::create([
            'course_offering_id' => $offering2->id,
            'cohort_id' => $cohort->id,
            'teacher_user_id' => $teacher->id,
            'room_id' => $room->id,
            'day_of_week' => 2,
            'starts_at' => '11:00',
            'ends_at' => '12:00',
            'status' => 'published',
        ]);

        $site = HospitalSite::create(['code' => 'KTH-01', 'name' => 'City Teaching Hospital', 'status' => 'active']);
        $ward = HospitalWard::create(['hospital_site_id' => $site->id, 'code' => 'ICU-A', 'name' => 'Surgical ICU', 'capacity' => 20, 'status' => 'active']);
        ClinicalRotation::create([
            'code' => 'ROT-S2-01',
            'course_offering_id' => $offering2->id,
            'cohort_id' => $cohort->id,
            'hospital_site_id' => $site->id,
            'hospital_ward_id' => $ward->id,
            'starts_on' => '2025-08-01',
            'ends_on' => '2025-08-30',
            'max_students' => 10,
            'required_hours' => 40,
            'status' => 'active',
        ]);

        $feeStructure = FeeStructure::create([
            'code' => 'BSN-TUITION',
            'name' => 'BSN Semester Tuition',
            'status' => 'active',
            'created_by' => $admin->id,
        ]);
        $assignment = StudentFeeAssignment::create([
            'student_id' => $student->id,
            'fee_structure_id' => $feeStructure->id,
            'academic_session_id' => $session->id,
            'assigned_by' => $admin->id,
            'status' => 'active',
        ]);

        $invoiceSem1 = FeeInvoice::create([
            'student_fee_assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'invoice_number' => 'INV-S1-001',
            'challan_type' => 'Semester 1 Tuition Fee',
            'issue_date' => '2025-01-15',
            'due_date' => '2025-02-15',
            'subtotal' => 25000,
            'discount_amount' => 0,
            'fine_amount' => 0,
            'total_amount' => 25000,
            'status' => 'unpaid',
            'created_by' => $admin->id,
        ]);
        $invoiceSem2 = FeeInvoice::create([
            'student_fee_assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'invoice_number' => 'INV-S2-001',
            'challan_type' => 'Semester 2 Tuition Fee',
            'issue_date' => '2025-07-15',
            'due_date' => '2025-08-15',
            'subtotal' => 30000,
            'discount_amount' => 0,
            'fine_amount' => 0,
            'total_amount' => 30000,
            'status' => 'unpaid',
            'created_by' => $admin->id,
        ]);

        // 1. Users & Academics Classes Semester Folders + Filtering
        $usersRes = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->get("http://demo.test/admin/users?academic_term_id={$term2->id}");
        $usersRes->assertOk();
        $usersRes->assertSee('Semester 2');
        $usersRes->assertSee('BSN-2025-S2-A');

        $classesRes = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->get("http://demo.test/admin/academics/classes?academic_term_id={$term2->id}");
        $classesRes->assertOk();
        $classesRes->assertSee('BSN-2025-S2-A');
        $classesRes->assertDontSee('BSN-2025-S1-A');

        // 2. Examinations Semester Filtering + Student Multi-Semester Cumulative Results
        $examsRes = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->get("http://demo.test/admin/examinations?academic_term_id={$term2->id}");
        $examsRes->assertOk();
        $examsRes->assertSee('Pharmacology II');
        $examsRes->assertDontSee('Anatomy I');

        $studentResultsRes = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($studentUser, 'tenant')
            ->get('http://demo.test/my/results');
        $studentResultsRes->assertOk();
        $studentResultsRes->assertSee('170.00 / 200.00');
        $studentResultsRes->assertSee('85.00%');
        $studentResultsRes->assertSee('3.85');
        $studentResultsRes->assertSee('2 / 2');
        $studentResultsRes->assertSee('Anatomy I');
        $studentResultsRes->assertSee('Pharmacology II');

        // 3. Finance Semester Summary + Student Finance Semester Folders & Cumulative Total
        $financeRes = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->get('http://demo.test/admin/finance');
        $financeRes->assertOk();
        $financeRes->assertSee('Semester-Wise Fee Summary');
        $financeRes->assertSee('55,000.00');

        $studentFinanceRes = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($studentUser, 'tenant')
            ->get('http://demo.test/my/fees');
        $studentFinanceRes->assertOk();
        $studentFinanceRes->assertSee('PKR 55,000.00');
        $studentFinanceRes->assertSee('INV-S1-001');
        $studentFinanceRes->assertSee('INV-S2-001');

        // 4. Timetable & Clinical Semester Filtering
        $timetableRes = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->get("http://demo.test/admin/timetable?academic_term_id={$term2->id}");
        $timetableRes->assertOk();
        $timetableRes->assertSee('Pharmacology II');
        $timetableRes->assertSee('1 class slot(s)');
        $timetableRes->assertDontSee('📁 BSN · Semester 1');

        $clinicalRes = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->get("http://demo.test/admin/clinical?academic_term_id={$term2->id}");
        $clinicalRes->assertOk();
        $clinicalRes->assertSee('ROT-S2-01');
        $clinicalRes->assertSee('Surgical ICU');
    }

    public function test_student_day_one_to_current_payment_route_and_carried_forward_arrears(): void
    {
        $college = $this->createCollege('Demo College', 'demo', 'demo.test', $this->tenantDbPath);
        $this->connectTenant($this->tenantDbPath);

        $admin = $this->createTenantUser('Accountant Demo', 'acct.demo', 'accountant');
        $studentUser = $this->createTenantUser('Zainab Ali', 'bsn-ledger-01', 'student');

        [$classA] = $this->createAcademicClasses($admin->id);
        $term1 = AcademicTerm::findOrFail($classA->academic_term_id);
        $program = Program::findOrFail($classA->program_id);
        $cohort = Cohort::findOrFail($classA->cohort_id);
        $session = AcademicSession::findOrFail($term1->academic_session_id);

        $student = Student::create([
            'user_id' => $studentUser->id,
            'program_id' => $program->id,
            'cohort_id' => $cohort->id,
            'admission_date' => '2025-01-05',
            'academic_status' => 'active',
        ]);

        StudentEnrollment::create([
            'student_id' => $student->id,
            'academic_term_id' => $term1->id,
            'enrolled_at' => '2025-01-05',
            'status' => 'active',
        ]);

        $feeStructure = FeeStructure::create([
            'code' => 'LEDGER-FEE',
            'name' => 'BSN Tuition',
            'status' => 'active',
            'created_by' => $admin->id,
        ]);
        $assignment = StudentFeeAssignment::create([
            'student_id' => $student->id,
            'fee_structure_id' => $feeStructure->id,
            'academic_session_id' => $session->id,
            'assigned_by' => $admin->id,
            'status' => 'active',
        ]);

        // Semester 1 invoice (25,000), student pays 10,000 -> leaves 15,000 unpaid arrears
        $inv1 = FeeInvoice::create([
            'student_fee_assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'invoice_number' => 'INV-LED-S1',
            'challan_type' => 'Semester 1 Tuition Fee',
            'issue_date' => '2025-01-10',
            'due_date' => '2025-02-10',
            'subtotal' => 25000,
            'discount_amount' => 0,
            'fine_amount' => 0,
            'total_amount' => 25000,
            'status' => 'partial',
            'created_by' => $admin->id,
        ]);

        FeePayment::create([
            'fee_invoice_id' => $inv1->id,
            'receipt_number' => 'RCP-LED-001',
            'amount' => 10000,
            'payment_method' => 'bank_challan',
            'reference' => 'SLIP-100',
            'received_by' => $admin->id,
            'received_at' => '2025-02-01 10:15:00',
            'status' => 'posted',
        ]);

        // Semester 2 starts -> new 30,000 billed; old 15,000 + new 30,000 = 45,000 combined due
        $inv2 = FeeInvoice::create([
            'student_fee_assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'invoice_number' => 'INV-LED-S2',
            'challan_type' => 'Semester 2 Tuition Fee',
            'issue_date' => '2025-07-10',
            'due_date' => '2025-08-10',
            'subtotal' => 30000,
            'discount_amount' => 0,
            'fine_amount' => 0,
            'total_amount' => 30000,
            'status' => 'unpaid',
            'created_by' => $admin->id,
        ]);

        // 1. Admin/Accountant Day-1-to-Today Payment Route page & CSV
        $adminLedger = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->get("http://demo.test/admin/finance/students/{$student->id}/ledger");
        $adminLedger->assertOk()
            ->assertSee('Student Payment Route & Running Ledger')
            ->assertSee('RCP-LED-001')
            ->assertSee('INV-LED-S1')
            ->assertSee('INV-LED-S2')
            ->assertSee('25,000.00')
            ->assertSee('15,000.00')
            ->assertSee('45,000.00');

        $csvRes = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->get("http://demo.test/admin/finance/students/{$student->id}/ledger?csv=1");
        $csvRes->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        // 2. Semester 2 printed challan shows Previous Unpaid Arrears + Total Combined Due
        $challanRes = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($studentUser, 'tenant')
            ->get("http://demo.test/my/fees/{$inv2->id}/challan");
        $challanRes->assertOk()
            ->assertSee('Previous Unpaid Arrears (Other Semesters):')
            ->assertSee('+ PKR 15,000.00')
            ->assertSee('Total Combined Balance Due (Old + Current):')
            ->assertSee('PKR 45,000.00');

        // 3. Student Fee Portal includes full Day-1-to-Today timeline & CSV export
        $studentFees = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($studentUser, 'tenant')
            ->get('http://demo.test/my/fees');
        $studentFees->assertOk()
            ->assertSee('Complete Payment Route & Running Ledger')
            ->assertSee('RCP-LED-001')
            ->assertSee('PKR 45,000.00');

        $stuCsv = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($studentUser, 'tenant')
            ->get('http://demo.test/my/fees/ledger/export');
        $stuCsv->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_simple_whole_semester_change_preserves_old_records_and_creates_next_semester(): void
    {
        $college = $this->createCollege('Demo College', 'demo', 'demo.test', $this->tenantDbPath);
        $this->connectTenant($this->tenantDbPath);

        $admin = $this->createTenantUser('Admin Demo', 'admin.semshift', 'college_admin');
        $studentUser = $this->createTenantUser('Ayesha Semester3', 'bsn-sem3-01', 'student');

        $dept = Department::create(['code' => 'NURS', 'name' => 'Nursing', 'status' => 'active']);
        $program = Program::create([
            'department_id' => $dept->id,
            'code' => 'BSN',
            'name' => 'BS Nursing',
            'duration_semesters' => 8,
            'status' => 'active',
        ]);
        $session = AcademicSession::create([
            'code' => '2025-2026',
            'name' => 'Session 2025-2026',
            'starts_on' => '2025-01-01',
            'ends_on' => '2026-12-31',
            'status' => 'active',
        ]);
        $term3 = AcademicTerm::create([
            'program_id' => $program->id,
            'academic_session_id' => $session->id,
            'semester_number' => 3,
            'starts_on' => '2025-09-01',
            'ends_on' => '2026-01-31',
            'status' => 'active',
        ]);
        $cohort = Cohort::create([
            'program_id' => $program->id,
            'code' => 'BSN-2024',
            'name' => 'BSN Batch 2024',
            'starting_year' => 2024,
            'status' => 'active',
        ]);
        $class3A = AcademicClass::create([
            'class_code' => 'BSN-S3-A',
            'name' => 'BSN Semester 3 — Section A',
            'program_id' => $program->id,
            'academic_term_id' => $term3->id,
            'cohort_id' => $cohort->id,
            'section' => 'A',
            'capacity' => 60,
            'status' => 'active',
            'created_by' => $admin->id,
        ]);

        $student = Student::create([
            'user_id' => $studentUser->id,
            'program_id' => $program->id,
            'cohort_id' => $cohort->id,
            'admission_date' => '2024-09-01',
            'academic_status' => 'active',
        ]);

        StudentEnrollment::create([
            'student_id' => $student->id,
            'academic_term_id' => $term3->id,
            'enrolled_at' => '2025-09-01',
            'status' => 'enrolled',
        ]);

        DB::connection('tenant')->table('academic_class_memberships')->insert([
            'academic_class_id' => $class3A->id,
            'student_id' => $student->id,
            'joined_on' => '2025-09-01',
            'status' => 'active',
            'added_by' => $admin->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Pre-existing Semester 3 fee invoice + exam result + attendance must stay intact
        $feeStructure = FeeStructure::create([
            'code' => 'S3-TUITION',
            'name' => 'Sem 3 Tuition',
            'status' => 'active',
            'created_by' => $admin->id,
        ]);
        $assignment = StudentFeeAssignment::create([
            'student_id' => $student->id,
            'fee_structure_id' => $feeStructure->id,
            'academic_session_id' => $session->id,
            'assigned_by' => $admin->id,
            'status' => 'active',
        ]);
        $oldInvoice = FeeInvoice::create([
            'student_fee_assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'invoice_number' => 'INV-S3-KEEP',
            'challan_type' => 'Semester 3 Tuition Fee',
            'issue_date' => '2025-09-10',
            'due_date' => '2025-10-10',
            'subtotal' => 28000,
            'discount_amount' => 0,
            'fine_amount' => 0,
            'total_amount' => 28000,
            'status' => 'unpaid',
            'created_by' => $admin->id,
        ]);

        // 1. Sidebar says Change semester instead of Student lifecycle
        $page = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->get('http://demo.test/admin/academics/lifecycle');
        $page->assertOk()
            ->assertSee('Change Semester')
            ->assertSee('Change Current Semester to Next Semester')
            ->assertDontSee('Student Selection');

        // 2. Execute 1-click whole-semester shift: Semester 3 -> Semester 4
        $shiftRes = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->post('http://demo.test/admin/academics/lifecycle/shift-semester', [
                'source_term_id' => $term3->id,
                'next_semester_number' => 4,
                'effective_on' => now()->toDateString(),
            ]);
        $shiftRes->assertRedirect('http://demo.test/admin/academics/lifecycle');

        // Verify Semester 4 term + Section A class created & student enrolled
        $term4 = AcademicTerm::where('program_id', $program->id)->where('semester_number', 4)->first();
        $this->assertNotNull($term4);

        $class4A = AcademicClass::where('academic_term_id', $term4->id)->where('section', 'A')->first();
        $this->assertNotNull($class4A);
        $this->assertStringContainsString('Semester 4', $class4A->name);

        // Old Semester 3 enrollment and class membership remain saved as 'completed', not deleted!
        $this->assertSame('completed', StudentEnrollment::where('student_id', $student->id)->where('academic_term_id', $term3->id)->value('status'));
        $this->assertSame('enrolled', StudentEnrollment::where('student_id', $student->id)->where('academic_term_id', $term4->id)->value('status'));
        $this->assertSame('completed', DB::connection('tenant')->table('academic_class_memberships')->where('student_id', $student->id)->where('academic_class_id', $class3A->id)->value('status'));
        $this->assertSame('active', DB::connection('tenant')->table('academic_class_memberships')->where('student_id', $student->id)->where('academic_class_id', $class4A->id)->value('status'));

        // Old unpaid fee invoice from Semester 3 remains intact and active!
        $this->assertNotNull(FeeInvoice::find($oldInvoice->id));

        // 3. Both old Semester 3 and new Semester 4 remain inspectable in Users & Classes
        $oldSemUsers = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->get("http://demo.test/admin/users?role=student&academic_term_id={$term3->id}");
        $oldSemUsers->assertOk()->assertSee('Ayesha Semester3');

        $newSemUsers = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->get("http://demo.test/admin/users?role=student&academic_term_id={$term4->id}");
        $newSemUsers->assertOk()->assertSee('Ayesha Semester3');
    }

    private function createAcademicClasses(int $creatorId): array
    {
        $department = Department::create([
            'code' => 'NURS',
            'name' => 'Department of Nursing',
            'status' => 'active',
        ]);

        $program = Program::create([
            'department_id' => $department->id,
            'code' => 'BSN',
            'name' => 'BS Nursing (Generic)',
            'duration_semesters' => 8,
            'status' => 'active',
        ]);

        $session = AcademicSession::create([
            'code' => '2025-2026',
            'name' => 'Academic Year 2025-2026',
            'starts_on' => '2025-01-01',
            'ends_on' => '2026-12-31',
            'status' => 'active',
        ]);

        $term = AcademicTerm::create([
            'program_id' => $program->id,
            'academic_session_id' => $session->id,
            'semester_number' => 1,
            'starts_on' => '2025-01-10',
            'ends_on' => '2025-06-30',
            'status' => 'active',
        ]);

        $cohort = Cohort::create([
            'program_id' => $program->id,
            'code' => 'BSN-2025',
            'name' => 'BSN Batch 2025',
            'starting_year' => 2025,
            'status' => 'active',
        ]);

        $classA = AcademicClass::create([
            'class_code' => 'BSN-2025-S1-A',
            'name' => 'BSN Semester 1 — Section A',
            'program_id' => $program->id,
            'academic_term_id' => $term->id,
            'cohort_id' => $cohort->id,
            'section' => 'A',
            'capacity' => 60,
            'status' => 'active',
            'created_by' => $creatorId,
        ]);

        $classB = AcademicClass::create([
            'class_code' => 'BSN-2025-S1-B',
            'name' => 'BSN Semester 1 — Section B',
            'program_id' => $program->id,
            'academic_term_id' => $term->id,
            'cohort_id' => $cohort->id,
            'section' => 'B',
            'capacity' => 60,
            'status' => 'active',
            'created_by' => $creatorId,
        ]);

        return [$classA, $classB];
    }

    private function createCollege(string $name, string $slug, string $host, string $tenantDbPath): College
    {
        $uuid = (string) Str::uuid();
        $college = College::create([
            'tenant_uuid' => $uuid,
            'name' => $name,
            'slug' => $slug,
            'status' => 'active',
            'plan_key' => 'standard',
            'timezone' => 'Asia/Karachi',
            'locale' => 'en',
        ]);

        CollegeDomain::create([
            'college_id' => $college->id,
            'hostname' => $host,
            'type' => 'custom',
            'is_primary' => true,
            'verified_at' => now(),
        ]);

        TenantDatabase::create([
            'college_id' => $college->id,
            'database_name' => $tenantDbPath,
            'role_name' => 'role_'.$slug,
            'encrypted_credentials' => Crypt::encryptString(json_encode([
                'host' => '127.0.0.1',
                'port' => '5433',
                'database' => $tenantDbPath,
                'username' => 'test',
                'password' => 'test',
            ], JSON_THROW_ON_ERROR)),
            'schema_version' => '1.0.0',
            'status' => 'ready',
        ]);

        Config::set('database.connections.tenant.database', $tenantDbPath);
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

    private function connectTenant(string $tenantDbPath): void
    {
        Config::set('database.connections.tenant.driver', 'sqlite');
        Config::set('database.connections.tenant.database', $tenantDbPath);
        DB::purge('tenant');
        DB::reconnect('tenant');
    }

    private function createTenantUser(string $name, string $username, string $roleSlug): TenantUser
    {
        $user = TenantUser::create([
            'public_id' => (string) Str::uuid(),
            'name' => $name,
            'username' => $username,
            'email' => "{$username}@example.com",
            'password' => Hash::make('secret123'),
            'status' => 'active',
        ]);

        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();
        $user->roles()->attach($role->id);

        return $user;
    }
}
