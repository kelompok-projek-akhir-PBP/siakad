@php
    $isEdit = $student !== null;
    $sel = fn ($field) => old($field, $student?->{$field});
@endphp

<form action="{{ $action }}" method="POST" enctype="multipart/form-data"
      class="grid grid-cols-1 gap-4 lg:grid-cols-3 lg:items-start">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="space-y-4 lg:col-span-2">
        <x-ui.card title="Identitas">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-ui.input type="text" name="nis" label="NIS" placeholder="Contoh: 20260001" value="{{ $student?->nis }}" required />
                <x-ui.input type="email" name="email" label="Email akun" placeholder="siswa@sekolah.sch.id"
                            value="{{ $student?->user?->email }}" required />
                <div class="sm:col-span-2">
                    <x-ui.input name="name" label="Nama lengkap" placeholder="Contoh: Budi Santoso" value="{{ $student?->name }}" required />
                </div>
                <x-ui.select name="gender" label="Jenis kelamin" placeholder="Pilih jenis kelamin" required>
                    <x-ui.option value="L" :selected="$sel('gender') === 'L'">Laki-laki</x-ui.option>
                    <x-ui.option value="P" :selected="$sel('gender') === 'P'">Perempuan</x-ui.option>
                </x-ui.select>
                <x-ui.input name="phone" label="No. telepon" placeholder="081234567890" value="{{ $student?->phone }}" required />
                <x-ui.input name="birth_place" label="Tempat lahir" placeholder="Contoh: Surabaya" value="{{ $student?->birth_place }}" required />
                <x-ui.input type="date" name="birth_date" label="Tanggal lahir" value="{{ $student?->birth_date }}" required />
            </div>
        </x-ui.card>

        <x-ui.card title="Data akademik" subtitle="Kelas diatur terpisah lewat menu Kelas.">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-ui.select name="major_id" label="Jurusan" placeholder="Pilih jurusan" required>
                    @foreach ($majors as $major)
                        <x-ui.option value="{{ $major->id }}" :selected="(int) $sel('major_id') === $major->id">
                            {{ $major->name }} ({{ $major->abbrevation }})
                        </x-ui.option>
                    @endforeach
                </x-ui.select>
                <x-ui.select name="status" label="Status" required>
                    <x-ui.option value="aktif" :selected="($sel('status') ?? 'aktif') === 'aktif'">Aktif</x-ui.option>
                    <x-ui.option value="tidak_aktif" :selected="$sel('status') === 'tidak_aktif'">Tidak aktif</x-ui.option>
                    <x-ui.option value="lulus" :selected="$sel('status') === 'lulus'">Lulus</x-ui.option>
                </x-ui.select>
            </div>
        </x-ui.card>
    </div>

    <x-ui.card title="Foto profil">
        <x-ui.avatar-field :name="$student?->name ?? 'Siswa baru'" :current="$student?->user?->avatar_url"
                           :hint="$isEdit ? 'Kosongkan jika tidak ingin mengubah foto.' : 'Opsional. JPG, PNG, atau WEBP, maksimal 2 MB.'" />
    </x-ui.card>

    <div class="flex gap-2 lg:col-span-3">
        <x-ui.button type="submit">{{ $isEdit ? 'Simpan perubahan' : 'Simpan siswa' }}</x-ui.button>
        <x-ui.button variant="outline" :href="route('students.index')">Batal</x-ui.button>
    </div>
</form>