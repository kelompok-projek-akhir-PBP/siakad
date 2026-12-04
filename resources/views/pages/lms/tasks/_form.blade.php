@php
    $isEdit = $task !== null;
    $initialQuestions = array_values(old('questions', $questionsData));
@endphp

@if ($errors->any())
    <x-ui.alert type="danger" title="Periksa kembali isian" class="mb-4">
        <ul class="list-disc ml-4">
            @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
        </ul>
    </x-ui.alert>
@endif

<x-ui.card>
    <form action="{{ $action }}" method="POST" class="space-y-4">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <x-ui.input name="title" label="Judul" required value="{{ $task?->title }}" />
        <x-ui.textarea name="description" label="Petunjuk Pengerjaan" rows="3" value="{{ $task?->description }}" />

        @php
            $minDue = (! $isEdit || $task->due_at->isFuture()) ? now()->format('Y-m-d\TH:i') : null;
        @endphp

        <x-ui.input name="due_at" type="datetime-local" label="Tenggat" required value="{{ $task?->due_at?->format('Y-m-d\TH:i') }}" :min="$minDue" hint="{{ $isEdit ? 'Tenggat bisa diperpanjang kapan saja, tetapi tidak boleh di waktu yang sudah lewat.' : '' }}" />

        @if ($locked)
            <x-ui.alert type="warning" title="Soal dan kunci jawaban terkunci">
                {{ $lockReason ?? '' }}
            </x-ui.alert>
        @else
            <div>
                <x-ui.label value="Soal" />
                <div id="questions" class="space-y-4"></div>
                <button type="button" id="add-question" class="text-xs text-primary mt-2 cursor-pointer">+ Tambah soal</button>
            </div>

            @unless ($isEdit)
                <div class="flex items-center gap-2">
                    <input id="publish" type="checkbox" name="publish" value="1" checked>
                    <label for="publish" class="text-sm select-none cursor-pointer">Terbitkan sekarang</label>
                </div>
            @endunless
        @endif

        <div class="flex gap-2">
            <x-ui.button type="submit">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan' }}</x-ui.button>
            <x-ui.button variant="outline" :href="$isEdit ? route('lms.tasks.show', $task) : route('lms.rooms.show', $room)">Batal</x-ui.button>
        </div>
    </form>
</x-ui.card>

@unless ($locked)
    <template id="q-template">
        <div class="q-item border border-line rounded-lg p-4 space-y-2">
            <div class="flex justify-between">
                <span class="q-number text-xs font-semibold text-fg-muted"></span>
                <button type="button" class="remove-q text-xs text-red-600 cursor-pointer">Hapus</button>
            </div>
            <textarea name="questions[__Q__][text]" rows="2" required placeholder="Teks soal"
                      class="w-full text-sm border border-line-strong rounded-lg px-3 py-2"></textarea>
            @foreach (['A', 'B', 'C', 'D'] as $i => $letter)
                <div class="flex items-center gap-2">
                    <input type="radio" name="questions[__Q__][correct]" value="{{ $i }}" required title="Kunci jawaban">
                    <span class="text-sm w-4">{{ $letter }}</span>
                    <input type="text" name="questions[__Q__][options][{{ $i }}]" required class="flex-1 text-sm border border-line-strong rounded-lg px-3 py-2">
                </div>
            @endforeach
            <p class="text-[11px] text-fg-muted">Pilih radio di samping jawaban yang benar.</p>
        </div>
    </template>

    <script>
        (function () {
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
                if (wrap.children.length >= 50) return;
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