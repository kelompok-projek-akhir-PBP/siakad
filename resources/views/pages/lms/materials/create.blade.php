@use('App\Support\ClassroomName')

<x-layout.main title="Tambah Materi">
    <header class="mb-3">
        <h1 class="text-xl font-semibold text-gray-900 dark:text-white">Tambah Materi</h1>
        <p class="text-sm text-gray-500 mt-1">{{ $room->subject->name }} — {{ ClassroomName::of($room->classroom) }}</p>
        <hr class="text-gray-200 dark:text-gray-800 my-5">
    </header>

    <x-ui.card>
        <form action="{{ route('lms.materials.store', $room) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <x-ui.input name="title" label="Judul" required value="{{ old('title') }}" />

            <x-ui.textarea name="body" label="Isi / Catatan" rows="6" value="{{ old('body') }}" />

            @if (config('siakad.materials.allow_file_upload'))
                <div>
                    <x-ui.label for="files" :value="'Lampiran File (maks. '.config('siakad.materials.max_files').' file, '.(config('siakad.materials.max_file_kb') / 1024).' MB per file)'" />
                    <input id="files" type="file" name="files[]" multiple class="block w-full text-sm">
                    @foreach ($errors->get('files*') as $messages)
                        @foreach ($messages as $message)
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @endforeach
                    @endforeach
                </div>
            @endif

            <div>
                <x-ui.label value="Tautan Eksternal" />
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

            <div class="flex items-center gap-2">
                <input id="publish" type="checkbox" name="publish" value="1" checked>
                <label for="publish" class="text-sm select-none cursor-pointer">Terbitkan sekarang</label>
            </div>

            <div class="flex gap-2">
                <x-ui.button type="submit">Simpan</x-ui.button>
                <x-ui.button variant="outline" :href="route('lms.rooms.show', $room)">Batal</x-ui.button>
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