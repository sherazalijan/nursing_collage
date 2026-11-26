<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\AcademicTerm;
use App\Models\Cohort;
use App\Models\College;
use App\Models\CollegeDomain;
use App\Models\CourseOffering;
use App\Models\Department;
use App\Models\Program;
use App\Models\Role;
use App\Models\Room;
use App\Models\Subject;
use App\Models\TenantDatabase;
use App\Models\TenantUser;
use App\Models\TimetableEntry;
use App\Models\TimetableSubstitution;
use App\Services\Tenancy\TenantConnectionManager;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class TimetableEnhancementTest extends TestCase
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
        $this->centralDbPath = "{$dir}/tt_central_{$token}.sqlite";
        $this->tenantADbPath = "{$dir}/tt_tenant_a_{$token}.sqlite";
        $this->tenantBDbPath = "{$dir}/tt_tenant_b_{$token}.sqlite";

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

    public function test_timetable_draft_publish_and_revision_notes_workflow(): void
    {
        $college = $this->createCollege('Nursing College', 'nursing', 'nursing.test', $this->tenantADbPath);
        $this->connectTenant($this->tenantADbPath);

        $admin = $this->createTenantUser('College Admin', 'admin1', 'college_admin');
        $teacher = $this->createTenantUser('Teacher One', 'teacher1', 'teacher');
        $setup = $this->seedAcademicSetup($admin, [$teacher]);

        $authSession = ['tenant_uuid' => $college->tenant_uuid];

        $this->withSession($authSession)->actingAs($admin, 'tenant')
            ->get('http://nursing.test/admin/timetable')
            ->assertOk()
            ->assertSee('Publish All Drafts')
            ->assertSee('Revision notes');

        // Create a draft entry with revision notes.
        $this->withSession($authSession)->actingAs($admin, 'tenant')
            ->post('http://nursing.test/admin/timetable/entries', [
                'course_offering_id' => $setup['offering']->id,
                'cohort_id' => $setup['cohort']->id,
                'teacher_user_id' => $teacher->id,
                'room_id' => $setup['room']->id,
                'day_of_week' => 1,
                'starts_at' => '09:00',
                'ends_at' => '10:00',
                'status' => 'draft',
                'revision_notes' => 'Initial Fall 2026 draft',
            ])
            ->assertRedirect();

        $this->connectTenant($this->tenantADbPath);
        $draftEntry = TimetableEntry::firstOrFail();
        $this->assertSame('draft', $draftEntry->status);
        $this->assertSame('Initial Fall 2026 draft', $draftEntry->revision_notes);
        $this->assertNull($draftEntry->published_at);

        // Draft entry should still trigger conflict detection.
        $this->withSession($authSession)->actingAs($admin, 'tenant')
            ->post('http://nursing.test/admin/timetable/entries', [
                'course_offering_id' => $setup['offering']->id,
                'cohort_id' => $setup['cohort']->id,
                'teacher_user_id' => $teacher->id,
                'room_id' => $setup['room']->id,
                'day_of_week' => 1,
                'starts_at' => '09:30',
                'ends_at' => '10:30',
                'status' => 'draft',
            ])
            ->assertSessionHasErrors(['starts_at']);

        // Create a second non-conflicting draft entry and a cancelled entry.
        $this->withSession($authSession)->actingAs($admin, 'tenant')
            ->post('http://nursing.test/admin/timetable/entries', [
                'course_offering_id' => $setup['offering']->id,
                'cohort_id' => $setup['cohort']->id,
                'teacher_user_id' => $teacher->id,
                'room_id' => $setup['room']->id,
                'day_of_week' => 2,
                'starts_at' => '11:00',
                'ends_at' => '12:00',
                'revision_notes' => 'Tuesday lab slot',
            ])
            ->assertRedirect();

        $this->connectTenant($this->tenantADbPath);
        $cancelledEntry = TimetableEntry::create([
            'course_offering_id' => $setup['offering']->id,
            'cohort_id' => $setup['cohort']->id,
            'teacher_user_id' => $teacher->id,
            'room_id' => $setup['room']->id,
            'day_of_week' => 5,
            'starts_at' => '14:00',
            'ends_at' => '15:00',
            'status' => 'cancelled',
        ]);

        // View renders draft entries with Substitute action.
        $this->withSession($authSession)->actingAs($admin, 'tenant')
            ->get('http://nursing.test/admin/timetable')
            ->assertOk()
            ->assertSee('Initial Fall 2026 draft')
            ->assertSee('Substitute');

        // Publish all drafts.
        $this->withSession($authSession)->actingAs($admin, 'tenant')
            ->post('http://nursing.test/admin/timetable/publish-all')
            ->assertRedirect()
            ->assertSessionHas('status', '2 draft timetable entries published.');

        $this->connectTenant($this->tenantADbPath);
        $draftEntry->refresh();
        $cancelledEntry->refresh();

        $this->assertSame('published', $draftEntry->status);
        $this->assertSame('Initial Fall 2026 draft', $draftEntry->revision_notes);
        $this->assertNotNull($draftEntry->published_at);
        $this->assertSame($admin->id, (int) $draftEntry->published_by);
        $this->assertSame('cancelled', $cancelledEntry->status);

        // Publishing again with zero drafts reports cleanly.
        $this->withSession($authSession)->actingAs($admin, 'tenant')
            ->post('http://nursing.test/admin/timetable/publish-all')
            ->assertRedirect()
            ->assertSessionHas('status', 'No draft timetable entries to publish.');
    }

    public function test_teacher_substitution_workflow_and_validation_guards(): void
    {
        $college = $this->createCollege('Nursing College', 'nursing', 'nursing.test', $this->tenantADbPath);
        $this->connectTenant($this->tenantADbPath);

        $admin = $this->createTenantUser('College Admin', 'admin1', 'college_admin');
        $teacherA = $this->createTenantUser('Teacher Alpha', 'teacher_a', 'teacher');
        $teacherB = $this->createTenantUser('Teacher Beta', 'teacher_b', 'clinical_instructor');
        $studentUser = $this->createTenantUser('Student User', 'student1', 'student');

        $setup = $this->seedAcademicSetup($admin, [$teacherA, $teacherB]);
        $room2 = Room::create([
            'code' => 'LAB-02',
            'name' => 'Clinical Lab 2',
            'capacity' => 60,
            'room_type' => 'clinical_lab',
            'status' => 'active',
        ]);
        $cohort2 = Cohort::create([
            'program_id' => $setup['program']->id,
            'code' => 'BSN-2026-B',
            'name' => 'Batch 2026 B',
            'starting_year' => 2026,
            'status' => 'active',
        ]);

        // Entry for Teacher A: Monday (day 1) 09:00-10:00, effective Nov-Dec 2026.
        $entryA = TimetableEntry::create([
            'course_offering_id' => $setup['offering']->id,
            'cohort_id' => $setup['cohort']->id,
            'teacher_user_id' => $teacherA->id,
            'room_id' => $setup['room']->id,
            'day_of_week' => 1,
            'starts_at' => '09:00',
            'ends_at' => '10:00',
            'effective_from' => '2026-11-01',
            'effective_until' => '2026-12-31',
            'status' => 'published',
        ]);

        // Entry for Teacher B: Tuesday (day 2) 09:00-10:00.
        TimetableEntry::create([
            'course_offering_id' => $setup['offering']->id,
            'cohort_id' => $cohort2->id,
            'teacher_user_id' => $teacherB->id,
            'room_id' => $room2->id,
            'day_of_week' => 2,
            'starts_at' => '09:00',
            'ends_at' => '10:00',
            'effective_from' => '2026-11-01',
            'effective_until' => '2026-12-31',
            'status' => 'published',
        ]);

        $authSession = ['tenant_uuid' => $college->tenant_uuid];

        // 1. Cannot substitute with the same teacher.
        $this->withSession($authSession)->actingAs($admin, 'tenant')
            ->post("http://nursing.test/admin/timetable/entries/{$entryA->id}/substitute", [
                'substitute_teacher_id' => $teacherA->id,
                'substitution_date' => '2026-11-30',
                'reason' => 'Self',
            ])
            ->assertSessionHasErrors(['substitute_teacher_id']);

        // 2. Cannot substitute with a non-teacher user.
        $this->withSession($authSession)->actingAs($admin, 'tenant')
            ->post("http://nursing.test/admin/timetable/entries/{$entryA->id}/substitute", [
                'substitute_teacher_id' => $studentUser->id,
                'substitution_date' => '2026-11-30',
                'reason' => 'Invalid role',
            ])
            ->assertSessionHasErrors(['substitute_teacher_id']);

        // 3. Cannot substitute outside effective date range.
        $this->withSession($authSession)->actingAs($admin, 'tenant')
            ->post("http://nursing.test/admin/timetable/entries/{$entryA->id}/substitute", [
                'substitute_teacher_id' => $teacherB->id,
                'substitution_date' => '2026-10-15',
                'reason' => 'Before effective range',
            ])
            ->assertSessionHasErrors(['substitution_date']);

        // 4. Cannot substitute Teacher B on Tuesday 2026-12-01 when Teacher B already teaches 09:00-10:00.
        $this->withSession($authSession)->actingAs($admin, 'tenant')
            ->post("http://nursing.test/admin/timetable/entries/{$entryA->id}/substitute", [
                'substitute_teacher_id' => $teacherB->id,
                'substitution_date' => '2026-12-01',
                'reason' => 'Conflicting Tuesday slot',
            ])
            ->assertSessionHasErrors(['substitute_teacher_id']);

        // 5. Valid substitution on Monday 2026-11-30 succeeds.
        $this->withSession($authSession)->actingAs($admin, 'tenant')
            ->post("http://nursing.test/admin/timetable/entries/{$entryA->id}/substitute", [
                'substitute_teacher_id' => $teacherB->id,
                'substitution_date' => '2026-11-30',
                'reason' => 'Medical leave',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Teacher substitution recorded successfully.');

        $this->connectTenant($this->tenantADbPath);
        $sub = TimetableSubstitution::firstOrFail();
        $this->assertSame($entryA->id, (int) $sub->timetable_entry_id);
        $this->assertSame($teacherA->id, (int) $sub->original_teacher_id);
        $this->assertSame($teacherB->id, (int) $sub->substitute_teacher_id);
        $this->assertSame('2026-11-30', $sub->substitution_date->toDateString());
        $this->assertSame('Medical leave', $sub->reason);
        $this->assertSame('active', $sub->status);

        // Verify page displays substitution details.
        $this->withSession($authSession)->actingAs($admin, 'tenant')
            ->get('http://nursing.test/admin/timetable')
            ->assertOk()
            ->assertSee('Teacher Alpha')
            ->assertSee('Teacher Beta')
            ->assertSee('Medical leave');

        // 6. Duplicate substitution for same entry and date is blocked.
        $this->withSession($authSession)->actingAs($admin, 'tenant')
            ->post("http://nursing.test/admin/timetable/entries/{$entryA->id}/substitute", [
                'substitute_teacher_id' => $teacherB->id,
                'substitution_date' => '2026-11-30',
                'reason' => 'Duplicate',
            ])
            ->assertSessionHasErrors(['substitution_date']);

        // 7. Cancelled entry cannot be substituted.
        $this->withSession($authSession)->actingAs($admin, 'tenant')
            ->post("http://nursing.test/admin/timetable/entries/{$entryA->id}/cancel")
            ->assertRedirect();

        $this->withSession($authSession)->actingAs($admin, 'tenant')
            ->post("http://nursing.test/admin/timetable/entries/{$entryA->id}/substitute", [
                'substitute_teacher_id' => $teacherB->id,
                'substitution_date' => '2026-12-07',
                'reason' => 'Cancelled class',
            ])
            ->assertSessionHasErrors(['substitution_date']);
    }

    public function test_timetable_authorization_and_cross_tenant_model_binding_isolation(): void
    {
        $collegeA = $this->createCollege('College A', 'college-a', 'a.college.test', $this->tenantADbPath);
        $collegeB = $this->createCollege('College B', 'college-b', 'b.college.test', $this->tenantBDbPath);

        $this->connectTenant($this->tenantADbPath);
        $adminA = $this->createTenantUser('Admin A', 'admin_a', 'college_admin');
        $teacherA1 = $this->createTenantUser('Teacher A1', 'teacher_a1', 'teacher');
        $teacherA2 = $this->createTenantUser('Teacher A2', 'teacher_a2', 'teacher');
        $setupA = $this->seedAcademicSetup($adminA, [$teacherA1, $teacherA2]);

        $entryA = TimetableEntry::create([
            'course_offering_id' => $setupA['offering']->id,
            'cohort_id' => $setupA['cohort']->id,
            'teacher_user_id' => $teacherA1->id,
            'room_id' => $setupA['room']->id,
            'day_of_week' => 1,
            'starts_at' => '09:00',
            'ends_at' => '10:00',
            'status' => 'draft',
        ]);

        $this->connectTenant($this->tenantBDbPath);
        $adminB = $this->createTenantUser('Admin B', 'admin_b', 'college_admin');

        // Purge tenant connection to prove ResolveTenant sets DB before route model binding.
        Config::set('database.connections.tenant.database', '');
        DB::purge('tenant');

        // Non-admin teacher in College A gets 403.
        $this->withSession(['tenant_uuid' => $collegeA->tenant_uuid])
            ->actingAs($teacherA1, 'tenant')
            ->get('http://a.college.test/admin/timetable')
            ->assertStatus(403);

        $this->withSession(['tenant_uuid' => $collegeA->tenant_uuid])
            ->actingAs($teacherA1, 'tenant')
            ->post('http://a.college.test/admin/timetable/publish-all')
            ->assertStatus(403);

        $this->withSession(['tenant_uuid' => $collegeA->tenant_uuid])
            ->actingAs($teacherA1, 'tenant')
            ->post("http://a.college.test/admin/timetable/entries/{$entryA->id}/substitute", [
                'substitute_teacher_id' => $teacherA2->id,
                'substitution_date' => '2026-11-30',
            ])
            ->assertStatus(403);

        // Admin in College B cannot access or bind College A's TimetableEntry id.
        $this->withSession(['tenant_uuid' => $collegeB->tenant_uuid])
            ->actingAs($adminB, 'tenant')
            ->post("http://b.college.test/admin/timetable/entries/{$entryA->id}/substitute", [
                'substitute_teacher_id' => $teacherA2->id,
                'substitution_date' => '2026-11-30',
            ])
            ->assertStatus(404);

        // Admin in College A can bind and substitute Entry A even after tenant DB was purged.
        $this->withSession(['tenant_uuid' => $collegeA->tenant_uuid])
            ->actingAs($adminA, 'tenant')
            ->post("http://a.college.test/admin/timetable/entries/{$entryA->id}/substitute", [
                'substitute_teacher_id' => $teacherA2->id,
                'substitution_date' => '2026-11-30',
                'reason' => 'Conference',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Teacher substitution recorded successfully.');
    }

    /**
     * @param  array<int, TenantUser>  $teachers
     * @return array{program: Program, cohort: Cohort, offering: CourseOffering, room: Room}
     */
    private function seedAcademicSetup(TenantUser $admin, array $teachers): array
    {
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
        $cohort = Cohort::create([
            'program_id' => $program->id,
            'code' => 'BSN-2026',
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
            'code' => 'ANAT101',
            'name' => 'Anatomy I',
            'credit_hours' => 3,
            'status' => 'active',
        ]);
        $offering = CourseOffering::create([
            'offering_code' => 'ANAT101-S1',
            'academic_term_id' => $term->id,
            'subject_id' => $subject->id,
            'cohort_id' => $cohort->id,
            'section' => 'A',
            'capacity' => 40,
            'status' => 'active',
        ]);

        foreach ($teachers as $teacher) {
            $offering->teachers()->attach($teacher->id, [
                'assignment_role' => 'primary',
                'assigned_by' => $admin->id,
            ]);
        }

        $room = Room::create([
            'code' => 'LAB-01',
            'name' => 'Nursing Skills Lab',
            'capacity' => 50,
            'room_type' => 'clinical_lab',
            'status' => 'active',
        ]);

        return [
            'program' => $program,
            'cohort' => $cohort,
            'offering' => $offering,
            'room' => $room,
        ];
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

    private function createTenantUser(string $name, string $username, string $roleSlug): TenantUser
    {
        $user = TenantUser::create([
            'public_id' => (string) Str::uuid(),
            'name' => $name,
            'username' => $username,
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
