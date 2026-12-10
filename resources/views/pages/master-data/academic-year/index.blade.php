<x-layout.main title="Tahun Ajaran">
    <header class="mb-3">
        <h1 class="font-semibold text-gray-800 dark:text-gray-200">Tahun Ajaran</h1>
        <hr class="border-gray-200 dark:border-gray-800 my-5">
    </header>
    <div class="grid grid-cols-12 gap-4">
        <div class="col-span-12 md:col-span-4">
            @can('master-data.academic-year.create')
            <x-ui.card title="Buat Tahun Ajaran Baru">
                <form action="{{ route('academic-years.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <x-ui.input
                            name="name"
                            id="name"
                            type="text"
                            label="Nama Tahun Ajaran"
                            placeholder="Contoh: 2026 / 2027"
                            value="{{ old('name') }}"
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
                                value="{{ old('start_date') }}"
                                required
                            />
                        </div>
                        <div class="col-span-12 md:col-span-6">
                            <x-ui.input
                                name="end_date"
                                id="end_date"
                                type="date"
                                label="Tanggal Selesai"
                                value="{{ old('end_date') }}"
                                required
                            />
                        </div>
                    </div>
                    <div class="mb-3 text-end">
                        <input id="is_active" name="is_active_checkbox" type="checkbox" class="rounded border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-primary focus:ring-primary">
                        <label for="is_active" class="select-none cursor-pointer text-sm text-gray-700 dark:text-gray-300">Tahun Ajaran Aktif</label>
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
        <div class="col-span-12 md:col-span-8">
            <x-ui.card title="Data Tahun Ajaran">
                <x-ui.datatable
                    :headers="['No', 'Nama', 'Tanggal Mulai', 'Tanggal Selesai', 'Aktif', 'Aksi']"
                    :search-url="route('academic-years.index')"
                    :bulk-delete-url="auth()->user()?->can('master-data.academic-year.delete') ? route('academic-years.destroy', 'bulk') : null"
                    search-placeholder="Cari Tahun Ajaran..."
                    :paginator="$academicYears"
                    empty-message="Belum ada data tahun ajaran."
                >
                    @foreach ($academicYears as $index => $item)
                        <tr class="text-center">
                            <td class="px-4 py-3">
                                <input
                                    type="checkbox"
                                    value="{{ $item->id }}"
                                    data-row-checkbox
                                    class="rounded border-gray-300 dark:border-gray-600 dark:bg-gray-800 text-primary focus:ring-primary cursor-pointer"
                                >
                            </td>
                            <td class="p-3">{{ $academicYears->firstItem() + $index }}</td>
                            <td>{{ $item->name }}</td>
                            <td>{{ \Carbon\Carbon::parse($item->start_date)->locale('id')->translatedFormat('d F Y') }}</td>
                            <td>{{ \Carbon\Carbon::parse($item->end_date)->locale('id')->translatedFormat('d F Y') }}</td>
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
                                    @can('master-data.academic-year.edit')
                                    <div>
                                        <x-ui.button onclick="window.location.href='{{ route('academic-years.edit', $item->id) }}'" type="button" variant="primary">
                                            <x-lucide-pencil class="w-4 h-4" />
                                        </x-ui.button>
                                    </div>
                                    @endcan
                                    @can('master-data.academic-year.delete')
                                    <form action="{{ route('academic-years.destroy', $item->id) }}" method="POST" class="delete-form">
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
