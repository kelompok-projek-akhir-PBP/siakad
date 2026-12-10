<x-layout.main title="Laporan SPP">
    <header class="mb-3">
        <h1 class="font-semibold text-gray-800 dark:text-gray-200">Laporan SPP</h1>
        <hr class="my-5 border-line">
    </header>
    @include('pages.finance.partials.feedback')

    <div class="mb-5 flex gap-2" aria-label="Jenis laporan">
        <x-ui.button :href="route('spp.report', array_merge(request()->except('page', 'search', 'status'), ['tab' => 'bills']))" :variant="$tab === 'bills' ? 'primary' : 'outline'">
            Rekap Tagihan
        </x-ui.button>
        <x-ui.button :href="route('spp.report', array_merge(request()->except('page', 'search'), ['tab' => 'transactions']))" :variant="$tab === 'transactions' ? 'primary' : 'outline'">
            Riwayat Transaksi
        </x-ui.button>
    </div>

    <x-ui.card :title="$tab === 'bills' ? 'Rekap Tagihan Bulanan' : 'Riwayat Transaksi'">
        <form method="GET" action="{{ route('spp.report') }}" class="mb-5 grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <x-ui.input type="month" name="period" label="Periode Tagihan" :value="$period" required />
            <x-ui.select name="classroom_id" label="Kelas" placeholder="Pilih kelas" required>
                @foreach ($classrooms as $classroom)
                    <x-ui.option :value="$classroom->id" :selected="(int) request('classroom_id') === $classroom->id">
                        {{ \App\Support\ClassroomName::of($classroom) }} · {{ $classroom->academic_year->name }}
                    </x-ui.option>
                @endforeach
            </x-ui.select>
            @if ($tab === 'transactions')
                <x-ui.select name="status" label="Status Transaksi">
                    <x-ui.option value="">Semua status</x-ui.option>
                    @foreach (['pending' => 'Menunggu Pembayaran', 'review' => 'Perlu Pemeriksaan', 'succeeded' => 'Berhasil', 'expired' => 'Kedaluwarsa', 'failed' => 'Gagal', 'creating' => 'Membuat Checkout'] as $value => $label)
                        <x-ui.option :value="$value" :selected="request('status') === $value">{{ $label }}</x-ui.option>
                    @endforeach
                </x-ui.select>
            @endif
            <x-ui.button type="submit" variant="outline">Tampilkan</x-ui.button>
        </form>

        @if ($tab === 'bills')
            @if ($hasClassroomFilter)
                <div class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach (['billed' => 'Total Tagihan', 'paid' => 'Pembayaran Bruto', 'outstanding' => 'Belum Lunas', 'overdue' => 'Tunggakan'] as $key => $label)
                        <div class="rounded-lg border border-line bg-surface-muted p-4">
                            <p class="text-xs text-fg-muted">{{ $label }}</p>
                            <p class="mt-2 text-lg font-semibold">Rp{{ number_format($totals[$key], 0, ',', '.') }}</p>
                        </div>
                    @endforeach
                </div>
                <p class="mb-5 text-xs text-fg-muted">
                    Biaya gateway: {{ $feesKnown ? 'Rp'.number_format($fees, 0, ',', '.') : 'Belum tersedia dari laporan settlement Xendit' }}.
                    Penerimaan bersih: {{ $feesKnown ? 'Rp'.number_format($totals['paid'] - $fees, 0, ',', '.') : 'Menunggu biaya settlement' }}.
                    Rekap mengikuti periode tagihan.
                </p>
            @endif
            <x-ui.datatable
                :headers="['Siswa', 'Periode', 'Nominal', 'Jatuh Tempo', 'Status', 'Aksi']"
                :paginator="$bills"
                :query-params="['tab' => $tab, 'period' => $period, 'classroom_id' => request('classroom_id')]"
                :empty-message="$hasClassroomFilter ? 'Belum ada tagihan untuk periode ini.' : 'Pilih kelas terlebih dahulu untuk menampilkan laporan.'"
            >
                @include('pages.finance.partials.bill-rows')
            </x-ui.datatable>
        @else
            <x-ui.datatable
                :headers="['Siswa / Periode', 'Referensi', 'Nominal', 'Status', 'Waktu', 'Aksi']"
                :paginator="$attempts"
                :query-params="['tab' => $tab, 'period' => $period, 'classroom_id' => request('classroom_id'), 'status' => request('status')]"
                search-placeholder="Cari siswa atau referensi..."
                :empty-message="$hasClassroomFilter ? 'Belum ada transaksi sesuai filter.' : 'Pilih kelas terlebih dahulu untuk menampilkan laporan.'"
            >
                @foreach ($attempts as $attempt)
                    <tr class="text-center">
                        <td class="px-4 py-3 text-left">
                            {{ $attempt->bill->identity_snapshot['name'] }}
                            <p class="mt-1 text-xs text-fg-muted">{{ $attempt->bill->period->format('m/Y') }} · Rev. {{ $attempt->bill_revision }}</p>
                        </td>
                        <td class="px-4 py-3"><p class="max-w-48 break-all text-xs">{{ $attempt->reference_id }}</p></td>
                        <td class="px-4 py-3">Rp{{ number_format($attempt->amount, 0, ',', '.') }}</td>
                        <td class="px-4 py-3">@include('pages.finance.partials.status', ['status' => $attempt->status])</td>
                        <td class="px-4 py-3 text-xs">{{ $attempt->created_at->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">
                            <x-ui.button :href="route('spp.show', $attempt->spp_bill_id)" variant="outline" size="sm">Detail</x-ui.button>
                        </td>
                    </tr>
                @endforeach
            </x-ui.datatable>
        @endif
    </x-ui.card>
</x-layout.main>
