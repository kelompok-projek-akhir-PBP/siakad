<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Schedules extends Model
{
    protected $table = 'schedules';

    protected $fillable = [
        'teaching_assignment_id',
        'day_of_week',
        'start_slot_id',
        'end_slot_id',
    ];

    public function teaching_assignment(): BelongsTo
    {
        return $this->belongsTo(TeachingAssignment::class);
    }

    public function start_slot(): BelongsTo
    {
        return $this->belongsTo(PeriodSlot::class, 'start_slot_id');
    }

    public function end_slot(): BelongsTo
    {
        return $this->belongsTo(PeriodSlot::class, 'end_slot_id');
    }

    public function attendance_sessions(): HasMany
    {
        return $this->hasMany(AttendanceSession::class, 'schedule_id');
    }
}
