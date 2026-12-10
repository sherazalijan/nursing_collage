<?php

use App\Http\Controllers\Admin\AcademicClassAttendanceController;
use App\Http\Controllers\Admin\AcademicClassController;
use App\Http\Controllers\Admin\AcademicClassOfferingController;
use App\Http\Controllers\Admin\AcademicLifecycleController;
use App\Http\Controllers\Admin\AcademicManagementController;
use App\Http\Controllers\Admin\AcademicReportsController;
use App\Http\Controllers\Admin\AcademicRosterController;
use App\Http\Controllers\Admin\AdmissionController;
use App\Http\Controllers\Admin\AssessmentManagementController;
use App\Http\Controllers\Admin\AttendanceAnalyticsController;
use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\BiometricAttendanceController;
use App\Http\Controllers\Admin\BulkUserImportController;
use App\Http\Controllers\Admin\ClinicalManagementController;
use App\Http\Controllers\Admin\CollegeUserController;
use App\Http\Controllers\Admin\FinanceController;
use App\Http\Controllers\Admin\LibraryController;
use App\Http\Controllers\Admin\ParentAccessController;
use App\Http\Controllers\Admin\SectionTransferController;
use App\Http\Controllers\Admin\StaffManagementController;
use App\Http\Controllers\Admin\TimetableController;
use App\Http\Controllers\Auth\TenantActivationController;
use App\Http\Controllers\Auth\TenantAuthController;
use App\Http\Controllers\Auth\TenantPasswordController;
use App\Http\Controllers\Platform\PlatformAuthController;
use App\Http\Controllers\Platform\PlatformController;
use App\Http\Controllers\Portal\ClinicalLogController;
use App\Http\Controllers\Portal\ParentResultController;
use App\Http\Controllers\Portal\PortalGuideController;
use App\Http\Controllers\Portal\StaffLeaveController;
use App\Http\Controllers\Portal\StudentAttendanceController;
use App\Http\Controllers\Portal\StudentFinanceController;
use App\Http\Controllers\Portal\StudentProfileController;
use App\Http\Controllers\Portal\StudentResultController;
use App\Http\Controllers\Tenant\DashboardController;
use App\Http\Middleware\EnsurePlatformAuthenticated;
use App\Http\Middleware\EnsureTenantAuthenticated;
use App\Http\Middleware\EnsureTenantRole;
use App\Http\Middleware\ResolveTenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function (Request $request) {
    try {
        $hostname = strtolower(rtrim($request->getHost(), '.'));
        if (\App\Models\CollegeDomain::where('hostname', $hostname)->whereNotNull('verified_at')->exists()) {
            return redirect('/login');
        }
    } catch (\Throwable) {
        // Fallback to platform welcome page when central DB is unavailable (e.g. basic health tests)
    }

    return Inertia::render('Welcome');
});

Route::middleware(
    ResolveTenant::class
)->get('/tenant/health', function (Request $request) {
    $college = $request->attributes->get('tenant');

    $database = DB::connection('tenant')
        ->selectOne('SELECT current_database() AS database_name');

    return response()->json([
        'status' => 'ok',
        'college' => $college->name,
        'tenant_uuid' => $college->tenant_uuid,
        'database' => $database->database_name,
    ]);
});

// Biometric device machine push / webhook endpoint (protected by tenant resolution, throttling, and device API key)
Route::middleware([
    ResolveTenant::class,
    'throttle:60,1',
])->post('/api/biometric/push', [
    BiometricAttendanceController::class,
    'pushPunches',
])->name('tenant.api.biometric.push');

Route::middleware(
    ResolveTenant::class
)->group(function () {
    Route::get('/login',
        [TenantAuthController::class, 'show']
    )->name('tenant.login');

    Route::post('/login',
        [TenantAuthController::class, 'store']
    )->name('tenant.login.submit');

    Route::get('/activate/{token}',
        [TenantActivationController::class, 'show']
    )->name('tenant.activation.show');

    Route::post('/activate/{token}',
        [TenantActivationController::class, 'activate']
    )->name('tenant.activation.submit');

    Route::post('/logout',
        [TenantAuthController::class, 'destroy']
    )->name('tenant.logout');

    Route::middleware(
        EnsureTenantAuthenticated::class
    )->group(function () {
        Route::get('/dashboard', [
            DashboardController::class,
            'index',
        ])->name('tenant.dashboard');

        Route::get('/guide', PortalGuideController::class)->name('tenant.guide');

        Route::get('/account/change-password',
            [TenantPasswordController::class, 'show']
        )->name('tenant.password.change');

        Route::post('/account/change-password',
            [TenantPasswordController::class, 'update']
        )->name('tenant.password.update');
    });
});

Route::middleware([
    ResolveTenant::class,
    EnsureTenantAuthenticated::class,
    EnsureTenantRole::class.':college_admin',
])->prefix('admin')->name('tenant.admin.')->group(function () {

    Route::get('/admissions', [AdmissionController::class, 'index'])->name('admissions.index');
    Route::post('/admissions', [AdmissionController::class, 'store'])->name('admissions.store');
    Route::post('/admissions/{applicationId}/review', [AdmissionController::class, 'review'])
        ->whereNumber('applicationId')->name('admissions.review');
    Route::post('/admissions/{applicationId}/enroll', [AdmissionController::class, 'enroll'])
        ->whereNumber('applicationId')->name('admissions.enroll');

    Route::post('/students/bulk-status', [
        CollegeUserController::class,
        'bulkStudentStatus',
    ])->name('students.bulk-status');

    Route::get('/students/{studentId}', [
        CollegeUserController::class,
        'showStudent',
    ])->whereNumber('studentId')->name('students.show');

    Route::put('/students/{studentId}', [
        CollegeUserController::class,
        'updateStudent',
    ])->whereNumber('studentId')->name('students.update');

    Route::get('/students/{studentId}/id-card', [
        CollegeUserController::class,
        'idCard',
    ])->whereNumber('studentId')->name('students.id-card');

    Route::get('/students/{studentId}/print', [
        CollegeUserController::class,
        'printProfile',
    ])->whereNumber('studentId')->name('students.print');

    Route::get('/students/{studentId}/photo', [
        CollegeUserController::class,
        'studentPhoto',
    ])->whereNumber('studentId')->name('students.photo');

    Route::post('/students/{studentId}/documents', [
        CollegeUserController::class,
        'uploadStudentDocument',
    ])->whereNumber('studentId')->name('students.documents.upload');

    Route::post('/students/{studentId}/documents/{documentId}/verify', [
        CollegeUserController::class,
        'verifyStudentDocument',
    ])->whereNumber('studentId')->whereNumber('documentId')->name('students.documents.verify');

    Route::get('/students/{studentId}/documents/{documentId}/download', [
        CollegeUserController::class,
        'downloadStudentDocument',
    ])->whereNumber('studentId')->whereNumber('documentId')->name('students.documents.download');

    Route::delete('/students/{studentId}/documents/{documentId}', [
        CollegeUserController::class,
        'deleteStudentDocument',
    ])->whereNumber('studentId')->whereNumber('documentId')->name('students.documents.delete');

    Route::get('/users',
        [CollegeUserController::class, 'index']
    )->name('users.index');

    Route::post('/users',
        [CollegeUserController::class, 'store']
    )->name('users.store');

    Route::post('/users/{userId}/update', [
        CollegeUserController::class,
        'updateUser',
    ])->whereNumber('userId')->name('users.update');

    Route::post('/users/{userId}/reset-password', [
        CollegeUserController::class,
        'resetUserPassword',
    ])->whereNumber('userId')->name('users.reset-password');

    Route::get('/users/import',
        [BulkUserImportController::class, 'show']
    )->name('users.import');

    Route::get('/users/import/template',
        [BulkUserImportController::class, 'template']
    )->name('users.template');

    Route::post('/users/import/preview',
        [BulkUserImportController::class, 'preview']
    )->name('users.preview');

    Route::post('/users/import/confirm',
        [BulkUserImportController::class, 'confirm']
    )->name('users.import.confirm');
});

Route::middleware([
    ResolveTenant::class,
    EnsureTenantAuthenticated::class,
    EnsureTenantRole::class.':college_admin',
])->prefix('admin/academics')->name('tenant.admin.academics.')->group(function () {
    Route::get('/', [
        AcademicManagementController::class, 'index',
    ])->name('index');

    Route::post('/quick-setup', [
        AcademicManagementController::class, 'quickSetup',
    ])->name('quick-setup');

    Route::post('/departments', [
        AcademicManagementController::class, 'department',
    ])->name('departments.store');

    Route::post('/programs', [
        AcademicManagementController::class, 'program',
    ])->name('programs.store');

    Route::post('/sessions', [
        AcademicManagementController::class, 'session',
    ])->name('sessions.store');

    Route::post('/cohorts', [
        AcademicManagementController::class, 'cohort',
    ])->name('cohorts.store');

    Route::post('/subjects', [
        AcademicManagementController::class, 'subject',
    ])->name('subjects.store');

    Route::post('/subjects/map', [
        AcademicManagementController::class, 'mapSubject',
    ])->name('subjects.map');

    Route::post('/terms', [
        AcademicManagementController::class, 'term',
    ])->name('terms.store');

    Route::post('/offerings', [
        AcademicManagementController::class, 'offering',
    ])->name('offerings.store');

    Route::post('/quick-subject', [
        AcademicManagementController::class, 'quickSubject',
    ])->name('quick-subject');

    Route::post('/subjects/{subject}/add-semesters', [
        AcademicManagementController::class, 'addSubjectSemesters',
    ])->whereNumber('subject')->name('subjects.add-semesters');

    Route::post('/offerings/{offering}/quick-teacher', [
        AcademicManagementController::class, 'quickAssignTeacher',
    ])->whereNumber('offering')->name('offerings.quick-teacher');

    Route::delete('/offerings/{offering}/teachers/{teacher}', [
        AcademicManagementController::class, 'removeOfferingTeacher',
    ])->whereNumber('offering')->whereNumber('teacher')->name('offerings.remove-teacher');

    Route::post('/teachers/assign', [
        AcademicManagementController::class, 'assignTeacher',
    ])->name('teachers.assign');

    Route::post('/enrollments', [
        AcademicManagementController::class, 'enrollStudent',
    ])->name('enrollments.store');
});

Route::middleware([
    ResolveTenant::class,
    EnsureTenantAuthenticated::class,
    EnsureTenantRole::class.':college_admin,examination_controller,teacher,clinical_instructor,principal,hod,inspector',
])->prefix('admin/examinations')->name('tenant.exams.')->group(function () {
    Route::get('/', [
        AssessmentManagementController::class,
        'index',
    ])->name('index');
});

Route::middleware([
    ResolveTenant::class,
    EnsureTenantAuthenticated::class,
    EnsureTenantRole::class.':college_admin,examination_controller,principal,hod,inspector',
])->prefix('admin/examinations')->name('tenant.exams.')->group(function () {
    Route::get('/analytics', [
        AssessmentManagementController::class,
        'analytics',
    ])->name('analytics');
});

Route::middleware([
    ResolveTenant::class,
    EnsureTenantAuthenticated::class,
    EnsureTenantRole::class.':college_admin,examination_controller',
])->prefix('admin/examinations')->name('tenant.exams.')->group(function () {
    Route::post('/grading-rules', [
        AssessmentManagementController::class,
        'addGrade',
    ])->name('grades.store');
});

Route::middleware([
    ResolveTenant::class,
    EnsureTenantAuthenticated::class,
    EnsureTenantRole::class.':college_admin,examination_controller,teacher,clinical_instructor',
])->prefix('admin/examinations')->name('tenant.exams.')->group(function () {
    Route::post('/components', [
        AssessmentManagementController::class,
        'addComponent',
    ])->name('components.store');

    Route::delete('/components/{component}', [
        AssessmentManagementController::class,
        'deleteComponent',
    ])->whereNumber('component')->name('components.destroy');
});

Route::middleware([
    ResolveTenant::class,
    EnsureTenantAuthenticated::class,
    EnsureTenantRole::class.':teacher,clinical_instructor,college_admin',
])->prefix('assessments')->name('tenant.exams.')->group(function () {
    Route::get('/{component}/marks', [
        AssessmentManagementController::class,
        'marks',
    ])->name('marks');

    Route::post('/{component}/marks', [
        AssessmentManagementController::class,
        'saveMarks',
    ])->name('marks.store');

    Route::post('/course-offerings/{offering}/submit-results', [
        AssessmentManagementController::class,
        'submitResults',
    ])->name('results.submit');
});

Route::middleware([
    ResolveTenant::class,
    EnsureTenantAuthenticated::class,
    EnsureTenantRole::class.':examination_controller',
])->prefix('admin/examinations')->name('tenant.exams.')->group(function () {
    Route::post('/course-offerings/{offering}/approve', [
        AssessmentManagementController::class,
        'approveResults',
    ])->name('approve');

    Route::post('/course-offerings/{offering}/publish', [
        AssessmentManagementController::class,
        'publishResults',
    ])->name('publish');
});

Route::middleware([
    ResolveTenant::class,
    EnsureTenantAuthenticated::class,
    EnsureTenantRole::class.':student',
])->group(function () {
    Route::get('/my/profile',
        [StudentProfileController::class, 'show']
    )->name('tenant.student.profile');

    Route::get('/my/syllabus/{offeringId}/download',
        [AcademicClassOfferingController::class, 'downloadSyllabus']
    )->name('tenant.student.syllabus.download');

    Route::get('/my/results',
        [StudentResultController::class, 'index']
    )->name('tenant.student.results');
});

Route::middleware([
    ResolveTenant::class,
    EnsureTenantAuthenticated::class,
    EnsureTenantRole::class.':parent',
])->group(function () {
    Route::get('/parent/results',
        [ParentResultController::class, 'index']
    )->name('tenant.parent.results');
});

Route::middleware([
    ResolveTenant::class,
    EnsureTenantAuthenticated::class,
    EnsureTenantRole::class.':college_admin',
])->prefix('admin/parent-access')->name('tenant.admin.parents.')->group(function () {
    Route::get('/',
        [ParentAccessController::class, 'index']
    )->name('index');

    Route::post('/',
        [ParentAccessController::class, 'store']
    )->name('store');

    Route::post('/auto-link',
        [ParentAccessController::class, 'autoLinkAll']
    )->name('auto-link');

    Route::post('/{link}/revoke',
        [ParentAccessController::class, 'revoke']
    )->name('revoke');
});

Route::middleware([
    ResolveTenant::class,
    EnsureTenantAuthenticated::class,
    EnsureTenantRole::class.':college_admin,accountant',
])->prefix('admin/finance')->name('tenant.finance.')->group(function () {
    Route::get('/', [
        FinanceController::class, 'index',
    ])->name('index');

    Route::get('/reports/export', [
        FinanceController::class, 'exportAnalytics',
    ])->name('reports.export');

    Route::post('/heads', [
        FinanceController::class, 'storeHead',
    ])->name('heads.store');

    Route::post('/structures', [
        FinanceController::class, 'storeStructure',
    ])->name('structures.store');

    Route::post('/assignments', [
        FinanceController::class, 'assignStudent',
    ])->name('assignments.store');

    Route::post('/assignments/bulk', [
        FinanceController::class, 'assignCohort',
    ])->name('assignments.bulk');

    Route::post('/quick-assign', [
        FinanceController::class, 'quickAssign',
    ])->name('quick-assign');

    Route::post('/fines/quick', [
        FinanceController::class, 'storeQuickFine',
    ])->name('fines.quick');

    Route::post('/invoices/{invoice}/payments', [
        FinanceController::class, 'recordPayment',
    ])->name('payments.store');

    Route::post('/invoices/{invoice}/fines', [
        FinanceController::class, 'addFine',
    ])->name('fines.store');

    Route::post('/payments/{payment}/refunds', [
        FinanceController::class, 'requestRefund',
    ])->name('refunds.store');

    Route::post('/refunds/{refund}/decision', [
        FinanceController::class, 'decideRefund',
    ])->name('refunds.decision');

    Route::post('/challan-settings', [
        FinanceController::class, 'updateChallanSettings',
    ])->name('challan-settings.update');

    Route::patch('/invoices/{invoice}', [
        FinanceController::class, 'updateInvoice',
    ])->name('invoices.update');

    Route::get('/invoices/{invoice}/challan', [
        FinanceController::class, 'challan',
    ])->name('invoices.challan');

    Route::post('/notifications', [
        FinanceController::class, 'storeNotification',
    ])->name('notifications.store');

    Route::post('/notifications/{feeNotification}/toggle', [
        FinanceController::class, 'toggleNotification',
    ])->name('notifications.toggle');

    Route::delete('/notifications/{feeNotification}', [
        FinanceController::class, 'destroyNotification',
    ])->name('notifications.destroy');

    Route::post('/invoices/{invoice}/installment-challans', [
        FinanceController::class, 'createInstallmentChallan',
    ])->name('installment-challans.store');

    Route::get('/installment-challans/{installmentChallan}/challan', [
        FinanceController::class, 'installmentChallanPrint',
    ])->name('installment-challans.challan');

    Route::get('/installment-challans/{installmentChallan}/proof', [
        FinanceController::class, 'downloadInstallmentProof',
    ])->name('installment-challans.proof');

    Route::get('/students/{student}/ledger', [
        FinanceController::class, 'studentLedger',
    ])->name('students.ledger');

    Route::post('/installment-challans/{installmentChallan}/approve', [
        FinanceController::class, 'approveInstallmentProof',
    ])->name('installment-challans.approve');

    Route::post('/installment-challans/{installmentChallan}/reject', [
        FinanceController::class, 'rejectInstallmentProof',
    ])->name('installment-challans.reject');
});

Route::middleware([
    ResolveTenant::class,
    EnsureTenantAuthenticated::class,
    EnsureTenantRole::class.':student',
])->group(function () {
    Route::get('/my/fees', [
        StudentFinanceController::class, 'index',
    ])->name('tenant.student.finance');

    Route::get('/my/fees/ledger/export', [
        StudentFinanceController::class, 'exportLedger',
    ])->name('tenant.student.finance.ledger.export');

    Route::get('/my/fees/{invoice}/challan', [
        StudentFinanceController::class, 'challan',
    ])->name('tenant.student.finance.challan');

    Route::post('/my/fees/{invoice}/installment-challan', [
        StudentFinanceController::class, 'createInstallmentChallan',
    ])->name('tenant.student.finance.installment-challan.store');

    Route::get('/my/fees/installment-challans/{installmentChallan}/challan', [
        StudentFinanceController::class, 'installmentChallan',
    ])->name('tenant.student.finance.installment-challan.view');

    Route::post('/my/fees/{invoice}/upload-proof', [
        StudentFinanceController::class, 'uploadPaidProof',
    ])->name('tenant.student.finance.upload-proof');

    Route::get('/my/fees/installment-challans/{installmentChallan}/proof', [
        StudentFinanceController::class, 'downloadProof',
    ])->name('tenant.student.finance.proof.download');
});

Route::middleware([
    ResolveTenant::class,
    EnsureTenantAuthenticated::class,
    EnsureTenantRole::class.':college_admin,hr',
])->prefix('admin/hr')->name('tenant.hr.')->group(function () {
    Route::get('/', [
        StaffManagementController::class,
        'index',
    ])->name('index');

    Route::post('/profiles', [
        StaffManagementController::class,
        'createProfile',
    ])->name('profiles.store');

    Route::post('/attendance', [
        StaffManagementController::class,
        'recordAttendance',
    ])->name('attendance.store');

    Route::post('/attendance/bulk', [
        StaffManagementController::class,
        'recordBulkAttendance',
    ])->name('attendance.bulk');

    Route::post('/leave/{leaveRequest}/review', [
        StaffManagementController::class,
        'reviewLeave',
    ])->name('leave.review');

    Route::get('/payroll', [
        StaffManagementController::class,
        'payroll',
    ])->name('payroll');

    Route::post('/payroll/process', [
        StaffManagementController::class,
        'processPayroll',
    ])->name('payroll.process');

    Route::post('/payroll/{payroll}/paid', [
        StaffManagementController::class,
        'markPayrollPaid',
    ])->name('payroll.paid');

    Route::get('/payroll/payslip/{staffId}/{month}', [
        StaffManagementController::class,
        'payslip',
    ])->whereNumber('staffId')->name('payroll.payslip');

    Route::get('/biometric', [
        BiometricAttendanceController::class,
        'index',
    ])->name('biometric');

    Route::post('/biometric/devices', [
        BiometricAttendanceController::class,
        'storeDevice',
    ])->name('biometric.devices.store');

    Route::post('/biometric/map', [
        BiometricAttendanceController::class,
        'mapStaffBiometric',
    ])->name('biometric.map');

    Route::post('/biometric/map-student', [
        BiometricAttendanceController::class,
        'mapStudentBiometric',
    ])->name('biometric.map-student');

    Route::post('/biometric/sync', [
        BiometricAttendanceController::class,
        'syncPendingLogs',
    ])->name('biometric.sync');
});

Route::middleware([
    ResolveTenant::class,
    EnsureTenantAuthenticated::class,
    EnsureTenantRole::class.':teacher,accountant,librarian,hr,examination_controller,clinical_instructor,hospital_coordinator,principal,hod',
])->prefix('staff/leave')->name('tenant.staff.leave.')->group(function () {
    Route::get('/', [
        StaffLeaveController::class,
        'index',
    ])->name('index');

    Route::post('/', [
        StaffLeaveController::class,
        'store',
    ])->name('store');
});

Route::middleware([
    ResolveTenant::class,
    EnsureTenantAuthenticated::class,
    EnsureTenantRole::class.':college_admin,teacher,clinical_instructor',
])->prefix('attendance')->name('tenant.attendance.')->group(function () {
    Route::get('/', [
        AttendanceController::class, 'index',
    ])->name('index');

    Route::get('/biometric', [
        AttendanceController::class, 'biometric',
    ])->name('biometric');

    Route::post('/biometric/map-student', [
        BiometricAttendanceController::class, 'mapStudentBiometric',
    ])->name('biometric.map-student');

    Route::post('/biometric/sync', [
        BiometricAttendanceController::class, 'syncPendingLogs',
    ])->name('biometric.sync');

    Route::post('/sessions', [
        AttendanceController::class, 'store',
    ])->name('store');

    Route::get('/sessions/{attendanceSession}', [
        AttendanceController::class, 'show',
    ])->name('show');

    Route::post('/sessions/{attendanceSession}/qr', [
        AttendanceController::class, 'rotateQr',
    ])->name('qr');

    Route::post('/sessions/{attendanceSession}/manual', [
        AttendanceController::class, 'manual',
    ])->name('manual');

    Route::post('/sessions/{attendanceSession}/sync-biometric', [
        AttendanceController::class, 'syncBiometric',
    ])->name('sync-biometric');

    Route::post('/sessions/{attendanceSession}/close', [
        AttendanceController::class, 'close',
    ])->name('close');
});

Route::middleware([
    ResolveTenant::class,
    EnsureTenantAuthenticated::class,
    EnsureTenantRole::class.':student',
])->group(function () {
    Route::get('/attendance/scan/{attendanceSession}/{token}', [
        StudentAttendanceController::class, 'scan',
    ])->name('tenant.attendance.scan');

    Route::post('/attendance/scan/{attendanceSession}/confirm', [
        StudentAttendanceController::class, 'confirm',
    ])->name('tenant.attendance.scan.confirm');

    Route::get('/my/attendance', [
        StudentAttendanceController::class, 'history',
    ])->name('tenant.student.attendance');
});

Route::middleware([
    ResolveTenant::class,
    EnsureTenantAuthenticated::class,
    EnsureTenantRole::class.':college_admin',
])->prefix('admin/timetable')->name('tenant.timetable.')->group(function () {
    Route::get('/', [
        TimetableController::class, 'index',
    ])->name('index');

    Route::post('/rooms', [
        TimetableController::class, 'storeRoom',
    ])->name('rooms.store');

    Route::post('/entries', [
        TimetableController::class, 'store',
    ])->name('store');

    Route::post('/entries/{entry}/cancel', [
        TimetableController::class, 'cancel',
    ])->name('cancel');

    Route::post('/entries/{entry}/substitute', [
        TimetableController::class, 'substitute',
    ])->name('substitute');

    Route::post('/publish-all', [
        TimetableController::class, 'publishAll',
    ])->name('publish');
});

Route::middleware([
    ResolveTenant::class,
    EnsureTenantAuthenticated::class,
    EnsureTenantRole::class.':college_admin,clinical_instructor,hospital_coordinator',
])->prefix('admin/clinical')->name('tenant.clinical.')->group(function () {
    Route::get('/', [
        ClinicalManagementController::class, 'index',
    ])->name('index');

    Route::post('/sites', [
        ClinicalManagementController::class, 'storeSite',
    ])->name('sites.store');

    Route::post('/wards', [
        ClinicalManagementController::class, 'storeWard',
    ])->name('wards.store');

    Route::post('/preceptors', [
        ClinicalManagementController::class, 'storePreceptor',
    ])->name('preceptors.store');

    Route::post('/rotations', [
        ClinicalManagementController::class, 'storeRotation',
    ])->name('rotations.store');

    Route::post('/sessions', [
        ClinicalManagementController::class, 'storeSession',
    ])->name('sessions.store');

    Route::post('/competencies', [
        ClinicalManagementController::class, 'storeCompetency',
    ])->name('competencies.store');

    Route::post('/competency-assessments', [
        ClinicalManagementController::class, 'assessCompetency',
    ])->name('competencies.assess');

    Route::get('/sessions/{session}/attendance', [
        ClinicalManagementController::class, 'attendance',
    ])->name('attendance');

    Route::post('/sessions/{session}/attendance', [
        ClinicalManagementController::class, 'saveAttendance',
    ])->name('attendance.save');

    Route::post('/logs/{logId}/review', [
        ClinicalManagementController::class, 'reviewLog',
    ])->name('logs.review');
});

Route::middleware([
    ResolveTenant::class,
    EnsureTenantAuthenticated::class,
    EnsureTenantRole::class.':student',
])->group(function () {
    Route::get('/my/clinical-logbook', [
        ClinicalLogController::class, 'index',
    ])->name('tenant.clinical.logbook');

    Route::post('/my/clinical-logbook', [
        ClinicalLogController::class, 'store',
    ])->name('tenant.clinical.logs.store');
});

// NEXUS Library Management
Route::middleware([
    ResolveTenant::class,
    EnsureTenantAuthenticated::class,
    EnsureTenantRole::class.':college_admin,librarian',
])->prefix('admin/library')->name('tenant.library.')->group(function () {
    Route::get('/', [
        LibraryController::class, 'index',
    ])->name('index');

    Route::post('/books', [
        LibraryController::class, 'storeBook',
    ])->name('books.store');

    Route::post('/books/{book}/copies', [
        LibraryController::class, 'storeCopy',
    ])->name('copies.store');

    Route::post('/issue', [
        LibraryController::class, 'issue',
    ])->name('issue');

    Route::post('/loans/{loan}/return', [
        LibraryController::class, 'returnBook',
    ])->name('loans.return');

    Route::post('/loans/{loan}/fine-payment', [
        LibraryController::class, 'payFine',
    ])->name('loans.fine-payment');
});

// NEXUS PLATFORM — separate Super Admin authentication (not tenant-scoped)
Route::prefix('platform')->name('platform.')->group(function () {
    Route::get('/login', [
        PlatformAuthController::class, 'show',
    ])->name('login');

    Route::post('/login', [
        PlatformAuthController::class, 'login',
    ])->middleware('throttle:5,1')->name('login.submit');

    Route::middleware(
        EnsurePlatformAuthenticated::class
    )->group(function () {
        Route::post('/logout', [
            PlatformAuthController::class, 'logout',
        ])->name('logout');

        Route::get('/', [
            PlatformController::class, 'dashboard',
        ])->name('dashboard');

        Route::get('/colleges', [
            PlatformController::class, 'colleges',
        ])->name('colleges');

        Route::get('/colleges/create', [
            PlatformController::class, 'createCollege',
        ])->name('colleges.create');

        Route::post('/colleges', [
            PlatformController::class, 'storeCollege',
        ])->middleware('throttle:5,1')->name('colleges.store');

        Route::get('/colleges/{college}', [
            PlatformController::class, 'showCollege',
        ])->name('colleges.show');

        Route::post('/colleges/{college}/domains', [
            PlatformController::class, 'addDomain',
        ])->name('colleges.domains.store');

        Route::post('/colleges/{college}/domains/{domain}/verify', [
            PlatformController::class, 'verifyDomain',
        ])->name('colleges.domains.verify');

        Route::post('/colleges/{college}/domains/{domain}/quick-verify', [
            PlatformController::class, 'quickVerifyDomain',
        ])->name('colleges.domains.quick-verify');

        Route::post('/colleges/{college}/domains/{domain}/primary', [
            PlatformController::class, 'setPrimaryDomain',
        ])->name('colleges.domains.primary');

        Route::delete('/colleges/{college}/domains/{domain}', [
            PlatformController::class, 'deleteDomain',
        ])->name('colleges.domains.destroy');

        Route::post('/colleges/{college}/status', [
            PlatformController::class, 'updateStatus',
        ])->name('colleges.status');

        Route::post('/colleges/{college}/seed-demo', [
            PlatformController::class, 'seedDemo',
        ])->name('colleges.seed-demo');

        Route::post('/colleges/{college}/admin-credentials', [
            PlatformController::class, 'issueAdminCredentials',
        ])->name('colleges.admin-credentials');
    });
});

// Mandatory multi-factor authentication for NEXUS platform administrators.
Route::prefix('platform')
    ->name('platform.')
    ->middleware(EnsurePlatformAuthenticated::class)
    ->group(function () {
        Route::get('/mfa/setup', [
            PlatformAuthController::class,
            'showMfaSetup',
        ])->name('mfa.setup');

        Route::post('/mfa/setup', [
            PlatformAuthController::class,
            'verifyMfaSetup',
        ])->middleware('throttle:5,1')->name('mfa.setup.verify');

        Route::get('/mfa/challenge', [
            PlatformAuthController::class,
            'showMfaChallenge',
        ])->name('mfa.challenge');

        Route::post('/mfa/challenge', [
            PlatformAuthController::class,
            'verifyMfaChallenge',
        ])->middleware('throttle:5,1')->name('mfa.challenge.verify');
    });

// NEXUS Academic Lifecycle
Route::middleware([
    'web',
    ResolveTenant::class,
    EnsureTenantAuthenticated::class,
    EnsureTenantRole::class.':college_admin',
])->prefix('admin/academics/lifecycle')
    ->name('tenant.admin.academics.lifecycle')
    ->controller(AcademicLifecycleController::class)
    ->group(function () {
        Route::get('/', 'index')->name('');
        Route::post('/shift-semester', 'shiftSemester')->name('.shift-semester');
        Route::post('/preview', 'preview')->name('.preview');
        Route::post('/promote', 'promote')->name('.promote');
        Route::post('/transfer', 'transfer')->name('.transfer');
    });

// NEXUS Academic Reports and Analytics
Route::middleware([
    'web',
    ResolveTenant::class,
    EnsureTenantAuthenticated::class,
    EnsureTenantRole::class.':college_admin,principal,hod,inspector',
])->prefix('admin/academics/reports')
    ->name('tenant.admin.academics.reports')
    ->controller(AcademicReportsController::class)
    ->group(function () {
        Route::get('/', 'index')->name('');
        Route::get('/export', 'export')->name('.export');
    });

// NEXUS Class and Section Management
Route::middleware([
    'web',
    ResolveTenant::class,
    EnsureTenantAuthenticated::class,
    EnsureTenantRole::class.':college_admin',
])->prefix('admin/academics/classes')
    ->name('tenant.admin.academics.classes')
    ->controller(AcademicClassController::class)
    ->group(function () {
        Route::get('/', 'index')->name('');
        Route::post('/', 'store')->name('.store');
        Route::put('/{classId}', 'update')->name('.update');
        Route::post('/{classId}/students', 'addStudent')->name('.students.add');
        Route::delete('/{classId}/students/{studentId}', 'removeStudent')->name('.students.remove');
    });

// Class-to-subject offering management
Route::middleware([
    ResolveTenant::class,
    EnsureTenantAuthenticated::class,
    EnsureTenantRole::class.':college_admin',
])->prefix('admin/academics/classes/{classId}/subjects')
    ->name('tenant.admin.academics.classes.subjects.')
    ->group(function () {
        Route::get('/', [AcademicClassOfferingController::class, 'index'])
            ->name('index');
        Route::post('/', [AcademicClassOfferingController::class, 'store'])
            ->name('store');
        Route::post('/{offeringId}/assign-teacher', [AcademicClassOfferingController::class, 'assignTeacher'])
            ->name('assign-teacher');
        Route::delete('/{offeringId}/teachers/{teacherId}', [AcademicClassOfferingController::class, 'removeTeacher'])
            ->name('remove-teacher');
        Route::post('/{offeringId}/syllabus', [AcademicClassOfferingController::class, 'updateSyllabus'])
            ->name('syllabus.update');
        Route::get('/{offeringId}/syllabus/download', [AcademicClassOfferingController::class, 'downloadSyllabus'])
            ->name('syllabus.download');
        Route::delete('/{linkId}', [AcademicClassOfferingController::class, 'destroy'])
            ->name('destroy');
    });

// Class-linked attendance: shares existing attendance sessions and records.
Route::middleware([
    ResolveTenant::class,
    EnsureTenantAuthenticated::class,
    EnsureTenantRole::class.':college_admin',
])->prefix('admin/academics/classes/{classId}/attendance')
    ->name('tenant.admin.academics.classes.attendance.')
    ->group(function () {
        Route::get('/', [
            AcademicClassAttendanceController::class, 'index',
        ])->name('index');

        Route::post('/', [
            AcademicClassAttendanceController::class, 'store',
        ])->name('store');

        Route::get('/sessions/{sessionId}/print', [
            AcademicClassAttendanceController::class, 'printRegister',
        ])->name('print');
    });

// College-wide attendance analytics and reporting.
Route::middleware([
    ResolveTenant::class,
    EnsureTenantAuthenticated::class,
    EnsureTenantRole::class.':college_admin,principal,hod,inspector,teacher,clinical_instructor',
])->prefix('admin/attendance/analytics')
    ->name('tenant.admin.attendance.analytics.')
    ->group(function () {
        Route::get('/', [
            AttendanceAnalyticsController::class, 'index',
        ])->name('index');

        Route::get('/export', [
            AttendanceAnalyticsController::class, 'export',
        ])->name('export');
    });

// Individual student attendance history and printable reports.
Route::middleware([
    ResolveTenant::class,
    EnsureTenantAuthenticated::class,
    EnsureTenantRole::class.':college_admin,principal,hod,inspector,teacher,clinical_instructor',
])->prefix('admin/attendance/analytics')
    ->name('tenant.admin.attendance.analytics.')
    ->group(function () {
        Route::get('/students/{studentId}', [
            AttendanceAnalyticsController::class, 'student',
        ])->name('student');

        Route::get('/print', [
            AttendanceAnalyticsController::class, 'print',
        ])->name('print');
    });

// NEXUS: Student section transfers
Route::middleware([
    ResolveTenant::class,
    EnsureTenantAuthenticated::class,
    EnsureTenantRole::class.':college_admin',
])->group(function () {
    Route::get(
        '/admin/academics/section-transfers',
        [SectionTransferController::class, 'index']
    )->name('tenant.admin.academics.section-transfers.index');

    Route::post(
        '/admin/academics/section-transfers',
        [SectionTransferController::class, 'store']
    )->name('tenant.admin.academics.section-transfers.store');
});

// NEXUS: Academic class roster management
Route::middleware([
    ResolveTenant::class,
    EnsureTenantAuthenticated::class,
    EnsureTenantRole::class.':college_admin',
])->group(function () {
    Route::get(
        '/admin/academics/rosters',
        [AcademicRosterController::class, 'index']
    )->name('tenant.admin.academics.rosters.index');

    Route::post(
        '/admin/academics/rosters',
        [AcademicRosterController::class, 'store']
    )->name('tenant.admin.academics.rosters.store');

    Route::delete(
        '/admin/academics/rosters/{membership}',
        [AcademicRosterController::class, 'destroy']
    )->name('tenant.admin.academics.rosters.destroy');

    Route::get(
        '/admin/academics/rosters/print',
        [AcademicRosterController::class, 'print']
    )->name('tenant.admin.academics.rosters.print');
});
