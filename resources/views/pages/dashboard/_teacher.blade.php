@if (! $data['ready'])
    <x-ui.alert type="info" title="Dashboard guru belum bisa ditampilkan">
        @if (! $data['teacher'])
            Akunmu belum terhubung dengan data guru. Hubungi admin sekolah.
        @else
            Belum ada semester aktif. Hubungi admin sekolah.
        @endif
    </x-ui.alert>
@else
    @php
        $rooms = $data['rooms'];
        $summary = $data['summary'];
        $stats = $data['stats'];
    @endphp

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-ui.stat label="Kelas diampu" :value="$stats['classes']" icon="school" />
        <x-ui.stat label="Mata pelajaran" :value="$stats['rooms']" icon="book-open" :href="route('lms.teaching.index')" />
        <x-ui.stat label="Tugas aktif" :value="$stats['open_tasks']" icon="clipboard-list" tone="warning" />
        <x-ui.stat label="Sesi mengajar hari ini" :value="$stats['today']" icon="calendar-days" tone="success" />
    </div>

    <div class="mt-4 grid grid-cols-12 gap-4">
        <div class="col-span-12 lg:col-span-7">
            @include('pages.dashboard.schedule', ['isStudent' => false])
        </div>

        <div class="col-span-12 space-y-4 lg:col-span-5">
            <x-ui.card title="Tugas yang sedang berjalan" subtitle="Diurutkan dari tenggat terdekat" flush>
                @forelse ($data['openTasks'] as $item)
                    @php
                        $pct = $item['total'] > 0 ? min(100, (int) round($item['task']->submissions_count / $item['total'] * 100)) : 0;
                    @endphp
                    <a href="{{ route('lms.tasks.show', $item['task']) }}" class="block border-b border-line px-5 py-3.5 last:border-b-0 hover:bg-surface-muted/60">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-fg">{{ $item['task']->title }}</p>
                                <p class="text-xs text-fg-muted">{{ $item['room']->subject->name }} ({{ $item['classroom'] }})</p>
                            </div>
                            <span class="shrink-0 text-xs text-fg-muted">{{ $item['task']->due_at->locale('id')->isoFormat('D MMM, HH.mm') }}</span>
                        </div>
                        <div class="mt-2.5 flex items-center gap-3">
                            <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-surface-muted">
                                <div class="h-full rounded-full bg-primary" style="width: {{ $pct }}%"></div>
                            </div>
                            <span class="shrink-0 text-xs text-fg-soft">{{ $item['task']->submissions_count }} / {{ $item['total'] }}</span>
                        </div>
                    </a>
                @empty
                    <p class="px-5 py-10 text-center text-sm text-fg-muted">Tidak ada tugas aktif saat ini.</p>
                @endforelse
            </x-ui.card>

            @if ($data['homeroom']->isNotEmpty())
                <x-ui.card title="Wali kelas" flush>
                    @foreach ($data['homeroom'] as $class)
                        <div class="flex items-center gap-3 border-b border-line px-5 py-3.5">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary dark:text-primary-light">
                                <x-lucide-school class="h-5 w-5" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-fg">{{ \App\Support\ClassroomName::of($class) }}</p>
                                <p class="truncate text-xs text-fg-muted">{{ $class->major->name }}</p>
                            </div>
                            <x-ui.badge variant="primary" size="sm">{{ $class->class_enrollments_count }} siswa</x-ui.badge>
                        </div>
                    @endforeach
                    <div class="flex flex-wrap gap-2 px-5 py-3">
                        @can('academic.report-card.view')
                            <x-ui.button :href="route('reports.index')" variant="outline" size="sm">Rapor Kelas</x-ui.button>
                        @endcan
                        @can('academic.attendance.view')
                            <x-ui.button :href="route('attendances.index')" variant="outline" size="sm">Absensi</x-ui.button>
                        @endcan
                    </div>
                </x-ui.card>
            @endif
        </div>
    </div>

    <x-ui.card title="Ruang mengajar" subtitle="Mata pelajaran dan kelas yang kamu ampu" flush class="mt-4">
        @forelse ($rooms as $room)
            @php $stat = $summary[$room->id] ?? ['materials' => 0, 'tasks' => 0, 'open' => 0, 'drafts' => 0]; @endphp
            <a href="{{ route('lms.rooms.show', $room) }}" class="flex items-center gap-4 border-b border-line px-5 py-3.5 last:border-b-0 hover:bg-surface-muted/60">
                <span class="flex h-11 w-16 shrink-0 items-center justify-center rounded-lg bg-primary/10 px-1 text-center text-[11px] font-semibold leading-tight text-primary dark:text-primary-light">
                    {{ \App\Support\ClassroomName::of($room->classroom) }}
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium text-fg">{{ $room->subject->name }}</p>
                    <p class="text-xs text-fg-muted">{{ $stat['materials'] }} materi, {{ $stat['tasks'] }} tugas</p>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    @if ($stat['open'] > 0)
                        <x-ui.badge variant="primary" size="sm" dot>{{ $stat['open'] }} tugas aktif</x-ui.badge>
                    @endif
                    @if ($stat['drafts'] > 0)
                        <x-ui.badge variant="neutral" size="sm">{{ $stat['drafts'] }} draf</x-ui.badge>
                    @endif
                </div>
                <x-lucide-chevron-right class="h-4 w-4 shrink-0 text-fg-muted" />
            </a>
        @empty
            <p class="px-5 py-10 text-center text-sm text-fg-muted">Kamu belum punya penugasan mengajar pada semester aktif.</p>
        @endforelse
    </x-ui.card>
@endif
