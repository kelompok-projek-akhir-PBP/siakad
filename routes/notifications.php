<?php

use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->prefix('notifikasi')->name('notifications.')->group(function () {
    Route::get('/', [NotificationController::class, 'index'])->name('index');
    Route::get('/{id}/buka', [NotificationController::class, 'open'])->whereNumber('id')->name('open');
    Route::post('/tandai-semua', [NotificationController::class, 'markAllRead'])->name('read-all');
});
