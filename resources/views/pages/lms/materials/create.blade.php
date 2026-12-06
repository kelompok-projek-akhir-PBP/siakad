@use('App\Support\ClassroomName')

<x-layout.main title="Tambah Materi">
    <header class="mb-6">
        <a href="{{ route('lms.rooms.show', $room) }}" class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline dark:text-primary-light">
            <x-lucide-arrow-left class="h-3.5 w-3.5" /> Kembali ke ruang
        </a>
        <h1 class="mt-3 text-xl font-semibold tracking-tight text-fg">Tambah materi</h1>
        <p class="mt-1 text-sm text-fg-muted">{{ $room->subject->name }} - {{ ClassroomName::of($room->classroom) }}</p>
    </header>

    @include('pages.lms.materials._form', [
        'action' => route('lms.materials.store', $room),
        'material' => null,
    ])
</x-layout.main>