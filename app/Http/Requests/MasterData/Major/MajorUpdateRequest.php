<?php

namespace App\Http\Requests\MasterData\Major;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MajorUpdateRequest extends FormRequest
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
        $majorId = $this->route('id');

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('majors', 'name')->ignore($majorId)],
            'abbrevation' => ['required', 'string', 'max:255', Rule::unique('majors', 'abbrevation')->ignore($majorId)],
            'is_active_checkbox' => 'nullable',
        ];
    }
}
