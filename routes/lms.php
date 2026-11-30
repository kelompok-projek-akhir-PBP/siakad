<?php

use App\Http\Controllers\Lms\MaterialController;
use App\Http\Controllers\Lms\RoomController;
use App\Http\Controllers\Lms\TaskController;
use App\Http\Controllers\Lms\TaskAttemptController;
use App\Http\Controllers\Lms\TaskSubmissionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->prefix('lms')->name('lms.')->group(function () {
    Route::get('/rooms', [RoomController::class, 'index'])->name('rooms.index');
    Route::get('/rooms/{teachingAssignment}', [RoomController::class, 'show'])->name('rooms.show');

    Route::get('/rooms/{teachingAssignment}/materials/create', [MaterialController::class, 'create'])->name('materials.create');
    Route::post('/rooms/{teachingAssignment}/materials', [MaterialController::class, 'store'])->name('materials.store');
    Route::get('/materials/{learningMaterial}', [MaterialController::class, 'show'])->name('materials.show');

    Route::get('/rooms/{teachingAssignment}/tasks/create', [TaskController::class, 'create'])->name('tasks.create');
    Route::post('/rooms/{teachingAssignment}/tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::get('/tasks/{lmsTask}', [TaskController::class, 'show'])->name('tasks.show');

    Route::get('/tasks/{lmsTask}/work', [TaskAttemptController::class, 'show'])->name('tasks.work');
    Route::post('/tasks/{lmsTask}/submit', [TaskAttemptController::class, 'submit'])->name('tasks.submit');
    Route::get('/tasks/{lmsTask}/submissions', [TaskSubmissionController::class, 'index'])->name('tasks.submissions');
});