<x-layout.main title="Jam Pelajaran">
    <x-ui.page-header title="Jam Pelajaran" subtitle="Slot waktu yang dipakai seluruh kelas untuk menyusun jadwal.">
        <x-slot:actions>
            <x-ui.button onclick="document.getElementById('create-modal').showModal()">
                <x-lucide-plus class="h-4 w-4" /> Tambah slot
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.alert type="info" class="mb-4">
        Ubah jam pelajaran hanya di awal semester. Jadwal semester lama ikut memakai jam yang baru.
    </x-ui.alert>

    <x-ui.card>
        <x-ui.datatable
            :headers="['Slot', ['label' => 'Label', 'align' => 'left'], 'Waktu', 'Durasi', 'Tipe', 'Aksi']"
            :search-url="route('period-slots.index')"
            :bulk-delete-url="route('period-slots.destroy', 'bulk')"
            search-placeholder="Cari label atau urutan slot..."
            :paginator="$periodSlots"
        >
            @foreach ($periodSlots as $item)
                @php
                    $start = \Carbon\Carbon::parse($item->start_time);
                    $end = \Carbon\Carbon::parse($item->end_time);
                @endphp
                <tr class="text-center">
                    <td class="px-4 py-3">
                        <input type="checkbox" value="{{ $item->id }}" data-row-checkbox class="cursor-pointer rounded border-line-strong accent-primary">
                    </td>
                    <td class="font-semibold text-fg">{{ $item->slot_number }}</td>
                    <td class="text-left font-medium text-fg">{{ $item->label }}</td>
                    <td class="font-mono text-xs text-fg-soft">{{ $start->format('H:i') }} - {{ $end->format('H:i') }}</td>
                    <td class="text-fg-soft">{{ (int) $start->diffInMinutes($end) }} menit</td>
                    <td>
                        @if ($item->is_break)
                            <x-ui.badge variant="warning" size="sm"><x-lucide-coffee class="h-3 w-3" /> Istirahat</x-ui.badge>
                        @else
                            <x-ui.badge variant="light" size="sm">Pelajaran</x-ui.badge>
                        @endif
                    </td>
                    <td>
                        <div class="flex items-center justify-center gap-0.5">
                            <x-ui.icon-button icon="pencil" title="Edit" :href="route('period-slots.edit', $item->id)" />
                            <form action="{{ route('period-slots.destroy', $item->id) }}" method="POST" class="delete-form">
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

    <x-ui.modal id="create-modal" title="Tambah slot jam pelajaran" maxWidth="lg">
        <form id="create-form" action="{{ route('period-slots.store') }}" method="POST">
            @csrf
            @include('pages.master-data.period-slot._fields', ['periodSlot' => null])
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