<x-layout.main title="Penerbitan Tagihan SPP">
    <header class="mb-3 flex flex-wrap items-center justify-between gap-3"><h1 class="font-semibold text-fg">Penerbitan Tagihan SPP</h1><x-ui.button :href="route('spp.index')" size="sm">Siapkan Tagihan</x-ui.button></header><hr class="my-5 border-line">
    @include('pages.finance.feedback')
    <x-ui.card title="Riwayat Penerbitan">
        <x-ui.datatable :headers="['Batch', 'Periode', 'Jatuh Tempo', 'Tagihan', 'Dilewati', 'Status', 'Aksi']" :paginator="$batches" search-placeholder="Cari nomor batch atau YYYY-MM...">
            @forelse ($batches as $batch)
                <tr class="text-center"><td class="px-4 py-3">#{{ $batch->id }}</td><td class="px-4 py-3">{{ $batch->period->format('m/Y') }}</td><td class="px-4 py-3">{{ $batch->due_date->format('d/m/Y') }}</td><td class="px-4 py-3">{{ $batch->bills_count }}</td><td class="px-4 py-3">{{ $batch->skipped_count }}</td><td class="px-4 py-3">@include('pages.finance.status', ['status' => $batch->status])</td><td class="px-4 py-3"><x-ui.button :href="route('spp.batches.show', $batch)" size="sm" variant="outline">Detail</x-ui.button></td></tr>
            @empty <tr><td colspan="7" class="px-4 py-8 text-center text-fg-muted">Belum ada penerbitan tagihan.</td></tr> @endforelse
        </x-ui.datatable>
    </x-ui.card>
</x-layout.main>
