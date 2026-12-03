<?php

namespace App\Http\Requests\Cbt;

use App\Services\Cbt\ExamAccess;
use Illuminate\Support\Arr;

class UpdateExamRequest extends StoreExamRequest
{
    public function authorize(): bool
    {
        return app(ExamAccess::class)->canManage($this->user(), $this->route('exam'));
    }

    public function rules(): array
    {
        $exam = $this->route('exam');
        if ($exam->isLocked()) {
            return ['title' => ['required', 'string', 'max:150']];
        }

        $rules = parent::rules();

        if ($exam->hasAttempts()) {
            return Arr::only($rules, ['title', 'open_at', 'close_at', 'confirm_long_duration']);
        }
        return $rules;
    }

    public function after(): array
    {
        if ($this->route('exam')->isLocked()) {
            return [];
        }
        return parent::after();
    }
}