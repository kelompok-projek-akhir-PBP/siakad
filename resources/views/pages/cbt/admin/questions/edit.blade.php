@php
    $initialQuestions = array_values(old('questions', $questionsData));
@endphp

<x-layout.main :title="'Kelola Soal '.$exam->title">
    <x-ui.page-header title="Kelola soal" :subtitle="$exam->title.' - '.$exam->subject->name"
                      :back="route('cbt.admin.exams.questions.index', $exam)" back-label="Bank soal" />

    @if ($errors->any())
        <x-ui.alert type="danger" title="Ada isian yang perlu diperbaiki" class="mb-4">
            <ul class="ml-4 list-disc">
                @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
            </ul>
        </x-ui.alert>
    @endif

    <x-ui.alert type="warning" title="Perhatian" class="mb-4">
        Menyimpan akan mengganti seluruh soal ujian ini. Setelah ujian diterbitkan atau ada siswa yang mulai mengerjakan,
        soal dan kunci jawaban terkunci dan tidak bisa diubah, termasuk bila ada soal yang salah. Periksa dulu sebelum menerbitkan.
    </x-ui.alert>

    <form action="{{ route('cbt.admin.exams.questions.update', $exam) }}" method="POST" class="space-y-4">
        @csrf
        @method('PUT')

        <x-ui.card title="Soal pilihan ganda" subtitle="Setiap soal punya 4 pilihan. Pilih satu sebagai jawaban yang benar.">
            <div id="questions" class="space-y-4"></div>

            <div class="mt-4 flex items-center justify-between gap-3">
                <x-ui.button type="button" id="add-question" variant="outline" size="sm">+ Tambah soal</x-ui.button>
                <span id="question-count" class="text-xs text-fg-muted"></span>
            </div>
        </x-ui.card>

        <div class="flex gap-2">
            <x-ui.button type="submit">Simpan soal</x-ui.button>
            <x-ui.button variant="outline" :href="route('cbt.admin.exams.questions.index', $exam)">Batal</x-ui.button>
        </div>
    </form>

    <template id="q-template">
        <div class="q-item rounded-xl border border-line bg-surface-muted/40 p-4">
            <div class="mb-3 flex items-center justify-between">
                <span class="q-number text-sm font-semibold text-fg"></span>
                <button type="button" class="remove-q text-xs font-medium text-red-600 hover:underline dark:text-red-400">Hapus soal</button>
            </div>

            <textarea name="questions[__Q__][text]" rows="2" required placeholder="Tulis soalnya di sini"
                      class="w-full rounded-lg border border-line-strong bg-surface px-3.5 py-2.5 text-sm text-fg placeholder:text-fg-muted focus:border-primary focus:outline-none focus:ring-4 focus:ring-primary/15"></textarea>

            <div class="mt-3 space-y-2">
                @foreach (['A', 'B', 'C', 'D'] as $i => $letter)
                    <div class="flex items-center gap-2">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-surface-muted text-xs font-semibold text-fg-muted">{{ $letter }}</span>
                        <input type="text" name="questions[__Q__][options][{{ $i }}]" required placeholder="Pilihan {{ $letter }}"
                               class="min-w-0 flex-1 rounded-lg border border-line-strong bg-surface px-3.5 py-2 text-sm text-fg placeholder:text-fg-muted focus:border-primary focus:outline-none focus:ring-4 focus:ring-primary/15">
                        <label class="flex shrink-0 cursor-pointer items-center gap-1.5 text-xs text-fg-soft">
                            <input type="radio" name="questions[__Q__][correct]" value="{{ $i }}" required class="accent-primary">
                            Benar
                        </label>
                    </div>
                @endforeach
            </div>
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
                document.getElementById('question-count').textContent = wrap.children.length + ' dari maksimal ' + MAX + ' soal';
                document.getElementById('add-question').disabled = wrap.children.length >= MAX;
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