<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Cohort;
use App\Models\College;
use App\Models\CollegeDomain;
use App\Models\FeeHead;
use App\Models\FeeInstallmentChallan;
use App\Models\FeeInvoice;
use App\Models\FeeNotification;
use App\Models\FeeStructure;
use App\Models\Program;
use App\Models\Role;
use App\Models\Student;
use App\Models\StudentFeeAssignment;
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

class FinanceFeeChallanTest extends TestCase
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
        $this->centralDbPath = "{$dir}/central_fin_{$token}.sqlite";
        $this->tenantDbPath = "{$dir}/tenant_fin_{$token}.sqlite";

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

    public function test_accountant_can_view_finance_dashboard_and_export_csv(): void
    {
        $college = $this->createCollege('Demo Nursing College', 'demo', 'demo.test', $this->tenantDbPath);
        $this->connectTenant($this->tenantDbPath);

        $accountant = $this->createTenantUser('Accountant Demo', 'accountant_demo', 'accountant');

        $response = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($accountant, 'tenant')
            ->get('http://demo.test/admin/finance');

        $response->assertOk();
        $response->assertSee('Finance & Fee Management');
        $response->assertSee('Fee Categories (Fee Heads)');

        $exportResponse = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($accountant, 'tenant')
            ->get('http://demo.test/admin/finance/reports/export');

        $exportResponse->assertOk();
        $exportResponse->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_admin_and_student_can_view_and_download_3_copy_bank_challan(): void
    {
        $college = $this->createCollege('Demo Nursing College', 'demo', 'demo.test', $this->tenantDbPath);
        $this->connectTenant($this->tenantDbPath);

        $admin = $this->createTenantUser('Admin Demo', 'admin_demo', 'college_admin');
        $studentUser = $this->createTenantUser('Student Demo', 'bsn-2025-0001', 'student');
        $otherStudentUser = $this->createTenantUser('Other Student', 'bsn-2025-0002', 'student');

        $program = Program::create([
            'code' => 'BSN',
            'name' => 'BS Nursing (Generic)',
            'duration_semesters' => 8,
            'status' => 'active',
        ]);

        $cohort = Cohort::create([
            'program_id' => $program->id,
            'code' => 'BSN-2025',
            'name' => 'BSN Fall 2025',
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

        $otherStudent = Student::create([
            'user_id' => $otherStudentUser->id,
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
            'amount' => 60000.00,
        ]);

        $installment = $structure->installments()->create([
            'installment_number' => 1,
            'label' => 'Full Payment',
            'due_date' => now()->addDays(20)->toDateString(),
            'percentage' => 100,
        ]);

        $assignment = StudentFeeAssignment::create([
            'student_id' => $student->id,
            'fee_structure_id' => $structure->id,
            'assigned_by' => $admin->id,
            'status' => 'active',
        ]);

        $invoice = FeeInvoice::create([
            'student_fee_assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'installment_id' => $installment->id,
            'invoice_number' => 'NEX-TEST123456',
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(20)->toDateString(),
            'subtotal' => 60000.00,
            'discount_amount' => 0.00,
            'fine_amount' => 0.00,
            'total_amount' => 60000.00,
            'status' => 'unpaid',
            'created_by' => $admin->id,
        ]);

        $invoice->items()->create([
            'fee_head_id' => $feeHead->id,
            'description' => 'Tuition Fee',
            'amount' => 60000.00,
        ]);

        // 1. Admin can view Challan (HTML with 3 copies)
        $adminChallanResponse = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->get("http://demo.test/admin/finance/invoices/{$invoice->id}/challan");

        $adminChallanResponse->assertOk();
        $adminChallanResponse->assertSee('Bank Copy');
        $adminChallanResponse->assertSee('College Copy');
        $adminChallanResponse->assertSee('Student Copy');
        $adminChallanResponse->assertSee('NEX-TEST123456');
        $adminChallanResponse->assertSee('60,000.00');

        // 2. Admin can download Challan as PDF
        $adminPdfResponse = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->get("http://demo.test/admin/finance/invoices/{$invoice->id}/challan?pdf=1");

        $adminPdfResponse->assertOk();
        $adminPdfResponse->assertHeader('content-disposition', 'attachment; filename=challan-NEX-TEST123456.pdf');

        // 3. Student can view their fees portal
        $studentPortalResponse = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($studentUser, 'tenant')
            ->get('http://demo.test/my/fees');

        $studentPortalResponse->assertOk();
        $studentPortalResponse->assertSee('My Fee Account', false);
        $studentPortalResponse->assertSee('NEX-TEST123456');

        // 4. Student can view their own Challan
        $studentChallanResponse = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($studentUser, 'tenant')
            ->get("http://demo.test/my/fees/{$invoice->id}/challan");

        $studentChallanResponse->assertOk();
        $studentChallanResponse->assertSee('Bank Copy');
        $studentChallanResponse->assertSee('Student Copy');

        // 5. Student can download their own Challan PDF
        $studentPdfResponse = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($studentUser, 'tenant')
            ->get("http://demo.test/my/fees/{$invoice->id}/challan?pdf=1");

        $studentPdfResponse->assertOk();
        $studentPdfResponse->assertHeader('content-disposition', 'attachment; filename=challan-NEX-TEST123456.pdf');

        // 6. Other student cannot access this student's challan (403)
        $unauthorizedResponse = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($otherStudentUser, 'tenant')
            ->get("http://demo.test/my/fees/{$invoice->id}/challan");

        $unauthorizedResponse->assertStatus(403);
    }

    public function test_recording_payment_and_fine_adjustment_updates_balance(): void
    {
        $college = $this->createCollege('Demo Nursing College', 'demo', 'demo.test', $this->tenantDbPath);
        $this->connectTenant($this->tenantDbPath);

        $admin = $this->createTenantUser('Admin Demo', 'admin_demo', 'college_admin');
        $studentUser = $this->createTenantUser('Student Demo', 'bsn-2025-0001', 'student');

        $student = Student::create([
            'user_id' => $studentUser->id,
            'academic_status' => 'active',
            'admission_date' => now()->toDateString(),
        ]);

        $feeHead = FeeHead::create([
            'code' => 'TUITION_TEST',
            'name' => 'Tuition Fee',
            'is_mandatory' => true,
        ]);

        $structure = FeeStructure::create([
            'code' => 'BSN-TEST-STRUCT',
            'name' => 'BSN Test Structure',
            'status' => 'active',
        ]);

        $structure->items()->create([
            'fee_head_id' => $feeHead->id,
            'amount' => 50000.00,
        ]);

        $installment = $structure->installments()->create([
            'installment_number' => 1,
            'label' => 'First Installment',
            'percentage' => 100,
        ]);

        $assignment = StudentFeeAssignment::create([
            'student_id' => $student->id,
            'fee_structure_id' => $structure->id,
            'assigned_by' => $admin->id,
            'status' => 'active',
        ]);

        $invoice = FeeInvoice::create([
            'student_fee_assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'installment_id' => $installment->id,
            'invoice_number' => 'NEX-PAYTEST1',
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(15)->toDateString(),
            'subtotal' => 50000.00,
            'discount_amount' => 0.00,
            'fine_amount' => 0.00,
            'total_amount' => 50000.00,
            'status' => 'unpaid',
            'created_by' => $admin->id,
        ]);

        // Record partial payment
        $paymentResponse = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->post("http://demo.test/admin/finance/invoices/{$invoice->id}/payments", [
                'amount' => 20000.00,
                'payment_method' => 'bank_transfer',
                'reference' => 'NBP-TXN-99881',
            ]);

        $paymentResponse->assertSessionHas('status');

        $invoice->refresh();
        $this->assertSame('partial', $invoice->status);
        $this->assertEquals(20000.00, $invoice->paid_amount);
        $this->assertEquals(30000.00, $invoice->balance);

        // Record remaining payment
        $fullPaymentResponse = $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($admin, 'tenant')
            ->post("http://demo.test/admin/finance/invoices/{$invoice->id}/payments", [
                'amount' => 30000.00,
                'payment_method' => 'cash',
                'reference' => 'CASH-001',
            ]);

        $fullPaymentResponse->assertSessionHas('status');

        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertEquals(50000.00, $invoice->paid_amount);
        $this->assertEquals(0.00, $invoice->balance);
    }

    public function test_fee_notifications_custom_installment_challan_and_paid_proof_upload(): void
    {
        Storage::fake('local');

        $college = $this->createCollege('Demo Nursing College', 'demo', 'demo.test', $this->tenantDbPath);
        $this->connectTenant($this->tenantDbPath);

        $accountant = $this->createTenantUser('Accountant Demo', 'accountant_demo', 'accountant');
        $studentUser = $this->createTenantUser('Student Demo', 'bsn-2025-0001', 'student');

        $program = Program::create([
            'code' => 'BSN',
            'name' => 'BS Nursing (Generic)',
            'duration_semesters' => 8,
            'status' => 'active',
        ]);

        $cohort = Cohort::create([
            'program_id' => $program->id,
            'code' => 'BSN-2025',
            'name' => 'BSN Fall 2025',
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

        $feeHead = FeeHead::create(['code' => 'TUITION', 'name' => 'Semester Tuition Fee', 'is_mandatory' => true, 'status' => 'active']);
        $structure = FeeStructure::create(['code' => 'FS-2025', 'name' => 'BSN Tuition', 'status' => 'active']);
        $assignment = StudentFeeAssignment::create([
            'student_id' => $student->id,
            'fee_structure_id' => $structure->id,
            'status' => 'active',
        ]);

        $invoice = FeeInvoice::create([
            'student_fee_assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'invoice_number' => 'NEX-INV-60000',
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(14)->toDateString(),
            'subtotal' => 60000.00,
            'discount_amount' => 0.00,
            'fine_amount' => 0.00,
            'total_amount' => 60000.00,
            'status' => 'unpaid',
            'created_by' => $accountant->id,
        ]);

        $invoice->items()->create([
            'fee_head_id' => $feeHead->id,
            'description' => 'Semester Tuition Fee',
            'amount' => 60000.00,
        ]);

        // 1. Admin/Accountant publishes website fee notification for all students
        $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($accountant, 'tenant')
            ->post('http://demo.test/admin/finance/notifications', [
                'title' => 'Fall Fee Submission Notice',
                'message' => 'All students must clear dues or pay by installment and upload bank challan proof.',
                'audience' => 'all',
                'due_date' => now()->addDays(10)->toDateString(),
            ])
            ->assertSessionHas('status');

        $notice = FeeNotification::first();
        $this->assertNotNull($notice);
        $this->assertTrue($notice->is_active);

        // Student sees the website notification across portal dashboard AND /my/fees
        $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($studentUser, 'tenant')
            ->get('http://demo.test/dashboard')
            ->assertOk()
            ->assertSee('Fall Fee Submission Notice');

        $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($studentUser, 'tenant')
            ->get('http://demo.test/my/fees')
            ->assertOk()
            ->assertSee('Fall Fee Submission Notice');

        // 2. Student chooses custom installment amount (PKR 25,000 out of 60,000 -> Remaining 35,000)
        $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($studentUser, 'tenant')
            ->post("http://demo.test/my/fees/{$invoice->id}/installment-challan", [
                'amount_to_pay' => 25000.00,
                'installment_label' => '1st Part Installment',
            ])
            ->assertSessionHas('status');

        $challan = FeeInstallmentChallan::first();
        $this->assertNotNull($challan);
        $this->assertEquals(25000.00, (float) $challan->amount_to_pay);
        $this->assertEquals(35000.00, (float) $challan->remaining_after_payment);
        $this->assertSame('pending', $challan->status);

        // Generated 3-copy challan displays ONLY PKR 25,000.00 as Amount Payable Now + Remaining 35,000.00
        $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($studentUser, 'tenant')
            ->get("http://demo.test/my/fees/installment-challans/{$challan->id}/challan")
            ->assertOk()
            ->assertSee($challan->voucher_number)
            ->assertSee('Amount Payable Now (This Installment)')
            ->assertSee('PKR 25,000.00')
            ->assertSee('Remaining Balance After This Payment')
            ->assertSee('PKR 35,000.00');

        // PDF download for custom installment works too
        $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($studentUser, 'tenant')
            ->get("http://demo.test/my/fees/installment-challans/{$challan->id}/challan?pdf=1")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // 3. Student uploads paid challan proof (JPG/PDF) for verification
        $file = UploadedFile::fake()->create('stamped_challan.pdf', 120, 'application/pdf');
        $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($studentUser, 'tenant')
            ->post("http://demo.test/my/fees/{$invoice->id}/upload-proof", [
                'installment_challan_id' => $challan->id,
                'amount_paid' => 25000.00,
                'proof_reference' => 'NBP-SLIP-7712',
                'proof_file' => $file,
            ])
            ->assertSessionHas('status');

        $challan->refresh();
        $this->assertSame('proof_uploaded', $challan->status);
        $this->assertNotNull($challan->proof_file_path);
        Storage::disk('local')->assertExists($challan->proof_file_path);

        // Accountant sees uploaded proof and can preview it & approve it
        $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($accountant, 'tenant')
            ->get("http://demo.test/admin/finance/installment-challans/{$challan->id}/proof")
            ->assertOk();

        $this->withSession(['tenant_uuid' => $college->tenant_uuid])
            ->actingAs($accountant, 'tenant')
            ->post("http://demo.test/admin/finance/installment-challans/{$challan->id}/approve", [
                'approved_amount' => 25000.00,
            ])
            ->assertSessionHas('status');

        $challan->refresh();
        $invoice->refresh();
        $this->assertSame('paid', $challan->status);
        $this->assertNotNull($challan->fee_payment_id);
        $this->assertSame('partial', $invoice->status);
        $this->assertEquals(25000.00, $invoice->paid_amount);
        $this->assertEquals(35000.00, $invoice->balance);
    }

    private function createCollege(string $name, string $slug, string $host, string $tenantDbPath): College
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
