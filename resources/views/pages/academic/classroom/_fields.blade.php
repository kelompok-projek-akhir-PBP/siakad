@php
    $item = $classroom ?? null;
    $isEdit = $item !== null;
@endphp

<div class="space-y-4">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <x-ui.select name="academic_year_id" label="Tahun ajaran" placeholder="Pilih tahun ajaran" required>
            @foreach ($academicYears as $year)
                <x-ui.option value="{{ $year->id }}" :selected="(int) old('academic_year_id', $item?->academic_year_id) === $year->id">
                    {{ $year->name }}
                </x-ui.option>
            @endforeach
        </x-ui.select>

        @if ($isEdit)
            {{-- Jurusan tidak boleh diubah, tapi nilainya tetap dikirim --}}
            <input type="hidden" name="major_id" value="{{ $item->major_id }}">
            <x-ui.select name="major_id_display" id="major_id" label="Jurusan" hint="Jurusan tidak bisa diubah setelah kelas dibuat." disabled>
                @foreach ($majors as $major)
                    <x-ui.option value="{{ $major->id }}" :selected="$item->major_id === $major->id">
                        {{ $major->name }} ({{ $major->abbrevation }})
                    </x-ui.option>
                @endforeach
            </x-ui.select>
        @else
            <x-ui.select name="major_id" label="Jurusan" placeholder="Pilih jurusan" required>
                @foreach ($majors as $major)
                    <x-ui.option value="{{ $major->id }}" :selected="(int) old('major_id') === $major->id">
                        {{ $major->name }} ({{ $major->abbrevation }})
                    </x-ui.option>
                @endforeach
            </x-ui.select>
        @endif
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-ui.select name="grade_level" label="Tingkat" placeholder="Pilih" required>
            @foreach ([10, 11, 12] as $grade)
                <x-ui.option value="{{ $grade }}" :selected="(int) old('grade_level', $item?->grade_level) === $grade">Kelas {{ $grade }}</x-ui.option>
            @endforeach
        </x-ui.select>

        <x-ui.input name="class_number" type="number" min="1" label="Nomor rombel" placeholder="Contoh: 1"
                    value="{{ $item?->class_number }}" required />

        <x-ui.select name="teacher_id" label="Wali kelas">
            <x-ui.option value="">Belum ditentukan</x-ui.option>
            @foreach ($teachers as $teacher)
                <x-ui.option value="{{ $teacher->id }}" :selected="(int) old('teacher_id', $item?->teacher_id) === $teacher->id">
                    {{ $teacher->name }}
                </x-ui.option>
            @endforeach
        </x-ui.select>
    </div>
</div>