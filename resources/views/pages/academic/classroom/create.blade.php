<x-layout.main title="Tambah Kelas">
    <header class="mb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-semibold text-gray-800 dark:text-gray-200">Tambah Kelas Baru</h1>
        </div>
        <div>
            <x-ui.button href="{{ route('classrooms.index') }}" variant="outline">
                <x-lucide-arrow-left class="w-4 h-4" />
                Kembali
            </x-ui.button>
        </div>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">

    <form action="{{ route('classrooms.store') }}" method="POST" class="space-y-5">
        @csrf
        <x-ui.card title="Form Tambah Kelas" class="overflow-visible">
            <div class="space-y-4">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <x-ui.select name="academic_year_id" id="academic_year_id" label="Tahun Ajaran" placeholder="Pilih Tahun Ajaran" required>
                            @foreach ($academicYears as $year)
                                <x-ui.option value="{{ $year->id }}" :selected="old('academic_year_id') == $year->id">
                                    {{ $year->name }}
                                </x-ui.option>
                            @endforeach
                        </x-ui.select>
                    </div>

                    <div>
                        <x-ui.select name="major_id" id="major_id" label="Jurusan" placeholder="Pilih Jurusan" required>
                            @foreach ($majors as $major)
                                <x-ui.option value="{{ $major->id }}" :selected="old('major_id') == $major->id">
                                    {{ $major->name }} ({{ $major->abbrevation }})
                                </x-ui.option>
                            @endforeach
                        </x-ui.select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <x-ui.select name="teacher_id" id="teacher_id" label="Wali Kelas" placeholder="Pilih Wali Kelas (Opsional)">
                            @foreach ($teachers as $teacher)
                                <x-ui.option value="{{ $teacher->id }}" :selected="old('teacher_id') == $teacher->id">
                                    {{ $teacher->nip }} - {{ $teacher->name }}
                                </x-ui.option>
                            @endforeach
                        </x-ui.select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <x-ui.input
                            name="grade_level"
                            id="grade_level"
                            type="number"
                            label="Tingkat"
                            placeholder="Contoh: 10"
                            value="{{ old('grade_level') }}"
                            required
                        />
                    </div>

                    <div>
                        <x-ui.input
                            name="class_number"
                            id="class_number"
                            type="text"
                            label="Nomor"
                            placeholder="Contoh: 1 atau A"
                            value="{{ old('class_number') }}"
                            required
                        />
                    </div>
                </div>

            </div>
        </x-ui.card>

        @include('pages.academic.classroom._student_selector', [
            'students' => $students,
            'enrolledByYear' => $enrolledByYear,
            'selectedStudentIds' => [],
        ])

        <div class="flex items-center justify-end gap-2">
            <x-ui.button href="{{ route('classrooms.index') }}" variant="outline">Batal</x-ui.button>
            <x-ui.button type="submit" variant="primary">Simpan</x-ui.button>
        </div>
    </form>
</x-layout.main>
