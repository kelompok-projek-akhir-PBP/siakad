<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['exam_id', 'question_text', 'sort_order'])]
class ExamQuestion extends Model
{
    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function options()
    {
        return $this->hasMany(ExamQuestionOption::class);
    }

    public function answers()
    {
        return $this->hasMany(ExamAnswer::class);
    }
}