@use('App\Support\ClassroomName')

<x-layout.main title="Tambah Tugas">
    <header class="mb-3">
        <h1 class="text-xl font-semibold text-gray-900 dark:text-white">Tambah Tugas</h1>
        <p class="text-sm text-gray-500 mt-1">{{ $room->subject->name }} — {{ ClassroomName::of($room->classroom) }}</p>
        <hr class="text-gray-200 dark:text-gray-800 my-5">
    </header>

    @if ($errors->any())
        <x-ui.alert type="danger" title="Periksa kembali isian">
            <ul class="list-disc ml-4">
                @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
            </ul>
        </x-ui.alert>
    @endif

    <x-ui.card>
        <form action="{{ route('lms.tasks.store', $room) }}" method="POST" class="space-y-4">
            @csrf
            <x-ui.input name="title" label="Judul" required />
            <x-ui.textarea name="description" label="Petunjuk Pengerjaan" rows="3" />
            <x-ui.input name="due_at" type="datetime-local" label="Tenggat" required />

            <div>
                <x-ui.label value="Soal" />
                <div id="questions" class="space-y-4"></div>
                <button type="button" id="add-question" class="text-xs text-primary mt-2 cursor-pointer">+ Tambah soal</button>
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

    <template id="q-template">
        <div class="q-item border border-gray-200 rounded-lg p-4 space-y-2">
            <div class="flex justify-between">
                <span class="q-number text-xs font-semibold text-gray-500"></span>
                <button type="button" class="remove-q text-xs text-red-600 cursor-pointer">Hapus</button>
            </div>
            <textarea name="questions[__Q__][text]" rows="2" required placeholder="Teks soal"
                      class="w-full text-sm border border-gray-300 rounded-lg px-3 py-2"></textarea>
            @foreach (['A', 'B', 'C', 'D'] as $i => $letter)
                <div class="flex items-center gap-2">
                    <input type="radio" name="questions[__Q__][correct]" value="{{ $i }}" required title="Kunci jawaban">
                    <span class="text-sm w-4">{{ $letter }}</span>
                    <input type="text" name="questions[__Q__][options][{{ $i }}]" required
                           class="flex-1 text-sm border border-gray-300 rounded-lg px-3 py-2">
                </div>
            @endforeach
            <p class="text-[11px] text-gray-400">Pilih radio di samping jawaban yang benar.</p>
        </div>
    </template>

    <script>
        (function () {
            const wrap = document.getElementById('questions');
            const tpl = document.getElementById('q-template').innerHTML;
            let counter = 0;

            function renumber() {
                wrap.querySelectorAll('.q-item').forEach((el, i) => {
                    el.querySelector('.q-number').textContent = 'Soal ' + (i + 1);
                });
            }

            function addQuestion() {
                if (wrap.children.length >= 50) return;
                wrap.insertAdjacentHTML('beforeend', tpl.replaceAll('__Q__', counter++));
                renumber();
            }

            wrap.addEventListener('click', e => {
                if (e.target.classList.contains('remove-q') && wrap.children.length > 1) {
                    e.target.closest('.q-item').remove();
                    renumber();
                }
            });

            document.getElementById('add-question').addEventListener('click', addQuestion);
            addQuestion();
        })();
    </script>
</x-layout.main>