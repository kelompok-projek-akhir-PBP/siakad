<?php

namespace App\Http\Requests\Lms;

use App\Services\Lms\RoomAccess;
use Illuminate\Support\Arr;
use Illuminate\Validation\Validator;

class UpdateMaterialRequest extends StoreMaterialRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $room = $this->route('learningMaterial')->teaching_assignment;
        return app(RoomAccess::class)->canManage($this->user(), $room);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return Arr::except(parent::rules(), ['publish']) + [
            'remove_attachments' => ['nullable', 'array'],
            'remove_attachments.*' => ['integer'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $removed = collect($this->input('remove_attachments', []))->map(fn ($id) => (int) $id);
            $kept = $this->route('learningMaterial')->attachments
                ->reject(fn ($attachment) => $removed->contains($attachment->id));

            $newFiles = config('siakad.materials.allow_file_upload') ? count((array) $this->file('files', [])) : 0;
            $newLinks = count(array_filter((array) $this->input('links', [])));

            if ($kept->where('type', 'file')->count() + $newFiles > config('siakad.materials.max_files')) {
                $validator->errors()->add('files', 'Total lampiran file maksimal '.config('siakad.materials.max_files').' (termasuk yang sudah ada).');
            }

            if ($kept->where('type', 'link')->count() + $newLinks > 5) {
                $validator->errors()->add('links', 'Total tautan maksimal 5 (termasuk yang sudah ada).');
            }
        }];
    }
}
