<?php

namespace App\Http\Requests\Finance;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SppBulkRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->hasAnyRole(['admin', 'superadmin']) || $this->user()->can('finance.spp.manage');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'operation' => ['required', 'in:assign,preview,draft'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'classroom_id' => ['nullable', 'integer', Rule::exists('classrooms', 'id')->where('academic_year_id', $this->input('academic_year_id'))],
            'major_id' => ['nullable', 'integer', 'exists:majors,id'],
            'search' => ['nullable', 'string', 'max:100'],
            'selection' => ['required', 'in:selected,all'],
            'student_ids' => ['required_if:selection,selected', 'array', 'min:1'],
            'student_ids.*' => ['required', 'integer', 'distinct', 'exists:students,id'],
            'period' => ['required', 'date_format:Y-m'],
            'spp_rate_id' => ['nullable', 'integer', Rule::exists('spp_rates', 'id')->where('is_active', true)],
            'amount' => [Rule::excludeIf(fn () => $this->filled('spp_rate_id')), 'nullable', Rule::requiredIf(fn () => $this->input('operation') === 'assign' && ! $this->filled('spp_rate_id')), 'integer', 'min:1', 'max:100000000'],
            'due_date' => ['exclude_if:operation,assign', 'required', 'date_format:Y-m-d', 'after_or_equal:'.$this->input('period').'-01'],
            'request_key' => ['required_if:operation,draft', 'nullable', 'uuid'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
