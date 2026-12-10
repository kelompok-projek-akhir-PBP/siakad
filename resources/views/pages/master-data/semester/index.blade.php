<x-layout.main title="Semester">
    <x-ui.page-header title="Semester" subtitle="Setiap tahun ajaran punya semester ganjil dan genap. Semester aktif menjadi acuan seluruh modul.">
        <x-slot:actions>
            <x-ui.button onclick="document.getElementById('create-modal').showModal()">
                <x-lucide-plus class="h-4 w-4" /> Tambah semester
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card>
        <x-ui.datatable
            :headers="['No', 'Tahun Ajaran', 'Tipe', 'Mulai', 'Selesai', 'Status', 'Aksi']"
            :search-url="route('semesters.index')"
            :bulk-delete-url="route('semesters.destroy', 'bulk')"
            search-placeholder="Cari semester (ganjil/genap)..."
            :paginator="$semesters"
        >
            @foreach ($semesters as $index => $item)
                <tr class="text-center">
                    <td class="px-4 py-3">
                        <input type="checkbox" value="{{ $item->id }}" data-row-checkbox class="cursor-pointer rounded border-line-strong accent-primary">
                    </td>
                    <td>{{ $semesters->firstItem() + $index }}</td>
                    <td class="font-medium text-fg">{{ $item->academic_year?->name ?? '-' }}</td>
                    <td><x-ui.badge variant="light" size="sm">{{ ucfirst($item->type) }}</x-ui.badge></td>
                    <td class="text-fg-soft">{{ \Carbon\Carbon::parse($item->start_date)->locale('id')->translatedFormat('d M Y') }}</td>
                    <td class="text-fg-soft">{{ \Carbon\Carbon::parse($item->end_date)->locale('id')->translatedFormat('d M Y') }}</td>
                    <td><x-ui.active-badge :active="$item->is_active" /></td>
                    <td>
                        <div class="flex items-center justify-center gap-0.5">
                            <x-ui.icon-button icon="pencil" title="Edit" :href="route('semesters.edit', $item->id)" />
                            <form action="{{ route('semesters.destroy', $item->id) }}" method="POST" class="delete-form">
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

    <x-ui.modal id="create-modal" title="Tambah semester" maxWidth="lg">
        <form id="create-form" action="{{ route('semesters.store') }}" method="POST">
            @csrf
            @include('pages.master-data.semester._fields', ['semester' => null])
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