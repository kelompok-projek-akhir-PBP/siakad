<?php

namespace App\Http\Requests\MasterData\Semester;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SemesterUpdateRequest extends FormRequest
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
            'academic_year_id' => 'required|integer|exists:academic_years,id',
            'type' => [
                'required', 'string', 'in:ganjil,genap',
                // Parameter route bernama {id}
                Rule::unique('semesters', 'type')
                    ->ignore($this->route('id'))
                    ->where('academic_year_id', $this->input('academic_year_id')),
            ],
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'is_active_checkbox' => 'nullable',
        ];
    }

    public function messages(): array
    {
        return [
            'type.unique' => 'Tahun ajaran ini sudah punya semester dengan tipe tersebut.',
        ];
    }
}
