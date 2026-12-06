@php
    $isEdit = $material !== null;
    $fileHint = 'Maksimal '.config('siakad.materials.max_files').' file, '.(config('siakad.materials.max_file_kb') / 1024).' MB per file. Format: PDF, PPT, PPTX, DOC, DOCX, XLS, XLSX, TXT.';
    $inputClass = 'w-full rounded-lg border border-line-strong bg-surface px-3.5 py-2.5 text-sm text-fg placeholder:text-fg-muted focus:border-primary focus:outline-none focus:ring-4 focus:ring-primary/15';
@endphp

@if ($errors->any())
    <x-ui.alert type="danger" title="Ada isian yang perlu diperbaiki" class="mb-4">
        <ul class="ml-4 list-disc">
            @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
        </ul>
    </x-ui.alert>
@endif

<form action="{{ $action }}" method="POST" enctype="multipart/form-data" class="space-y-4">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <x-ui.card title="Isi materi">
        <div class="space-y-4">
            <x-ui.input name="title" label="Judul materi" required value="{{ $material?->title }}" />
            <x-ui.textarea name="body" label="Catatan" rows="8"
                           hint="Tulis penjelasan singkat atau ringkasan. Baris baru ikut tampil apa adanya." value="{{ $material?->body }}" />
        </div>
    </x-ui.card>

    <x-ui.card title="Lampiran" subtitle="Boleh dikosongkan kalau materinya cukup berupa catatan.">
        <div class="space-y-5">
            @if ($isEdit && $material->attachments->isNotEmpty())
                <div>
                    <x-ui.label value="Lampiran saat ini" />
                    <ul class="divide-y divide-line rounded-lg border border-line">
                        @foreach ($material->attachments as $attachment)
                            <li class="flex items-center gap-3 px-3 py-2.5 text-sm">
                                <x-dynamic-component :component="$attachment->type === 'file' ? 'lucide-file-text' : 'lucide-link'" class="h-4 w-4 shrink-0 text-fg-muted" />
                                <span class="min-w-0 flex-1 truncate text-fg-soft">
                                    {{ $attachment->type === 'file' ? $attachment->original_name : $attachment->url }}
                                </span>
                                <label for="rm-{{ $attachment->id }}" class="flex shrink-0 cursor-pointer select-none items-center gap-1.5 text-xs text-red-600 dark:text-red-400">
                                    <input id="rm-{{ $attachment->id }}" type="checkbox" name="remove_attachments[]" value="{{ $attachment->id }}" class="accent-red-600">
                                    Hapus
                                </label>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if (config('siakad.materials.allow_file_upload'))
                <div>
                    <x-ui.label for="files" :value="$isEdit ? 'Tambah file' : 'File'" />
                    <input id="files" type="file" name="files[]" multiple
                           class="block w-full text-sm text-fg-soft file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-primary/10 file:px-3.5 file:py-2 file:text-sm file:font-medium file:text-primary hover:file:bg-primary/15 dark:file:text-primary-light">
                    <p class="mt-1.5 text-xs text-fg-muted">{{ $fileHint }}</p>
                    @foreach ($errors->get('files*') as $messages)
                        @foreach ($messages as $message)
                            <p class="mt-1 text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                        @endforeach
                    @endforeach
                </div>
            @endif

            <div>
                <x-ui.label :value="$isEdit ? 'Tambah tautan' : 'Tautan'" />
                <div id="links-wrapper" class="space-y-2">
                    <input type="url" name="links[]" placeholder="https://..." class="{{ $inputClass }}">
                </div>
                <button type="button" id="add-link" class="mt-2 text-xs font-medium text-primary hover:underline dark:text-primary-light">+ Tambah tautan lagi</button>
                <p class="mt-1.5 text-xs text-fg-muted">Maksimal 5 tautan. Untuk video, tempel saja tautannya.</p>
                @foreach ($errors->get('links*') as $messages)
                    @foreach ($messages as $message)
                        <p class="mt-1 text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                    @endforeach
                @endforeach
            </div>
        </div>
    </x-ui.card>

    @unless ($isEdit)
        <label for="publish" class="flex cursor-pointer select-none items-center gap-2 text-sm text-fg-soft">
            <input id="publish" type="checkbox" name="publish" value="1" checked class="h-4 w-4 rounded accent-primary">
            Terbitkan sekarang (siswa langsung melihatnya dan mendapat pemberitahuan)
        </label>
    @endunless

    <div class="flex gap-2">
        <x-ui.button type="submit">{{ $isEdit ? 'Simpan perubahan' : 'Simpan materi' }}</x-ui.button>
        <x-ui.button variant="outline" :href="$isEdit ? route('lms.materials.show', $material) : route('lms.rooms.show', $room)">Batal</x-ui.button>
    </div>
</form>

<script>
    document.getElementById('add-link').addEventListener('click', function () {
        const wrapper = document.getElementById('links-wrapper');
        if (wrapper.children.length >= 5) return;
        const input = wrapper.firstElementChild.cloneNode();
        input.value = '';
        wrapper.appendChild(input);
    });
</script>