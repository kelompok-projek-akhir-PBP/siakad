<?php

namespace App\Http\Requests\Cbt;

use App\Services\Cbt\ExamAccess;
use Illuminate\Foundation\Http\FormRequest;

class UpdateExamQuestionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return app(ExamAccess::class)->canEditContent($this->user(), $this->route('exam'));
    }

    public function rules(): array
    {
        return [
            'questions' => ['required', 'array', 'min:1', 'max:100'],
            'questions.*.text' => ['required', 'string', 'max:2000'],
            'questions.*.options' => ['required', 'array', 'size:4'],
            'questions.*.options.*' => ['required', 'string', 'max:1000'],
            'questions.*.correct' => ['required', 'integer', 'between:0,3'],
        ];
    }

    public function messages(): array
    {
        return [
            'questions.required' => 'Minimal harus ada 1 soal.',
            'questions.min' => 'Minimal harus ada 1 soal.',
            'questions.max' => 'Maksimal 100 soal per ujian.',
            'questions.*.text.required' => 'Teks soal wajib diisi.',
            'questions.*.options.size' => 'Setiap soal harus memiliki 4 pilihan jawaban.',
            'questions.*.options.*.required' => 'Semua pilihan jawaban wajib diisi.',
            'questions.*.correct.required' => 'Kunci jawaban wajib dipilih untuk setiap soal.',
        ];
    }
}