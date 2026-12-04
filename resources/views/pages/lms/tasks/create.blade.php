@use('App\Support\ClassroomName')

<x-layout.main title="Tambah Tugas">
    <header class="mb-3">
        <h1 class="text-xl font-semibold text-fg dark:text-white">Tambah Tugas</h1>
        <p class="text-sm text-fg-muted mt-1">{{ $room->subject->name }} — {{ ClassroomName::of($room->classroom) }}</p>
        <hr class="text-gray-200 dark:text-gray-800 my-5">
    </header>

    @include('pages.lms.tasks._form', [
        'action' => route('lms.tasks.store', $room),
        'task' => null,
        'locked' => false,
        'questionsData' => [],
    ])
</x-layout.main>