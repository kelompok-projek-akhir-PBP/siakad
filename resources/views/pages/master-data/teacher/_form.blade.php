@php
    $isEdit = $teacher !== null;
    $sel = fn ($field) => old($field, $teacher?->{$field});
@endphp

<form action="{{ $action }}" method="POST" enctype="multipart/form-data"
      class="grid grid-cols-1 gap-4 lg:grid-cols-3 lg:items-start">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <x-ui.card title="Identitas" class="lg:col-span-2">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <x-ui.input name="nip" label="NIP" placeholder="Contoh: 198501012010011001" value="{{ $teacher?->nip }}" required />
            <x-ui.input type="email" name="email" label="Email akun" placeholder="guru@sekolah.sch.id"
                        value="{{ $teacher?->user?->email }}" required />
            <div class="sm:col-span-2">
                <x-ui.input name="name" label="Nama lengkap" placeholder="Contoh: Drs. Ahmad Fauzi" value="{{ $teacher?->name }}" required />
            </div>
            <x-ui.select name="gender" label="Jenis kelamin" placeholder="Pilih jenis kelamin" required>
                <x-ui.option value="L" :selected="$sel('gender') === 'L'">Laki-laki</x-ui.option>
                <x-ui.option value="P" :selected="$sel('gender') === 'P'">Perempuan</x-ui.option>
            </x-ui.select>
            <x-ui.input name="phone" label="No. telepon" placeholder="081234567890" value="{{ $teacher?->phone }}" required />
            <x-ui.input name="birth_place" label="Tempat lahir" placeholder="Contoh: Bandung" value="{{ $teacher?->birth_place }}" required />
            <x-ui.input type="date" name="birth_date" label="Tanggal lahir" value="{{ $teacher?->birth_date }}" required />
            <x-ui.select name="status" label="Status" required>
                <x-ui.option value="aktif" :selected="($sel('status') ?? 'aktif') === 'aktif'">Aktif</x-ui.option>
                <x-ui.option value="tidak_aktif" :selected="$sel('status') === 'tidak_aktif'">Tidak aktif</x-ui.option>
            </x-ui.select>
        </div>
    </x-ui.card>

    <x-ui.card title="Foto profil">
        <x-ui.avatar-field :name="$teacher?->name ?? 'Guru baru'" :current="$teacher?->user?->avatar_url"
                           :hint="$isEdit ? 'Kosongkan jika tidak ingin mengubah foto.' : 'Opsional. JPG, PNG, atau WEBP, maksimal 2 MB.'" />
    </x-ui.card>

    <div class="flex gap-2 lg:col-span-3">
        <x-ui.button type="submit">{{ $isEdit ? 'Simpan perubahan' : 'Simpan guru' }}</x-ui.button>
        <x-ui.button variant="outline" :href="route('teachers.index')">Batal</x-ui.button>
    </div>
</form>