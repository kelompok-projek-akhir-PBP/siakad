<?php

namespace App\Http\Requests\Academic\Classroom;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClassroomUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'academic_year_id' => 'required|exists:academic_years,id',
            'major_id' => 'required|exists:majors,id',
            'teacher_id' => 'nullable|exists:teachers,id',
            'grade_level' => 'required|integer|min:1|max:12',
            'class_number' => [
                'required', 'integer', 'min:1', 'max:99',
                // Parameter route bernama {id}
                Rule::unique('classrooms', 'class_number')->ignore($this->route('id'))->where(fn ($q) => $q
                    ->where('academic_year_id', $this->input('academic_year_id'))
                    ->where('major_id', $this->input('major_id'))
                    ->where('grade_level', $this->input('grade_level'))),
            ],
            'student_ids' => 'nullable|array',
            'student_ids.*' => 'exists:students,id',
        ];
    }

    public function messages(): array
    {
        return [
            'class_number.unique' => 'Kelas dengan tingkat, jurusan, dan nomor rombel ini sudah ada pada tahun ajaran tersebut.',
        ];
    }
}
