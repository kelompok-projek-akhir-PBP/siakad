<?php

namespace App\Http\Requests\Finance;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class FinanceIndexRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->hasAnyRole(['admin', 'superadmin'])
            || $this->user()->can('finance.spp.manage')
            || $this->user()->can('finance.spp.view');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'search' => 'nullable|string|max:100',
            'period' => 'nullable|date_format:Y-m',
            'academic_year_id' => 'nullable|integer|exists:academic_years,id',
            'classroom_id' => 'nullable|integer|exists:classrooms,id',
            'status' => 'nullable|in:pending,review,succeeded,expired,failed,creating',
            'tab' => 'nullable|in:bills,transactions',
        ];
    }
}
