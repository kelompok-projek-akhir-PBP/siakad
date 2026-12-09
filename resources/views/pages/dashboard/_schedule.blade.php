@php
    $days = \App\Services\Dashboard\ScheduleBoard::DAYS;
    $today = now()->dayOfWeekIso;
    $nowTime = now()->format('H:i');
    $todayRows = $rows->where('day', $today)->values();
    $byDay = $rows->groupBy('day');
@endphp

<x-ui.card title="Jadwal hari ini" :subtitle="($days[$today] ?? 'Minggu').', '.now()->locale('id')->isoFormat('D MMMM')" flush>
    @forelse ($todayRows as $row)
        @php $running = $nowTime >= $row['start'] && $nowTime < $row['end']; @endphp
        <div class="flex items-center gap-4 border-b border-line px-5 py-3.5 {{ $running ? 'bg-primary/5' : '' }}">
            <div class="w-28 shrink-0 text-sm font-semibold text-fg">{{ $row['start'] }} - {{ $row['end'] }}</div>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-medium text-fg">{{ $row['subject'] }}</p>
                <p class="truncate text-xs text-fg-muted">{{ $mode === 'teacher' ? $row['classroom'] : $row['teacher'] }}</p>
            </div>
            @if ($running)
                <x-ui.badge variant="warning" size="sm" dot>Berlangsung</x-ui.badge>
            @endif
        </div>
    @empty
        <p class="px-5 py-10 text-center text-sm text-fg-muted">
            {{ $today > 6 ? 'Hari ini libur.' : 'Tidak ada jadwal hari ini.' }}
        </p>
    @endforelse

    @if ($rows->isNotEmpty())
        <details class="group">
            <summary class="flex cursor-pointer select-none items-center justify-between px-5 py-3 text-xs font-medium text-primary hover:bg-surface-muted/60 dark:text-primary-light">
                Lihat jadwal seminggu
                <x-lucide-chevron-right class="h-4 w-4 transition-transform group-open:rotate-90" />
            </summary>
            @foreach ($days as $dayNumber => $dayName)
                @if ($byDay->has($dayNumber))
                    <p class="bg-surface-muted/60 px-5 py-2 text-[11px] font-semibold uppercase tracking-wider text-fg-muted">{{ $dayName }}</p>
                    @foreach ($byDay[$dayNumber] as $row)
                        <div class="flex items-center gap-4 border-b border-line px-5 py-2.5 last:border-b-0">
                            <div class="w-28 shrink-0 text-xs text-fg-soft">{{ $row['start'] }} - {{ $row['end'] }}</div>
                            <p class="min-w-0 flex-1 truncate text-sm text-fg">
                                {{ $row['subject'] }}
                                <span class="text-xs text-fg-muted">({{ $mode === 'teacher' ? $row['classroom'] : $row['teacher'] }})</span>
                            </p>
                        </div>
                    @endforeach
                @endif
            @endforeach
        </details>
    @endif
</x-ui.card>