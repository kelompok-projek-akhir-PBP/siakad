@php
    $stateMap = [
        'can_start' => ['Sedang dibuka', 'warning', 'play', 'bg-amber-500/15 text-amber-600 dark:text-amber-400'],
        'in_progress' => ['Sedang dikerjakan', 'primary', 'pencil', 'bg-primary/10 text-primary dark:text-primary-light'],
        'upcoming' => ['Belum dibuka', 'neutral', 'clock', 'bg-surface-muted text-fg-muted'],
        'result' => ['Nilai tersedia', 'success', 'clipboard-check', 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'],
        'submitted' => ['Sudah dikumpulkan', 'success', 'check', 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'],
        'missed' => ['Tidak mengikuti', 'danger', 'x', 'bg-red-500/10 text-red-600 dark:text-red-400'],
    ];
    $order = array_flip(array_keys($stateMap));
    $sorted = $rows->sortBy(fn ($row) => $order[$row['state']])->values();
@endphp

<x-layout.main title="Ujian Saya">
    <x-ui.page-header title="Ujian Saya" subtitle="Ujian CBT untuk kelasmu pada semester aktif." />

    @if ($sorted->isEmpty())
        <x-ui.card>
            <div class="py-8 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-surface-muted text-fg-muted">
                    <x-lucide-clipboard-list class="h-6 w-6" />
                </span>
                <p class="mt-4 text-sm font-medium text-fg">Belum ada ujian untuk kelasmu.</p>
                <p class="mt-1 text-xs text-fg-muted">Ujian akan muncul di sini setelah diterbitkan admin.</p>
            </div>
        </x-ui.card>
    @else
        <div class="space-y-3">
            @foreach ($sorted as $row)
                @php
                    $exam = $row['exam'];
                    $attempt = $row['attempt'];
                    [$label, $variant, $icon, $tone] = $stateMap[$row['state']];
                @endphp

                <a href="{{ route('cbt.exams.show', $exam) }}"
                   class="group flex items-center gap-4 rounded-xl border border-line bg-surface p-4 shadow-xs transition-colors hover:border-primary/40 sm:p-5">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl {{ $tone }}">
                        <x-dynamic-component :component="'lucide-'.$icon" class="h-6 w-6" />
                    </span>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base font-semibold text-fg group-hover:text-primary dark:group-hover:text-primary-light">{{ $exam->title }}</h2>
                            <x-ui.badge variant="light" size="sm">{{ $exam->category }}</x-ui.badge>
                        </div>
                        <p class="mt-1 text-sm text-fg-soft">{{ $exam->subject->name }}, {{ $exam->questions_count }} soal</p>
                        <p class="mt-2 text-xs text-fg-muted">{{ $exam->scheduleLabel() }}</p>
                    </div>

                    <div class="flex shrink-0 flex-col items-end gap-1.5">
                        <x-ui.badge :variant="$variant" size="sm" dot>{{ $label }}</x-ui.badge>
                        @if ($row['state'] === 'result')
                            <span class="text-lg font-semibold text-fg">{{ (float) $attempt->score }}</span>
                        @endif
                    </div>

                    <x-lucide-chevron-right class="h-5 w-5 shrink-0 text-fg-muted group-hover:text-primary" />
                </a>
            @endforeach
        </div>
    @endif
</x-layout.main>