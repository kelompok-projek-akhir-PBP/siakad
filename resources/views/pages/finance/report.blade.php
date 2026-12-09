<x-layout.main title="Laporan SPP">
    <h1 class="mb-3 font-semibold text-fg">Laporan SPP</h1><hr class="my-5 border-line">
    @include('pages.finance.feedback')
    <x-ui.card title="Rekap Tagihan Bulanan">
        <form method="GET" action="{{ route('spp.report') }}" class="mb-5 flex flex-wrap items-end gap-3"><div class="w-full sm:w-48"><x-ui.input type="month" name="period" label="Periode Tagihan" :value="$period" required /></div><div class="w-full sm:w-72"><x-ui.select name="classroom_id" label="Kelas" placeholder="Semua kelas"><x-ui.option value="">Semua kelas</x-ui.option>@foreach ($classrooms as $classroom)<x-ui.option :value="$classroom->id" :selected="(int) request('classroom_id') === $classroom->id">{{ \App\Support\ClassroomName::of($classroom) }} · {{ $classroom->academic_year->name }}</x-ui.option>@endforeach</x-ui.select></div><x-ui.button type="submit" variant="outline" size="sm">Tampilkan</x-ui.button></form>
        <div class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach (['billed' => 'Total Tagihan', 'paid' => 'Pembayaran Bruto', 'outstanding' => 'Belum Lunas', 'overdue' => 'Tunggakan'] as $key => $label)<div class="rounded-lg border border-line bg-surface-muted p-4"><p class="text-xs text-fg-muted">{{ $label }}</p><p class="mt-2 text-lg font-semibold">Rp{{ number_format($totals[$key], 0, ',', '.') }}</p></div>@endforeach
        </div>
        <p class="mb-5 text-xs text-fg-muted">Biaya gateway: {{ $feesKnown ? 'Rp'.number_format($fees, 0, ',', '.') : 'Belum tersedia dari laporan settlement Xendit' }} · Penerimaan bersih: {{ $feesKnown ? 'Rp'.number_format($totals['paid'] - $fees, 0, ',', '.') : 'Menunggu biaya settlement' }}. Rekap mengikuti periode tagihan; pembayaran ganda yang perlu pemeriksaan tidak dihitung sebagai pelunasan kedua.</p>
        <x-ui.datatable :headers="['Siswa', 'Periode', 'Nominal', 'Jatuh Tempo', 'Status', 'Aksi']" :paginator="$bills" :query-params="['period' => $period, 'classroom_id' => request('classroom_id')]">@include('pages.finance.bill-rows')</x-ui.datatable>
    </x-ui.card>
</x-layout.main>
