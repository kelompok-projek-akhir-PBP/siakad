@use('App\Support\ClassroomName')

<x-layout.main title="Edit Tugas">
    <x-ui.page-header title="Edit tugas"
                      :subtitle="$room->subject->name.' - '.ClassroomName::of($room->classroom)"
                      :back="route('lms.tasks.show', $task)" :back-label="$task->title" />

    @include('pages.lms.tasks._form', [
        'action' => route('lms.tasks.update', $task),
        'task' => $task,
        'locked' => $locked,
        'questionsData' => $questionsData,
    ])
</x-layout.main>