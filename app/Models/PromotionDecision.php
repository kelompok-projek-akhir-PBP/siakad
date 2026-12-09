<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PromotionDecision extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['evaluation' => 'array', 'applied_at' => 'datetime'];
    }
}
