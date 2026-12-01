@use('App\Support\ClassroomName')

<x-layout.main :title="$room->subject->name">
    <header class="mb-3">
        <a href="{{ $backUrl }}" class="text-xs text-primary hover:underline">← Kembali ke daftar ruang</a>
        <h1 class="text-xl font-semibold mt2 text-gray-900 dark:text-white">
            {{ $room->subject->name }} — {{ ClassroomName::of($room->classroom) }}
        </h1>
        <p class="text-sm text-gray-500 mt-1">Pengampu: {{ $room->teacher->name }}</p>
        <hr class="text-gray-200 dark:text-gray-800 my-5">
    </header>

    <x-ui.card title="Materi">
        @if ($canManage)
            <div class="mb-4">
                <x-ui.button :href="route('lms.materials.create', $room)">Tambah Materi</x-ui.button>
            </div>
            <!-- <x-ui.button variant="outline" :href="route('lms.tasks.create', $room)">Tambah Tugas</x-ui.button> -->
        @endif

        @forelse ($materials as $material)
            <a href="{{ route('lms.materials.show', $material) }}"
               class="flex items-center justify-between py-3 border-b border-gray-100 last:border-0 hover:bg-gray-50">
                <div>
                    <p class="text-sm font-medium text-gray-800">{{ $material->title }}</p>
                    <p class="text-xs text-gray-500">
                        {{ $material->attachments_count }} lampiran · {{ $material->created_at->format('d M Y H:i') }}
                    </p>
                </div>
                @if ($material->published_at === null)
                    <x-ui.badge variant="neutral" size="sm">Draf</x-ui.badge>
                @endif
            </a>
        @empty
            <p class="text-sm text-gray-500">Belum ada materi.</p>
        @endforelse
    </x-ui.card>

    <x-ui.card title="Tugas" class="mt-4">
        @if ($canManage)
            <div class="mb-4">
                <x-ui.button :href="route('lms.tasks.create', $room)">Tambah Tugas</x-ui.button>
            </div>
        @endif

        @forelse ($tasks as $task)
            <a href="{{ route('lms.tasks.show', $task) }}"
            class="flex items-center justify-between py-3 border-b border-gray-100 last:border-0 hover:bg-gray-50">
                <div>
                    <p class="text-sm font-medium text-gray-800">{{ $task->title }}</p>
                    <p class="text-xs text-gray-500">
                        {{ $task->questions_count }} soal · Tenggat {{ $task->due_at->format('d M Y H:i') }}
                    </p>
                </div>
                <div class="flex gap-1">
                    @if ($task->published_at === null)
                        <x-ui.badge variant="neutral" size="sm">Draf</x-ui.badge>
                    @elseif ($task->due_at->isPast())
                        <x-ui.badge variant="danger" size="sm">Ditutup</x-ui.badge>
                    @endif
                </div>
            </a>
        @empty
            <p class="text-sm text-gray-500">Belum ada tugas.</p>
        @endforelse
    </x-ui.card>
</x-layout.main>