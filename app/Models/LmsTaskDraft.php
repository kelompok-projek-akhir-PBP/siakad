<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['lms_task_id', 'student_id', 'version', 'answers', 'flags', 'client_updated_at'])]
class LmsTaskDraft extends Model
{
    protected function casts(): array
    {
        return [
            'answers' => 'array',
            'flags' => 'array',
            'client_updated_at' => 'integer',
        ];
    }

    public function lms_task()
    {
        return $this->belongsTo(LmsTask::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}