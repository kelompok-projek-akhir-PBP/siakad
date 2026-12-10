<?php

use App\Models\SppPaymentAttempt;
use App\Services\Finance\SppPaymentService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('spp:reconcile', function (SppPaymentService $payments): int {
    $failures = 0;
    SppPaymentAttempt::whereIn('status', ['creating', 'pending', 'review'])->whereNotNull('gateway_session_id')
        ->where('updated_at', '<=', now()->subMinutes(5))->orderBy('id')->chunkById(100, function ($attempts) use ($payments, &$failures): void {
            foreach ($attempts as $attempt) {
                try {
                    $payments->reconcile($attempt);
                } catch (Throwable $exception) {
                    $failures++;
                    report($exception);
                    $this->warn('Transaksi #'.$attempt->id.' belum dapat diperiksa.');
                }
            }
        });
    $this->info('Pemeriksaan transaksi SPP selesai.');

    return $failures > 0 ? 1 : 0;
})->purpose('Reconcile pending SPP payments against Xendit');

Schedule::command('spp:reconcile')->everyTenMinutes()->withoutOverlapping();
