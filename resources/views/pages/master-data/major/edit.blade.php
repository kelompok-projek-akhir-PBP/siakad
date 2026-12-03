<x-layout.main title="Jurusan">
    <header class="mb-3">
        <h1 class="font-semibold text-gray-800 dark:text-gray-200">Jurusan</h1>
        <hr class="border-gray-200 dark:border-gray-800 my-5">
    </header>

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


                <div class="my-5 grid grid-cols-12 gap-2">
                    <div class="col-span-6"></div>
                    <div class="col-span-3">
                        <x-ui.button type="reset" variant="outline" class="w-full">Reset</x-ui.button>
                    </div>
                    <div class="col-span-3">
                        <x-ui.button type="submit" variant="primary" class="w-full">Simpan Perubahan</x-ui.button>
                    </div>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layout.main>