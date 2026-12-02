<?php

namespace App\Http\Requests\Cbt;

use App\Models\Semester;
use App\Services\Cbt\ExamAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreExamRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('cbt.kelola') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('token')) {
            $this->merge(['token' => strtoupper(trim((string) $this->input('token')))]);
        }
    }

    public function rules(): array
    {
        $academicYearId = $this->activeSemester()?->academic_year_id ?? 0;

        return [
            'title' => ['required', 'string', 'max:150'],
            'subject_id' => ['required', 'integer', Rule::exists('subjects', 'id')->where('is_active', true)],
            'category' => ['required', Rule::in(['UTS', 'UAS', 'LAINNYA'])],
            'open_at' => ['required', 'date', 'after:now'],
            'close_at' => ['required', 'date', 'after:open_at'],
            'classroom_ids' => ['required', 'array', 'min:1'],
            'classroom_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('classrooms', 'id')->where('academic_year_id', $academicYearId),
            ],
            'token' => ['nullable', 'regex:/^[A-Z0-9]{4,10}$/'],
            'confirm_long_duration' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul ujian wajib diisi.',
            'subject_id.required' => 'Mata pelajaran wajib dipilih.',
            'subject_id.exists' => 'Mata pelajaran tidak valid atau tidak aktif.',
            'category.in' => 'Kategori harus UTS, UAS, atau Lainnya.',
            'open_at.required' => 'Waktu buka wajib diisi.',
            'open_at.after' => 'Waktu buka harus setelah waktu sekarang.',
            'close_at.required' => 'Waktu tutup wajib diisi.',
            'close_at.after' => 'Waktu tutup harus setelah waktu buka.',
            'classroom_ids.required' => 'Pilih minimal 1 kelas peserta.',
            'classroom_ids.min' => 'Pilih minimal 1 kelas peserta.',
            'classroom_ids.*.exists' => 'Kelas tidak valid untuk tahun ajaran aktif.',
            'token.regex' => 'Token harus 4-10 karakter huruf besar atau angka.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($this->activeSemester() === null) {
                $validator->errors()->add('semester', 'Belum ada semester aktif. Aktifkan semester terlebih dahulu.');

                return;
            }
            $this->validateLongDuration($validator);
        }];
    }

    public function activeSemester(): ?Semester
    {
        return app(ExamAccess::class)->activeSemester();
    }

    protected function validateLongDuration(Validator $validator): void
    {
        if ($validator->errors()->hasAny(['open_at', 'close_at']) || ! $this->filled(['open_at', 'close_at'])) {
            return;
        }

        $open = Carbon::parse($this->input('open_at'));
        $close = Carbon::parse($this->input('close_at'));
        $minutes = (int) $open->diffInMinutes($close);

        $isLong = $minutes > (int) config('siakad.cbt.long_exam_hours', 4) * 60;
        $crossesDay = ! $open->isSameDay($close);

        if (($isLong || $crossesDay) && ! $this->boolean('confirm_long_duration')) {
            $validator->errors()->add(
                'confirm_long_duration',
                'Durasi ujian '.intdiv($minutes, 60).' jam '.($minutes % 60).' menit'
                .($crossesDay ? ' dan melewati pergantian hari' : '')
                .'. Centang konfirmasi untuk melanjutkan.'
            );
        }
    }
}