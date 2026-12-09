<x-layout.main title="Absensi">
    <header class="mb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-semibold text-gray-800 dark:text-gray-200">Absensi Siswa</h1>
        </div>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">

    <x-ui.card title="Absensi">
        <form method="GET" action="{{ route('attendances.index') }}" class="mb-4 flex flex-wrap items-center gap-2">
            <div class="w-full sm:w-48">
                <input
                    type="date"
                    name="date"
                    value="{{ $date }}"
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 py-2 text-sm text-gray-800 dark:text-gray-200 focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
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

        <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-800">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                <thead class="bg-gray-50 dark:bg-gray-900/50 text-gray-600 dark:text-gray-300">
                    <tr>
                        <th class="px-4 py-3 text-center font-semibold">No</th>
                        <th class="px-4 py-3 text-left font-semibold">Jam</th>
                        <th class="px-4 py-3 text-left font-semibold">Mata Pelajaran</th>
                        <th class="px-4 py-3 text-left font-semibold">Kelas</th>
                        <th class="px-4 py-3 text-left font-semibold">Guru</th>
                        <th class="px-4 py-3 text-center font-semibold">Status</th>
                        <th class="px-4 py-3 text-center font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-800 bg-white dark:bg-gray-900/20">
                    @forelse ($schedules as $index => $schedule)
                        @php
                            $session = $sessions->get($schedule->id);
                            $assignment = $schedule->teaching_assignment;
                            $classroom = $assignment?->classroom;
                            $counts = $session ? $session->records->countBy('status') : collect();
                        @endphp
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/40">
                            <td class="px-4 py-3 text-center text-gray-500 dark:text-gray-400">
                                {{ $index + 1 }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-gray-700 dark:text-gray-300">
                                {{ $schedule->start_slot?->start_time ?? '-' }} - {{ $schedule->end_slot?->end_time ?? '-' }}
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
                                        <x-ui.badge variant="success">Sudah Dibuka</x-ui.badge>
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
                            <td class="px-4 py-3 text-center">
                                <form method="POST" action="{{ route('attendances.open') }}" class="inline">
                                    @csrf
                                    <input type="hidden" name="schedule_id" value="{{ $schedule->id }}" />
                                    <input type="hidden" name="session_date" value="{{ $date }}" />
                                    <x-ui.button type="submit" variant="primary" size="sm">
                                        {{ $session ? 'Edit Absensi' : 'Isi Absensi' }}
                                    </x-ui.button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-6 text-center text-gray-500 dark:text-gray-400">
                                Tidak ada jadwal pelajaran untuk tanggal yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>
</x-layout.main>
