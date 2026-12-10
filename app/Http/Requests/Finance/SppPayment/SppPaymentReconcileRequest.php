<?php

namespace App\Http\Requests\Finance\SppPayment;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SppPaymentReconcileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $bill = $this->route('attempt')->bill;

        return $this->user()->hasAnyRole(['admin', 'superadmin'])
            || $this->user()->can('finance.spp.manage')
            || ($this->user()->student?->id === $bill->student_id && ! in_array($bill->status, ['draft', 'cancelled'], true));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'session_id' => [Rule::excludeIf(fn () => ! $this->user()->hasAnyRole(['admin', 'superadmin']) && ! $this->user()->can('finance.spp.manage')), 'nullable', 'string', 'regex:/^ps-[a-zA-Z0-9-]+$/', 'max:100'],
        ];
    }
}
