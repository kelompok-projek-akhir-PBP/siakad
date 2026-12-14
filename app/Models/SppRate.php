<?php

namespace App\Models;

use Database\Factories\SppRateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'amount', 'is_active'])]
class SppRate extends Model
{
    /** @use HasFactory<SppRateFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['amount' => 'integer', 'is_active' => 'boolean'];
    }
}
