<x-layout.main title="Edit Kelas">
    <header class="mb-3">
        <h1 class="font-semibold text-gray-800 dark:text-gray-200">Kelas</h1>
        <hr class="border-gray-200 dark:border-gray-800 my-5">
    </header>
    <div>
        <x-ui.card title="Edit Kelas">
            <form action="{{ route('classrooms.update', $classroom->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-12 gap-4 mb-3">
                    <div class="col-span-12 md:col-span-6">
                        <x-ui.select name="academic_year_id" id="academic_year_id" label="Tahun Ajaran" placeholder="Pilih Tahun Ajaran" required>
                            @foreach ($academicYears as $year)
                                <x-ui.option value="{{ $year->id }}" :selected="old('academic_year_id', $classroom->academic_year_id) == $year->id">
                                    {{ $year->name }}
                                </x-ui.option>
                            @endforeach
                        </x-ui.select>
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <x-ui.select name="major_id" id="major_id" label="Jurusan" placeholder="Pilih Jurusan" required>
                            @foreach ($majors as $major)
                                <x-ui.option value="{{ $major->id }}" :selected="old('major_id', $classroom->major_id) == $major->id">
                                    {{ $major->name }} ({{ $major->abbrevation }})
                                </x-ui.option>
                            @endforeach
                        </x-ui.select>
                    </div>
                </div>
                <div class="mb-3">
                    <x-ui.select name="teacher_id" id="teacher_id" label="Wali Kelas" placeholder="Pilih Wali Kelas (Opsional)">
                        @foreach ($teachers as $teacher)
                            <x-ui.option value="{{ $teacher->id }}" :selected="old('teacher_id', $classroom->teacher_id) == $teacher->id">
                                {{ $teacher->nip }} - {{ $teacher->name }}
                            </x-ui.option>
                        @endforeach
                    </x-ui.select>
                </div>
                <div class="grid grid-cols-12 gap-4 mb-3">
                    <div class="col-span-12 md:col-span-6">
                        <x-ui.input
                            name="grade_level"
                            id="grade_level"
                            type="number"
                            label="Tingkat"
                            value="{{ old('grade_level', $classroom->grade_level) }}"
                            required
                        />
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <x-ui.input
                            name="class_number"
                            id="class_number"
                            type="text"
                            label="Nomor / Rombel"
                            value="{{ old('class_number', $classroom->class_number) }}"
                            required
                        />
                    </div>
                </div>
                <div class="my-5 grid grid-cols-12 gap-2">
                    <div class="col-span-6"></div>
                    <div class="col-span-3">
                        <x-ui.button type="reset" variant="outline" class="w-full">Reset</x-ui.button>
                    </div>
                    <div class="col-span-3">
                        <x-ui.button type="submit" variant="primary" class="w-full">Simpan Perubahan</x-ui.button>
                    </div>
                </div>
        </x-ui.card>

        <div class="mt-5">
            @include('pages.academic.classroom._student_selector', [
                'students' => $students,
                'enrolledByYear' => $enrolledByYear,
                'selectedStudentIds' => $enrolledStudentIds,
            ])
        </div>
            </form>
    </div>
</x-layout.main>
