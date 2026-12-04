<x-layout.main title="Tambah Guru">
    <header class="mb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-semibold text-gray-800 dark:text-gray-200">Tambah Guru</h1>
        </div>
        <div>
            <x-ui.button href="{{ route('teachers.index') }}" variant="outline">
                <x-lucide-arrow-left class="w-4 h-4" />
                Kembali
            </x-ui.button>
        </div>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">

    <x-ui.card title="Form Tambah Guru">
        <form action="{{ route('teachers.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="grid grid-cols-12 gap-4">
                <div class="col-span-12 md:col-span-6">
                    <x-ui.input
                        type="email"
                        name="email"
                        id="email"
                        label="Email Akun"
                        placeholder="Contoh: guru@sekolah.sch.id"
                        value="{{ old('email') }}"
                        required
                    />
                </div>

                <div class="col-span-12 md:col-span-6">
                    <x-ui.input
                        type="text"
                        name="nip"
                        id="nip"
                        label="NIP"
                        placeholder="Contoh: 198501012010011001"
                        value="{{ old('nip') }}"
                        required
                    />
                </div>

                <div class="col-span-12 md:col-span-6">
                    <x-ui.input
                        type="text"
                        name="name"
                        id="name"
                        label="Nama Lengkap"
                        placeholder="Contoh: Drs. Ahmad Fauzi"
                        value="{{ old('name') }}"
                        required
                    />
                </div>

                <div class="col-span-12 md:col-span-6">
                    <x-ui.select name="gender" id="gender" label="Jenis Kelamin" placeholder="Pilih Jenis Kelamin" required>
                        <x-ui.option value="L" :selected="old('gender') === 'L'">Laki-laki (L)</x-ui.option>
                        <x-ui.option value="P" :selected="old('gender') === 'P'">Perempuan (P)</x-ui.option>
                    </x-ui.select>
                </div>

                <div class="col-span-12 md:col-span-6">
                    <x-ui.input
                        type="text"
                        name="birth_place"
                        id="birth_place"
                        label="Tempat Lahir"
                        placeholder="Contoh: Bandung"
                        value="{{ old('birth_place') }}"
                        required
                    />
                </div>

                <div class="col-span-12 md:col-span-6">
                    <x-ui.input
                        type="date"
                        name="birth_date"
                        id="birth_date"
                        label="Tanggal Lahir"
                        value="{{ old('birth_date') }}"
                        required
                    />
                </div>

                <div class="col-span-12 md:col-span-6">
                    <x-ui.input
                        type="text"
                        name="phone"
                        id="phone"
                        label="No. Telepon"
                        placeholder="Contoh: 081234567890"
                        value="{{ old('phone') }}"
                        required
                    />
                </div>

                <div class="col-span-12 md:col-span-6">
                    <x-ui.select name="status" id="status" label="Status" required>
                        <x-ui.option value="aktif" :selected="old('status', 'aktif') === 'aktif'">Aktif</x-ui.option>
                        <x-ui.option value="tidak_aktif" :selected="old('status') === 'tidak_aktif'">Tidak Aktif</x-ui.option>
                    </x-ui.select>
                </div>

                <div class="col-span-12 md:col-span-6">
                    <x-ui.input
                        type="file"
                        name="avatar"
                        id="avatar"
                        label="Foto Profil (Opsional)"
                        accept="image/*"
                        hint="Format: JPG, JPEG, PNG, WEBP. Maksimal 2MB."
                    />
                </div>
            </div>

            <div class="mt-6 flex flex-col sm:flex-row justify-end gap-2">
                <x-ui.button type="reset" variant="outline">Reset</x-ui.button>
                <x-ui.button type="submit" variant="primary">Simpan Data Guru</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layout.main>
