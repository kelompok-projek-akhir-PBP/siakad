<?php

namespace App\Http\Requests\Finance\SppRate;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SppRateUpdateRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:100', Rule::unique('spp_rates', 'name')->ignore($this->route('rate'))],
            'amount' => 'required|integer|min:1|max:100000000',
            'is_active' => 'required|boolean',
        ];
    }
}
