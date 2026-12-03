@use('App\Support\ClassroomName')

<x-layout.main :title="$heading">
    <header class="mb-3">
        <h1 class="text-xl font-semibold text-gray-900 dark:text-white">{{ $heading }}</h1>
        <p class="text-sm text-gray-500 mt-1">{{ $subheading }}</p>
        <hr class="text-gray-200 dark:text-gray-800 my-5">
    </header>

    @if ($rooms->isEmpty())
        <x-ui.card>
            <p class="text-sm text-gray-500">{{ $emptyText }}</p>
        </x-ui.card>
    @else
        <div class="grid grid-cols-12 gap-4">
            @foreach ($rooms as $room)
                <a href="{{ route('lms.rooms.show', $room) }}" class="col-span-12 md:col-span-6 xl:col-span-4">
                    @if ($mode === 'teaching')
                        <x-ui.card :hover="true" :title="ClassroomName::of($room->classroom)" :subtitle="$room->subject->name">
                            <p class="text-sm text-gray-600">Kelola materi dan tugas</p>
                        </x-ui.card>
                    @else
                        <x-ui.card :hover="true" :title="$room->subject->name" :subtitle="ClassroomName::of($room->classroom)">
                            <p class="text-sm text-gray-600">Pengampu: {{ $room->teacher->name }}</p>
                        </x-ui.card>
                    @endif
                </a>
            @endforeach
        </div>
    @endif
</x-layout.main>