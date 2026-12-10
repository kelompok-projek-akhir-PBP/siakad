<x-layout.main title="Jurusan">
    <header class="mb-3 flex items-center justify-between gap-3">
        <div>
            <h1 class="font-semibold text-gray-800 dark:text-gray-200">Jurusan</h1>
        </div>
        <div>
            <x-ui.button href="{{ route('majors.index') }}" variant="outline">
                <x-lucide-arrow-left class="w-4 h-4" />
                Kembali
            </x-ui.button>
        </div>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">

    <div>
        <x-ui.card title="Edit Jurusan ">
            <form action="{{ route('majors.update', $major->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <x-ui.input
                        type="text"
                        name="name"
                        id="name"
                        label="Nama Jurusan"
                        value="{{ $major->name }}"
                        placeholder="Contoh: Rekayasa Perangkat Lunak"
                        required
                    />
                </div>

                <div class="mb-3">
                    <x-ui.input
                        type="text"
                        name="abbrevation"
                        id="abbrevation"
                        label="singkatan"
                        value="{{ $major->abbrevation }}"
                        placeholder="Contoh: RPL"
                        required
                    />
                </div>

                <div class="mb-3 text-end">
                    @if ($major->is_active)
                        <input id="is_active" name="is_active_checkbox" type="checkbox" checked class="rounded border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-primary focus:ring-primary">
                    @else
                        <input id="is_active" name="is_active_checkbox" type="checkbox" class="rounded border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-primary focus:ring-primary">
                    @endif
                    <label for="is_active" class="select-none cursor-pointer text-sm text-gray-700 dark:text-gray-300">Jurusan Aktif</label>
                </div>


                <div class="mt-5 flex flex-wrap justify-end gap-2">
                    <x-ui.button type="reset" variant="outline">Reset</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Simpan Perubahan</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layout.main>
