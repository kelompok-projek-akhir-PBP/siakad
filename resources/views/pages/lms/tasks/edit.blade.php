@use('App\Support\ClassroomName')

<x-layout.main title="Edit Tugas">
    <header class="mb-3">
        <a href="{{ route('lms.tasks.show', $task) }}" class="text-xs text-primary hover:underline">← {{ $task->title }}</a>
        <h1 class="text-xl font-semibold text-gray-900 dark:text-white mt-2">Edit Tugas</h1>
        <p class="text-sm text-gray-500 mt-1">{{ $room->subject->name }} — {{ ClassroomName::of($room->classroom) }}</p>
        <hr class="text-gray-200 dark:text-gray-800 my-5">
    </header>

    @include('pages.lms.tasks._form', [
        'action' => route('lms.tasks.update', $task),
        'task' => $task,
        'locked' => $locked,
        'questionsData' => $questionsData,
    ])
</x-layout.main>