@php
    $isEdit = $task !== null;
    $initialQuestions = array_values(old('questions', $questionsData));
    $minDue = (! $isEdit || $task->due_at->isFuture()) ? now()->format('Y-m-d\TH:i') : null;
@endphp

@if ($errors->any())
    <x-ui.alert type="danger" title="Ada isian yang perlu diperbaiki" class="mb-4">
        <ul class="ml-4 list-disc">
            @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
        </ul>
    </x-ui.alert>
@endif

<form action="{{ $action }}" method="POST" class="space-y-4">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <x-ui.card title="Informasi tugas">
        <div class="space-y-4">
            <x-ui.input name="title" label="Judul tugas" required value="{{ $task?->title }}" />
            <x-ui.textarea name="description" label="Petunjuk pengerjaan" rows="3"
                           hint="Tulis hal yang perlu siswa ketahui sebelum mengerjakan." value="{{ $task?->description }}" />
            <x-ui.input name="due_at" type="datetime-local" label="Tenggat" required
                        value="{{ $task?->due_at?->format('Y-m-d\TH:i') }}" :min="$minDue"
                        hint="{{ $isEdit ? 'Tenggat boleh diperpanjang kapan saja, tapi tidak boleh diisi waktu yang sudah lewat.' : 'Setelah tenggat, siswa tidak bisa mengumpulkan lagi.' }}" />
        </div>
    </x-ui.card>

    @if ($locked)
        <x-ui.alert type="warning" title="Soal dan kunci jawaban dikunci">
            {{ $lockReason ?? '' }}
        </x-ui.alert>
    @else
        <x-ui.card title="Soal pilihan ganda" subtitle="Setiap soal punya 4 pilihan. Pilih satu sebagai jawaban yang benar.">
            <div id="questions" class="space-y-4"></div>

            <div class="mt-4 flex items-center justify-between gap-3">
                <x-ui.button type="button" id="add-question" variant="outline" size="sm">+ Tambah soal</x-ui.button>
                <span id="question-count" class="text-xs text-fg-muted"></span>
            </div>
        </x-ui.card>

        @unless ($isEdit)
            <label for="publish" class="flex cursor-pointer select-none items-center gap-2 text-sm text-fg-soft">
                <input id="publish" type="checkbox" name="publish" value="1" checked class="h-4 w-4 rounded accent-primary">
                Terbitkan sekarang (siswa langsung melihatnya dan mendapat pemberitahuan)
            </label>
        @endunless
    @endif

    <div class="flex gap-2">
        <x-ui.button type="submit">{{ $isEdit ? 'Simpan perubahan' : 'Simpan tugas' }}</x-ui.button>
        <x-ui.button variant="outline" :href="$isEdit ? route('lms.tasks.show', $task) : route('lms.rooms.show', $room)">Batal</x-ui.button>
    </div>
</form>

@unless ($locked)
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
            const MAX = 50;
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
@endunless