<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'semester_id', 'subject_id', 'title', 'category', 'open_at', 'close_at',
    'token', 'token_updated_at', 'status', 'results_announced_at', 'created_by_user_id',
])]
#[Hidden(['token'])]
class Exam extends Model
{
    protected function casts(): array
    {
        return [
            'open_at' => 'datetime',
            'close_at' => 'datetime',
            'token_updated_at' => 'datetime',
            'results_announced_at' => 'datetime',
        ];
    }

    public function semester()
    {
        return $this->belongsTo(Semester::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function classrooms()
    {
        return $this->belongsToMany(Classroom::class, 'exam_classes');
    }

    public function questions()
    {
        return $this->hasMany(ExamQuestion::class);
    }

    public function attempts()
    {
        return $this->hasMany(ExamAttempt::class);
    }

    public function isPublished(): bool
    {
        return $this->status === 'diterbitkan';
    }

    public function isLocked(): bool
    {
        return $this->isPublished();
    }

    public function hasAttempts(): bool
    {
        if (array_key_exists('attempts_count', $this->attributes)) {
            return (int) $this->attributes['attempts_count'] > 0;
        }

        return $this->attempts()->exists();
    }

    public function questionsLocked(): bool
    {
        return $this->isLocked() || $this->hasAttempts();
    }

    public function isOpen(): bool
    {
        return $this->isPublished()
            && now()->greaterThanOrEqualTo($this->open_at)
            && now()->lessThan($this->close_at);
    }

    public function hasClosed(): bool
    {
        return now()->greaterThanOrEqualTo($this->close_at);
    }

    public function resultsAnnounced(): bool
    {
        return $this->results_announced_at !== null;
    }

    public function phase(): array
    {
        if (! $this->isPublished()) {
            return ['Draf', 'neutral'];
        }

        if ($this->resultsAnnounced()) {
            return ['Diumumkan', 'success'];
        }

        if ($this->hasClosed()) {
            return ['Selesai', 'secondary'];
        }

        if ($this->isOpen()) {
            return ['Berlangsung', 'warning'];
        }

        return ['Terjadwal', 'primary'];
    }

    public function durationInMinutes(): int
    {
        return (int) $this->open_at->diffInMinutes($this->close_at);
    }
}