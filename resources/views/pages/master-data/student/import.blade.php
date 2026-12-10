<x-layout.main title="Import Siswa">
    <x-ui.page-header title="Import siswa" subtitle="Tambahkan banyak siswa sekaligus dari file CSV."
                      :back="route('students.index')" back-label="Siswa" />

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-5 lg:items-start">
        <x-ui.card title="1. Unduh template" class="lg:col-span-2">
            <p class="text-sm text-fg-soft">File CSV harus memiliki kolom berikut, berurutan:</p>
            <div class="mt-3 flex flex-wrap gap-1.5">
                @foreach (['nis', 'email', 'name', 'gender', 'birth_place', 'birth_date', 'phone'] as $col)
                    <code class="rounded-md bg-surface-muted px-2 py-0.5 text-xs text-fg-soft">{{ $col }}</code>
                @endforeach
            </div>
            <p class="mt-4 text-xs leading-relaxed text-fg-muted">
                Akun dibuat otomatis. Username diisi NIS dan password awal diisi nomor telepon.
            </p>
            <x-ui.button variant="outline" :href="route('students.import.template')" class="mt-4 w-full">
                <x-lucide-download class="h-4 w-4" /> Unduh template CSV
            </x-ui.button>
        </x-ui.card>

        <x-ui.card title="2. Unggah file" class="lg:col-span-3">
            <form action="{{ route('students.import.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-ui.select name="major_id" label="Jurusan" placeholder="Pilih jurusan" required>
                        @foreach ($majors as $major)
                            <x-ui.option value="{{ $major->id }}" :selected="old('major_id') == $major->id">
                                {{ $major->name }} ({{ $major->abbrevation }})
                            </x-ui.option>
                        @endforeach
                    </x-ui.select>

                    <x-ui.select name="status" label="Status awal" required>
                        <x-ui.option value="aktif" :selected="old('status', 'aktif') === 'aktif'">Aktif</x-ui.option>
                        <x-ui.option value="tidak_aktif" :selected="old('status') === 'tidak_aktif'">Tidak aktif</x-ui.option>
                        <x-ui.option value="lulus" :selected="old('status') === 'lulus'">Lulus</x-ui.option>
                    </x-ui.select>
                </div>

                <x-ui.input name="file" type="file" label="File CSV" accept=".csv,text/csv" required />

                <x-ui.button type="submit" class="w-full">
                    <x-lucide-upload class="h-4 w-4" /> Import siswa
                </x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-layout.main>