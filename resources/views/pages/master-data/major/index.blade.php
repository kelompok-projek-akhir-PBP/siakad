<x-layout.main title="Jurusan">
    <x-ui.page-header title="Jurusan" subtitle="Singkatan jurusan dipakai pada nama kelas dan berlaku di seluruh riwayat.">
        <x-slot:actions>
            <x-ui.button onclick="document.getElementById('create-modal').showModal()">
                <x-lucide-plus class="h-4 w-4" /> Tambah jurusan
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card>
        <x-ui.datatable
            :headers="['No', ['label' => 'Nama', 'align' => 'left'], 'Singkatan', 'Status', 'Aksi']"
            :search-url="route('majors.index')"
            :bulk-delete-url="route('majors.destroy', 'bulk')"
            search-placeholder="Cari jurusan..."
            :paginator="$majors"
        >
            @foreach ($majors as $index => $item)
                <tr class="text-center">
                    <td class="px-4 py-3">
                        <input type="checkbox" value="{{ $item->id }}" data-row-checkbox class="cursor-pointer rounded border-line-strong accent-primary">
                    </td>
                    <td>{{ $majors->firstItem() + $index }}</td>
                    <td class="text-left font-medium text-fg">{{ $item->name }}</td>
                    <td><x-ui.badge variant="light" size="sm">{{ $item->abbrevation }}</x-ui.badge></td>
                    <td><x-ui.active-badge :active="$item->is_active" /></td>
                    <td>
                        <div class="flex items-center justify-center gap-0.5">
                            <x-ui.icon-button icon="pencil" title="Edit" :href="route('majors.edit', $item->id)" />
                            <form action="{{ route('majors.destroy', $item->id) }}" method="POST" class="delete-form">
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

    <x-ui.modal id="create-modal" title="Tambah jurusan" maxWidth="md">
        <form id="create-form" action="{{ route('majors.store') }}" method="POST">
            @csrf
            @include('pages.master-data.major._fields', ['major' => null])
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