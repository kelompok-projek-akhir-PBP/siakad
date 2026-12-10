<?php

namespace App\Http\Requests\Academic;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class GradebookUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'operation' => 'required|in:policy,sync,assessment,score,scores,description,submit,reopen',
            'kkm' => 'required_if:operation,policy|integer|between:0,100',
            'weight_activity' => 'required_if:operation,policy|integer|between:0,100',
            'weight_lesson' => 'required_if:operation,policy|integer|between:0,100',
            'weight_exam' => 'required_if:operation,policy|integer|between:0,100',
            'weight_uts' => 'required_if:operation,policy|integer|between:0,100',
            'weight_uas' => 'required_if:operation,policy|integer|between:0,100',
            'assessment_id' => 'nullable|integer|required_if:operation,score,scores',
            'title' => 'required_if:operation,assessment|string|max:150',
            'category' => 'required_if:operation,assessment|in:activity,lesson,uts,uas',
            'weight' => 'required_if:operation,assessment|numeric|min:0.01|max:9999',
            'is_included' => 'sometimes|boolean',
            'student_id' => 'required_if:operation,score,description|integer',
            'score' => 'nullable|numeric|between:0,100',
            'scores' => 'required_if:operation,scores|array',
            'scores.*' => 'nullable|numeric|between:0,100',
            'is_exempt' => 'sometimes|boolean',
            'reason' => 'nullable|string|max:2000|required_if:operation,score,reopen',
            'description' => 'nullable|string|max:2000',
        ];
    }
}
