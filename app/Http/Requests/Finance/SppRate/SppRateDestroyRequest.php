<?php

namespace App\Http\Requests\Finance\SppRate;

use Illuminate\Foundation\Http\FormRequest;

class SppRateDestroyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasAnyRole(['admin', 'superadmin']) || $this->user()->can('finance.spp.manage');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ids' => 'sometimes|required|array|min:1',
            'ids.*' => 'required|integer|distinct|exists:spp_rates,id',
        ];
    }
}
