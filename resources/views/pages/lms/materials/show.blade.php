@use('App\Support\ClassroomName')

<x-layout.main :title="$material->title">
    <header class="mb-6">
        <a href="{{ route('lms.rooms.show', $room) }}" class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline dark:text-primary-light">
            <x-lucide-arrow-left class="h-3.5 w-3.5" /> {{ $room->subject->name }} - {{ ClassroomName::of($room->classroom) }}
        </a>

        <div class="mt-3 flex flex-wrap items-start justify-between gap-4">
            <div class="flex min-w-0 items-start gap-4">
                <span class="mt-0.5 flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary dark:text-primary-light">
                    <x-lucide-file-text class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-xl font-semibold tracking-tight text-fg">{{ $material->title }}</h1>
                        @if ($material->published_at === null)
                            <x-ui.badge variant="neutral" size="sm">Draf</x-ui.badge>
                        @endif
                    </div>
                    <div class="mt-2 flex items-center gap-2 text-xs text-fg-muted">
                        <x-ui.avatar :name="$material->creator->name" size="xs" />
                        <span>{{ $material->creator->name }} - {{ ($material->published_at ?? $material->created_at)->locale('id')->isoFormat('D MMM YYYY, HH.mm') }}</span>
                    </div>
                </div>
            </div>

            @if ($canManage)
                <div class="flex flex-wrap items-center gap-2">
                    @if ($material->published_at === null)
                        <form action="{{ route('lms.materials.publish', $material) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <x-ui.button type="submit" variant="success">Terbitkan</x-ui.button>
                        </form>
                    @else
                        <form action="{{ route('lms.materials.unpublish', $material) }}" method="POST"
                              onsubmit="return confirm('Sembunyikan materi ini? Siswa tidak bisa melihatnya sampai diterbitkan lagi.')">
                            @csrf
                            @method('PATCH')
                            <x-ui.button type="submit" variant="outline-secondary">Sembunyikan</x-ui.button>
                        </form>
                    @endif

                    <x-ui.button variant="outline" :href="route('lms.materials.edit', $material)">Edit</x-ui.button>

                    <form action="{{ route('lms.materials.destroy', $material) }}" method="POST"
                          onsubmit="return confirm('Hapus materi ini beserta lampirannya? Tindakan ini tidak bisa dibatalkan.')">
                        @csrf
                        @method('DELETE')
                        <x-ui.button type="submit" variant="danger">Hapus</x-ui.button>
                    </form>
                </div>
            @endif
        </div>
    </header>

    <div class="space-y-4">
        <x-ui.card>
            @if ($material->body)
                <p class="whitespace-pre-line text-[15px] leading-7 text-fg-soft">{{ $material->body }}</p>
            @else
                <p class="text-sm text-fg-muted">Guru tidak menambahkan catatan untuk materi ini. Lihat lampiran di bawah.</p>
            @endif
        </x-ui.card>

        @if ($material->attachments->isNotEmpty())
            <x-ui.card :title="'Lampiran ('.$material->attachments->count().')'">
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ($material->attachments as $attachment)
                        @php
                            $isFile = $attachment->type === 'file';
                            $ext = $isFile ? strtolower(pathinfo((string) $attachment->original_name, PATHINFO_EXTENSION)) : '';
                            $icon = match (true) {
                                ! $isFile => 'link',
                                in_array($ext, ['ppt', 'pptx'], true) => 'presentation',
                                in_array($ext, ['xls', 'xlsx'], true) => 'file-spreadsheet',
                                default => 'file-text',
                            };
                            $size = (int) $attachment->file_size;
                            $sizeLabel = $size >= 1048576 ? number_format($size / 1048576, 1).' MB' : number_format($size / 1024, 0).' KB';
                        @endphp

                        <a href="{{ $isFile ? asset($attachment->file_path) : $attachment->url }}"
                           @if ($isFile) download="{{ $attachment->original_name }}" @else target="_blank" rel="noopener noreferrer" @endif
                           class="flex items-center gap-3 rounded-lg border border-line p-3 transition-colors hover:border-primary/40 hover:bg-surface-muted/60">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-surface-muted text-fg-soft">
                                <x-dynamic-component :component="'lucide-'.$icon" class="h-5 w-5" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-fg">{{ $isFile ? $attachment->original_name : $attachment->url }}</p>
                                <p class="text-xs text-fg-muted">
                                    {{ $isFile ? strtoupper($ext).' - '.$sizeLabel : 'Tautan ke '.parse_url($attachment->url, PHP_URL_HOST) }}
                                </p>
                            </div>
                            <x-dynamic-component :component="$isFile ? 'lucide-download' : 'lucide-external-link'" class="h-4 w-4 shrink-0 text-fg-muted" />
                        </a>
                    @endforeach
                </div>
            </x-ui.card>
        @endif
    </div>
</x-layout.main>