<?php

namespace App\Models;

use Database\Factories\SppPaymentAttemptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['spp_bill_id', 'bill_revision', 'reference_id', 'gateway_session_id', 'gateway_payment_id', 'amount', 'currency', 'gateway_fee', 'checkout_url', 'status', 'review_reason', 'expires_at', 'paid_at'])]
class SppPaymentAttempt extends Model
{
    /** @use HasFactory<SppPaymentAttemptFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['amount' => 'integer', 'gateway_fee' => 'integer', 'expires_at' => 'datetime', 'paid_at' => 'datetime'];
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(SppBill::class, 'spp_bill_id');
    }
}
