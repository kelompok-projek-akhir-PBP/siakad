<x-layout.main title="Transaksi Pembayaran SPP">
    <h1 class="mb-3 font-semibold text-fg">Transaksi Pembayaran SPP</h1><hr class="my-5 border-line">
    @include('pages.finance.feedback')
    <x-ui.card title="Riwayat Transaksi">
        <form method="GET" action="{{ route('spp.transactions') }}" class="mb-5 flex flex-wrap items-end gap-3"><div class="w-full sm:w-60"><x-ui.select name="status" label="Status Transaksi"><x-ui.option value="">Semua status</x-ui.option>@foreach (['pending' => 'Menunggu Pembayaran', 'review' => 'Perlu Pemeriksaan', 'succeeded' => 'Berhasil', 'expired' => 'Kedaluwarsa', 'failed' => 'Gagal', 'creating' => 'Membuat Checkout'] as $value => $label)<x-ui.option :value="$value" :selected="request('status') === $value">{{ $label }}</x-ui.option>@endforeach</x-ui.select></div><x-ui.button type="submit" variant="outline" size="sm">Tampilkan</x-ui.button></form>
        <x-ui.datatable :headers="['Siswa / Periode', 'Referensi', 'Nominal', 'Status', 'Waktu', 'Aksi']" :paginator="$attempts" :query-params="['status' => request('status')]" search-placeholder="Cari siswa atau referensi...">
            @forelse ($attempts as $attempt)
                <tr class="text-center"><td class="px-4 py-3 text-left">{{ $attempt->bill->identity_snapshot['name'] }}<p class="mt-1 text-xs text-fg-muted">{{ $attempt->bill->period->format('m/Y') }} · Rev. {{ $attempt->bill_revision }}</p></td><td class="px-4 py-3"><p class="max-w-48 break-all text-xs">{{ $attempt->reference_id }}</p></td><td class="px-4 py-3">Rp{{ number_format($attempt->amount, 0, ',', '.') }}</td><td class="px-4 py-3">@include('pages.finance.status', ['status' => $attempt->status])</td><td class="px-4 py-3 text-xs">{{ $attempt->created_at->format('d/m/Y H:i') }}</td><td class="px-4 py-3"><x-ui.button :href="route('spp.show', $attempt->spp_bill_id)" variant="outline" size="sm">Detail</x-ui.button></td></tr>
            @empty <tr><td colspan="6" class="px-4 py-8 text-center text-fg-muted">Belum ada transaksi sesuai filter.</td></tr> @endforelse
        </x-ui.datatable>
    </x-ui.card>
</x-layout.main>
