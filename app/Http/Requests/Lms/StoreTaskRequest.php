<?php

namespace App\Http\Requests\Lms;

use App\Services\Lms\RoomAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreTaskRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return app(RoomAccess::class)->canManage($this->user(), $this->route('teachingAssignment'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'due_at' => ['required', 'date', 'after:now'],
            'publish' => ['nullable', 'boolean'],
            'questions' => ['required', 'array', 'min:1', 'max:50'],
            'questions.*.text' => ['required', 'string', 'max:2000'],
            'questions.*.options' => ['required', 'array', 'size:4'],
            'questions.*.options.*' => ['required', 'string', 'max:1000'],
            'questions.*.correct' => ['required', 'integer', 'between:0,3'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul tugas wajib diisi.',
            'due_at.required' => 'Tenggat wajib diisi.',
            'due_at.after' => 'Tenggat harus setelah waktu sekarang.',
            'questions.required' => 'Minimal harus ada 1 soal.',
            'questions.max' => 'Maksimal 50 soal per tugas.',
            'questions.*.text.required' => 'Teks soal wajib diisi.',
            'questions.*.options.*.required' => 'Semua pilihan jawaban wajib diisi.',
            'questions.*.correct.required' => 'Kunci jawaban wajib dipilih untuk setiap soal.',
        ];
    }
}
