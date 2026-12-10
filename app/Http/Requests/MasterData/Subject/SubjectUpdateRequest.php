<?php

namespace App\Http\Requests\MasterData\Subject;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Illuminate\Validation\Rule;

class SubjectUpdateRequest extends FormRequest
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
        $subject_id = $this->route('subject');

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('subjects', 'name')->ignore($subject_id)],
            'description' => 'nullable|string|max:1000',
            'kkm' => 'required|integer|between:0,100',
            'weight_activity' => 'required|integer|between:0,100',
            'weight_lesson' => 'required|integer|between:0,100',
            'weight_exam' => 'required|integer|between:0,100',
            'is_active_checkbox' => 'nullable',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $total = (int) $this->weight_activity + (int) $this->weight_lesson + (int) $this->weight_exam;
            if ($total !== 100) {
                $validator->errors()->add('weight_exam', "Total bobot harus 100% (sekarang {$total}%).");
            }
        }];
    }
}
