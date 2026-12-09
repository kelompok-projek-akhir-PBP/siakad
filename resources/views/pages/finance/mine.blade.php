<x-layout.main title="SPP Saya">
    <h1 class="mb-3 font-semibold text-fg">SPP Saya</h1><hr class="my-5 border-line">
    @include('pages.finance.feedback')
    <div class="mb-5 max-w-sm"><x-ui.card title="Total Belum Lunas"><p class="text-2xl font-semibold text-fg">Rp{{ number_format($outstanding, 0, ',', '.') }}</p><p class="mt-2 text-xs text-fg-muted">Termasuk tagihan yang sudah melewati jatuh tempo.</p></x-ui.card></div>
    <x-ui.card title="Tagihan & Riwayat SPP">
        <p class="mb-4 text-sm text-fg-muted">Pilih detail tagihan untuk membayar atau mencetak kuitansi pembayaran.</p>
        <x-ui.datatable :headers="['Siswa', 'Periode', 'Nominal', 'Jatuh Tempo', 'Status', 'Aksi']" :paginator="$bills" search-placeholder="Cari periode, contoh 2026-12...">@include('pages.finance.bill-rows')</x-ui.datatable>
    </x-ui.card>
</x-layout.main>
