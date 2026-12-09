@use('App\Support\ClassroomName')

<x-layout.main title="Edit Materi">
    <header class="mb-6">
        <a href="{{ route('lms.materials.show', $material) }}" class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline dark:text-primary-light">
            <x-lucide-arrow-left class="h-3.5 w-3.5" /> {{ $material->title }}
        </a>
        <h1 class="mt-3 text-xl font-semibold tracking-tight text-fg">Edit materi</h1>
        <p class="mt-1 text-sm text-fg-muted">{{ $room->subject->name }} - {{ ClassroomName::of($room->classroom) }}</p>
    </header>

    @include('pages.lms.materials._form', [
        'action' => route('lms.materials.update', $material),
        'material' => $material,
        'room' => $room,
    ])
</x-layout.main>