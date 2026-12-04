<x-layout.main title="Penugasan Mengajar">
    <header class="mb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-semibold text-gray-800 dark:text-gray-200">Penugasan Mengajar</h1>
        </div>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">

    <x-ui.card title="Daftar Kelas" class="overflow-visible">
        <form method="GET" action="{{ route('teaching-assignments.index') }}" class="mb-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div>
                <x-ui.select name="semester_id" id="filter_semester_id" label="Semester" placeholder="Semua Semester">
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
                <x-ui.select name="status" id="filter_status" label="Status Penugasan" placeholder="Semua Status">
                    <x-ui.option value="assigned" :selected="$selectedStatus === 'assigned'">Sudah Diatur</x-ui.option>
                    <x-ui.option value="unassigned" :selected="$selectedStatus === 'unassigned'">Belum Diatur</x-ui.option>
                </x-ui.select>
            </div>
            <div>
                <x-ui.input
                    name="search"
                    id="filter_search"
                    label="Cari Kelas / Wali"
                    placeholder="Contoh: 10, RPL, Budi..."
                    value="{{ request('search') }}"
                />
            </div>
            <div class="flex items-center gap-2">
                <x-ui.button type="submit" variant="primary" class="w-full justify-center">Filter</x-ui.button>
                <x-ui.button href="{{ route('teaching-assignments.index') }}" variant="outline" class="w-full justify-center">Reset</x-ui.button>
            </div>
        </form>

        <div class="overflow-x-auto border border-gray-200 dark:border-gray-800 rounded-lg">
            <table class="w-full text-sm text-left text-gray-700 dark:text-gray-300">
                <thead class="text-xs uppercase bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-400">
                    <tr>
                        <th class="px-4 py-3 w-12 text-center">No</th>
                        <th class="px-4 py-3">Kelas</th>
                        <th class="px-4 py-3">Wali Kelas</th>
                        <th class="px-4 py-3">Mata Pelajaran</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-center w-32">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                    @forelse ($classrooms as $index => $classroom)
                        @php
                            $assignments = $classroom->teaching_assignments;
                            $assignmentCount = $assignments->count();
                            $totalJp = $assignments->sum('weekly_jp_target');
                            $isAssigned = $assignmentCount > 0;
                        @endphp
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="px-4 py-3 text-center">{{ $index + 1 }}</td>
                            <td class="px-4 py-3 font-semibold text-gray-900 dark:text-gray-100 whitespace-nowrap">
                                {{ $classroom->grade_level }} {{ $classroom->major->abbrevation ?? '' }} {{ $classroom->class_number }}
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                {{ $classroom->teacher->name ?? '-' }}
                            </td>
                            <td class="px-4 py-3">
                                @if ($isAssigned)
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($assignments->take(4) as $item)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300">
                                                {{ $item->subject->name ?? '-' }}
                                            </span>
                                        @endforeach
                                        @if ($assignmentCount > 4)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs bg-primary/10 text-primary font-medium">
                                                +{{ $assignmentCount - 4 }} lainnya
                                            </span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-xs text-gray-400 italic">Belum ada mata pelajaran</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                @if ($isAssigned)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400">
                                        {{ $assignmentCount }} Mapel ({{ $totalJp }} JP)
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400">
                                        Belum Diatur
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                <x-ui.button
                                    href="{{ route('teaching-assignments.manage', ['classroom' => $classroom->id, 'semester_id' => $selectedSemesterId]) }}"
                                    variant="{{ $isAssigned ? 'outline' : 'primary' }}"
                                    size="sm"
                                >
                                    Atur Mapel
                                </x-ui.button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                                Tidak ada kelas yang sesuai dengan filter yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>
</x-layout.main>
