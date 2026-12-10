<x-layout.main title="Edit Penugasan Mengajar">
    <header class="mb-3 flex items-center justify-between gap-3">
        <h1 class="font-semibold text-gray-800 dark:text-gray-200">Edit Penugasan Mengajar</h1>
        <x-ui.button href="{{ route('teaching-assignments.manage', ['classroom' => $assignment->classroom_id, 'semester_id' => $assignment->semester_id]) }}" variant="outline">
            <x-lucide-arrow-left class="w-4 h-4" />
            Kembali
        </x-ui.button>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">

    <div>
        <x-ui.card title="Edit Penugasan Mengajar">
            <form action="{{ route('teaching-assignments.update', $assignment->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-4">
                <div class="mb-3">
                    <x-ui.select name="semester_id" id="semester_id" label="Semester" placeholder="Pilih Semester" required>
                        @foreach ($semesters as $semester)
                            <x-ui.option value="{{ $semester->id }}" :selected="old('semester_id', $assignment->semester_id) == $semester->id">
                                {{ $semester->academic_year->name ?? '' }} - {{ ucfirst($semester->type) }}
                            </x-ui.option>
                        @endforeach
                    </x-ui.select>
                </div>

                <div class="mb-3">
                    <x-ui.select name="classroom_id" id="classroom_id" label="Kelas" placeholder="Pilih Kelas" required>
                        @foreach ($classrooms as $classroom)
                            <x-ui.option value="{{ $classroom->id }}" :selected="old('classroom_id', $assignment->classroom_id) == $classroom->id">
                                {{ $classroom->grade_level }} {{ $classroom->major->abbrevation ?? '' }} {{ $classroom->class_number }}
                            </x-ui.option>
                        @endforeach
                    </x-ui.select>
                </div>

                <div class="mb-3">
                    <x-ui.select name="subject_id" id="subject_id" label="Mata Pelajaran" placeholder="Pilih Mata Pelajaran" required>
                        @foreach ($subjects as $subject)
                            <x-ui.option value="{{ $subject->id }}" :selected="old('subject_id', $assignment->subject_id) == $subject->id">
                                {{ $subject->name }}
                            </x-ui.option>
                        @endforeach
                    </x-ui.select>
                </div>

                <div class="mb-3">
                    <x-ui.select name="teacher_id" id="teacher_id" label="Guru Pengampu" placeholder="Pilih Guru" required>
                        @foreach ($teachers as $teacher)
                            <x-ui.option value="{{ $teacher->id }}" :selected="old('teacher_id', $assignment->teacher_id) == $teacher->id">
                                {{ $teacher->nip }} - {{ $teacher->name }}
                            </x-ui.option>
                        @endforeach
                    </x-ui.select>
                </div>

                <div class="mb-4">
                    <x-ui.input
                        name="weekly_jp_target"
                        id="weekly_jp_target"
                        type="number"
                        label="Target JP / Minggu"
                        placeholder="Contoh: 4"
                        min="1"
                        max="40"
                        value="{{ old('weekly_jp_target', $assignment->weekly_jp_target) }}"
                        required
                    />
                </div>

                </div>

                <div class="mt-5 flex flex-wrap justify-end gap-2">
                    <x-ui.button type="reset" variant="outline">Reset</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Simpan Perubahan</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layout.main>
