@use('App\Support\ClassroomName')

<x-layout.main :title="$material->title">
    <header class="mb-3">
        <a href="{{ route('lms.rooms.show', $room) }}" class="text-xs text-primary">← {{ $room->subject->name }} — {{ ClassroomName::of($room->classroom) }}</a>
        <h1 class="text-xl font-semibold text-gray-900 dark:text-white mt-2">{{ $material->title }}</h1>
        <p class="text-xs text-gray-500 mt-1">
            Oleh {{ $material->creator->name }} · {{ $material->created_at->format('d M Y H:i') }}
            @if ($material->published_at === null)
                · <x-ui.badge variant="neutral" size="sm">Draf</x-ui.badge>
            @endif
        </p>
        <hr class="text-gray-200 dark:text-gray-800 my-5">
    </header>

    @if ($canManage)
        <div class="flex flex-wrap items-center gap-2 mb-4">
            @if ($material->published_at === null)
                <form action="{{ route('lms.materials.publish', $material) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <x-ui.button type="submit" variant="success">Terbitkan</x-ui.button>
                </form>
            @else
                <form action="{{ route('lms.materials.unpublish', $material) }}" method="POST"
                    onsubmit="return confirm('Sembunyikan materi ini? Siswa tidak dapat melihatnya sampai diterbitkan kembali.')">
                    @csrf
                    @method('PATCH')
                    <x-ui.button type="submit" variant="outline-secondary">Sembunyikan (Simpan ke Draf)</x-ui.button>
                </form>
            @endif

            <x-ui.button variant="outline" :href="route('lms.materials.edit', $material)">Edit</x-ui.button>

            <form action="{{ route('lms.materials.destroy', $material) }}" method="POST"
                onsubmit="return confirm('Hapus materi ini beserta lampirannya? Tindakan ini tidak dapat dibatalkan.')">
                @csrf
                @method('DELETE')
                <x-ui.button type="submit" variant="danger">Hapus</x-ui.button>
            </form>
        </div>
    @endif

    <x-ui.card>
        @if ($material->body)
            <div class="text-sm text-gray-700 leading-relaxed mb-4">{!! nl2br(e($material->body)) !!}</div>
        @endif

        @if ($material->attachments->isNotEmpty())
            <h3 class="text-xs font-semibold uppercase tracking-wider text-gray-500 mb-2">Lampiran</h3>
            <ul class="space-y-1">
                @foreach ($material->attachments as $attachment)
                    <li class="text-sm">
                        @if ($attachment->type === 'file')
                            <a class="text-primary hover:underline" href="{{ asset($attachment->file_path) }}" download="{{ $attachment->original_name }}">
                                {{ $attachment->original_name }}
                            </a>
                            <span class="text-xs text-gray-400">({{ number_format($attachment->file_size / 1024, 0) }} KB)</span>
                        @else
                            <a class="text-primary hover:underline" href="{{ $attachment->url }}" target="_blank" rel="noopener noreferrer">
                                {{ $attachment->url }}
                            </a>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>
</x-layout.main>