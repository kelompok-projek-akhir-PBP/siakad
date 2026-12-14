<?php

use App\Http\Controllers\Academic\AttendanceController;
use App\Http\Controllers\Academic\ClassroomController;
use App\Http\Controllers\Academic\GradebookController;
use App\Http\Controllers\Academic\PromotionController;
use App\Http\Controllers\Academic\ReportCardController;
use App\Http\Controllers\Academic\ScheduleController;
use App\Http\Controllers\Academic\TeachingAssignmentController;
use App\Http\Controllers\Administration\RoleController;
use App\Http\Controllers\Administration\UserController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\BulkImport\StudentImportController;
use App\Http\Controllers\BulkImport\TeacherImportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Finance\SppBillController;
use App\Http\Controllers\Finance\SppPaymentController;
use App\Http\Controllers\Finance\SppRateController;
use App\Http\Controllers\Finance\SppReportController;
use App\Http\Controllers\Finance\XenditWebhookController;
use App\Http\Controllers\MasterData\AcademicYearController;
use App\Http\Controllers\MasterData\MajorController;
use App\Http\Controllers\MasterData\PeriodSlotController;
use App\Http\Controllers\MasterData\SemesterController;
use App\Http\Controllers\MasterData\StudentController;
use App\Http\Controllers\MasterData\SubjectController;
use App\Http\Controllers\MasterData\TeacherController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/**
 * Register a CRUD resource whose route names and permissions follow a module prefix.
 */
$permissionResource = function (string $uri, string $name, string $controller, string $permission): void {
    Route::prefix($uri)->name($name.'.')->group(function () use ($controller, $permission): void {
        Route::get('/', [$controller, 'index'])->middleware("permission:{$permission}.view")->name('index');
        Route::get('/create', [$controller, 'create'])->middleware("permission:{$permission}.create")->name('create');
        Route::post('/', [$controller, 'store'])->middleware("permission:{$permission}.create")->name('store');
        Route::get('/{id}/edit', [$controller, 'edit'])->middleware("permission:{$permission}.edit")->name('edit');
        Route::put('/{id}', [$controller, 'update'])->middleware("permission:{$permission}.edit")->name('update');
        Route::delete('/{id}', [$controller, 'destroy'])->middleware("permission:{$permission}.delete")->name('destroy');
        Route::get('/{id}', [$controller, 'show'])->middleware("permission:{$permission}.view")->name('show');
    });
};

Route::post('/payments/xendit/webhook', XenditWebhookController::class)->name('spp.webhook');

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard.index');
    }

    return view('welcome');
})->name('welcome');

// Halaman contoh komponen UI: hanya untuk superadmin (sebelumnya terbuka untuk siapa saja)
Route::get('/ui-showcase', function () {
    return view('pages.ui-showcase');
})->middleware(['auth', 'role:superadmin'])->name('ui.showcase');

Route::middleware(['guest'])->group(function () {
    // Pembatasan percobaan login dilakukan di LoginController (per email + IP)
    Route::get('/login', [LoginController::class, 'index'])->name('login');
    Route::post('/login', [LoginController::class, 'post'])->name('login.post');
    Route::get('/auth/google', [LoginController::class, 'redirectToGoogle'])->name('login.google');
    Route::get('/auth/google/callback', [LoginController::class, 'handleGoogleCallback'])->name('login.google.callback');
    Route::get('/forgot-password', [ForgotPasswordController::class, 'index'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'post'])->middleware('throttle:20,1')->name('password.email');
    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'index'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'post'])->middleware('throttle:20,1')->name('password.update');
});

Route::middleware(['auth'])->group(function () use ($permissionResource) {
    Route::prefix('spp')->name('spp.')->group(function (): void {
        Route::get('/', [SppBillController::class, 'index'])->middleware('permission:finance.spp.view')->name('index');
        Route::get('/rates', [SppRateController::class, 'index'])->middleware('permission:finance.spp.view')->name('rates');
        Route::post('/rates', [SppRateController::class, 'store'])->middleware('permission:finance.spp.manage')->name('rates.store');
        Route::get('/rates/{rate}/edit', [SppRateController::class, 'edit'])->middleware('permission:finance.spp.manage')->name('rates.edit');
        Route::put('/rates/{rate}', [SppRateController::class, 'update'])->middleware('permission:finance.spp.manage')->name('rates.update');
        Route::delete('/rates/{rate}', [SppRateController::class, 'destroy'])->middleware('permission:finance.spp.manage')->name('rates.destroy');
        Route::post('/assignments', [SppBillController::class, 'assign'])->middleware('permission:finance.spp.manage')->name('assign');
        Route::post('/bills', [SppBillController::class, 'store'])->middleware('permission:finance.spp.manage')->name('store');
        Route::redirect('/batches', '/spp')->middleware('permission:finance.spp.view')->name('batches');
        Route::redirect('/batches/{batch}', '/spp')->middleware('permission:finance.spp.view')->name('batches.show');
        Route::post('/batches/{batch}/publish', [SppBillController::class, 'publish'])->middleware('permission:finance.spp.manage')->name('batches.publish');
        Route::get('/mine', [SppPaymentController::class, 'index'])->middleware('permission:finance.spp.self')->name('mine');
        Route::redirect('/transactions', '/spp/report?tab=transactions')->middleware('permission:finance.spp.view')->name('transactions');
        Route::get('/report', [SppReportController::class, 'index'])->middleware('permission:finance.spp.view')->name('report');
        Route::post('/attempts/{attempt}/reconcile', [SppPaymentController::class, 'reconcile'])->middleware(['permission:finance.spp.manage|finance.spp.self', 'throttle:10,1'])->name('reconcile');
        Route::get('/bills/{bill}', [SppBillController::class, 'show'])->middleware('permission:finance.spp.view|finance.spp.self')->name('show');
        Route::post('/bills/{bill}/pay', [SppPaymentController::class, 'store'])->middleware(['permission:finance.spp.self', 'throttle:10,1'])->name('pay');
        Route::post('/bills/{bill}/cancel', [SppBillController::class, 'cancel'])->middleware('permission:finance.spp.manage')->name('cancel');
    });

    Route::post('/logout', [LogoutController::class, 'post'])->name('logout.post');
    Route::get('/profile', [ProfileController::class, 'index'])->middleware('permission:profile.view')->name('profile.index');
    Route::put('/profile/avatar', [ProfileController::class, 'updateAvatar'])->middleware('permission:profile.edit')->name('profile.avatar.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->middleware('permission:profile.edit')->name('profile.password.update');
    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('permission:dashboard.view')->name('dashboard.index');
    Route::get('/dashboard/identity.pdf', [DashboardController::class, 'identity'])->middleware('permission:dashboard.identity')->name('dashboard.identity');

    $permissionResource('roles', 'roles', RoleController::class, 'administration.role');
    $permissionResource('users', 'users', UserController::class, 'administration.user');
    $permissionResource('academic-years', 'academic-years', AcademicYearController::class, 'master-data.academic-year');
    $permissionResource('semesters', 'semesters', SemesterController::class, 'master-data.semester');
    $permissionResource('majors', 'majors', MajorController::class, 'master-data.major');
    $permissionResource('subjects', 'subjects', SubjectController::class, 'master-data.subject');

    Route::get('/students/import', [StudentImportController::class, 'index'])->middleware('permission:master-data.student.import')->name('students.import');
    Route::get('/students/import/template', [StudentImportController::class, 'template'])->middleware('permission:master-data.student.import')->name('students.import.template');
    Route::post('/students/import', [StudentImportController::class, 'import'])->middleware('permission:master-data.student.import')->name('students.import.store');
    $permissionResource('students', 'students', StudentController::class, 'master-data.student');

    Route::get('/teachers/import', [TeacherImportController::class, 'index'])->middleware('permission:master-data.teacher.import')->name('teachers.import');
    Route::get('/teachers/import/template', [TeacherImportController::class, 'template'])->middleware('permission:master-data.teacher.import')->name('teachers.import.template');
    Route::post('/teachers/import', [TeacherImportController::class, 'import'])->middleware('permission:master-data.teacher.import')->name('teachers.import.store');
    $permissionResource('teachers', 'teachers', TeacherController::class, 'master-data.teacher');

    $permissionResource('period-slots', 'period-slots', PeriodSlotController::class, 'master-data.period-slot');
    $permissionResource('classrooms', 'classrooms', ClassroomController::class, 'academic.classroom');

    Route::get('/teaching-assignments', [TeachingAssignmentController::class, 'index'])->middleware('permission:academic.teaching-assignment.view')->name('teaching-assignments.index');
    Route::get('/teaching-assignments/manage/{classroom}', [TeachingAssignmentController::class, 'manage'])->middleware('permission:academic.teaching-assignment.view')->name('teaching-assignments.manage');
    Route::post('/teaching-assignments', [TeachingAssignmentController::class, 'store'])->middleware('permission:academic.teaching-assignment.create')->name('teaching-assignments.store');
    Route::get('/teaching-assignments/{id}/edit', [TeachingAssignmentController::class, 'edit'])->middleware('permission:academic.teaching-assignment.edit')->name('teaching-assignments.edit');
    Route::put('/teaching-assignments/{id}', [TeachingAssignmentController::class, 'update'])->middleware('permission:academic.teaching-assignment.edit')->name('teaching-assignments.update');
    Route::delete('/teaching-assignments/{id}', [TeachingAssignmentController::class, 'destroy'])->middleware('permission:academic.teaching-assignment.delete')->name('teaching-assignments.destroy');

    Route::get('/schedules', [ScheduleController::class, 'index'])->middleware('permission:academic.schedule.view|academic.schedule.self')->name('schedules.index');
    Route::get('/schedules/manage/{classroom}', [ScheduleController::class, 'manage'])->middleware('permission:academic.schedule.view|academic.schedule.self')->name('schedules.manage');
    Route::post('/schedules/batch', [ScheduleController::class, 'saveBatch'])->middleware('permission:academic.schedule.edit')->name('schedules.batch');
    Route::post('/schedules', [ScheduleController::class, 'store'])->middleware('permission:academic.schedule.create')->name('schedules.store');
    Route::delete('/schedules/{schedule}', [ScheduleController::class, 'destroy'])->middleware('permission:academic.schedule.delete')->name('schedules.destroy');

    Route::get('/attendances', [AttendanceController::class, 'index'])->middleware('permission:academic.attendance.view')->name('attendances.index');
    Route::post('/attendances/open', [AttendanceController::class, 'open'])->middleware('permission:academic.attendance.manage')->name('attendances.open');
    Route::get('/attendances/{attendanceSession}', [AttendanceController::class, 'show'])->middleware('permission:academic.attendance.view')->name('attendances.show');
    Route::put('/attendances/{attendanceSession}', [AttendanceController::class, 'update'])->middleware('permission:academic.attendance.manage')->name('attendances.update');

    Route::get('/grades', [GradebookController::class, 'index'])->middleware('permission:academic.gradebook.view')->name('grades.index');
    Route::get('/grades/{assignment}/settings', [GradebookController::class, 'settings'])->middleware('permission:academic.gradebook.manage')->name('grades.settings');
    Route::get('/grades/{assignment}', [GradebookController::class, 'show'])->middleware('permission:academic.gradebook.view')->name('grades.show');
    Route::post('/grades/{assignment}', [GradebookController::class, 'update'])->middleware('permission:academic.gradebook.manage')->name('grades.update');

    Route::get('/reports', [ReportCardController::class, 'index'])->middleware('permission:academic.report-card.view|academic.report-card.self')->name('reports.index');
    Route::get('/reports/prepare/{enrollment}', [ReportCardController::class, 'prepare'])->middleware('permission:academic.report-card.manage')->name('reports.prepare');
    Route::get('/reports/{report}', [ReportCardController::class, 'show'])->middleware('permission:academic.report-card.view|academic.report-card.self')->name('reports.show');
    Route::post('/reports/publish/{enrollment}', [ReportCardController::class, 'publish'])->middleware('permission:academic.report-card.manage')->name('reports.publish');
    Route::post('/reports/{report}/reopen', [ReportCardController::class, 'reopen'])->middleware('permission:academic.report-card.manage')->name('reports.reopen');

    Route::get('/promotions', [PromotionController::class, 'index'])->middleware('permission:academic.promotion.view')->name('promotions.index');
    Route::get('/promotions/settings', [PromotionController::class, 'settingsForm'])->middleware('permission:academic.promotion.settings')->name('promotions.settings.edit');
    Route::post('/promotions/settings', [PromotionController::class, 'settings'])->middleware('permission:academic.promotion.settings')->name('promotions.settings');
    Route::get('/promotions/decide/{enrollment}', [PromotionController::class, 'decideForm'])->middleware('permission:academic.promotion.view')->name('promotions.decide.form');
    Route::post('/promotions/decide/{enrollment}', [PromotionController::class, 'decide'])->middleware('permission:academic.promotion.decide')->name('promotions.decide');
    Route::post('/promotions/{decision}/apply', [PromotionController::class, 'apply'])->middleware('permission:academic.promotion.apply')->name('promotions.apply');
    Route::post('/promotions/{decision}/retract', [PromotionController::class, 'retract'])->middleware('permission:academic.promotion.decide')->name('promotions.retract');
});
