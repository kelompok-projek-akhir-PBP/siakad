@use('App\Support\ClassroomName')

<x-layout.main :title="$task->title">
    <header class="mb-3">
        <a href="{{ route('lms.rooms.show', $room) }}" class="text-xs text-primary">← {{ $room->subject->name }} — {{ ClassroomName::of($room->classroom) }}</a>
        <h1 class="text-xl font-semibold text-gray-900 dark:text-white mt-2">{{ $task->title }}</h1>
        <p class="text-xs text-gray-500 mt-1">
            Tenggat {{ $task->due_at->format('d M Y H:i') }} · {{ $task->questions_count }} soal
            @if ($task->published_at === null) · <x-ui.badge variant="neutral" size="sm">Draf</x-ui.badge> @endif
        </p>
        <hr class="text-gray-200 dark:text-gray-800 my-5">
    </header>

    <x-ui.card>
        <p class="text-sm text-gray-700">{!! nl2br(e($task->description)) !!}</p>
    </x-ui.card>
</x-layout.main>