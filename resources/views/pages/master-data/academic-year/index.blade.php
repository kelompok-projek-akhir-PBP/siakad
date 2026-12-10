<x-layout.main title="Tahun Ajaran">
    <x-ui.page-header title="Tahun Ajaran" subtitle="Periode belajar sekolah. Hanya satu tahun ajaran yang bisa aktif pada satu waktu.">
        <x-slot:actions>
            <x-ui.button onclick="document.getElementById('create-modal').showModal()">
                <x-lucide-plus class="h-4 w-4" /> Tambah tahun ajaran
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card>
        <x-ui.datatable
            :headers="['No', 'Nama', 'Mulai', 'Selesai', 'Status', 'Aksi']"
            :search-url="route('academic-years.index')"
            :bulk-delete-url="route('academic-years.destroy', 'bulk')"
            search-placeholder="Cari tahun ajaran..."
            :paginator="$academicYears"
        >
            @foreach ($academicYears as $index => $item)
                <tr class="text-center">
                    <td class="px-4 py-3">
                        <input type="checkbox" value="{{ $item->id }}" data-row-checkbox class="cursor-pointer rounded border-line-strong accent-primary">
                    </td>
                    <td>{{ $academicYears->firstItem() + $index }}</td>
                    <td class="font-medium text-fg">{{ $item->name }}</td>
                    <td class="text-fg-soft">{{ \Carbon\Carbon::parse($item->start_date)->locale('id')->translatedFormat('d M Y') }}</td>
                    <td class="text-fg-soft">{{ \Carbon\Carbon::parse($item->end_date)->locale('id')->translatedFormat('d M Y') }}</td>
                    <td><x-ui.active-badge :active="$item->is_active" /></td>
                    <td>
                        <div class="flex items-center justify-center gap-0.5">
                            <x-ui.icon-button icon="pencil" title="Edit" :href="route('academic-years.edit', $item->id)" />
                            <form action="{{ route('academic-years.destroy', $item->id) }}" method="POST" class="delete-form">
                                @csrf
                                @method('DELETE')
                                <x-ui.icon-button icon="trash-2" title="Hapus" tone="danger" type="submit" />
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-ui.datatable>
    </x-ui.card>

    <x-ui.modal id="create-modal" title="Tambah tahun ajaran" maxWidth="lg">
        <form id="create-form" action="{{ route('academic-years.store') }}" method="POST">
            @csrf
            @include('pages.master-data.academic-year._fields', ['academicYear' => null])
        </form>

        <x-slot:footer>
            <x-ui.button variant="outline" size="sm" onclick="document.getElementById('create-modal').close()">Batal</x-ui.button>
            <x-ui.button type="submit" size="sm" form="create-form">Simpan</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    @if ($errors->any())
        <script>document.getElementById('create-modal').showModal();</script>
    @endif
</x-layout.main>