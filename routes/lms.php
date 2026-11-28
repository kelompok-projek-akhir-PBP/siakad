<?php

use App\Http\Controllers\Lms\MaterialController;
use App\Http\Controllers\Lms\RoomController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->prefix('lms')->name('lms.')->group(function () {
    Route::get('/rooms', [RoomController::class, 'index'])->name('rooms.index');
    Route::get('/rooms/{teachingAssignment}', [RoomController::class, 'show'])->name('rooms.show');

    Route::get('/rooms/{teachingAssignment}/materials/create', [MaterialController::class, 'create'])->name('materials.create');
    Route::post('/rooms/{teachingAssignment}/materials', [MaterialController::class, 'store'])->name('materials.store');
    Route::get('/materials/{learningMaterial}', [MaterialController::class, 'show'])->name('materials.show');
});