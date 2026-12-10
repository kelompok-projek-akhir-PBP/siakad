@php $item = $semester ?? null; @endphp

<div class="space-y-4">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <x-ui.select name="academic_year_id" label="Tahun ajaran" placeholder="Pilih tahun ajaran" required>
            @foreach ($academicYears as $year)
                <x-ui.option value="{{ $year->id }}" :selected="(int) old('academic_year_id', $item?->academic_year_id) === $year->id">
                    {{ $year->name }}
                </x-ui.option>
            @endforeach
        </x-ui.select>

        <x-ui.select name="type" label="Tipe semester" placeholder="Pilih tipe" required>
            <x-ui.option value="ganjil" :selected="old('type', $item?->type) === 'ganjil'">Ganjil</x-ui.option>
            <x-ui.option value="genap" :selected="old('type', $item?->type) === 'genap'">Genap</x-ui.option>
        </x-ui.select>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <x-ui.input name="start_date" type="date" label="Tanggal mulai" value="{{ $item?->start_date }}" required />
        <x-ui.input name="end_date" type="date" label="Tanggal selesai" value="{{ $item?->end_date }}" required />
    </div>

    <x-ui.checkbox name="is_active_checkbox" label="Jadikan semester aktif"
                   hint="Semester aktif menjadi acuan LMS, CBT, presensi, dan nilai."
                   :checked="(bool) $item?->is_active" />
</div>