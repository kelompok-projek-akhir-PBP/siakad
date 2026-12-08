<x-layout.main title="Jadwal Pelajaran">
    <header class="mb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-semibold text-gray-800 dark:text-gray-200">Jadwal Pelajaran</h1>
        </div>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">

    <x-ui.card title="Daftar Kelas" class="overflow-visible">
        <form method="GET" action="{{ route('schedules.index') }}" class="mb-5 grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
            <div>
                <x-ui.select name="semester_id" id="filter_semester_id" label="Semester">
                    @foreach ($semesters as $semester)
                        <x-ui.option value="{{ $semester->id }}" :selected="$selectedSemesterId == $semester->id">
                            {{ $semester->academic_year->name ?? '-' }} - {{ ucfirst($semester->type) }}
                        </x-ui.option>
                    @endforeach
                </x-ui.select>
            </div>
            <div>
                <x-ui.select name="major_id" id="filter_major_id" label="Jurusan" placeholder="Semua Jurusan">
                    @foreach ($majors as $major)
                        <x-ui.option value="{{ $major->id }}" :selected="$selectedMajorId == $major->id">
                            {{ $major->name }} ({{ $major->abbrevation }})
                        </x-ui.option>
                    @endforeach
                </x-ui.select>
            </div>
            <div>
                <x-ui.input
                    name="search"
                    id="filter_search"
                    label="Cari Nama Kelas"
                    placeholder="Contoh: 10, RPL, 1..."
                    value="{{ request('search') }}"
                />
            </div>
            <div class="flex items-center gap-2">
                <x-ui.button type="submit" variant="primary" class="w-full justify-center">Filter</x-ui.button>
                <x-ui.button href="{{ route('schedules.index') }}" variant="outline" class="w-full justify-center">Reset</x-ui.button>
            </div>
        </form>

        <div class="overflow-x-auto border border-gray-200 dark:border-gray-800 rounded-lg">
            <table class="w-full text-sm text-left text-gray-700 dark:text-gray-300">
                <thead class="text-xs uppercase bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-400">
                    <tr>
                        <th class="px-4 py-3 w-12 text-center">No</th>
                        <th class="px-4 py-3">Kelas</th>
                        <th class="px-4 py-3">Wali Kelas</th>
                        <th class="px-4 py-3 text-center">Total Mapel</th>
                        <th class="px-4 py-3 text-center">Sudah Terjadwal</th>
                        <th class="px-4 py-3 text-center">Belum Terjadwal</th>
                        <th class="px-4 py-3 text-center">Progress JP</th>
                        <th class="px-4 py-3 text-center w-32">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                    @forelse ($classrooms as $index => $classroom)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="px-4 py-3 text-center">{{ $index + 1 }}</td>
                            <td class="px-4 py-3 font-semibold text-gray-900 dark:text-gray-100">
                                {{ $classroom->grade_level }} {{ $classroom->major->abbrevation ?? '' }} {{ $classroom->class_number }}
                            </td>
                            <td class="px-4 py-3">
                                {{ $classroom->teacher->name ?? '-' }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                    {{ $classroom->total_subjects }} Mapel
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400">
                                    {{ $classroom->completed_subjects }} Mapel
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($classroom->uncompleted_subjects > 0)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-400">
                                        {{ $classroom->uncompleted_subjects }} Mapel
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                                        0 Mapel
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="text-xs font-medium {{ $classroom->remaining_jp === 0 && $classroom->total_jp > 0 ? 'text-green-600 dark:text-green-400' : 'text-gray-700 dark:text-gray-300' }}">
                                    {{ $classroom->scheduled_jp }} / {{ $classroom->total_jp }} JP
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <x-ui.button
                                    href="{{ route('schedules.manage', ['classroom' => $classroom->id, 'semester_id' => $selectedSemesterId]) }}"
                                    variant="primary"
                                    size="sm"
                                >
                                    Edit Jadwal
                                </x-ui.button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-gray-500">
                                Tidak ada data kelas yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>
</x-layout.main>
