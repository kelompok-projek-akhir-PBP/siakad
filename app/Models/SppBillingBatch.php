<?php

namespace App\Models;

use Database\Factories\SppBillingBatchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['request_key', 'period', 'due_date', 'status', 'academic_year_id', 'created_by', 'issued_count', 'skipped_count', 'skipped_students', 'published_at'])]
class SppBillingBatch extends Model
{
    /** @use HasFactory<SppBillingBatchFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['period' => 'date', 'due_date' => 'date', 'published_at' => 'datetime', 'skipped_students' => 'array'];
    }

    public function bills(): HasMany
    {
        return $this->hasMany(SppBill::class);
    }
}
