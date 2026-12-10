<x-layout.main title="Jadwal Pelajaran">
    <header class="mb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-semibold text-gray-800 dark:text-gray-200">Jadwal Pelajaran</h1>
        </div>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">

    <x-ui.card title="Data Jadwal Pelajaran">
        <form method="GET" action="{{ route('schedules.index') }}" class="mb-4 flex flex-wrap items-end gap-2">
            @if (request('search'))
                <input type="hidden" name="search" value="{{ request('search') }}">
            @endif
            @if (request('per_page'))
                <input type="hidden" name="per_page" value="{{ request('per_page') }}">
            @endif
            <div class="w-full sm:w-52">
                <x-ui.select name="semester_id" id="filter_semester_id" label="Semester">
                    <x-ui.option value="" :selected="empty($selectedSemesterId)">Semua Semester</x-ui.option>
                    @foreach ($semesters as $semester)
                        <x-ui.option value="{{ $semester->id }}" :selected="$selectedSemesterId == $semester->id">
                            {{ $semester->academic_year->name ?? '-' }} - {{ ucfirst($semester->type) }}
                        </x-ui.option>
                    @endforeach
                </x-ui.select>
            </div>
            <div class="w-full sm:w-52">
                <x-ui.select name="major_id" id="filter_major_id" label="Jurusan" placeholder="Semua Jurusan">
                    <x-ui.option value="" :selected="empty($selectedMajorId)">Semua Jurusan</x-ui.option>
                    @foreach ($majors as $major)
                        <x-ui.option value="{{ $major->id }}" :selected="$selectedMajorId == $major->id">
                            {{ $major->name }} ({{ $major->abbrevation }})
                        </x-ui.option>
                    @endforeach
                </x-ui.select>
            </div>
            <div class="flex items-center gap-2">
                <x-ui.button type="submit" variant="primary">Filter</x-ui.button>
                <x-ui.button href="{{ route('schedules.index') }}" variant="outline">Reset</x-ui.button>
            </div>
        </form>

        <x-ui.datatable
            :headers="['No', 'Kelas', 'Wali Kelas', 'Total Mapel', 'Sudah Terjadwal', 'Belum Terjadwal', 'Progres JP', 'Aksi']"
            :search-url="route('schedules.index')"
            :query-params="['semester_id' => $selectedSemesterId ?? '', 'major_id' => $selectedMajorId]"
            search-placeholder="Cari tingkat, rombel, atau jurusan..."
            :paginator="$classrooms"
            empty-message="Belum ada data jadwal pelajaran."
        >
                    @forelse ($classrooms as $index => $classroom)
                        <tr class="text-center">
                            <td class="px-4 py-3">{{ $classrooms->firstItem() + $index }}</td>
                            <td class="px-4 py-3 font-semibold text-gray-900 dark:text-gray-100">
                                {{ $classroom->grade_level }} {{ $classroom->major->abbrevation ?? '' }} {{ $classroom->class_number }}
                            </td>
                            <td class="px-4 py-3">
                                {{ $classroom->teacher->name ?? '-' }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                <x-ui.badge variant="neutral">
                                    {{ $classroom->total_subjects }} Mapel
                                </x-ui.badge>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <x-ui.badge variant="success">
                                    {{ $classroom->completed_subjects }} Mapel
                                </x-ui.badge>
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($classroom->uncompleted_subjects > 0)
                                    <x-ui.badge variant="warning">
                                        {{ $classroom->uncompleted_subjects }} Mapel
                                    </x-ui.badge>
                                @else
                                    <x-ui.badge variant="neutral">
                                        0 Mapel
                                    </x-ui.badge>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="text-xs font-medium {{ $classroom->remaining_jp === 0 && $classroom->total_jp > 0 ? 'text-green-600 dark:text-green-400' : 'text-gray-700 dark:text-gray-300' }}">
                                    {{ $classroom->scheduled_jp }} / {{ $classroom->total_jp }} JP
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                @can('academic.schedule.edit')
                                    <x-ui.button
                                        href="{{ route('schedules.manage', ['classroom' => $classroom->id, 'semester_id' => $selectedSemesterId]) }}"
                                        variant="primary"
                                        size="sm"
                                    >
                                        Edit Jadwal
                                    </x-ui.button>
                                @else
                                    <x-ui.button
                                        href="{{ route('schedules.manage', ['classroom' => $classroom->id, 'semester_id' => $selectedSemesterId]) }}"
                                        variant="outline"
                                        size="sm"
                                    >
                                        Lihat Jadwal
                                    </x-ui.button>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="p-6 text-center text-gray-500 dark:text-gray-400">
                                Tidak ada data kelas yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
        </x-ui.datatable>
    </x-ui.card>
</x-layout.main>
