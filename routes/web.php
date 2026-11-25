<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
});


\Illuminate\Support\Facades\Route::middleware(
    \App\Http\Middleware\ResolveTenant::class
)->get('/tenant/health', function (\Illuminate\Http\Request $request) {
    $college = $request->attributes->get('tenant');

    $database = \Illuminate\Support\Facades\DB::connection('tenant')
        ->selectOne('SELECT current_database() AS database_name');

    return response()->json([
        'status' => 'ok',
        'college' => $college->name,
        'tenant_uuid' => $college->tenant_uuid,
        'database' => $database->database_name,
    ]);
});


\Illuminate\Support\Facades\Route::middleware(
    \App\Http\Middleware\ResolveTenant::class
)->group(function () {
    \Illuminate\Support\Facades\Route::get('/login',
        [\App\Http\Controllers\Auth\TenantAuthController::class, 'show']
    )->name('tenant.login');

    \Illuminate\Support\Facades\Route::post('/login',
        [\App\Http\Controllers\Auth\TenantAuthController::class, 'store']
    )->name('tenant.login.submit');


    \Illuminate\Support\Facades\Route::get('/activate/{token}',
        [\App\Http\Controllers\Auth\TenantActivationController::class, 'show']
    )->name('tenant.activation.show');

    \Illuminate\Support\Facades\Route::post('/activate/{token}',
        [\App\Http\Controllers\Auth\TenantActivationController::class, 'activate']
    )->name('tenant.activation.submit');

    \Illuminate\Support\Facades\Route::post('/logout',
        [\App\Http\Controllers\Auth\TenantAuthController::class, 'destroy']
    )->name('tenant.logout');

    \Illuminate\Support\Facades\Route::middleware(
        \App\Http\Middleware\EnsureTenantAuthenticated::class
    )->group(function () {
        \Illuminate\Support\Facades\Route::get('/dashboard', [
            \App\Http\Controllers\Tenant\DashboardController::class,
            'index',
        ])->name('tenant.dashboard');

        \Illuminate\Support\Facades\Route::get('/account/change-password',
            [\App\Http\Controllers\Auth\TenantPasswordController::class, 'show']
        )->name('tenant.password.change');

        \Illuminate\Support\Facades\Route::post('/account/change-password',
            [\App\Http\Controllers\Auth\TenantPasswordController::class, 'update']
        )->name('tenant.password.update');
    });
});

\Illuminate\Support\Facades\Route::middleware([
    \App\Http\Middleware\ResolveTenant::class,
    \App\Http\Middleware\EnsureTenantAuthenticated::class,
    \App\Http\Middleware\EnsureTenantRole::class . ':college_admin',
])->prefix('admin')->name('tenant.admin.')->group(function () {

    \Illuminate\Support\Facades\Route::get('/students/{studentId}', [
        \App\Http\Controllers\Admin\CollegeUserController::class,
        'showStudent',
    ])->whereNumber('studentId')->name('students.show');

    \Illuminate\Support\Facades\Route::put('/students/{studentId}', [
        \App\Http\Controllers\Admin\CollegeUserController::class,
        'updateStudent',
    ])->whereNumber('studentId')->name('students.update');

    \Illuminate\Support\Facades\Route::post('/students/{studentId}/documents', [
        \App\Http\Controllers\Admin\CollegeUserController::class,
        'uploadStudentDocument',
    ])->whereNumber('studentId')->name('students.documents.upload');

    \Illuminate\Support\Facades\Route::get('/students/{studentId}/documents/{documentId}/download', [
        \App\Http\Controllers\Admin\CollegeUserController::class,
        'downloadStudentDocument',
    ])->whereNumber('studentId')->whereNumber('documentId')->name('students.documents.download');

    \Illuminate\Support\Facades\Route::delete('/students/{studentId}/documents/{documentId}', [
        \App\Http\Controllers\Admin\CollegeUserController::class,
        'deleteStudentDocument',
    ])->whereNumber('studentId')->whereNumber('documentId')->name('students.documents.delete');

    \Illuminate\Support\Facades\Route::get('/users',
        [\App\Http\Controllers\Admin\CollegeUserController::class, 'index']
    )->name('users.index');

    \Illuminate\Support\Facades\Route::post('/users',
        [\App\Http\Controllers\Admin\CollegeUserController::class, 'store']
    )->name('users.store');

    \Illuminate\Support\Facades\Route::get('/users/import',
        [\App\Http\Controllers\Admin\BulkUserImportController::class, 'show']
    )->name('users.import');

    \Illuminate\Support\Facades\Route::get('/users/import/template',
        [\App\Http\Controllers\Admin\BulkUserImportController::class, 'template']
    )->name('users.template');

    \Illuminate\Support\Facades\Route::post('/users/import/preview',
        [\App\Http\Controllers\Admin\BulkUserImportController::class, 'preview']
    )->name('users.preview');

    \Illuminate\Support\Facades\Route::post('/users/import/confirm',
        [\App\Http\Controllers\Admin\BulkUserImportController::class, 'confirm']
    )->name('users.import.confirm');
});


\Illuminate\Support\Facades\Route::middleware([
    \App\Http\Middleware\ResolveTenant::class,
    \App\Http\Middleware\EnsureTenantAuthenticated::class,
    \App\Http\Middleware\EnsureTenantRole::class . ':college_admin',
])->prefix('admin/academics')->name('tenant.admin.academics.')->group(function () {
    \Illuminate\Support\Facades\Route::get('/', [
        \App\Http\Controllers\Admin\AcademicManagementController::class, 'index'
    ])->name('index');

    \Illuminate\Support\Facades\Route::post('/departments', [
        \App\Http\Controllers\Admin\AcademicManagementController::class, 'department'
    ])->name('departments.store');

    \Illuminate\Support\Facades\Route::post('/programs', [
        \App\Http\Controllers\Admin\AcademicManagementController::class, 'program'
    ])->name('programs.store');

    \Illuminate\Support\Facades\Route::post('/sessions', [
        \App\Http\Controllers\Admin\AcademicManagementController::class, 'session'
    ])->name('sessions.store');

    \Illuminate\Support\Facades\Route::post('/cohorts', [
        \App\Http\Controllers\Admin\AcademicManagementController::class, 'cohort'
    ])->name('cohorts.store');

    \Illuminate\Support\Facades\Route::post('/subjects', [
        \App\Http\Controllers\Admin\AcademicManagementController::class, 'subject'
    ])->name('subjects.store');

    \Illuminate\Support\Facades\Route::post('/subjects/map', [
        \App\Http\Controllers\Admin\AcademicManagementController::class, 'mapSubject'
    ])->name('subjects.map');

    \Illuminate\Support\Facades\Route::post('/terms', [
        \App\Http\Controllers\Admin\AcademicManagementController::class, 'term'
    ])->name('terms.store');

    \Illuminate\Support\Facades\Route::post('/offerings', [
        \App\Http\Controllers\Admin\AcademicManagementController::class, 'offering'
    ])->name('offerings.store');

    \Illuminate\Support\Facades\Route::post('/teachers/assign', [
        \App\Http\Controllers\Admin\AcademicManagementController::class, 'assignTeacher'
    ])->name('teachers.assign');

    \Illuminate\Support\Facades\Route::post('/enrollments', [
        \App\Http\Controllers\Admin\AcademicManagementController::class, 'enrollStudent'
    ])->name('enrollments.store');
});

\Illuminate\Support\Facades\Route::middleware([
    \App\Http\Middleware\ResolveTenant::class,
    \App\Http\Middleware\EnsureTenantAuthenticated::class,
    \App\Http\Middleware\EnsureTenantRole::class . ':college_admin,examination_controller',
])->prefix('admin/examinations')->name('tenant.exams.')->group(function () {
    \Illuminate\Support\Facades\Route::get('/', [
        \App\Http\Controllers\Admin\AssessmentManagementController::class,
        'index',
    ])->name('index');

    \Illuminate\Support\Facades\Route::post('/grading-rules', [
        \App\Http\Controllers\Admin\AssessmentManagementController::class,
        'addGrade',
    ])->name('grades.store');

    \Illuminate\Support\Facades\Route::post('/components', [
        \App\Http\Controllers\Admin\AssessmentManagementController::class,
        'addComponent',
    ])->name('components.store');
});

\Illuminate\Support\Facades\Route::middleware([
    \App\Http\Middleware\ResolveTenant::class,
    \App\Http\Middleware\EnsureTenantAuthenticated::class,
    \App\Http\Middleware\EnsureTenantRole::class . ':teacher,clinical_instructor,college_admin',
])->prefix('assessments')->name('tenant.exams.')->group(function () {
    \Illuminate\Support\Facades\Route::get('/{component}/marks', [
        \App\Http\Controllers\Admin\AssessmentManagementController::class,
        'marks',
    ])->name('marks');

    \Illuminate\Support\Facades\Route::post('/{component}/marks', [
        \App\Http\Controllers\Admin\AssessmentManagementController::class,
        'saveMarks',
    ])->name('marks.store');

    \Illuminate\Support\Facades\Route::post('/course-offerings/{offering}/submit-results', [
        \App\Http\Controllers\Admin\AssessmentManagementController::class,
        'submitResults',
    ])->name('results.submit');
});

\Illuminate\Support\Facades\Route::middleware([
    \App\Http\Middleware\ResolveTenant::class,
    \App\Http\Middleware\EnsureTenantAuthenticated::class,
    \App\Http\Middleware\EnsureTenantRole::class . ':examination_controller',
])->prefix('admin/examinations')->name('tenant.exams.')->group(function () {
    \Illuminate\Support\Facades\Route::post('/course-offerings/{offering}/approve', [
        \App\Http\Controllers\Admin\AssessmentManagementController::class,
        'approveResults',
    ])->name('approve');

    \Illuminate\Support\Facades\Route::post('/course-offerings/{offering}/publish', [
        \App\Http\Controllers\Admin\AssessmentManagementController::class,
        'publishResults',
    ])->name('publish');
});

\Illuminate\Support\Facades\Route::middleware([
    \App\Http\Middleware\ResolveTenant::class,
    \App\Http\Middleware\EnsureTenantAuthenticated::class,
    \App\Http\Middleware\EnsureTenantRole::class . ':student',
])->group(function () {
    \Illuminate\Support\Facades\Route::get('/my/results',
        [\App\Http\Controllers\Portal\StudentResultController::class, 'index']
    )->name('tenant.student.results');
});

\Illuminate\Support\Facades\Route::middleware([
    \App\Http\Middleware\ResolveTenant::class,
    \App\Http\Middleware\EnsureTenantAuthenticated::class,
    \App\Http\Middleware\EnsureTenantRole::class . ':parent',
])->group(function () {
    \Illuminate\Support\Facades\Route::get('/parent/results',
        [\App\Http\Controllers\Portal\ParentResultController::class, 'index']
    )->name('tenant.parent.results');
});

\Illuminate\Support\Facades\Route::middleware([
    \App\Http\Middleware\ResolveTenant::class,
    \App\Http\Middleware\EnsureTenantAuthenticated::class,
    \App\Http\Middleware\EnsureTenantRole::class . ':college_admin',
])->prefix('admin/parent-access')->name('tenant.admin.parents.')->group(function () {
    \Illuminate\Support\Facades\Route::get('/',
        [\App\Http\Controllers\Admin\ParentAccessController::class, 'index']
    )->name('index');

    \Illuminate\Support\Facades\Route::post('/',
        [\App\Http\Controllers\Admin\ParentAccessController::class, 'store']
    )->name('store');

    \Illuminate\Support\Facades\Route::post('/{link}/revoke',
        [\App\Http\Controllers\Admin\ParentAccessController::class, 'revoke']
    )->name('revoke');
});

\Illuminate\Support\Facades\Route::middleware([
    \App\Http\Middleware\ResolveTenant::class,
    \App\Http\Middleware\EnsureTenantAuthenticated::class,
    \App\Http\Middleware\EnsureTenantRole::class . ':college_admin,accountant',
])->prefix('admin/finance')->name('tenant.finance.')->group(function () {
    \Illuminate\Support\Facades\Route::get('/', [
        \App\Http\Controllers\Admin\FinanceController::class, 'index',
    ])->name('index');

    \Illuminate\Support\Facades\Route::get('/reports/export', [
        \App\Http\Controllers\Admin\FinanceController::class, 'exportAnalytics',
    ])->name('reports.export');

    \Illuminate\Support\Facades\Route::post('/heads', [
        \App\Http\Controllers\Admin\FinanceController::class, 'storeHead',
    ])->name('heads.store');

    \Illuminate\Support\Facades\Route::post('/structures', [
        \App\Http\Controllers\Admin\FinanceController::class, 'storeStructure',
    ])->name('structures.store');

    \Illuminate\Support\Facades\Route::post('/assignments', [
        \App\Http\Controllers\Admin\FinanceController::class, 'assignStudent',
    ])->name('assignments.store');

    \Illuminate\Support\Facades\Route::post('/invoices/{invoice}/payments', [
        \App\Http\Controllers\Admin\FinanceController::class, 'recordPayment',
    ])->name('payments.store');

    \Illuminate\Support\Facades\Route::post('/invoices/{invoice}/fines', [
        \App\Http\Controllers\Admin\FinanceController::class, 'addFine',
    ])->name('fines.store');

    \Illuminate\Support\Facades\Route::post('/payments/{payment}/refunds', [
        \App\Http\Controllers\Admin\FinanceController::class, 'requestRefund',
    ])->name('refunds.store');

    \Illuminate\Support\Facades\Route::post('/refunds/{refund}/decision', [
        \App\Http\Controllers\Admin\FinanceController::class, 'decideRefund',
    ])->name('refunds.decision');
});

\Illuminate\Support\Facades\Route::middleware([
    \App\Http\Middleware\ResolveTenant::class,
    \App\Http\Middleware\EnsureTenantAuthenticated::class,
    \App\Http\Middleware\EnsureTenantRole::class . ':student',
])->get('/my/fees', [
    \App\Http\Controllers\Portal\StudentFinanceController::class, 'index',
])->name('tenant.student.finance');

\Illuminate\Support\Facades\Route::middleware([
    \App\Http\Middleware\ResolveTenant::class,
    \App\Http\Middleware\EnsureTenantAuthenticated::class,
    \App\Http\Middleware\EnsureTenantRole::class . ':college_admin,hr',
])->prefix('admin/hr')->name('tenant.hr.')->group(function () {
    \Illuminate\Support\Facades\Route::get('/', [
        \App\Http\Controllers\Admin\StaffManagementController::class,
        'index',
    ])->name('index');

    \Illuminate\Support\Facades\Route::post('/profiles', [
        \App\Http\Controllers\Admin\StaffManagementController::class,
        'createProfile',
    ])->name('profiles.store');

    \Illuminate\Support\Facades\Route::post('/attendance', [
        \App\Http\Controllers\Admin\StaffManagementController::class,
        'recordAttendance',
    ])->name('attendance.store');

    \Illuminate\Support\Facades\Route::post('/leave/{leaveRequest}/review', [
        \App\Http\Controllers\Admin\StaffManagementController::class,
        'reviewLeave',
    ])->name('leave.review');
});

\Illuminate\Support\Facades\Route::middleware([
    \App\Http\Middleware\ResolveTenant::class,
    \App\Http\Middleware\EnsureTenantAuthenticated::class,
    \App\Http\Middleware\EnsureTenantRole::class . ':teacher,accountant,librarian,hr,examination_controller,clinical_instructor,hospital_coordinator,principal',
])->prefix('staff/leave')->name('tenant.staff.leave.')->group(function () {
    \Illuminate\Support\Facades\Route::get('/', [
        \App\Http\Controllers\Portal\StaffLeaveController::class,
        'index',
    ])->name('index');

    \Illuminate\Support\Facades\Route::post('/', [
        \App\Http\Controllers\Portal\StaffLeaveController::class,
        'store',
    ])->name('store');
});

\Illuminate\Support\Facades\Route::middleware([
    \App\Http\Middleware\ResolveTenant::class,
    \App\Http\Middleware\EnsureTenantAuthenticated::class,
    \App\Http\Middleware\EnsureTenantRole::class . ':college_admin,teacher,clinical_instructor',
])->prefix('attendance')->name('tenant.attendance.')->group(function () {
    \Illuminate\Support\Facades\Route::get('/', [
        \App\Http\Controllers\Admin\AttendanceController::class, 'index',
    ])->name('index');

    \Illuminate\Support\Facades\Route::post('/sessions', [
        \App\Http\Controllers\Admin\AttendanceController::class, 'store',
    ])->name('store');

    \Illuminate\Support\Facades\Route::get('/sessions/{attendanceSession}', [
        \App\Http\Controllers\Admin\AttendanceController::class, 'show',
    ])->name('show');

    \Illuminate\Support\Facades\Route::post('/sessions/{attendanceSession}/qr', [
        \App\Http\Controllers\Admin\AttendanceController::class, 'rotateQr',
    ])->name('qr');

    \Illuminate\Support\Facades\Route::post('/sessions/{attendanceSession}/manual', [
        \App\Http\Controllers\Admin\AttendanceController::class, 'manual',
    ])->name('manual');

    \Illuminate\Support\Facades\Route::post('/sessions/{attendanceSession}/close', [
        \App\Http\Controllers\Admin\AttendanceController::class, 'close',
    ])->name('close');
});

\Illuminate\Support\Facades\Route::middleware([
    \App\Http\Middleware\ResolveTenant::class,
    \App\Http\Middleware\EnsureTenantAuthenticated::class,
    \App\Http\Middleware\EnsureTenantRole::class . ':student',
])->group(function () {
    \Illuminate\Support\Facades\Route::get('/attendance/scan/{attendanceSession}/{token}', [
        \App\Http\Controllers\Portal\StudentAttendanceController::class, 'scan',
    ])->name('tenant.attendance.scan');

    \Illuminate\Support\Facades\Route::post('/attendance/scan/{attendanceSession}/confirm', [
        \App\Http\Controllers\Portal\StudentAttendanceController::class, 'confirm',
    ])->name('tenant.attendance.scan.confirm');

    \Illuminate\Support\Facades\Route::get('/my/attendance', [
        \App\Http\Controllers\Portal\StudentAttendanceController::class, 'history',
    ])->name('tenant.student.attendance');
});

\Illuminate\Support\Facades\Route::middleware([
    \App\Http\Middleware\ResolveTenant::class,
    \App\Http\Middleware\EnsureTenantAuthenticated::class,
    \App\Http\Middleware\EnsureTenantRole::class . ':college_admin',
])->prefix('admin/timetable')->name('tenant.timetable.')->group(function () {
    \Illuminate\Support\Facades\Route::get('/', [
        \App\Http\Controllers\Admin\TimetableController::class, 'index',
    ])->name('index');

    \Illuminate\Support\Facades\Route::post('/rooms', [
        \App\Http\Controllers\Admin\TimetableController::class, 'storeRoom',
    ])->name('rooms.store');

    \Illuminate\Support\Facades\Route::post('/entries', [
        \App\Http\Controllers\Admin\TimetableController::class, 'store',
    ])->name('store');

    \Illuminate\Support\Facades\Route::post('/entries/{entry}/cancel', [
        \App\Http\Controllers\Admin\TimetableController::class, 'cancel',
    ])->name('cancel');
});

\Illuminate\Support\Facades\Route::middleware([
    \App\Http\Middleware\ResolveTenant::class,
    \App\Http\Middleware\EnsureTenantAuthenticated::class,
    \App\Http\Middleware\EnsureTenantRole::class . ':college_admin,clinical_instructor,hospital_coordinator',
])->prefix('admin/clinical')->name('tenant.clinical.')->group(function () {
    \Illuminate\Support\Facades\Route::get('/', [
        \App\Http\Controllers\Admin\ClinicalManagementController::class, 'index',
    ])->name('index');

    \Illuminate\Support\Facades\Route::post('/sites', [
        \App\Http\Controllers\Admin\ClinicalManagementController::class, 'storeSite',
    ])->name('sites.store');

    \Illuminate\Support\Facades\Route::post('/wards', [
        \App\Http\Controllers\Admin\ClinicalManagementController::class, 'storeWard',
    ])->name('wards.store');

    \Illuminate\Support\Facades\Route::post('/preceptors', [
        \App\Http\Controllers\Admin\ClinicalManagementController::class, 'storePreceptor',
    ])->name('preceptors.store');

    \Illuminate\Support\Facades\Route::post('/rotations', [
        \App\Http\Controllers\Admin\ClinicalManagementController::class, 'storeRotation',
    ])->name('rotations.store');

    \Illuminate\Support\Facades\Route::post('/sessions', [
        \App\Http\Controllers\Admin\ClinicalManagementController::class, 'storeSession',
    ])->name('sessions.store');

    \Illuminate\Support\Facades\Route::post('/competencies', [
        \App\Http\Controllers\Admin\ClinicalManagementController::class, 'storeCompetency',
    ])->name('competencies.store');

    \Illuminate\Support\Facades\Route::post('/competency-assessments', [
        \App\Http\Controllers\Admin\ClinicalManagementController::class, 'assessCompetency',
    ])->name('competencies.assess');

    \Illuminate\Support\Facades\Route::get('/sessions/{session}/attendance', [
        \App\Http\Controllers\Admin\ClinicalManagementController::class, 'attendance',
    ])->name('attendance');

    \Illuminate\Support\Facades\Route::post('/sessions/{session}/attendance', [
        \App\Http\Controllers\Admin\ClinicalManagementController::class, 'saveAttendance',
    ])->name('attendance.save');

    \Illuminate\Support\Facades\Route::post('/logs/{logId}/review', [
        \App\Http\Controllers\Admin\ClinicalManagementController::class, 'reviewLog',
    ])->name('logs.review');
});

\Illuminate\Support\Facades\Route::middleware([
    \App\Http\Middleware\ResolveTenant::class,
    \App\Http\Middleware\EnsureTenantAuthenticated::class,
    \App\Http\Middleware\EnsureTenantRole::class . ':student',
])->group(function () {
    \Illuminate\Support\Facades\Route::get('/my/clinical-logbook', [
        \App\Http\Controllers\Portal\ClinicalLogController::class, 'index',
    ])->name('tenant.clinical.logbook');

    \Illuminate\Support\Facades\Route::post('/my/clinical-logbook', [
        \App\Http\Controllers\Portal\ClinicalLogController::class, 'store',
    ])->name('tenant.clinical.logs.store');
});


// NEXUS Library Management
\Illuminate\Support\Facades\Route::middleware([
    \App\Http\Middleware\ResolveTenant::class,
    \App\Http\Middleware\EnsureTenantAuthenticated::class,
    \App\Http\Middleware\EnsureTenantRole::class . ':college_admin,librarian',
])->prefix('admin/library')->name('tenant.library.')->group(function () {
    \Illuminate\Support\Facades\Route::get('/', [
        \App\Http\Controllers\Admin\LibraryController::class, 'index',
    ])->name('index');

    \Illuminate\Support\Facades\Route::post('/books', [
        \App\Http\Controllers\Admin\LibraryController::class, 'storeBook',
    ])->name('books.store');

    \Illuminate\Support\Facades\Route::post('/books/{book}/copies', [
        \App\Http\Controllers\Admin\LibraryController::class, 'storeCopy',
    ])->name('copies.store');

    \Illuminate\Support\Facades\Route::post('/issue', [
        \App\Http\Controllers\Admin\LibraryController::class, 'issue',
    ])->name('issue');

    \Illuminate\Support\Facades\Route::post('/loans/{loan}/return', [
        \App\Http\Controllers\Admin\LibraryController::class, 'returnBook',
    ])->name('loans.return');

    \Illuminate\Support\Facades\Route::post('/loans/{loan}/fine-payment', [
        \App\Http\Controllers\Admin\LibraryController::class, 'payFine',
    ])->name('loans.fine-payment');
});


// NEXUS PLATFORM — separate Super Admin authentication (not tenant-scoped)
\Illuminate\Support\Facades\Route::prefix('platform')->name('platform.')->group(function () {
    \Illuminate\Support\Facades\Route::get('/login', [
        \App\Http\Controllers\Platform\PlatformAuthController::class, 'show',
    ])->name('login');

    \Illuminate\Support\Facades\Route::post('/login', [
        \App\Http\Controllers\Platform\PlatformAuthController::class, 'login',
    ])->middleware('throttle:5,1')->name('login.submit');

    \Illuminate\Support\Facades\Route::middleware(
        \App\Http\Middleware\EnsurePlatformAuthenticated::class
    )->group(function () {
        \Illuminate\Support\Facades\Route::post('/logout', [
            \App\Http\Controllers\Platform\PlatformAuthController::class, 'logout',
        ])->name('logout');

        \Illuminate\Support\Facades\Route::get('/', [
            \App\Http\Controllers\Platform\PlatformController::class, 'dashboard',
        ])->name('dashboard');

        \Illuminate\Support\Facades\Route::get('/colleges', [
            \App\Http\Controllers\Platform\PlatformController::class, 'colleges',
        ])->name('colleges');

        \Illuminate\Support\Facades\Route::get('/colleges/create', [
            \App\Http\Controllers\Platform\PlatformController::class, 'createCollege',
        ])->name('colleges.create');

        \Illuminate\Support\Facades\Route::post('/colleges', [
            \App\Http\Controllers\Platform\PlatformController::class, 'storeCollege',
        ])->middleware('throttle:3,1')->name('colleges.store');

        \Illuminate\Support\Facades\Route::post('/colleges/{college}/domains/{domain}/verify', [
            \App\Http\Controllers\Platform\PlatformController::class, 'verifyDomain',
        ])->name('colleges.domains.verify');

        \Illuminate\Support\Facades\Route::post('/colleges/{college}/status', [
            \App\Http\Controllers\Platform\PlatformController::class, 'updateStatus',
        ])->name('colleges.status');
    });
});

// Mandatory multi-factor authentication for NEXUS platform administrators.
\Illuminate\Support\Facades\Route::prefix('platform')
    ->name('platform.')
    ->middleware(\App\Http\Middleware\EnsurePlatformAuthenticated::class)
    ->group(function () {
        \Illuminate\Support\Facades\Route::get('/mfa/setup', [
            \App\Http\Controllers\Platform\PlatformAuthController::class,
            'showMfaSetup',
        ])->name('mfa.setup');

        \Illuminate\Support\Facades\Route::post('/mfa/setup', [
            \App\Http\Controllers\Platform\PlatformAuthController::class,
            'verifyMfaSetup',
        ])->middleware('throttle:5,1')->name('mfa.setup.verify');

        \Illuminate\Support\Facades\Route::get('/mfa/challenge', [
            \App\Http\Controllers\Platform\PlatformAuthController::class,
            'showMfaChallenge',
        ])->name('mfa.challenge');

        \Illuminate\Support\Facades\Route::post('/mfa/challenge', [
            \App\Http\Controllers\Platform\PlatformAuthController::class,
            'verifyMfaChallenge',
        ])->middleware('throttle:5,1')->name('mfa.challenge.verify');
    });

// NEXUS Academic Lifecycle
\Illuminate\Support\Facades\Route::middleware([
    'web',
    \App\Http\Middleware\ResolveTenant::class,
    \App\Http\Middleware\EnsureTenantAuthenticated::class,
    \App\Http\Middleware\EnsureTenantRole::class . ':college_admin',
])->prefix('admin/academics/lifecycle')
    ->name('tenant.admin.academics.lifecycle')
    ->controller(\App\Http\Controllers\Admin\AcademicLifecycleController::class)
    ->group(function () {
        \Illuminate\Support\Facades\Route::get('/', 'index')->name('');
        \Illuminate\Support\Facades\Route::post('/promote', 'promote')->name('.promote');
        \Illuminate\Support\Facades\Route::post('/transfer', 'transfer')->name('.transfer');
    });

// NEXUS Academic Reports and Analytics
\Illuminate\Support\Facades\Route::middleware([
    'web',
    \App\Http\Middleware\ResolveTenant::class,
    \App\Http\Middleware\EnsureTenantAuthenticated::class,
    \App\Http\Middleware\EnsureTenantRole::class . ':college_admin',
])->prefix('admin/academics/reports')
    ->name('tenant.admin.academics.reports')
    ->controller(\App\Http\Controllers\Admin\AcademicReportsController::class)
    ->group(function () {
        \Illuminate\Support\Facades\Route::get('/', 'index')->name('');
        \Illuminate\Support\Facades\Route::get('/export', 'export')->name('.export');
    });

// NEXUS Class and Section Management
\Illuminate\Support\Facades\Route::middleware([
    'web',
    \App\Http\Middleware\ResolveTenant::class,
    \App\Http\Middleware\EnsureTenantAuthenticated::class,
    \App\Http\Middleware\EnsureTenantRole::class . ':college_admin',
])->prefix('admin/academics/classes')
    ->name('tenant.admin.academics.classes')
    ->controller(\App\Http\Controllers\Admin\AcademicClassController::class)
    ->group(function () {
        \Illuminate\Support\Facades\Route::get('/', 'index')->name('');
        \Illuminate\Support\Facades\Route::post('/', 'store')->name('.store');
        \Illuminate\Support\Facades\Route::put('/{classId}', 'update')->name('.update');
        \Illuminate\Support\Facades\Route::post('/{classId}/students', 'addStudent')->name('.students.add');
        \Illuminate\Support\Facades\Route::delete('/{classId}/students/{studentId}', 'removeStudent')->name('.students.remove');
    });


// Class-to-subject offering management
Route::middleware([
    \App\Http\Middleware\ResolveTenant::class,
    \App\Http\Middleware\EnsureTenantAuthenticated::class,
    \App\Http\Middleware\EnsureTenantRole::class . ':college_admin',
])->prefix('admin/academics/classes/{classId}/subjects')
  ->name('tenant.admin.academics.classes.subjects.')
  ->group(function () {
      Route::get('/', [\App\Http\Controllers\Admin\AcademicClassOfferingController::class, 'index'])
          ->name('index');
      Route::post('/', [\App\Http\Controllers\Admin\AcademicClassOfferingController::class, 'store'])
          ->name('store');
      Route::delete('/{linkId}', [\App\Http\Controllers\Admin\AcademicClassOfferingController::class, 'destroy'])
          ->name('destroy');
  });


// Class-linked attendance: shares existing attendance sessions and records.
\Illuminate\Support\Facades\Route::middleware([
    \App\Http\Middleware\ResolveTenant::class,
    \App\Http\Middleware\EnsureTenantAuthenticated::class,
    \App\Http\Middleware\EnsureTenantRole::class . ':college_admin',
])->prefix('admin/academics/classes/{classId}/attendance')
  ->name('tenant.admin.academics.classes.attendance.')
  ->group(function () {
      \Illuminate\Support\Facades\Route::get('/', [
          \App\Http\Controllers\Admin\AcademicClassAttendanceController::class, 'index',
      ])->name('index');

      \Illuminate\Support\Facades\Route::post('/', [
          \App\Http\Controllers\Admin\AcademicClassAttendanceController::class, 'store',
      ])->name('store');

      \Illuminate\Support\Facades\Route::get('/sessions/{sessionId}/print', [
          \App\Http\Controllers\Admin\AcademicClassAttendanceController::class, 'printRegister',
      ])->name('print');
  });

// College-wide attendance analytics and reporting.
\Illuminate\Support\Facades\Route::middleware([
    \App\Http\Middleware\ResolveTenant::class,
    \App\Http\Middleware\EnsureTenantAuthenticated::class,
    \App\Http\Middleware\EnsureTenantRole::class . ':college_admin',
])->prefix('admin/attendance/analytics')
  ->name('tenant.admin.attendance.analytics.')
  ->group(function () {
      \Illuminate\Support\Facades\Route::get('/', [
          \App\Http\Controllers\Admin\AttendanceAnalyticsController::class, 'index',
      ])->name('index');

      \Illuminate\Support\Facades\Route::get('/export', [
          \App\Http\Controllers\Admin\AttendanceAnalyticsController::class, 'export',
      ])->name('export');
  });


// Individual student attendance history and printable reports.
\Illuminate\Support\Facades\Route::middleware([
    \App\Http\Middleware\ResolveTenant::class,
    \App\Http\Middleware\EnsureTenantAuthenticated::class,
    \App\Http\Middleware\EnsureTenantRole::class . ':college_admin',
])->prefix('admin/attendance/analytics')
  ->name('tenant.admin.attendance.analytics.')
  ->group(function () {
      \Illuminate\Support\Facades\Route::get('/students/{studentId}', [
          \App\Http\Controllers\Admin\AttendanceAnalyticsController::class, 'student',
      ])->name('student');

      \Illuminate\Support\Facades\Route::get('/print', [
          \App\Http\Controllers\Admin\AttendanceAnalyticsController::class, 'print',
      ])->name('print');
  });


// NEXUS: Student section transfers
\Illuminate\Support\Facades\Route::middleware([
    \App\Http\Middleware\ResolveTenant::class,
    \App\Http\Middleware\EnsureTenantAuthenticated::class,
    \App\Http\Middleware\EnsureTenantRole::class . ':college_admin',
])->group(function () {
    \Illuminate\Support\Facades\Route::get(
        '/admin/academics/section-transfers',
        [\App\Http\Controllers\Admin\SectionTransferController::class, 'index']
    )->name('tenant.admin.academics.section-transfers.index');

    \Illuminate\Support\Facades\Route::post(
        '/admin/academics/section-transfers',
        [\App\Http\Controllers\Admin\SectionTransferController::class, 'store']
    )->name('tenant.admin.academics.section-transfers.store');
});


// NEXUS: Academic class roster management
\Illuminate\Support\Facades\Route::middleware([
    \App\Http\Middleware\ResolveTenant::class,
    \App\Http\Middleware\EnsureTenantAuthenticated::class,
    \App\Http\Middleware\EnsureTenantRole::class . ':college_admin',
])->group(function () {
    \Illuminate\Support\Facades\Route::get(
        '/admin/academics/rosters',
        [\App\Http\Controllers\Admin\AcademicRosterController::class, 'index']
    )->name('tenant.admin.academics.rosters.index');

    \Illuminate\Support\Facades\Route::post(
        '/admin/academics/rosters',
        [\App\Http\Controllers\Admin\AcademicRosterController::class, 'store']
    )->name('tenant.admin.academics.rosters.store');

    \Illuminate\Support\Facades\Route::delete(
        '/admin/academics/rosters/{membership}',
        [\App\Http\Controllers\Admin\AcademicRosterController::class, 'destroy']
    )->name('tenant.admin.academics.rosters.destroy');

    \Illuminate\Support\Facades\Route::get(
        '/admin/academics/rosters/print',
        [\App\Http\Controllers\Admin\AcademicRosterController::class, 'print']
    )->name('tenant.admin.academics.rosters.print');
});
