<?php

namespace App\Http\Requests\MasterData\PeriodSlot;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PeriodSlotUpdateRequest extends FormRequest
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
        $periodSlotId = $this->route('period_slot');

        return [
            'slot_number' => ['required', 'integer', 'min:1', Rule::unique('period_slots', 'slot_number')->ignore($periodSlotId)],
            'label' => 'required|string|max:255',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'is_break_checkbox' => 'nullable',
        ];
    }
}
