<x-layout.main title="Jurusan">
    <header class="mb-3">
        <h1 class="text-gray-800 dark:text-gray-200">Jurusan</h1>
        <hr class="text-gray-200 my-5">
    </header>

    <div class="grid grid-cols-12 gap-4">
        {{-- Kolom Kiri: Form Tambah --}}
        <div class="col-span-12 md:col-span-4">
            <x-ui.card title="Buat Jurusan Baru">
                <form action="{{ route('majors.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <x-ui.input
                            type="text"
                            name="name"
                            id="name"
                            label="Nama Jurusan"
                            value="{{ old('name') }}"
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
                            value="{{ old('abbr') }}"
                            placeholder="Contoh: RPL"
                            required
                        />
                    </div>

                    <div class="mb-3 text-end">
                        <input id="is_active" name="is_active_checkbox" type="checkbox">
                        <label for="is_active" class="select-none cursor-pointer text-sm">Jurusan Aktif</label>
                    </div>

                    <div class="my-5 grid grid-cols-12 gap-2">
                        <div class="col-span-12">
                            <x-ui.button type="submit" variant="primary" class="w-full">Kirim</x-ui.button>
                        </div>
                        <div class="col-span-12">
                            <x-ui.button type="reset" variant="outline" class="w-full">Reset</x-ui.button>
                        </div>
                    </div>
                </form>
            </x-ui.card>
        </div>

        {{-- Kolom Kanan: Pencarian + Tabel + Pagination --}}
        <div class="col-span-12 md:col-span-8">
            <x-ui.card title="Data Jurusan">
                <form action="{{ route('majors.index') }}" method="GET">
                    <x-ui.input
                        id="search"
                        name="search"
                        placeholder="Cari Jurusan"
                        value="{{ request('search') }}"
                    />
                    <button type="submit" class="d-none"></button>
                </form>

                <x-ui.table :striped="true" :headers="['No', 'Nama', 'Singkatan', 'Aktif', 'Aksi']">
                    @foreach ($majors as $index => $item)
                        <tr class="text-center">
                            <td class="p-3">{{ $index + 1 }}</td>
                            <td>{{ $item->name }}</td>
                            <td>{{ $item->abbrevation }}</td>
                            <td>{{ $item->is_active }}</td>
                            <td class="px-3">
                                <div class="flex gap-1 items-center justify-center">
                                    <x-ui.button
                                        onclick="window.location.href='{{ route('majors.edit', $item->id) }}'"
                                        type="button"
                                        variant="primary"
                                    >
                                        <x-lucide-pencil class="w-4 h-4" />
                                    </x-ui.button>

                                    <form action="{{ route('majors.destroy', $item->id) }}" method="POST" class="delete-form">
                                        @csrf
                                        @method('DELETE')
                                        <x-ui.button type="submit" variant="danger">
                                            <x-lucide-trash class="w-4 h-4" />
                                        </x-ui.button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.table>

                <div class="my-3">
                    {{ $majors->links() }}
                </div>
            </x-ui.card>
        </div>
    </div>
</x-layout.main>