@use('App\Support\ClassroomName')
@use('Illuminate\Support\Str')

<x-layout.main :title="$room->subject->name">
    <header class="mb-6">
        <a href="{{ $backUrl }}" class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline dark:text-primary-light">
            <x-lucide-arrow-left class="h-3.5 w-3.5" /> Kembali ke daftar ruang
        </a>

        <div class="mt-3 flex flex-wrap items-start justify-between gap-4">
            <div class="flex min-w-0 items-start gap-4">
                <x-ui.avatar :name="$room->teacher->name" size="lg" />
                <div class="min-w-0">
                    <h1 class="text-xl font-semibold tracking-tight text-fg">{{ $room->subject->name }}</h1>
                    <p class="mt-0.5 text-sm text-fg-muted">
                        {{ ClassroomName::of($room->classroom) }} - Pengampu: {{ $room->teacher->name }}
                    </p>
                    @if ($room->subject->description)
                        <p class="mt-2 max-w-2xl text-sm text-fg-soft">{{ $room->subject->description }}</p>
                    @endif
                </div>
            </div>

            @if ($canManage)
                <div class="flex gap-2">
                    <x-ui.button variant="outline" :href="route('lms.materials.create', $room)">Tambah Materi</x-ui.button>
                    <x-ui.button :href="route('lms.tasks.create', $room)">Tambah Tugas</x-ui.button>
                </div>
            @endif
        </div>
    </header>

    <x-ui.card flush>
        @forelse ($feed as $item)
            @php
                $isTask = $item['type'] === 'task';
                $model = $item['model'];
                $isDraft = $model->published_at === null;
                $url = $isTask ? route('lms.tasks.show', $model) : route('lms.materials.show', $model);
                $excerpt = Str::limit(trim(strip_tags((string) ($isTask ? $model->description : $model->body))), 120);
                $submission = $item['submission'];
                $pastDue = $isTask && $model->due_at->isPast();
            @endphp

            <a href="{{ $url }}" class="flex items-start gap-4 border-b border-line px-5 py-4 last:border-b-0 hover:bg-surface-muted/60">
                <span class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-full {{ $isTask ? 'bg-amber-500/15 text-amber-600 dark:text-amber-400' : 'bg-primary/10 text-primary dark:text-primary-light' }}">
                    @if ($isTask)
                        <x-lucide-clipboard-list class="h-5 w-5" />
                    @else
                        <x-lucide-file-text class="h-5 w-5" />
                    @endif
                </span>

                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="text-sm font-semibold text-fg">{{ $model->title }}</p>
                        @if ($isDraft)
                            <x-ui.badge variant="neutral" size="sm">Draf</x-ui.badge>
                        @endif
                    </div>

                    <p class="mt-0.5 text-xs text-fg-muted">
                        {{ $isTask ? 'Tugas' : 'Materi' }} - {{ $item['at']->locale('id')->isoFormat('D MMM YYYY, HH.mm') }}
                        @if ($isTask)
                            - {{ $model->questions_count }} soal
                        @elseif ($model->attachments_count > 0)
                            - {{ $model->attachments_count }} lampiran
                        @endif
                    </p>

                    @if ($excerpt !== '')
                        <p class="mt-1 line-clamp-1 text-sm text-fg-soft">{{ $excerpt }}</p>
                    @endif

                    @if ($isTask)
                        <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                            <span class="text-fg-soft">Tenggat {{ $model->due_at->locale('id')->isoFormat('D MMM YYYY, HH.mm') }}</span>

                            @if ($isStudent)
                                @if ($submission)
                                    <x-ui.badge variant="success" size="sm" dot>Dikumpulkan, nilai {{ (float) $submission->score }}</x-ui.badge>
                                @elseif ($pastDue)
                                    <x-ui.badge variant="danger" size="sm" dot>Tidak mengumpulkan</x-ui.badge>
                                @else
                                    <x-ui.badge variant="warning" size="sm" dot>Belum dikerjakan</x-ui.badge>
                                @endif
                            @elseif (! $isDraft)
                                @if ($pastDue)
                                    <x-ui.badge variant="neutral" size="sm">Ditutup</x-ui.badge>
                                @endif
                                <span class="text-fg-muted">{{ $model->submissions_count }} sudah mengumpulkan</span>
                            @endif
                        </div>
                    @endif
                </div>

                <x-lucide-chevron-right class="mt-2 h-5 w-5 shrink-0 text-fg-muted" />
            </a>
        @empty
            <div class="px-5 py-14 text-center">
                <p class="text-sm font-medium text-fg">Belum ada materi atau tugas di ruang ini.</p>
                <p class="mt-1 text-xs text-fg-muted">
                    {{ $canManage ? 'Mulai dengan menambah materi atau tugas.' : 'Nanti akan muncul di sini saat guru membagikannya.' }}
                </p>
            </div>
        @endforelse
    </x-ui.card>
</x-layout.main>