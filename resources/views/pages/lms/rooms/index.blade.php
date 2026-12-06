@use('App\Support\ClassroomName')

<x-layout.main :title="$heading">
    <header class="mb-6">
        <h1 class="text-xl font-semibold text-fg">{{ $heading }}</h1>
        <p class="mt-1 text-sm text-fg-muted">{{ $subheading }}</p>
    </header>

    @if ($rooms->isEmpty())
        <x-ui.card>
            <p class="text-sm text-fg-muted">{{ $emptyText }}</p>
        </x-ui.card>
    @else
        <div class="space-y-3">
            @foreach ($rooms as $room)
                @php
                    $stat = $summary[$room->id];
                    $className = ClassroomName::of($room->classroom);
                    $due = $stat['next_due'];
                    $dueLabel = $due?->locale('id')->isoFormat('D MMM, HH.mm');
                @endphp

                <a href="{{ route('lms.rooms.show', $room) }}"
                   class="group flex items-start gap-4 rounded-xl border border-line bg-surface p-4 shadow-xs transition-colors hover:border-primary/40 sm:p-5">

                    {{-- Kiri: foto guru (siswa) atau nama kelas (guru) --}}
                    @if ($mode === 'learning')
                        <x-ui.avatar :name="$room->teacher->name" size="lg" />
                    @else
                        <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-primary/10 px-1 text-center text-xs font-semibold leading-tight text-primary dark:text-primary-light">
                            {{ $className }}
                        </span>
                    @endif

                    <div class="min-w-0 flex-1">
                        <h2 class="text-base font-semibold text-fg group-hover:text-primary dark:group-hover:text-primary-light">
                            {{ $room->subject->name }}
                        </h2>

                        @if ($room->subject->description)
                            <p class="mt-1 line-clamp-2 text-sm text-fg-soft">{{ $room->subject->description }}</p>
                        @else
                            <p class="mt-1 text-sm text-fg-muted">Belum ada deskripsi untuk mata pelajaran ini.</p>
                        @endif

                        <p class="mt-2 text-xs text-fg-muted">
                            @if ($mode === 'learning')
                                Pengampu: {{ $room->teacher->name }} -
                            @endif
                            {{ $stat['materials'] }} materi - {{ $stat['tasks'] }} tugas
                        </p>

                        <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1.5">
                            @if ($mode === 'learning')
                                @if ($stat['pending'] > 0)
                                    <x-ui.badge variant="warning" size="sm" dot>{{ $stat['pending'] }} tugas belum dikerjakan</x-ui.badge>
                                    <span class="text-xs text-fg-muted">Tenggat terdekat {{ $dueLabel }}</span>
                                @else
                                    <span class="text-xs text-fg-muted">Tidak ada tugas yang menunggu</span>
                                @endif
                            @else
                                @if ($stat['open'] > 0)
                                    <x-ui.badge variant="primary" size="sm" dot>{{ $stat['open'] }} tugas aktif</x-ui.badge>
                                    <span class="text-xs text-fg-muted">Tenggat terdekat {{ $dueLabel }}</span>
                                @else
                                    <span class="text-xs text-fg-muted">Tidak ada tugas aktif</span>
                                @endif

                                @if ($stat['drafts'] > 0)
                                    <x-ui.badge variant="neutral" size="sm">{{ $stat['drafts'] }} draf</x-ui.badge>
                                @endif
                            @endif
                        </div>
                    </div>

                    <x-lucide-chevron-right class="mt-1 h-5 w-5 shrink-0 text-fg-muted group-hover:text-primary" />
                </a>
            @endforeach
        </div>
    @endif
</x-layout.main>