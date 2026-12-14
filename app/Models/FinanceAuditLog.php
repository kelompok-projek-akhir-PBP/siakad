<?php

namespace App\Models;

use Database\Factories\FinanceAuditLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'action', 'subject_type', 'subject_id', 'reason', 'before', 'after'])]
class FinanceAuditLog extends Model
{
    /** @use HasFactory<FinanceAuditLogFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['before' => 'array', 'after' => 'array'];
    }
}
