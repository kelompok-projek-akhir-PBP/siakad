@use('App\Support\ClassroomName')

<x-layout.main title="Tambah Tugas">
    <x-ui.page-header title="Tambah tugas"
                      :subtitle="$room->subject->name.' - '.ClassroomName::of($room->classroom)"
                      :back="route('lms.rooms.show', $room)" back-label="Kembali ke ruang" />

    @include('pages.lms.tasks._form', [
        'action' => route('lms.tasks.store', $room),
        'task' => null,
        'locked' => false,
        'questionsData' => [],
    ])
</x-layout.main>