<x-layout.main title="Guru">
    <x-ui.page-header title="Guru" subtitle="Data guru. Guru baru perlu diberi penugasan mengajar sebelum punya jadwal.">
        <x-slot:actions>
            <x-ui.button variant="outline" :href="route('teachers.import')">
                <x-lucide-upload class="h-4 w-4" /> Import
            </x-ui.button>
            <x-ui.button :href="route('teachers.create')">
                <x-lucide-plus class="h-4 w-4" /> Tambah guru
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card>
        <x-ui.datatable
            :headers="['No', ['label' => 'Guru', 'align' => 'left'], 'L/P', ['label' => 'Telepon', 'align' => 'left'], 'Status', 'Aksi']"
            :search-url="route('teachers.index')"
            :bulk-delete-url="route('teachers.destroy', 'bulk')"
            search-placeholder="Cari nama, NIP, atau telepon..."
            :paginator="$teachers"
        >
            @foreach ($teachers as $index => $item)
                <tr class="text-center">
                    <td class="px-4 py-3">
                        <input type="checkbox" value="{{ $item->id }}" data-row-checkbox class="cursor-pointer rounded border-line-strong accent-primary">
                    </td>
                    <td>{{ $teachers->firstItem() + $index }}</td>
                    <td class="text-left">
                        <x-ui.person :name="$item->name" :subtitle="$item->nip" :avatar="$item->user?->avatar_url" />
                    </td>
                    <td>{{ $item->gender }}</td>
                    <td class="text-left text-fg-soft">{{ $item->phone }}</td>
                    <td><x-ui.person-status :status="$item->status" /></td>
                    <td>
                        <div class="flex items-center justify-center gap-0.5">
                            <x-ui.icon-button icon="pencil" title="Edit" :href="route('teachers.edit', $item->id)" />
                            <form action="{{ route('teachers.destroy', $item->id) }}" method="POST" class="delete-form"
                                  data-text="Guru yang punya riwayat akademik tidak bisa dihapus permanen.">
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
</x-layout.main>