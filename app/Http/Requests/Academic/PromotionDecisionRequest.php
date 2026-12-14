<?php

namespace App\Http\Requests\Academic;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PromotionDecisionRequest extends FormRequest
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
            'semester_id' => 'required|integer|exists:semesters,id',
            'decision' => 'required|in:naik_kelas,tidak_naik_kelas,lulus',
            'reason' => 'required|string|max:3000',
            'target_classroom_id' => 'nullable|integer|exists:classrooms,id',
        ];
    }
}
