@php
    $initialQuestions = array_values(old('questions', $questionsData));
@endphp

<x-layout.main :title="'Kelola Soal '.$exam->title">
    <header class="mb-3">
        <a href="{{ route('cbt.admin.exams.questions.index', $exam) }}" class="text-xs text-primary hover:underline">&larr; Bank Soal</a>
        <h1 class="text-xl font-semibold text-gray-900 dark:text-white mt-2">Kelola Soal</h1>
        <p class="text-sm text-gray-500 mt-1">{{ $exam->title }} &middot; {{ $exam->subject->name }}</p>
        <hr class="text-gray-200 dark:text-gray-800 my-5">
    </header>

    @if ($errors->any())
        <x-ui.alert type="danger" title="Periksa kembali isian" class="mb-4">
            <ul class="list-disc ml-4">
                @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
            </ul>
        </x-ui.alert>
    @endif

    <x-ui.alert type="warning" title="Perhatian" class="mb-4">
        Menyimpan akan mengganti seluruh soal ujian ini. Setelah ujian diterbitkan atau ada siswa yang mulai mengerjakan, soal dan kunci jawaban terkunci dan tidak bisa diubah, termasuk bila ada soal yang salah. Periksa dulu sebelum menerbitkan.
    </x-ui.alert>

    <x-ui.card>
        <form action="{{ route('cbt.admin.exams.questions.update', $exam) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <x-ui.label value="Soal" />
                <div id="questions" class="space-y-4"></div>
                <button type="button" id="add-question" class="text-xs text-primary mt-2 cursor-pointer">+ Tambah soal</button>
            </div>

            <div class="flex gap-2">
                <x-ui.button type="submit">Simpan Soal</x-ui.button>
                <x-ui.button variant="outline" :href="route('cbt.admin.exams.questions.index', $exam)">Batal</x-ui.button>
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
                    <input type="text" name="questions[__Q__][options][{{ $i }}]" required class="flex-1 text-sm border border-gray-300 rounded-lg px-3 py-2">
                </div>
            @endforeach
            <p class="text-[11px] text-gray-400">Pilih radio di samping jawaban yang benar.</p>
        </div>
    </template>

    <script>
        (function () {
            const MAX = 100;
            const wrap = document.getElementById('questions');
            const tpl = document.getElementById('q-template').innerHTML;
            const initial = @json($initialQuestions);
            let counter = 0;

            function renumber() {
                wrap.querySelectorAll('.q-item').forEach((el, i) => {
                    el.querySelector('.q-number').textContent = 'Soal ' + (i + 1);
                });
            }

            function addQuestion(data) {
                if (wrap.children.length >= MAX) return;
                wrap.insertAdjacentHTML('beforeend', tpl.replaceAll('__Q__', counter++));
                const el = wrap.lastElementChild;

                if (data) {
                    el.querySelector('textarea').value = data.text ?? '';
                    el.querySelectorAll('input[type=text]').forEach((input, i) => {
                        input.value = (data.options ?? [])[i] ?? '';
                    });
                    const correct = el.querySelector('input[type=radio][value="' + data.correct + '"]');
                    if (correct) correct.checked = true;
                }

                renumber();
            }

            wrap.addEventListener('click', e => {
                if (e.target.classList.contains('remove-q') && wrap.children.length > 1) {
                    e.target.closest('.q-item').remove();
                    renumber();
                }
            });

            document.getElementById('add-question').addEventListener('click', () => addQuestion(null));

            if (initial.length) {
                initial.forEach(q => addQuestion(q));
            } else {
                addQuestion(null);
            }
        })();
    </script>
</x-layout.main>