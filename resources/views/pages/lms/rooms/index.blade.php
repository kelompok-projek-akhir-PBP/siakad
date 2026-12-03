@use('App\Support\ClassroomName')

<x-layout.main title="Ruang Pembelajaran">
    <header class="mb-3">
        <h1 class="text-xl font-semibold text-gray-900 dark:text-white">Ruang Pembelajaran</h1>
        <hr class="text-gray-200 dark:text-gray-800 my-5">
    </header>

    @if ($rooms->isEmpty())
        <x-ui.card>
            <p class="text-sm text-gray-500">Belum ada ruang pembelajaran pada semester aktif.</p>
        </x-ui.card>
    @else
        <div class="grid grid-cols-12 gap-4">
            @foreach ($rooms as $room)
                <a href="{{ route('lms.rooms.show', $room) }}" class="col-span-12 md:col-span-6 xl:col-span-4">
                    <x-ui.card :hover="true" :title="$room->subject->name" :subtitle="ClassroomName::of($room->classroom)">
                        <p class="text-sm text-gray-600">Pengampu: {{ $room->teacher->name }}</p>
                    </x-ui.card>
                </a>
            @endforeach
        </div>
    @endif
</x-layout.main>