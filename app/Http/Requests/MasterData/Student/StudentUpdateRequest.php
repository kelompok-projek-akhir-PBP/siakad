<?php

namespace App\Http\Requests\MasterData\Student;

use App\Models\Student;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $studentId = $this->route('student');
        $student = Student::find($studentId);

        return [
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($student?->user_id)],
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'nis' => ['required', 'string', 'max:255', Rule::unique('students', 'nis')->ignore($studentId)],
            'name' => 'required|string|max:255',
            'gender' => 'required|in:L,P',
            'birth_place' => 'required|string|max:255',
            'birth_date' => 'required|date',
            'phone' => ['required', 'string', 'max:20', Rule::unique('students', 'phone')->ignore($studentId)],
            'major_id' => 'required|exists:majors,id',
            'status' => 'required|in:aktif,tidak_aktif,lulus',
        ];
    }
}
