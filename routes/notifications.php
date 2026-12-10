<?php

use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->prefix('notifikasi')->name('notifications.')->group(function () {
    Route::get('/', [NotificationController::class, 'index'])->middleware('permission:notifications.view')->name('index');
    Route::get('/{id}/buka', [NotificationController::class, 'open'])->whereNumber('id')->middleware('permission:notifications.view')->name('open');
    Route::post('/tandai-semua', [NotificationController::class, 'markAllRead'])->middleware('permission:notifications.view')->name('read-all');
});
