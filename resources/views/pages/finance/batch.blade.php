<x-layout.main title="Detail Penerbitan SPP">
    <header class="mb-3 flex flex-wrap items-center justify-between gap-3"><h1 class="font-semibold text-fg">Penerbitan #{{ $batch->id }} · {{ $batch->period->format('m/Y') }}</h1><x-ui.button :href="route('spp.batches')" size="sm" variant="outline">Kembali</x-ui.button></header><hr class="my-5 border-line">
    @include('pages.finance.feedback')
    <x-ui.card title="Tagihan dalam Batch">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-4">
            <div class="text-sm">@include('pages.finance.status', ['status' => $batch->status])<p class="mt-2 text-fg-muted">{{ $batch->bills()->count() }} tagihan · Total Rp{{ number_format($batch->bills()->sum('amount'), 0, ',', '.') }} · {{ $batch->skipped_count }} siswa dilewati</p></div>
            @if ($canManage && $batch->status !== 'published')
                <form method="POST" action="{{ route('spp.batches.publish', $batch) }}" data-confirm="Terbitkan seluruh tagihan draf dalam batch ini? Setelah terbit, siswa dapat membayar." data-confirm-button="Ya, terbitkan">@csrf<x-ui.button type="submit" size="sm">{{ $batch->status === 'processing' ? 'Jadwalkan Ulang Penerbitan' : 'Terbitkan Tagihan' }}</x-ui.button></form>
            @endif
        </div>
        @if ($batch->status === 'processing')<p class="mb-4 text-sm text-fg-muted">Penerbitan sedang diproses. Muat ulang halaman untuk melihat hasilnya.</p>@endif
        <x-ui.datatable :headers="['Siswa', 'Periode', 'Nominal', 'Jatuh Tempo', 'Status', 'Aksi']" :paginator="$bills" search-placeholder="Cari siswa...">@include('pages.finance.bill-rows')</x-ui.datatable>
        @if (count($skips))
            <details class="mt-5 text-sm"><summary class="cursor-pointer font-medium">Rincian siswa yang dilewati ({{ count($skips) }})</summary><div class="mt-3 max-h-64 overflow-auto space-y-2">@foreach ($skips as $skip)<p>{{ $skip['name'] }} ({{ $skip['nis'] }}) · {{ $skip['reason'] }}</p>@endforeach</div></details>
        @endif
    </x-ui.card>
</x-layout.main>
