@php
    $today = now()->isoWeekday();
    $nowTime = now()->format('H:i');
    $shownDays = $day === 7 ? $days : collect($days)->except(7)->all();
@endphp

<x-ui.card :title="$isStudent ? 'Jadwal pelajaran' : 'Jadwal mengajar'" :subtitle="$semester ? $semester->academic_year->name.', Semester '.ucfirst($semester->type) : 'Belum ada semester aktif'" flush>
    <nav class="flex gap-1.5 overflow-x-auto border-b border-line px-4 py-3 [scrollbar-width:none]" aria-label="Pilih hari">
        @foreach ($shownDays as $number => $label)
            @php $selected = $day === $number; @endphp
            <a href="{{ route('dashboard.index', ['day' => $number]) }}" @if ($selected) aria-current="true" @endif class="relative shrink-0 rounded-lg px-3.5 py-1.5 text-sm font-medium transition-colors {{ $selected ? 'bg-primary text-white' : 'text-fg-soft hover:bg-surface-muted' }}">
                <span class="sm:hidden">{{ mb_substr($label, 0, 3) }}</span>
                <span class="hidden sm:inline">{{ $label }}</span>
                @if ($number === $today)
                    <span class="absolute right-1 top-1 h-1.5 w-1.5 rounded-full {{ $selected ? 'bg-white' : 'bg-primary' }}" title="Hari ini"></span>
                @endif
            </a>
        @endforeach
    </nav>

    @forelse ($schedules as $schedule)
        @php
            $assignment = $schedule->teaching_assignment;
            $start = substr($schedule->start_slot->start_time, 0, 5);
            $end = substr($schedule->end_slot->end_time, 0, 5);
            $running = $day === $today && $nowTime >= $start && $nowTime < $end;
            $finished = $day === $today && $nowTime >= $end;
        @endphp
        <div class="flex items-stretch gap-3 border-b border-line px-4 py-3.5 last:border-b-0 {{ $running ? 'bg-primary/5' : '' }} {{ $finished ? 'opacity-60' : '' }}">
            <div class="w-12 shrink-0 text-right">
                <p class="text-sm font-semibold text-fg">{{ $start }}</p>
                <p class="text-xs text-fg-muted">{{ $end }}</p>
            </div>
            <span class="w-1 shrink-0 rounded-full {{ $running ? 'bg-primary' : 'bg-line-strong' }}"></span>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold text-fg">{{ $assignment->subject->name }}</p>
                <p class="mt-0.5 truncate text-xs text-fg-muted">
                    {{ $isStudent ? ($assignment->teacher?->name ?? '-') : \App\Support\ClassroomName::of($assignment->classroom) }}
                </p>
            </div>
            @if ($running)
                <x-ui.badge variant="warning" size="sm" dot class="self-center">Berlangsung</x-ui.badge>
            @endif
        </div>
    @empty
        <x-ui.empty icon="calendar-days" :title="$day === 7 ? 'Hari Minggu libur' : 'Tidak ada jadwal hari '.$days[$day]" text="Pilih hari lain di atas untuk melihat jadwal." />
    @endforelse
</x-ui.card>
