<x-layout.main :title="'Soal '.$exam->title">
    <header class="mb-3">
        <a href="{{ route('cbt.admin.exams.show', $exam) }}" class="text-xs text-primary hover:underline">&larr; {{ $exam->title }}</a>
        <h1 class="text-xl font-semibold text-gray-900 dark:text-white mt-2">Bank Soal</h1>
        <p class="text-sm text-gray-500 mt-1">{{ $exam->subject->name }} &middot; {{ $questions->count() }} soal</p>
        <hr class="text-gray-200 dark:text-gray-800 my-5">
    </header>

    @if ($locked)
        <x-ui.alert type="warning" title="Soal terkunci" class="mb-4">
            Soal dan kunci jawaban terkunci karena ujian sedang diterbitkan atau sudah ada pengerjaan siswa. Sembunyikan ke draf untuk mengubahnya (hanya bisa jika belum ada pengerjaan).
        </x-ui.alert>
    @else
        <div class="mb-4">
            <x-ui.button :href="route('cbt.admin.exams.questions.edit', $exam)">Kelola Soal</x-ui.button>
        </div>
    @endif

    <x-ui.card title="Pratinjau Soal dan Kunci Jawaban" subtitle="Hanya terlihat oleh admin">
        @forelse ($questions as $i => $question)
            <div class="{{ $loop->last ? '' : 'mb-5' }}">
                <p class="text-sm font-semibold text-gray-800 mb-2">{{ $i + 1 }}. {{ $question->question_text }}</p>
                <ul class="space-y-1">
                    @foreach ($question->options as $j => $option)
                        <li class="flex items-start gap-2 text-sm rounded-md px-2.5 py-1.5 {{ $option->is_correct ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 font-medium' : 'text-gray-700' }}">
                            <span>{{ chr(65 + $j) }}.</span>
                            <span class="flex-1">{{ $option->option_text }}</span>
                            @if ($option->is_correct)
                                <span class="text-[11px] font-semibold">Kunci</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @empty
            <p class="text-sm text-gray-500">Belum ada soal.</p>
        @endforelse
    </x-ui.card>
</x-layout.main>