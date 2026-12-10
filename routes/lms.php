<?php

use App\Http\Controllers\Lms\MaterialController;
use App\Http\Controllers\Lms\RoomController;
use App\Http\Controllers\Lms\TaskAttemptController;
use App\Http\Controllers\Lms\TaskController;
use App\Http\Controllers\Lms\TaskDraftController;
use App\Http\Controllers\Lms\TaskSubmissionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->prefix('lms')->name('lms.')->group(function () {

    Route::get('/mengajar', [RoomController::class, 'teaching'])->middleware('can:lms.mengajar')->name('teaching.index');
    Route::get('/belajar', [RoomController::class, 'learning'])->middleware('can:lms.belajar')->name('learning.index');

    Route::middleware('permission:lms.mengajar|lms.belajar')->group(function () {
        Route::get('/rooms/{teachingAssignment}', [RoomController::class, 'show'])->name('rooms.show');
        Route::get('/materials/{learningMaterial}', [MaterialController::class, 'show'])->name('materials.show');
        Route::get('/tasks/{lmsTask}', [TaskController::class, 'show'])->name('tasks.show');
    });

    Route::middleware('can:lms.mengajar')->group(function () {
        Route::get('/rooms/{teachingAssignment}/materials/create', [MaterialController::class, 'create'])->name('materials.create');
        Route::post('/rooms/{teachingAssignment}/materials', [MaterialController::class, 'store'])->name('materials.store');
        Route::get('/materials/{learningMaterial}/edit', [MaterialController::class, 'edit'])->name('materials.edit');
        Route::put('/materials/{learningMaterial}', [MaterialController::class, 'update'])->name('materials.update');
        Route::delete('/materials/{learningMaterial}', [MaterialController::class, 'destroy'])->name('materials.destroy');
        Route::patch('/materials/{learningMaterial}/publish', [MaterialController::class, 'publish'])->name('materials.publish');
        Route::patch('/materials/{learningMaterial}/unpublish', [MaterialController::class, 'unpublish'])->name('materials.unpublish');

        Route::get('/rooms/{teachingAssignment}/tasks/create', [TaskController::class, 'create'])->name('tasks.create');
        Route::post('/rooms/{teachingAssignment}/tasks', [TaskController::class, 'store'])->name('tasks.store');
        Route::get('/tasks/{lmsTask}/edit', [TaskController::class, 'edit'])->name('tasks.edit');
        Route::put('/tasks/{lmsTask}', [TaskController::class, 'update'])->name('tasks.update');
        Route::delete('/tasks/{lmsTask}', [TaskController::class, 'destroy'])->name('tasks.destroy');
        Route::patch('/tasks/{lmsTask}/publish', [TaskController::class, 'publish'])->name('tasks.publish');
        Route::patch('/tasks/{lmsTask}/unpublish', [TaskController::class, 'unpublish'])->name('tasks.unpublish');
        Route::get('/tasks/{lmsTask}/submissions', [TaskSubmissionController::class, 'index'])->name('tasks.submissions');
        Route::delete('/tasks/{lmsTask}/submissions', [TaskSubmissionController::class, 'resetAll'])->name('tasks.submissions.reset-all');
        Route::delete('/tasks/{lmsTask}/students/{student}', [TaskSubmissionController::class, 'resetStudent'])->name('tasks.students.reset');
    });

    Route::middleware('can:lms.belajar')->group(function () {
        Route::get('/tasks/{lmsTask}/work', [TaskAttemptController::class, 'show'])->name('tasks.work');
        Route::post('/tasks/{lmsTask}/submit', [TaskAttemptController::class, 'submit'])->name('tasks.submit');
        Route::post('/tasks/{lmsTask}/simpan', [TaskDraftController::class, 'save'])->middleware('throttle:30,1')->name('tasks.save');
    });
});
