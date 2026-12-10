<?php

namespace App\Jobs;

use App\Models\SppBillingBatch;
use App\Services\Finance\SppBillingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class PublishSppBatch implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(public int $batchId) {}

    /**
     * Execute the job.
     */
    public function handle(SppBillingService $billing): void
    {
        $billing->publish(SppBillingBatch::findOrFail($this->batchId));
    }
}
