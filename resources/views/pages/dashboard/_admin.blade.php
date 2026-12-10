@php
    $year = $data['year'];
    $semester = $data['semester'];
    $counts = $data['counts'];
    $exams = $data['exams'];

    $examGroups = [
        ['label' => 'Sedang berlangsung', 'items' => $exams['running'], 'variant' => 'warning', 'route' => 'cbt.admin.exams.show'],
        ['label' => 'Menunggu pengumuman nilai', 'items' => $exams['awaiting'], 'variant' => 'primary', 'route' => 'cbt.admin.exams.results'],
        ['label' => 'Akan datang', 'items' => $exams['upcoming'], 'variant' => 'neutral', 'route' => 'cbt.admin.exams.show'],
    ];
    $hasExam = collect($examGroups)->sum(fn ($group) => $group['items']->count()) > 0;

    $shortcuts = [
        ['label' => 'Siswa', 'icon' => 'users', 'route' => 'students.index'],
        ['label' => 'Guru', 'icon' => 'user-check', 'route' => 'teachers.index'],
        ['label' => 'Kelas', 'icon' => 'school', 'route' => 'classrooms.index'],
        ['label' => 'Penugasan', 'icon' => 'book-open', 'route' => 'teaching-assignments.index'],
        ['label' => 'Jadwal', 'icon' => 'calendar-days', 'route' => 'schedules.index'],
        ['label' => 'Kelola Ujian', 'icon' => 'clipboard-list', 'route' => 'cbt.admin.exams.index'],
    ];
@endphp

@if (! $year || ! $semester)
    <x-ui.alert type="warning" title="Belum ada tahun ajaran atau semester aktif" class="mb-6">
        Kelas, jadwal, LMS, dan ujian bergantung pada semester aktif. Aktifkan lewat menu
        <a href="{{ route('academic-years.index') }}" class="font-medium underline">Tahun Ajaran</a> dan
        <a href="{{ route('semesters.index') }}" class="font-medium underline">Semester</a>.
    </x-ui.alert>
@endif

<div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
    <x-ui.stat label="Siswa aktif" :value="$counts['students']" icon="users" :href="route('students.index')" />
    <x-ui.stat label="Guru aktif" :value="$counts['teachers']" icon="user-check" :href="route('teachers.index')" />
    <x-ui.stat label="Kelas tahun ini" :value="$counts['classrooms']" icon="school" :href="route('classrooms.index')" />
    <x-ui.stat label="Mata pelajaran aktif" :value="$counts['subjects']" icon="book-open" :href="route('subjects.index')" />
</div>

<div class="mt-4 grid grid-cols-12 gap-4">
    <div class="col-span-12 lg:col-span-7">
        <x-ui.card title="Kesiapan data semester ini" subtitle="Lengkapi supaya jadwal, LMS, dan ujian berjalan lancar" flush>
            @forelse ($data['checks'] as $check)
                <a href="{{ $check['href'] }}" class="flex items-center gap-3 border-b border-line px-5 py-3.5 last:border-b-0 hover:bg-surface-muted/60">
                    @if ($check['count'] === 0)
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                            <x-lucide-check class="h-4 w-4" />
                        </span>
                    @else
                        <span class="flex h-8 min-w-8 shrink-0 items-center justify-center rounded-full bg-amber-500/15 px-2 text-xs font-semibold text-amber-700 dark:text-amber-400">
                            {{ $check['count'] }}
                        </span>
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium text-fg">{{ $check['label'] }}</p>
                        <p class="text-xs text-fg-muted">{{ $check['count'] === 0 ? 'Semua sudah beres' : $check['hint'] }}</p>
                    </div>
                    <x-lucide-chevron-right class="h-4 w-4 shrink-0 text-fg-muted" />
                </a>
            @empty
                <p class="px-5 py-10 text-center text-sm text-fg-muted">Aktifkan tahun ajaran dan semester dulu untuk melihat kesiapan data.</p>
            @endforelse
        </x-ui.card>
    </div>

    <div class="col-span-12 lg:col-span-5">
        <x-ui.card title="Ujian CBT" subtitle="Pada semester aktif" flush>
            @if ($hasExam)
                @foreach ($examGroups as $group)
                    @if ($group['items']->isNotEmpty())
                        <p class="bg-surface-muted/60 px-5 py-2 text-[11px] font-semibold uppercase tracking-wider text-fg-muted">{{ $group['label'] }}</p>
                        @foreach ($group['items'] as $exam)
                            <a href="{{ route($group['route'], $exam) }}" class="flex items-center gap-3 border-b border-line px-5 py-3 hover:bg-surface-muted/60">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium text-fg">{{ $exam->title }}</p>
                                    <p class="text-xs text-fg-muted">
                                        {{ $exam->subject->name }}, {{ $exam->open_at->locale('id')->isoFormat('D MMM, HH.mm') }}
                                        sampai {{ $exam->close_at->isSameDay($exam->open_at) ? $exam->close_at->format('H.i') : $exam->close_at->locale('id')->isoFormat('D MMM, HH.mm') }}
                                    </p>
                                </div>
                                <x-ui.badge :variant="$group['variant']" size="sm">{{ $exam->attempts_count }} mengerjakan</x-ui.badge>
                            </a>
                        @endforeach
                    @endif
                @endforeach
            @else
                <p class="px-5 py-10 text-center text-sm text-fg-muted">Belum ada ujian yang berjalan, dijadwalkan, atau menunggu pengumuman.</p>
            @endif

            <div class="flex items-center justify-between px-5 py-3 text-xs text-fg-muted">
                <span>{{ $exams['drafts'] }} ujian masih draf</span>
                <a href="{{ route('cbt.admin.exams.index') }}" class="font-medium text-primary hover:underline dark:text-primary-light">Kelola ujian</a>
            </div>
        </x-ui.card>
    </div>
</div>

<x-ui.card title="Akses cepat" class="mt-4">
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        @foreach ($shortcuts as $item)
            <a href="{{ route($item['route']) }}" class="flex flex-col items-center gap-2 rounded-lg border border-line p-4 text-center text-xs font-medium text-fg-soft transition-colors hover:border-primary/40 hover:bg-surface-muted/60 hover:text-fg">
                <x-dynamic-component :component="'lucide-'.$item['icon']" class="h-5 w-5 text-primary dark:text-primary-light" />
                {{ $item['label'] }}
            </a>
        @endforeach
    </div>
</x-ui.card>