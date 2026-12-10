<x-layout.main title="Absensi">
    <header class="mb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-semibold text-gray-800 dark:text-gray-200">Absensi Siswa</h1>
        </div>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">

    <x-ui.card title="Absensi">
        <form method="GET" action="{{ route('attendances.index') }}" class="mb-4 flex flex-wrap items-center gap-2">
            @if (request('search'))
                <input type="hidden" name="search" value="{{ request('search') }}">
            @endif
            @if (request('per_page'))
                <input type="hidden" name="per_page" value="{{ request('per_page') }}">
            @endif
            <div class="w-full sm:w-48">
                <x-ui.input
                    type="date"
                    name="date"
                    value="{{ $date }}"
                    aria-label="Tanggal absensi"
                />
            </div>
            <div class="w-full sm:w-52">
                <x-ui.select name="classroom_id" id="filter_classroom_id" placeholder="Semua Kelas">
                    <x-ui.option value="" :selected="empty($classroomId)">Semua Kelas</x-ui.option>
                    @foreach ($classrooms as $classroom)
                        <x-ui.option value="{{ $classroom->id }}" :selected="(string) $classroomId === (string) $classroom->id">
                            {{ $classroom->grade_level }} {{ $classroom->major?->abbrevation ?? $classroom->major?->code ?? '' }} {{ $classroom->class_number }}
                        </x-ui.option>
                    @endforeach
                </x-ui.select>
            </div>
            <div class="flex items-center gap-2">
                <x-ui.button type="submit" variant="primary">Filter</x-ui.button>
                @if (request()->has('date') || request('classroom_id'))
                    <x-ui.button href="{{ route('attendances.index') }}" variant="outline">Reset</x-ui.button>
                @endif
            </div>
        </form>

        <x-ui.datatable
            :headers="['No', 'Jam', 'Mata Pelajaran', 'Kelas', 'Guru', 'Status', 'Aksi']"
            :search-url="route('attendances.index')"
            :query-params="['date' => $date, 'classroom_id' => $classroomId]"
            search-placeholder="Cari mata pelajaran, kelas, atau guru..."
            :paginator="$schedules"
            empty-message="Belum ada data jadwal untuk absensi."
        >
            @forelse ($schedules as $index => $schedule)
                @php
                    $session = $sessions->get($schedule->id);
                    $assignment = $schedule->teaching_assignment;
                    $classroom = $assignment?->classroom;
                    $counts = $session ? $session->records->countBy('status') : collect();
                @endphp
                <tr class="text-center">
                    <td class="px-4 py-3 text-gray-500 dark:text-gray-400">
                        {{ $schedules->firstItem() + $index }}
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap text-gray-700 dark:text-gray-300">
                        {{ $schedule->start_slot?->start_time ? substr($schedule->start_slot->start_time, 0, 5) : '-' }} - {{ $schedule->end_slot?->end_time ? substr($schedule->end_slot->end_time, 0, 5) : '-' }}
                    </td>
                    <td class="px-4 py-3 font-semibold text-gray-800 dark:text-gray-100">
                        {{ $assignment?->subject?->name ?? '-' }}
                    </td>
                    <td class="px-4 py-3 text-gray-700 dark:text-gray-300">
                        {{ $classroom?->grade_level }} {{ $classroom?->major?->abbrevation ?? $classroom?->major?->code ?? '' }} {{ $classroom?->class_number }}
                    </td>
                    <td class="px-4 py-3 text-gray-700 dark:text-gray-300">
                        {{ $assignment?->teacher?->name ?? '-' }}
                    </td>
                    <td class="px-4 py-3 text-center">
                        @if ($session)
                            <div class="flex flex-col items-center gap-1">
                                <x-ui.badge :variant="$session->records->isNotEmpty() ? 'success' : 'warning'">
                                    {{ $session->records->isNotEmpty() ? 'Sudah Diabsen' : 'Belum Disimpan' }}
                                </x-ui.badge>
                                @if ($session->records->isNotEmpty())
                                    <span class="text-xs text-gray-500 dark:text-gray-400">
                                        H:{{ $counts->get('hadir', 0) }} S:{{ $counts->get('sakit', 0) }} I:{{ $counts->get('izin', 0) }} A:{{ $counts->get('alpa', 0) }}
                                    </span>
                                @endif
                            </div>
                        @else
                            <x-ui.badge variant="secondary">Belum Diabsen</x-ui.badge>
                        @endif
                    </td>
                    <td class="px-3">
                        @if ($session)
                            <x-ui.button :href="route('attendances.show', $session)" variant="outline" size="sm">Lihat Absensi</x-ui.button>
                        @elseif (auth()->user()->can('academic.attendance.manage'))
                            <form method="POST" action="{{ route('attendances.open') }}" class="inline">
                                @csrf
                                <input type="hidden" name="schedule_id" value="{{ $schedule->id }}" />
                                <input type="hidden" name="session_date" value="{{ $date }}" />
                                <x-ui.button type="submit" variant="primary" size="sm">Isi Absensi</x-ui.button>
                            </form>
                        @else
                            <span class="text-xs text-gray-400">-</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="p-6 text-center text-gray-500 dark:text-gray-400">
                        Tidak ada jadwal pelajaran untuk tanggal yang dipilih.
                    </td>
                </tr>
            @endforelse
        </x-ui.datatable>
    </x-ui.card>
</x-layout.main>
