<?php

use App\Http\Controllers\Academic\ClassroomController;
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
use App\Http\Controllers\MasterData\AcademicYearController;
use App\Http\Controllers\MasterData\MajorController;
use App\Http\Controllers\MasterData\PeriodSlotController;
use App\Http\Controllers\MasterData\SemesterController;
use App\Http\Controllers\MasterData\StudentController;
use App\Http\Controllers\MasterData\SubjectController;
use App\Http\Controllers\MasterData\TeacherController;
use Illuminate\Support\Facades\Route;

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
    Route::get('/forgot-password', [ForgotPasswordController::class, 'index'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'post'])->name('password.email');
    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'index'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'post'])->name('password.update');
});

Route::middleware(['auth'])->group(function () {
    Route::post('/logout', [LogoutController::class, 'post'])->name('logout.post');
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
    Route::resource('/teaching-assignments', TeachingAssignmentController::class)->except(['create', 'show']);
});
