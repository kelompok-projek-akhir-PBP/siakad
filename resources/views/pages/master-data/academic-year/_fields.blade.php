@php $item = $academicYear ?? null; @endphp

<div class="space-y-4">
    <x-ui.input name="name" label="Nama tahun ajaran" placeholder="Contoh: 2026/2027" value="{{ $item?->name }}" required />

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <x-ui.input name="start_date" type="date" label="Tanggal mulai" value="{{ $item?->start_date }}" required />
        <x-ui.input name="end_date" type="date" label="Tanggal selesai" value="{{ $item?->end_date }}" required />
    </div>

    <x-ui.checkbox name="is_active_checkbox" label="Jadikan tahun ajaran aktif"
                   hint="Tahun ajaran aktif sebelumnya otomatis dinonaktifkan."
                   :checked="(bool) $item?->is_active" />
</div>