<?php

use App\Http\Controllers\Cbt\Admin\ExamController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->prefix('cbt')->name('cbt.')->group(function () {
    Route::middleware('can:cbt.kelola')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('exams', ExamController::class);
        Route::patch('exams/{exam}/publish', [ExamController::class, 'publish'])->name('exams.publish');
        Route::patch('exams/{exam}/unpublish', [ExamController::class, 'unpublish'])->name('exams.unpublish');
        Route::patch('exams/{exam}/token', [ExamController::class, 'regenerateToken'])->name('exams.token');
    });

    Route::middleware('can:cbt.ikut')->group(function () {

    });
});