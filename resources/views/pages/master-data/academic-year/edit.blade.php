<x-layout.main title="Tahun Ajaran">
    <header class="mb-3 flex items-center justify-between gap-3">
        <div>
            <h1 class="font-semibold text-gray-800 dark:text-gray-200">Tahun Ajaran</h1>
        </div>
        <div>
            <x-ui.button href="{{ route('academic-years.index') }}" variant="outline">
                <x-lucide-arrow-left class="w-4 h-4" />
                Kembali
            </x-ui.button>
        </div>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">
    <div>
        <x-ui.card title="Buat Tahun Ajaran Baru">
            <form action="{{ route('academic-years.update', $academicYear->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="mb-3">
                    <x-ui.input
                        name="name"
                        id="name"
                        type="text"
                        label="Nama Tahun Ajaran"
                        placeholder="contoh:2026/2027"
                        value="{{ $academicYear->name }}"
                        required
                    />
                </div>
                <div class="grid grid-cols-12 gap-4 mb-3">
                    <div class="col-span-12 md:col-span-6">
                        <x-ui.input
                            name="start_date"
                            id="start_ddate"
                            type="date"
                            label="Tanggal Mulai"
                            value="{{ $academicYear->start_date }}"
                            required
                        />
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <x-ui.input
                            name="end_date"
                            id="end_date"
                            type="date"
                            label="Tanggal Selesai"
                            value="{{ $academicYear->end_date }}"
                            required
                        />
                    </div>
                </div>
                <div class="mb-3 text-end">
                    @if ($academicYear->is_active)
                        <input id="is_active" name="is_active_checkbox" type="checkbox" checked class="rounded border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-primary focus:ring-primary">
                    @else
                        <input id="is_active" name="is_active_checkbox" type="checkbox" class="rounded border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-primary focus:ring-primary">
                    @endif
                    <label for="is_active" class="select-none cursor-pointer text-sm text-gray-700 dark:text-gray-300">Tahun Ajaran Aktif</label>
                </div>
                <div class="mt-5 flex flex-wrap justify-end gap-2">
                    <x-ui.button type="reset" variant="outline">Reset</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Simpan Perubahan</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layout.main>
