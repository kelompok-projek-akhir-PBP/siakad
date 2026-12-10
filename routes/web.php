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

Route::post('/payments/xendit/webhook', XenditWebhookController::class)->name('spp.webhook');

Route::get('/', function () {
    return view('welcome');
});

// Route UI Showcase
Route::get('/ui-showcase', function () {
    return view('pages.ui-showcase');
})->name('ui.showcase');

Route::middleware(['guest'])->group(function () {
    Route::get('/login', [LoginController::class, 'index'])->name('login');
    Route::post('/login', [LoginController::class, 'post'])->name('login.post');
    Route::get('/auth/google', [LoginController::class, 'redirectToGoogle'])->name('login.google');
    Route::get('/auth/google/callback', [LoginController::class, 'handleGoogleCallback'])->name('login.google.callback');
    Route::get('/forgot-password', [ForgotPasswordController::class, 'index'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'post'])->name('password.email');
    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'index'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'post'])->name('password.update');
});

Route::middleware(['auth'])->group(function () {
    Route::prefix('spp')->name('spp.')->group(function (): void {
        Route::get('/', [SppBillController::class, 'index'])->name('index');
        Route::get('/rates', [SppRateController::class, 'index'])->name('rates');
        Route::post('/rates', [SppRateController::class, 'store'])->name('rates.store');
        Route::get('/rates/{rate}/edit', [SppRateController::class, 'edit'])->name('rates.edit');
        Route::put('/rates/{rate}', [SppRateController::class, 'update'])->name('rates.update');
        Route::delete('/rates/{rate}', [SppRateController::class, 'destroy'])->name('rates.destroy');
        Route::post('/assignments', [SppBillController::class, 'assign'])->name('assign');
        Route::post('/bills', [SppBillController::class, 'store'])->name('store');
        Route::redirect('/batches', '/spp')->name('batches');
        Route::redirect('/batches/{batch}', '/spp')->name('batches.show');
        Route::post('/batches/{batch}/publish', [SppBillController::class, 'publish'])->name('batches.publish');
        Route::get('/mine', [SppPaymentController::class, 'index'])->name('mine');
        Route::redirect('/transactions', '/spp/report?tab=transactions')->name('transactions');
        Route::get('/report', [SppReportController::class, 'index'])->name('report');
        Route::post('/attempts/{attempt}/reconcile', [SppPaymentController::class, 'reconcile'])->middleware('throttle:10,1')->name('reconcile');
        Route::get('/bills/{bill}', [SppBillController::class, 'show'])->name('show');
        Route::post('/bills/{bill}/pay', [SppPaymentController::class, 'store'])->middleware('throttle:10,1')->name('pay');
        Route::post('/bills/{bill}/cancel', [SppBillController::class, 'cancel'])->name('cancel');
    });
    Route::post('/logout', [LogoutController::class, 'post'])->name('logout.post');
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::put('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');
    Route::resource('/roles', RoleController::class);
    Route::resource('/users', UserController::class);
    Route::resource('/academic-years', AcademicYearController::class);
    Route::resource('/semesters', SemesterController::class);
    Route::resource('/majors', MajorController::class);
    Route::resource('/subjects', SubjectController::class);
    Route::get('/students/import', [StudentImportController::class, 'index'])->name('students.import');
    Route::get('/students/import/template', [StudentImportController::class, 'template'])->name('students.import.template');
    Route::post('/students/import', [StudentImportController::class, 'import'])->name('students.import.store');
    Route::resource('/students', StudentController::class);
    Route::get('/teachers/import', [TeacherImportController::class, 'index'])->name('teachers.import');
    Route::get('/teachers/import/template', [TeacherImportController::class, 'template'])->name('teachers.import.template');
    Route::post('/teachers/import', [TeacherImportController::class, 'import'])->name('teachers.import.store');
    Route::resource('/teachers', TeacherController::class);
    Route::resource('/period-slots', PeriodSlotController::class);
    Route::resource('/classrooms', ClassroomController::class);
    Route::get('/teaching-assignments/manage/{classroom}', [TeachingAssignmentController::class, 'manage'])->name('teaching-assignments.manage');
    Route::resource('/teaching-assignments', TeachingAssignmentController::class)->except(['create', 'show']);
    Route::get('/schedules', [ScheduleController::class, 'index'])->name('schedules.index');
    Route::get('/schedules/manage/{classroom}', [ScheduleController::class, 'manage'])->name('schedules.manage');
    Route::post('/schedules/batch', [ScheduleController::class, 'saveBatch'])->name('schedules.batch');
    Route::post('/schedules', [ScheduleController::class, 'store'])->name('schedules.store');
    Route::delete('/schedules/{schedule}', [ScheduleController::class, 'destroy'])->name('schedules.destroy');
    Route::get('/attendances', [AttendanceController::class, 'index'])->name('attendances.index');
    Route::get('/grades', [GradebookController::class, 'index'])->name('grades.index');
    Route::get('/grades/{assignment}', [GradebookController::class, 'show'])->name('grades.show');
    Route::post('/grades/{assignment}', [GradebookController::class, 'update'])->name('grades.update');
    Route::get('/reports', [ReportCardController::class, 'index'])->name('reports.index');
    Route::get('/reports/{report}', [ReportCardController::class, 'show'])->name('reports.show');
    Route::post('/reports/publish/{enrollment}', [ReportCardController::class, 'publish'])->name('reports.publish');
    Route::post('/reports/{report}/reopen', [ReportCardController::class, 'reopen'])->name('reports.reopen');
    Route::get('/promotions', [PromotionController::class, 'index'])->name('promotions.index');
    Route::post('/promotions/settings', [PromotionController::class, 'settings'])->name('promotions.settings');
    Route::post('/promotions/decide/{enrollment}', [PromotionController::class, 'decide'])->name('promotions.decide');
    Route::post('/promotions/{decision}/apply', [PromotionController::class, 'apply'])->name('promotions.apply');
    Route::post('/promotions/{decision}/retract', [PromotionController::class, 'retract'])->name('promotions.retract');
    Route::post('/attendances/open', [AttendanceController::class, 'open'])->name('attendances.open');
    Route::get('/attendances/{attendanceSession}', [AttendanceController::class, 'show'])->name('attendances.show');
    Route::put('/attendances/{attendanceSession}', [AttendanceController::class, 'update'])->name('attendances.update');
});
