<x-layout.main title="Import Guru">
    <x-ui.page-header title="Import guru" subtitle="Tambahkan banyak guru sekaligus dari file CSV."
                      :back="route('teachers.index')" back-label="Guru" />

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-5 lg:items-start">
        <x-ui.card title="1. Unduh template" class="lg:col-span-2">
            <p class="text-sm text-fg-soft">File CSV harus memiliki kolom berikut, berurutan:</p>
            <div class="mt-3 flex flex-wrap gap-1.5">
                @foreach (['nip', 'email', 'name', 'gender', 'birth_place', 'birth_date', 'phone'] as $col)
                    <code class="rounded-md bg-surface-muted px-2 py-0.5 text-xs text-fg-soft">{{ $col }}</code>
                @endforeach
            </div>
            <p class="mt-4 text-xs leading-relaxed text-fg-muted">
                Akun dibuat otomatis. Username diisi NIP dan password awal diisi nomor telepon.
            </p>
            <x-ui.button variant="outline" :href="route('teachers.import.template')" class="mt-4 w-full">
                <x-lucide-download class="h-4 w-4" /> Unduh template CSV
            </x-ui.button>
        </x-ui.card>

        <x-ui.card title="2. Unggah file" class="lg:col-span-3">
            <form action="{{ route('teachers.import.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <x-ui.select name="status" label="Status awal" required>
                    <x-ui.option value="aktif" :selected="old('status', 'aktif') === 'aktif'">Aktif</x-ui.option>
                    <x-ui.option value="tidak_aktif" :selected="old('status') === 'tidak_aktif'">Tidak aktif</x-ui.option>
                </x-ui.select>

                <x-ui.input name="file" type="file" label="File CSV" accept=".csv,text/csv" required />

                <x-ui.button type="submit" class="w-full">
                    <x-lucide-upload class="h-4 w-4" /> Import guru
                </x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-layout.main>