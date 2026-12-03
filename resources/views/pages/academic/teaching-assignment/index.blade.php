<x-layout.main title="Penugasan Mengajar">
    <header class="mb-3">
        <h1 class="font-semibold text-gray-800 dark:text-gray-200">Penugasan Mengajar (Teaching Assignment)</h1>
        <hr class="border-gray-200 dark:border-gray-800 my-5">
    </header>

    <div class="grid grid-cols-12 gap-4">
        <div class="col-span-12 md:col-span-4">
            <x-ui.card title="Tambah Penugasan Mengajar">
                <form action="{{ route('teaching-assignments.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <x-ui.select name="semester_id" id="semester_id" label="Semester" placeholder="Pilih Semester" required>
                            @foreach ($semesters as $semester)
                                <x-ui.option value="{{ $semester->id }}" :selected="old('semester_id') == $semester->id">
                                    {{ $semester->academic_year->name ?? '' }} - {{ ucfirst($semester->type) }}
                                </x-ui.option>
                            @endforeach
                        </x-ui.select>
                    </div>

                    <div class="mb-3">
                        <x-ui.select name="classroom_id" id="classroom_id" label="Kelas" placeholder="Pilih Kelas" required>
                            @foreach ($classrooms as $classroom)
                                <x-ui.option value="{{ $classroom->id }}" :selected="old('classroom_id') == $classroom->id">
                                    {{ $classroom->grade_level }} {{ $classroom->major->abbrevation ?? '' }} {{ $classroom->class_number }}
                                </x-ui.option>
                            @endforeach
                        </x-ui.select>
                    </div>

                    <div class="mb-3">
                        <x-ui.select name="subject_id" id="subject_id" label="Mata Pelajaran" placeholder="Pilih Mata Pelajaran" required>
                            @foreach ($subjects as $subject)
                                <x-ui.option value="{{ $subject->id }}" :selected="old('subject_id') == $subject->id">
                                    {{ $subject->name }}
                                </x-ui.option>
                            @endforeach
                        </x-ui.select>
                    </div>

                    <div class="mb-3">
                        <x-ui.select name="teacher_id" id="teacher_id" label="Guru Pengampu" placeholder="Pilih Guru" required>
                            @foreach ($teachers as $teacher)
                                <x-ui.option value="{{ $teacher->id }}" :selected="old('teacher_id') == $teacher->id">
                                    {{ $teacher->nip }} - {{ $teacher->name }}
                                </x-ui.option>
                            @endforeach
                        </x-ui.select>
                    </div>

                    <div class="mb-3">
                        <x-ui.input
                            name="weekly_jp_target"
                            id="weekly_jp_target"
                            type="number"
                            label="Target JP / Minggu"
                            placeholder="Contoh: 4"
                            min="1"
                            max="40"
                            value="{{ old('weekly_jp_target') }}"
                            required
                        />
                    </div>

                    <div class="my-5 grid grid-cols-12 gap-2">
                        <div class="col-span-12">
                            <x-ui.button type="submit" variant="primary" class="w-full">Simpan</x-ui.button>
                        </div>
                        <div class="col-span-12">
                            <x-ui.button type="reset" variant="outline" class="w-full">Reset</x-ui.button>
                        </div>
                    </div>
                </form>
            </x-ui.card>
        </div>

        <div class="col-span-12 md:col-span-8">
            <x-ui.card title="Daftar Penugasan Mengajar">
                <form method="GET" action="{{ route('teaching-assignments.index') }}" class="mb-4 grid grid-cols-1 md:grid-cols-12 gap-2 items-end">
                    <div class="md:col-span-4">
                        <x-ui.select name="semester_id" id="filter_semester_id" label="Semester" placeholder="Semua Semester">
                            <x-ui.option value="" :selected="$selectedSemesterId === ''">Semua Semester</x-ui.option>
                            @foreach ($semesters as $semester)
                                <x-ui.option value="{{ $semester->id }}" :selected="$selectedSemesterId == $semester->id">
                                    {{ $semester->academic_year->name ?? '' }} - {{ ucfirst($semester->type) }} {{ $semester->is_active ? '(Aktif)' : '' }}
                                </x-ui.option>
                            @endforeach
                        </x-ui.select>
                    </div>
                    <div class="md:col-span-3">
                        <x-ui.select name="classroom_id" id="filter_classroom_id" label="Kelas" placeholder="Semua Kelas">
                            <x-ui.option value="" :selected="empty($selectedClassroomId)">Semua Kelas</x-ui.option>
                            @foreach ($classrooms as $classroom)
                                <x-ui.option value="{{ $classroom->id }}" :selected="$selectedClassroomId == $classroom->id">
                                    {{ $classroom->grade_level }} {{ $classroom->major->abbrevation ?? '' }} {{ $classroom->class_number }}
                                </x-ui.option>
                            @endforeach
                        </x-ui.select>
                    </div>
                    <div class="md:col-span-3">
                        <x-ui.input
                            name="search"
                            label="Pencarian"
                            placeholder="Cari guru, mapel, kelas..."
                            value="{{ request('search') }}"
                        />
                    </div>
                    <div class="md:col-span-2 flex gap-2">
                        <x-ui.button type="submit" variant="primary" class="w-full">Filter</x-ui.button>
                        @if (request('search') || request()->has('semester_id') || request('classroom_id'))
                            <x-ui.button href="{{ route('teaching-assignments.index') }}" variant="outline">Reset</x-ui.button>
                        @endif
                    </div>
                </form>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-gray-700 dark:text-gray-300">
                        <thead class="text-xs uppercase bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-400">
                            <tr>
                                <th class="px-4 py-3">#</th>
                                <th class="px-4 py-3">Guru</th>
                                <th class="px-4 py-3">Mata Pelajaran</th>
                                <th class="px-4 py-3">Kelas</th>
                                <th class="px-4 py-3">Semester</th>
                                <th class="px-4 py-3">JP/Minggu</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                            @forelse ($assignments as $index => $assignment)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                    <td class="px-4 py-3">{{ $assignments->firstItem() + $index }}</td>
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-gray-900 dark:text-gray-100">{{ $assignment->teacher->name ?? '-' }}</div>
                                        <div class="text-xs text-gray-500">{{ $assignment->teacher->nip ?? '-' }}</div>
                                    </td>
                                    <td class="px-4 py-3">{{ $assignment->subject->name ?? '-' }}</td>
                                    <td class="px-4 py-3">
                                        {{ $assignment->classroom->grade_level ?? '' }}
                                        {{ $assignment->classroom->major->abbrevation ?? '' }}
                                        {{ $assignment->classroom->class_number ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3">
                                        {{ $assignment->semester->academic_year->name ?? '' }}
                                        ({{ ucfirst($assignment->semester->type ?? '-') }})
                                    </td>
                                    <td class="px-4 py-3">{{ $assignment->weekly_jp_target }} JP</td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <x-ui.button href="{{ route('teaching-assignments.edit', $assignment->id) }}" variant="outline" size="sm">
                                                Edit
                                            </x-ui.button>
                                            <form action="{{ route('teaching-assignments.destroy', $assignment->id) }}" method="POST" onsubmit="return confirm('Hapus data penugasan mengajar ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <x-ui.button type="submit" variant="danger" size="sm">Hapus</x-ui.button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-6 text-center text-gray-500">
                                        Belum ada data penugasan mengajar.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $assignments->links() }}
                </div>
            </x-ui.card>
        </div>
    </div>
</x-layout.main>
