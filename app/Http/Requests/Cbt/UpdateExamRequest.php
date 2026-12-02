<?php

namespace App\Http\Requests\Cbt;

use App\Services\Cbt\ExamAccess;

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

        $timestamp = strtotime((string) $this->input('open_at'));
        if ($timestamp !== false && $timestamp === $exam->open_at->getTimestamp()) {
            $rules['open_at'] = ['required', 'date'];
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