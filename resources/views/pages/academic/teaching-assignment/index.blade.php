<x-layout.main title="Penugasan Mengajar">
    <header class="mb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-semibold text-gray-800 dark:text-gray-200">Penugasan Mengajar</h1>
        </div>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">

    <x-ui.card title="Data Penugasan Mengajar">
        <form method="GET" action="{{ route('teaching-assignments.index') }}" class="mb-4 flex flex-wrap items-end gap-2">
            @if (request('search'))
                <input type="hidden" name="search" value="{{ request('search') }}">
            @endif
            @if (request('per_page'))
                <input type="hidden" name="per_page" value="{{ request('per_page') }}">
            @endif
            <div class="w-full sm:w-52">
                <x-ui.select name="semester_id" id="filter_semester_id" label="Semester" placeholder="Semua Semester">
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
            <div class="w-full sm:w-48">
                <x-ui.select name="status" id="filter_status" label="Status Penugasan" placeholder="Semua Status">
                    <x-ui.option value="" :selected="empty($selectedStatus)">Semua Status</x-ui.option>
                    <x-ui.option value="assigned" :selected="$selectedStatus === 'assigned'">Sudah Diatur</x-ui.option>
                    <x-ui.option value="unassigned" :selected="$selectedStatus === 'unassigned'">Belum Diatur</x-ui.option>
                </x-ui.select>
            </div>
            <div class="flex items-center gap-2">
                <x-ui.button type="submit" variant="primary">Filter</x-ui.button>
                <x-ui.button href="{{ route('teaching-assignments.index') }}" variant="outline">Reset</x-ui.button>
            </div>
        </form>

        <x-ui.datatable
            :headers="['No', 'Kelas', 'Wali Kelas', 'Mata Pelajaran', 'Status', 'Aksi']"
            :search-url="route('teaching-assignments.index')"
            :query-params="['semester_id' => $selectedSemesterId ?? '', 'major_id' => $selectedMajorId, 'status' => $selectedStatus]"
            search-placeholder="Cari kelas, jurusan, atau wali kelas..."
            :paginator="$classrooms"
            empty-message="Belum ada data penugasan mengajar."
        >
                    @forelse ($classrooms as $index => $classroom)
                        @php
                            $assignments = $classroom->teaching_assignments;
                            $assignmentCount = $assignments->count();
                            $totalJp = $assignments->sum('weekly_jp_target');
                            $isAssigned = $assignmentCount > 0;
                        @endphp
                        <tr class="text-center">
                            <td class="px-4 py-3">{{ $classrooms->firstItem() + $index }}</td>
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
                                            <x-ui.badge variant="neutral">
                                                {{ $item->subject->name ?? '-' }}
                                            </x-ui.badge>
                                        @endforeach
                                        @if ($assignmentCount > 4)
                                            <x-ui.badge variant="primary">
                                                +{{ $assignmentCount - 4 }} lainnya
                                            </x-ui.badge>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-xs text-gray-400 italic">Belum ada mata pelajaran</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                @if ($isAssigned)
                                    <x-ui.badge variant="success">
                                        {{ $assignmentCount }} Mapel ({{ $totalJp }} JP)
                                    </x-ui.badge>
                                @else
                                    <x-ui.badge variant="neutral">
                                        Belum Diatur
                                    </x-ui.badge>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                <x-ui.button
                                    href="{{ route('teaching-assignments.manage', ['classroom' => $classroom->id, 'semester_id' => $selectedSemesterId]) }}"
                                    variant="primary"
                                    size="sm"
                                >
                                    Atur Mapel
                                </x-ui.button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-6 text-center text-gray-500 dark:text-gray-400">
                                Tidak ada kelas yang sesuai dengan filter yang dipilih.
                            </td>
                        </tr>
                    @endforelse
        </x-ui.datatable>
    </x-ui.card>
</x-layout.main>
