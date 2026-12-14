@use('App\Support\ClassroomName')

<x-layout.main title="Tambah Materi">
    <header class="mb-6">
        <x-ui.button href="{{ route('lms.rooms.show', $room) }}" variant="outline">
            <x-lucide-arrow-left class="w-4 h-4" />
            Kembali
        </x-ui.button>
        <h1 class="mt-3 text-xl font-semibold tracking-tight text-fg">Tambah materi</h1>
        <p class="mt-1 text-sm text-fg-muted">{{ $room->subject->name }} - {{ ClassroomName::of($room->classroom) }}</p>
    </header>

    @include('pages.lms.materials._form', [
        'action' => route('lms.materials.store', $room),
        'material' => null,
    ])
</x-layout.main>
