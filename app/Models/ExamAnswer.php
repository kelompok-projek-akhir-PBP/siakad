<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['exam_attempt_id', 'exam_question_id', 'selected_option_id', 'answered_at', 'is_correct'])]
class ExamAnswer extends Model
{
    protected function casts(): array
    {
        return [
            'answered_at' => 'datetime',
            'is_correct' => 'boolean',
        ];
    }

    public function attempt()
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    public function question()
    {
        return $this->belongsTo(ExamQuestion::class, 'exam_question_id');
    }

    public function selected_option()
    {
        return $this->belongsTo(ExamQuestionOption::class, 'selected_option_id');
    }
}