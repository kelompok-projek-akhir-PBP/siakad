@php $item = $major ?? null; @endphp

<div class="space-y-4">
    <x-ui.input name="name" label="Nama jurusan" placeholder="Contoh: Rekayasa Perangkat Lunak" value="{{ $item?->name }}" required />
    <x-ui.input name="abbrevation" label="Singkatan" placeholder="Contoh: RPL" value="{{ $item?->abbrevation }}"
                hint="Dipakai pada nama kelas, misalnya 10 RPL 1." required />

    <x-ui.checkbox name="is_active_checkbox" label="Jurusan aktif"
                   hint="Jurusan nonaktif tidak bisa dipakai untuk siswa atau kelas baru."
                   :checked="$item ? (bool) $item->is_active : true" />
</div>