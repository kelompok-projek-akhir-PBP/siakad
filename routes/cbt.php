<?php

use App\Http\Controllers\Cbt\Admin\ExamController;
use App\Http\Controllers\Cbt\Admin\ExamQuestionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->prefix('cbt')->name('cbt.')->group(function () {
    Route::middleware('can:cbt.kelola')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('exams', ExamController::class);
        Route::patch('exams/{exam}/publish', [ExamController::class, 'publish'])->name('exams.publish');
        Route::patch('exams/{exam}/unpublish', [ExamController::class, 'unpublish'])->name('exams.unpublish');
        Route::patch('exams/{exam}/token', [ExamController::class, 'regenerateToken'])->name('exams.token');

        Route::get('exams/{exam}/questions', [ExamQuestionController::class, 'index'])->name('exams.questions.index');
        Route::get('exams/{exam}/questions/edit', [ExamQuestionController::class, 'edit'])->name('exams.questions.edit');
        Route::put('exams/{exam}/questions', [ExamQuestionController::class, 'update'])->name('exams.questions.update');

    });

    Route::middleware('can:cbt.ikut')->group(function () {
        
    });
});