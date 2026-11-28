<?php

namespace App\Http\Requests\Lms;

use App\Services\Lms\RoomAccess;
use Illuminate\Foundation\Http\FormRequest;

class StoreMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return app(RoomAccess::class)->canManage($this->user(), $this->route('teachingAssignment'));
    }

    public function rules(): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:150'],
            'body' => ['nullable', 'string', 'max:20000'],
            'links' => ['nullable', 'array', 'max:5'],
            'links.*' => ['nullable', 'url:http,https', 'max:500'],
            'publish' => ['nullable', 'boolean'],
        ];

        if (config('siakad.materials.allow_file_upload')) {
            $rules['files'] = ['nullable', 'array', 'max:'.config('siakad.materials.max_files')];
            $rules['files.*'] = [
                'file',
                'mimes:pdf,ppt,pptx,doc,docx,xls,xlsx,txt',
                'max:'.config('siakad.materials.max_file_kb'),
            ];
        }
        return $rules;
    }

    public function messages(): array
    {
        $maxMb = config('siakad.materials.max_file_kb') / 1024;
        $maxFiles = config('siakad.materials.max_files');

        return [
            'title.required' => 'Judul materi wajib diisi.',
            'title.max' => 'Judul materi maksimal 150 karakter.',
            'body.max' => 'Isi materi maksimal 20.000 karakter.',
            'files.max' => "Maksimal {$maxFiles} file lampiran.",
            'files.*.file' => 'Lampiran harus berupa file.',
            'files.*.uploaded' => "File gagal diunggah. Pastikan ukuran tiap file maksimal {$maxMb} MB.",
            'files.*.mimes' => 'Jenis file tidak didukung. Gunakan PDF, PPT, PPTX, DOC, DOCX, XLS, XLSX, atau TXT.',
            'files.*.max' => "Ukuran tiap file maksimal {$maxMb} MB.",
            'links.max' => 'Maksimal 5 tautan.',
            'links.*.url' => 'Tautan harus berupa alamat web yang valid, diawali http:// atau https://.',
            'links.*.max' => 'Tautan maksimal 500 karakter.',
        ];
    }
}