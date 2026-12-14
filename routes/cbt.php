<?php

use App\Http\Controllers\Cbt\Admin\ExamController;
use App\Http\Controllers\Cbt\Admin\ExamQuestionController;
use App\Http\Controllers\Cbt\Admin\ExamResultController;
use App\Http\Controllers\Cbt\ExamAttemptController;
use App\Http\Controllers\Cbt\ExamSessionController;
use App\Http\Controllers\Cbt\StudentExamController;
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

        Route::get('exams/{exam}/hasil', [ExamResultController::class, 'index'])->name('exams.results');
        Route::patch('exams/{exam}/umumkan', [ExamResultController::class, 'announce'])->name('exams.announce');
        Route::patch('exams/{exam}/tarik-pengumuman', [ExamResultController::class, 'unannounce'])->name('exams.unannounce');
        Route::patch('exams/{exam}/perpanjang', [ExamResultController::class, 'extend'])->name('exams.extend');
        Route::delete('exams/{exam}/pengerjaan/{attempt}', [ExamResultController::class, 'reset'])->name('exams.attempts.reset');
    });

    Route::middleware('can:cbt.ikut')->prefix('ujian')->name('exams.')->group(function () {
        Route::get('/', [StudentExamController::class, 'index'])->name('index');
        Route::get('/{exam}', [StudentExamController::class, 'show'])->name('show');
        Route::post('/{exam}/mulai', [ExamAttemptController::class, 'start'])
            ->middleware('throttle:10,1')
            ->name('start');
        Route::get('/{exam}/kerjakan', [ExamAttemptController::class, 'work'])->name('work');
        Route::post('/{exam}/kumpulkan', [ExamAttemptController::class, 'submit'])->name('submit');
        Route::post('/{exam}/simpan', [ExamSessionController::class, 'save'])
            ->middleware('throttle:20,1')
            ->name('save');
        Route::post('/{exam}/pelanggaran', [ExamSessionController::class, 'violation'])
            ->middleware('throttle:30,1')
            ->name('violation');
    });
});
