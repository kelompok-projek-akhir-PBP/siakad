@use('App\Support\ClassroomName')

<x-layout.main title="Edit Materi">
    <header class="mb-3">
        <a href="{{ route('lms.materials.show', $material) }}" class="text-xs text-primary hover:underline">← {{ $material->title }}</a>
        <h1 class="text-xl font-semibold text-gray-900 dark:text-white mt-2">Edit Materi</h1>
        <p class="text-sm text-gray-500 mt-1">{{ $room->subject->name }} — {{ ClassroomName::of($room->classroom) }}</p>
        <hr class="text-gray-200 dark:text-gray-800 my-5">
    </header>

    <x-ui.card>
        <form action="{{ route('lms.materials.update', $material) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @method('PUT')

            <x-ui.input name="title" label="Judul" required value="{{ $material->title }}" />

            <x-ui.textarea name="body" label="Isi / Catatan" rows="6" value="{{ $material->body }}" />

            @if ($material->attachments->isNotEmpty())
                <div>
                    <x-ui.label value="Lampiran Saat Ini" />
                    <ul class="space-y-1">
                        @foreach ($material->attachments as $attachment)
                            <li class="flex items-center gap-2 text-sm">
                                <input id="rm-{{ $attachment->id }}" type="checkbox" name="remove_attachments[]" value="{{ $attachment->id }}">
                                <label for="rm-{{ $attachment->id }}" class="cursor-pointer select-none text-gray-700">
                                    {{ $attachment->type === 'file' ? $attachment->original_name : $attachment->url }}
                                    <span class="text-xs text-red-500">(centang untuk menghapus)</span>
                                </label>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if (config('siakad.materials.allow_file_upload'))
                <div>
                    <x-ui.label for="files" :value="'Tambah File (total maks. '.config('siakad.materials.max_files').' file, '.(config('siakad.materials.max_file_kb') / 1024).' MB per file)'" />
                    <input id="files" type="file" name="files[]" multiple class="block w-full text-sm">
                    @foreach ($errors->get('files*') as $messages)
                        @foreach ($messages as $message)
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @endforeach
                    @endforeach
                </div>
            @endif

            <div>
                <x-ui.label value="Tambah Tautan Eksternal" />
                <div id="links-wrapper" class="space-y-2">
                    <input type="url" name="links[]" placeholder="https://..."
                           class="w-full text-sm border border-gray-300 rounded-lg px-3.5 py-2.5">
                </div>
                <button type="button" id="add-link" class="text-xs text-primary mt-2 cursor-pointer">+ Tambah tautan</button>
                @foreach ($errors->get('links*') as $messages)
                    @foreach ($messages as $message)
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @endforeach
                @endforeach
            </div>

            <div class="flex gap-2">
                <x-ui.button type="submit">Simpan Perubahan</x-ui.button>
                <x-ui.button variant="outline" :href="route('lms.materials.show', $material)">Batal</x-ui.button>
            </div>
        </form>
    </x-ui.card>

    <script>
        document.getElementById('add-link').addEventListener('click', function () {
            const wrapper = document.getElementById('links-wrapper');
            if (wrapper.children.length >= 5) return;
            const input = wrapper.firstElementChild.cloneNode();
            input.value = '';
            wrapper.appendChild(input);
        });
    </script>
</x-layout.main>