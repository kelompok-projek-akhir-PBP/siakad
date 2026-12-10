<x-layout.main title="Mata Pelajaran">
    <x-ui.page-header title="Mata Pelajaran" subtitle="Katalog mata pelajaran beserta KKM dan bobot nilai akhir.">
        <x-slot:actions>
            <x-ui.button onclick="document.getElementById('create-modal').showModal()">
                <x-lucide-plus class="h-4 w-4" /> Tambah mata pelajaran
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card>
        <x-ui.datatable
            :headers="['No', ['label' => 'Nama', 'align' => 'left'], 'KKM', 'Bobot (Aktif / Pelajaran / Ujian)', 'Status', 'Aksi']"
            :search-url="route('subjects.index')"
            :bulk-delete-url="route('subjects.destroy', 'bulk')"
            search-placeholder="Cari mata pelajaran..."
            :paginator="$subjects"
        >
            @foreach ($subjects as $index => $item)
                <tr class="text-center">
                    <td class="px-4 py-3">
                        <input type="checkbox" value="{{ $item->id }}" data-row-checkbox class="cursor-pointer rounded border-line-strong accent-primary">
                    </td>
                    <td>{{ $subjects->firstItem() + $index }}</td>
                    <td class="text-left">
                        <p class="font-medium text-fg">{{ $item->name }}</p>
                        @if ($item->description)
                            <p class="mt-0.5 line-clamp-1 max-w-xs text-xs text-fg-muted">{{ $item->description }}</p>
                        @endif
                    </td>
                    <td class="font-medium text-fg">{{ $item->kkm }}</td>
                    <td class="font-mono text-xs text-fg-soft">{{ $item->weight_activity }} / {{ $item->weight_lesson }} / {{ $item->weight_exam }}</td>
                    <td><x-ui.active-badge :active="$item->is_active" /></td>
                    <td>
                        <div class="flex items-center justify-center gap-0.5">
                            <x-ui.icon-button icon="pencil" title="Edit" :href="route('subjects.edit', $item->id)" />
                            <form action="{{ route('subjects.destroy', $item->id) }}" method="POST" class="delete-form">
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

    <x-ui.modal id="create-modal" title="Tambah mata pelajaran" maxWidth="lg">
        <form id="create-form" action="{{ route('subjects.store') }}" method="POST">
            @csrf
            @include('pages.master-data.subject._fields', ['subject' => null])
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