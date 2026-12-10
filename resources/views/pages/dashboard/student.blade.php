<x-layout.main title="Dashboard Siswa">
    <header class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg font-semibold text-fg">Halo, {{ $student?->name ?? $user->name }}</h1>
            <p class="mt-1 text-sm text-fg-muted">Informasi siswa, pembayaran, dan jadwal pelajaran Anda.</p>
        </div>
        <p class="text-sm text-fg-muted">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</p>
    </header>
    <div class="space-y-5">
        @include('pages.dashboard.identity', ['person' => $student, 'isStudent' => true])
        <div class="grid grid-cols-1 items-start gap-5 xl:grid-cols-2">
            <x-ui.card title="Tagihan SPP">
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                    <div><p class="text-sm text-fg-muted">Total belum lunas</p><p class="mt-1 text-2xl font-semibold text-fg">Rp{{ number_format($outstanding, 0, ',', '.') }}</p></div>
                    @if ($student)<x-ui.button :href="route('spp.mine')" size="sm" variant="outline">Semua Tagihan</x-ui.button>@endif
                </div>
                <x-ui.table :headers="['Periode', 'Nominal', 'Jatuh Tempo', 'Aksi']" empty-title="Tidak ada tagihan belum lunas.">
                    @foreach ($unpaidBills as $bill)
                        <tr class="text-center">
                            <td>{{ $bill->period->locale('id')->translatedFormat('F Y') }}</td>
                            <td class="whitespace-nowrap">Rp{{ number_format($bill->amount, 0, ',', '.') }}</td>
                            <td class="whitespace-nowrap">{{ $bill->due_date->format('d/m/Y') }}@if ($bill->due_date->lt(today()))<p class="mt-1 text-xs text-red-600">Menunggak</p>@endif</td>
                            <td><x-ui.button :href="route('spp.show', $bill)" size="sm">Bayar</x-ui.button></td>
                        </tr>
                    @endforeach
                </x-ui.table>
                <p class="mt-3 text-xs text-fg-muted">Menampilkan maksimal 5 tagihan dengan jatuh tempo terdekat.</p>
            </x-ui.card>
            <x-ui.card title="Pembayaran Berhasil">
                <p class="mb-5 text-sm text-fg-muted">Lima pembayaran SPP terakhir yang sudah lunas.</p>
                <x-ui.table :headers="['Periode', 'Nominal', 'Tanggal Bayar', 'Kuitansi']" empty-title="Belum ada pembayaran berhasil.">
                    @foreach ($paidBills as $bill)
                        <tr class="text-center">
                            <td>{{ $bill->period->locale('id')->translatedFormat('F Y') }}</td>
                            <td class="whitespace-nowrap">Rp{{ number_format($bill->amount, 0, ',', '.') }}</td>
                            <td>{{ $bill->paid_at?->format('d/m/Y') ?? '—' }}</td>
                            <td><x-ui.button :href="route('spp.show', $bill)" variant="outline" size="sm">Lihat</x-ui.button></td>
                        </tr>
                    @endforeach
                </x-ui.table>
            </x-ui.card>
        </div>
        @include('pages.dashboard.schedule', ['isStudent' => true])
    </div>
</x-layout.main>
