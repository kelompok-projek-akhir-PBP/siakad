<x-layout.main title="Import Siswa">
    <header class="mb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-semibold text-gray-800 dark:text-gray-200">Import Data Siswa</h1>
        </div>
        <div>
            <x-ui.button href="{{ route('students.index') }}" variant="outline">
                <x-lucide-arrow-left class="w-4 h-4" />
                Kembali
            </x-ui.button>
        </div>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">

    <div class="grid grid-cols-12 gap-4">
        <div class="col-span-12 md:col-span-5">
            <x-ui.card title="Template CSV" subtitle="Unduh format CSV sebelum melakukan import">
                <p class="text-sm text-gray-600 dark:text-gray-300 mb-4">
                    Pastikan file CSV memiliki header kolom:
                    <code class="text-xs bg-gray-100 dark:bg-gray-800 px-1.5 py-0.5 rounded">nis, email, name, gender, birth_place, birth_date, phone</code>.
                </p>
                <p class="text-xs text-gray-500 dark:text-gray-400 mb-4">
                    Akun user akan dibuat otomatis dengan username = NIS dan password = No. Telepon.
                </p>
                <x-ui.button href="{{ route('students.import.template') }}" variant="outline-secondary" class="w-full">
                    <x-lucide-download class="w-4 h-4" />
                    Download Template CSV
                </x-ui.button>
            </x-ui.card>
        </div>

        <div class="col-span-12 md:col-span-7">
            <x-ui.card title="Upload File CSV" subtitle="Pilih jurusan, status, dan file CSV data siswa">
                <form action="{{ route('students.import.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf

                    <div>
                        <x-ui.select name="major_id" id="major_id" label="Jurusan" placeholder="Pilih Jurusan" required>
                            @foreach ($majors as $major)
                                <x-ui.option value="{{ $major->id }}" :selected="old('major_id') == $major->id">
                                    {{ $major->name }} ({{ $major->abbrevation }})
                                </x-ui.option>
                            @endforeach
                        </x-ui.select>
                    </div>

                    <div>
                        <x-ui.select name="status" id="status" label="Status" placeholder="Pilih Status" required>
                            <x-ui.option value="aktif" :selected="old('status', 'aktif') === 'aktif'">Aktif</x-ui.option>
                            <x-ui.option value="lulus" :selected="old('status') === 'lulus'">Lulus</x-ui.option>
                            <x-ui.option value="tidak aktif" :selected="old('status') === 'tidak aktif'">Tidak Aktif</x-ui.option>
                        </x-ui.select>
                    </div>

                    <div>
                        <x-ui.input
                            name="file"
                            id="file"
                            type="file"
                            label="File CSV"
                            accept=".csv,text/csv"
                            required
                        />
                    </div>

                    <div class="pt-2">
                        <x-ui.button type="submit" variant="primary" class="w-full">
                            <x-lucide-upload class="w-4 h-4" />
                            Import Siswa
                        </x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        </div>
    </div>
</x-layout.main>
