@use('App\Support\ClassroomName')

<x-layout.main title="Jadwal Pelajaran">
    <x-ui.page-header title="Jadwal Pelajaran" subtitle="Pilih kelas untuk menyusun jadwal mingguan. Sistem menolak jadwal yang bentrok." />

    <x-ui.filter-bar :action="route('schedules.index')">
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
        <div class="w-full sm:w-56">
            <x-ui.input name="search" label="Cari" icon="search" placeholder="Nama kelas..." value="{{ request('search') }}" />
        </div>
    </x-ui.filter-bar>

    <x-ui.table
        :headers="['No', ['label' => 'Kelas', 'align' => 'left'], ['label' => 'Wali Kelas', 'align' => 'left'], 'Mapel Terjadwal', ['label' => 'Progres JP', 'width' => '220px'], 'Aksi']"
        empty-title="Tidak ada kelas yang sesuai filter"
    >
        @foreach ($classrooms as $index => $classroom)
            @php
                $percent = $classroom->total_jp > 0 ? min(100, (int) round($classroom->scheduled_jp / $classroom->total_jp * 100)) : 0;
                $complete = $classroom->total_jp > 0 && $classroom->remaining_jp === 0;
            @endphp
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                <td class="whitespace-nowrap font-semibold text-fg">{{ ClassroomName::of($classroom) }}</td>
                <td class="whitespace-nowrap text-fg-soft">{{ $classroom->teacher->name ?? '-' }}</td>
                <td class="whitespace-nowrap text-center">
                    <span class="text-fg">{{ $classroom->completed_subjects }}</span>
                    <span class="text-fg-muted">/ {{ $classroom->total_subjects }}</span>
                    @if ($classroom->uncompleted_subjects > 0)
                        <x-ui.badge variant="warning" size="sm" class="ml-1">{{ $classroom->uncompleted_subjects }} belum</x-ui.badge>
                    @endif
                </td>
                <td>
                    <div class="flex items-center gap-3">
                        <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-surface-muted">
                            <div class="h-full rounded-full {{ $complete ? 'bg-emerald-500' : 'bg-primary' }}" style="width: {{ $percent }}%"></div>
                        </div>
                        <span class="whitespace-nowrap text-xs font-medium {{ $complete ? 'text-emerald-600 dark:text-emerald-400' : 'text-fg-soft' }}">
                            {{ $classroom->scheduled_jp }}/{{ $classroom->total_jp }} JP
                        </span>
                    </div>
                </td>
                <td class="whitespace-nowrap text-center">
                    <x-ui.button size="sm" :variant="$complete ? 'outline' : 'primary'"
                                 :href="route('schedules.manage', ['classroom' => $classroom->id, 'semester_id' => $selectedSemesterId])">
                        {{ $complete ? 'Lihat jadwal' : 'Atur jadwal' }}
                    </x-ui.button>
                </td>
            </tr>
        @endforeach
    </x-ui.table>
</x-layout.main>