<x-layout.main title="Atur Mapel Kelas">
    <header class="mb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-semibold text-gray-800 dark:text-gray-200">
                Atur Mapel: {{ $classroom->grade_level }} {{ $classroom->major->abbrevation ?? '' }} {{ $classroom->class_number }}
            </h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                {{ $classroom->major->name ?? '-' }} &bull; Tahun Ajaran {{ $classroom->academic_year->name ?? '-' }} &bull; Wali Kelas: {{ $classroom->teacher->name ?? '-' }}
            </p>
        </div>
        <div>
            <x-ui.button href="{{ route('teaching-assignments.index', ['semester_id' => $selectedSemesterId]) }}" variant="outline">
                <x-lucide-arrow-left class="w-4 h-4" />
                Kembali
            </x-ui.button>
        </div>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        {{-- Form Tambah Penugasan --}}
        <div class="lg:col-span-1">
            @can('academic.teaching-assignment.create')
            <x-ui.card title="Tambah Mata Pelajaran" class="overflow-visible">
                <form action="{{ route('teaching-assignments.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="classroom_id" value="{{ $classroom->id }}">

                    <div>
                        <x-ui.select name="semester_id" id="semester_id" label="Semester" placeholder="Pilih Semester" required>
                            @foreach ($semesters as $semester)
                                <x-ui.option value="{{ $semester->id }}" :selected="old('semester_id', $selectedSemesterId) == $semester->id">
                                    {{ $semester->academic_year->name ?? '-' }} - {{ ucfirst($semester->type) }}
                                </x-ui.option>
                            @endforeach
                        </x-ui.select>
                    </div>

                    <div>
                        <x-ui.select name="subject_id" id="subject_id" label="Mata Pelajaran" placeholder="Pilih Mata Pelajaran" required>
                            @foreach ($subjects as $subject)
                                <x-ui.option value="{{ $subject->id }}" :selected="old('subject_id') == $subject->id">
                                    {{ $subject->name }}
                                </x-ui.option>
                            @endforeach
                        </x-ui.select>
                    </div>

                    <div>
                        <x-ui.select name="teacher_id" id="teacher_id" label="Guru Pengampu" placeholder="Pilih Guru Pengampu" required>
                            @foreach ($teachers as $teacher)
                                <x-ui.option value="{{ $teacher->id }}" :selected="old('teacher_id') == $teacher->id">
                                    {{ $teacher->nip }} - {{ $teacher->name }}
                                </x-ui.option>
                            @endforeach
                        </x-ui.select>
                    </div>

                    <div>
                        <x-ui.input
                            name="weekly_jp_target"
                            id="weekly_jp_target"
                            type="number"
                            label="Target JP / Minggu"
                            placeholder="Contoh: 4"
                            value="{{ old('weekly_jp_target', 2) }}"
                            min="1"
                            max="40"
                            required
                        />
                    </div>

                    <x-ui.button type="submit" variant="primary" class="w-full justify-center">
                        <x-lucide-plus class="w-4 h-4" />
                        Tambahkan ke Kelas
                    </x-ui.button>
                </form>
            </x-ui.card>
            @endcan
        </div>

        {{-- Daftar Mapel di Kelas Ini --}}
        <div class="lg:col-span-2">
            <x-ui.card title="Daftar Mata Pelajaran ({{ $assignments->count() }} Mapel)">
                <x-ui.table :headers="['No', 'Mata Pelajaran', 'Guru Pengampu', 'JP/Minggu', 'Aksi']" striped>
                            @forelse ($assignments as $index => $item)
                                <tr class="text-center">
                                    <td class="px-4 py-3 text-center">{{ $index + 1 }}</td>
                                    <td class="px-4 py-3 font-medium text-gray-900 dark:text-gray-100">
                                        {{ $item->subject->name ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3">
                                        {{ $item->teacher->name ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        {{ $item->weekly_jp_target }} JP
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <div class="flex items-center justify-center gap-1">
                                            @can('academic.teaching-assignment.edit')
                                            <x-ui.button href="{{ route('teaching-assignments.edit', $item->id) }}" variant="primary" size="sm" aria-label="Edit penugasan {{ $item->subject->name ?? '' }}" title="Edit">
                                                <x-lucide-pencil class="w-4 h-4" />
                                            </x-ui.button>
                                            @endcan
                                            @can('academic.teaching-assignment.delete')
                                            <form action="{{ route('teaching-assignments.destroy', $item->id) }}" method="POST" data-confirm="Hapus penugasan mata pelajaran ini?" data-confirm-variant="danger">
                                                @csrf
                                                @method('DELETE')
                                                <x-ui.button type="submit" variant="danger" size="sm" aria-label="Hapus penugasan {{ $item->subject->name ?? '' }}" title="Hapus">
                                                    <x-lucide-trash class="w-4 h-4" />
                                                </x-ui.button>
                                            </form>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="p-6 text-center text-gray-500 dark:text-gray-400">
                                        Belum ada mata pelajaran yang ditugaskan untuk kelas ini pada semester terpilih.
                                    </td>
                                </tr>
                            @endforelse
                </x-ui.table>
            </x-ui.card>
        </div>
    </div>
</x-layout.main>
