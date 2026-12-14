<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'type', 'title', 'message', 'ref_type', 'ref_id', 'read_at'])]
class Notification extends Model
{
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
