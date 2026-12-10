@use('App\Support\ClassroomName')

<x-layout.main title="Penugasan Mengajar">
    <x-ui.page-header title="Penugasan Mengajar" subtitle="Tentukan mata pelajaran, guru pengampu, dan target JP tiap kelas. Penugasan juga menjadi ruang pembelajaran LMS." />

    <x-ui.filter-bar :action="route('teaching-assignments.index')">
        <div class="w-full sm:w-56">
            <x-ui.select name="semester_id" label="Semester" onchange="this.form.submit()">
                @foreach ($semesters as $semester)
                    <x-ui.option value="{{ $semester->id }}" :selected="$selectedSemesterId == $semester->id">
                        {{ $semester->academic_year->name ?? '-' }} - {{ ucfirst($semester->type) }}
                    </x-ui.option>
                @endforeach
            </x-ui.select>
        </div>
        <div class="w-full sm:w-52">
            <x-ui.select name="major_id" label="Jurusan" onchange="this.form.submit()">
                <x-ui.option value="">Semua jurusan</x-ui.option>
                @foreach ($majors as $major)
                    <x-ui.option value="{{ $major->id }}" :selected="$selectedMajorId == $major->id">{{ $major->abbrevation }} - {{ $major->name }}</x-ui.option>
                @endforeach
            </x-ui.select>
        </div>
        <div class="w-full sm:w-44">
            <x-ui.select name="status" label="Status" onchange="this.form.submit()">
                <x-ui.option value="">Semua status</x-ui.option>
                <x-ui.option value="assigned" :selected="$selectedStatus === 'assigned'">Sudah diatur</x-ui.option>
                <x-ui.option value="unassigned" :selected="$selectedStatus === 'unassigned'">Belum diatur</x-ui.option>
            </x-ui.select>
        </div>
        <div class="w-full sm:w-56">
            <x-ui.input name="search" label="Cari" icon="search" placeholder="Kelas atau wali kelas..." value="{{ request('search') }}" />
        </div>
    </x-ui.filter-bar>

    <x-ui.table
        :headers="['No', ['label' => 'Kelas', 'align' => 'left'], ['label' => 'Wali Kelas', 'align' => 'left'], ['label' => 'Mata Pelajaran', 'align' => 'left'], 'Status', 'Aksi']"
        empty-title="Tidak ada kelas yang sesuai filter"
    >
        @foreach ($classrooms as $index => $classroom)
            @php
                $assignments = $classroom->teaching_assignments;
                $count = $assignments->count();
                $totalJp = $assignments->sum('weekly_jp_target');
            @endphp
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                <td class="whitespace-nowrap font-semibold text-fg">{{ ClassroomName::of($classroom) }}</td>
                <td class="whitespace-nowrap text-fg-soft">{{ $classroom->teacher->name ?? '-' }}</td>
                <td>
                    @if ($count > 0)
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($assignments->take(4) as $item)
                                <x-ui.badge variant="neutral" size="sm">{{ $item->subject->name ?? '-' }}</x-ui.badge>
                            @endforeach
                            @if ($count > 4)
                                <x-ui.badge variant="light" size="sm">+{{ $count - 4 }} lainnya</x-ui.badge>
                            @endif
                        </div>
                    @else
                        <span class="text-xs text-fg-muted">Belum ada mata pelajaran</span>
                    @endif
                </td>
                <td class="whitespace-nowrap text-center">
                    @if ($count > 0)
                        <x-ui.badge variant="success" size="sm" dot>{{ $count }} mapel - {{ $totalJp }} JP</x-ui.badge>
                    @else
                        <x-ui.badge variant="neutral" size="sm">Belum diatur</x-ui.badge>
                    @endif
                </td>
                <td class="whitespace-nowrap text-center">
                    <x-ui.button size="sm" :variant="$count > 0 ? 'outline' : 'primary'"
                                 :href="route('teaching-assignments.manage', ['classroom' => $classroom->id, 'semester_id' => $selectedSemesterId])">
                        Atur mapel
                    </x-ui.button>
                </td>
            </tr>
        @endforeach
    </x-ui.table>
</x-layout.main>