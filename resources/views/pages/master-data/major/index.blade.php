<x-layout.main title="Jurusan">
    <header class="mb-3">
        <h1 class="font-semibold text-gray-800 dark:text-gray-200">Jurusan</h1>
        <hr class="border-gray-200 dark:border-gray-800 my-5">
    </header>

    <div class="grid grid-cols-12 gap-4">
        {{-- Kolom Kiri: Form Tambah --}}
        <div class="col-span-12 md:col-span-4">
            @can('master-data.major.create')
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
                            value="{{ old('abbrevation') }}"
                            placeholder="Contoh: RPL"
                            required
                        />
                    </div>

                    <div class="mb-3 text-end">
                        <input id="is_active" name="is_active_checkbox" type="checkbox" class="rounded border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-primary focus:ring-primary">
                        <label for="is_active" class="select-none cursor-pointer text-sm text-gray-700 dark:text-gray-300">Jurusan Aktif</label>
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
            @endcan
        </div>

        {{-- Kolom Kanan: Pencarian + Tabel + Pagination --}}
        <div class="col-span-12 md:col-span-8">
            <x-ui.card title="Data Jurusan">
                <x-ui.datatable
                    :headers="['No', 'Nama', 'Singkatan', 'Aktif', 'Aksi']"
                    :search-url="route('majors.index')"
                    :bulk-delete-url="auth()->user()?->can('master-data.major.delete') ? route('majors.destroy', 'bulk') : null"
                    search-placeholder="Cari Jurusan..."
                    :paginator="$majors"
                    empty-message="Belum ada data jurusan."
                >
                    @foreach ($majors as $index => $item)
                        <tr class="text-center">
                            <td class="px-4 py-3">
                                <input
                                    type="checkbox"
                                    value="{{ $item->id }}"
                                    data-row-checkbox
                                    class="rounded border-gray-300 dark:border-gray-600 dark:bg-gray-800 text-primary focus:ring-primary cursor-pointer"
                                >
                            </td>
                            <td class="p-3">{{ $majors->firstItem() + $index }}</td>
                            <td>{{ $item->name }}</td>
                            <td>{{ $item->abbrevation }}</td>
                            <td>
                                @if ($item->is_active)
                                    <x-ui.badge variant="success">
                                        <x-lucide-check-circle class="w-3.5 h-3.5" />
                                        Aktif
                                    </x-ui.badge>
                                @else
                                    <x-ui.badge variant="danger">
                                        <x-lucide-x-circle class="w-3.5 h-3.5" />
                                        Tidak Aktif
                                    </x-ui.badge>
                                @endif
                            </td>
                            <td class="px-3">
                                <div class="flex gap-1 items-center justify-center">
                                    @can('master-data.major.edit')
                                    <x-ui.button
                                        onclick="window.location.href='{{ route('majors.edit', $item->id) }}'"
                                        type="button"
                                        variant="primary"
                                    >
                                        <x-lucide-pencil class="w-4 h-4" />
                                    </x-ui.button>
                                    @endcan

                                    @can('master-data.major.delete')
                                    <form action="{{ route('majors.destroy', $item->id) }}" method="POST" class="delete-form">
                                        @csrf
                                        @method('DELETE')
                                        <x-ui.button type="submit" variant="danger">
                                            <x-lucide-trash class="w-4 h-4" />
                                        </x-ui.button>
                                    </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.datatable>
            </x-ui.card>
        </div>
    </div>
</x-layout.main>
