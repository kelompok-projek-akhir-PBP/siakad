<x-layout.main :title="'Soal '.$exam->title">
    <x-ui.page-header title="Bank soal" :subtitle="$exam->title.' - '.$exam->subject->name.' - '.$questions->count().' soal'"
                      :back="route('cbt.admin.exams.show', $exam)" back-label="Detail ujian">
        @unless ($locked)
            <x-slot:actions>
                <x-ui.button :href="route('cbt.admin.exams.questions.edit', $exam)">
                    <x-lucide-pencil class="h-4 w-4" /> Kelola soal
                </x-ui.button>
            </x-slot:actions>
        @endunless
    </x-ui.page-header>

    @if ($locked)
        <x-ui.alert type="warning" title="Soal terkunci" class="mb-4">
            Soal dan kunci jawaban terkunci karena ujian sedang diterbitkan atau sudah ada pengerjaan siswa.
            Sembunyikan ke draf untuk mengubahnya (hanya bisa jika belum ada pengerjaan).
        </x-ui.alert>
    @endif

    <div class="space-y-4">
        @forelse ($questions as $i => $question)
            <x-ui.card :title="'Soal '.($i + 1)" :subtitle="$loop->first ? 'Pratinjau soal dan kunci jawaban, hanya terlihat oleh admin' : null">
                <p class="whitespace-pre-line text-sm font-medium leading-relaxed text-fg">{{ $question->question_text }}</p>

                <ul class="mt-3 space-y-1.5">
                    @foreach ($question->options as $j => $option)
                        <li class="flex items-start gap-2.5 rounded-lg px-3 py-2 text-sm {{ $option->is_correct ? 'bg-emerald-500/10 font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:text-emerald-300' : 'text-fg-soft' }}">
                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded text-[11px] font-semibold {{ $option->is_correct ? 'bg-emerald-600 text-white' : 'bg-surface-muted text-fg-muted' }}">{{ chr(65 + $j) }}</span>
                            <span class="min-w-0 flex-1 whitespace-pre-line">{{ $option->option_text }}</span>
                            @if ($option->is_correct)
                                <span class="shrink-0 text-[11px] font-semibold">Kunci</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>
        @empty
            <x-ui.card>
                <p class="py-6 text-center text-sm text-fg-muted">Belum ada soal.</p>
            </x-ui.card>
        @endforelse
    </div>
</x-layout.main>