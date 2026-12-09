<?php

namespace App\Models;

use Database\Factories\StudentSppRateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['student_id', 'spp_rate_id', 'rate_name', 'amount', 'effective_month', 'created_by'])]
class StudentSppRate extends Model
{
    /** @use HasFactory<StudentSppRateFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['amount' => 'integer', 'effective_month' => 'date'];
    }
}
