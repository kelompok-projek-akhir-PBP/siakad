<?php

namespace App\Http\Requests\MasterData\Teacher;

use App\Models\Teacher;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TeacherUpdateRequest extends FormRequest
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
        $teacherId = $this->route('teacher');
        $teacher = Teacher::find($teacherId);

        return [
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($teacher?->user_id)],
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'nip' => ['required', 'string', 'max:255', Rule::unique('teachers', 'nip')->ignore($teacherId)],
            'name' => 'required|string|max:255',
            'gender' => 'required|in:L,P',
            'birth_place' => 'required|string|max:255',
            'birth_date' => 'required|date',
            'phone' => ['required', 'string', 'max:20', Rule::unique('teachers', 'phone')->ignore($teacherId)],
            'status' => 'required|in:aktif,tidak_aktif',
        ];
    }
}
