<?php

namespace App\Models;

use Database\Factories\SppBillFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['spp_billing_batch_id', 'student_id', 'classroom_id', 'academic_year_id', 'period', 'due_date', 'rate_name', 'amount', 'identity_snapshot', 'status', 'issued_at', 'paid_at', 'cancellation_reason', 'revision'])]
class SppBill extends Model
{
    /** @use HasFactory<SppBillFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['amount' => 'integer', 'period' => 'date', 'due_date' => 'date', 'identity_snapshot' => 'array', 'issued_at' => 'datetime', 'paid_at' => 'datetime'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(SppPaymentAttempt::class);
    }
}
