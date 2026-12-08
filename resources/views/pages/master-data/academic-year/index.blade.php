<x-layout.main title="Tahun Ajaran">
    <header class="mb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <h1 class="font-semibold text-gray-800 dark:text-gray-200">Tahun Ajaran</h1>
        <x-ui.button type="button" variant="success" onclick="document.getElementById('create-modal').showModal()" class="inline-flex items-center gap-2">
            <x-lucide-plus class="w-4 h-4" />
            <span>Tambah Tahun Ajaran</span>
        </x-ui.button>
    </header>

    <hr class="border-gray-200 dark:border-gray-800 my-5">
    
    <div class="grid grid-cols-12 gap-4">
        <div class="col-span-12">
            <x-ui.card title="Data Tahun Ajaran">
                <x-ui.datatable
                    :headers="['No', 'Nama', 'Tanggal Mulai', 'Tanggal Selesai', 'Aktif', 'Aksi']"
                    :search-url="route('academic-years.index')"
                    :bulk-delete-url="route('academic-years.destroy', 'bulk')"
                    search-placeholder="Cari Tahun Ajaran..."
                    :paginator="$academicYears"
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
                                    <div>
                                        <x-ui.button type="button" variant="primary" onclick="openEditModal(this)"
                                            data-action="{{ route('academic-years.update', $item->id) }}" data-name="{{ $item->name }}"
                                            data-start-date="{{ \Carbon\Carbon::parse($item->start_date)->format('Y-m-d') }}"
                                            data-end-date="{{ \Carbon\Carbon::parse($item->end_date)->format('Y-m-d') }}"
                                            data-is-active="{{ $item->is_active ? '1' : '0' }}">
                                            <x-lucide-pencil class="w-4 h-4" />
                                        </x-ui.button>
                                    </div>
                                    <form action="{{ route('academic-years.destroy', $item->id) }}" method="POST" class="delete-form">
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
                </x-ui.datatable>
            </x-ui.card>
        </div>
    </div>

    @include('pages.master-data.academic-year.create')
    @include('pages.master-data.academic-year.edit')
</x-layout.main>
