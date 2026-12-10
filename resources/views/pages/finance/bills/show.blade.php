<x-layout.main title="Detail Tagihan SPP">
    <div class="spp-screen">
        <header class="mb-3 flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-semibold text-gray-800 dark:text-gray-200">Detail Tagihan SPP</h1>
            <x-ui.button
                :href="$canViewFinance ? route('spp.index', ['academic_year_id' => $bill->academic_year_id, 'classroom_id' => $bill->classroom_id, 'period' => $bill->period->format('Y-m')]) : route('spp.mine')"
                variant="outline"
                size="sm"
            >
                Kembali
            </x-ui.button>
        </header>
        <hr class="my-5 border-line">
        @include('pages.finance.partials.feedback')
    </div>
    <div id="spp-receipt" class="max-w-3xl">
        <x-ui.card :title="$bill->status === 'paid' ? 'Kuitansi Pembayaran SPP' : 'Rincian Tagihan SPP'">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <p class="font-semibold">{{ config('app.name') }}</p>
                @include('pages.finance.partials.status', ['status' => $bill->status])
            </div>
            <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-fg-muted">Nomor Tagihan</dt>
                    <dd class="mt-1 font-medium">SPP-{{ str_pad($bill->id, 8, '0', STR_PAD_LEFT) }} / Rev. {{ $bill->revision }}</dd>
                </div>
                <div>
                    <dt class="text-fg-muted">Periode</dt>
                    <dd class="mt-1 font-medium">{{ $bill->period->translatedFormat('F Y') }}</dd>
                </div>
                <div>
                    <dt class="text-fg-muted">Nama Siswa / NIS</dt>
                    <dd class="mt-1 font-medium">{{ $bill->identity_snapshot['name'] }} / {{ $bill->identity_snapshot['nis'] }}</dd>
                </div>
                <div>
                    <dt class="text-fg-muted">Kelas saat Penerbitan</dt>
                    <dd class="mt-1 font-medium">{{ $bill->identity_snapshot['classroom'] }}</dd>
                </div>
                <div>
                    <dt class="text-fg-muted">Tarif</dt>
                    <dd class="mt-1 font-medium">{{ $bill->rate_name }}</dd>
                </div>
                <div>
                    <dt class="text-fg-muted">Jatuh Tempo</dt>
                    <dd class="mt-1 font-medium">{{ $bill->due_date->format('d/m/Y') }}</dd>
                </div>
                @if ($bill->paid_at)
                    <div>
                        <dt class="text-fg-muted">Pembayaran Diverifikasi</dt>
                        <dd class="mt-1 font-medium">{{ $bill->paid_at->format('d/m/Y H:i') }}</dd>
                    </div>
                @endif
            </dl>
            <div class="mt-5 border-t border-line pt-4">
                <p class="text-sm text-fg-muted">{{ $bill->status === 'paid' ? 'Total Dibayar' : 'Total Tagihan' }}</p>
                <p class="mt-1 text-2xl font-semibold">Rp{{ number_format($bill->amount, 0, ',', '.') }}</p>
                <p class="mt-2 text-xs text-fg-muted">Biaya gateway ditanggung sekolah. Pembayaran penuh untuk satu periode SPP.</p>
            </div>
            @if ($bill->status === 'paid')
                @php $paidAttempt = $attempts->firstWhere('status', 'succeeded'); @endphp
                <p class="mt-4 break-all text-xs text-fg-muted">Referensi pembayaran: {{ $paidAttempt?->gateway_payment_id }}</p>
                <div class="spp-screen mt-5">
                    <x-ui.button size="sm" onclick="window.print()" variant="outline">Cetak Kuitansi</x-ui.button>
                </div>
            @endif
            @if ($bill->cancellation_reason)
                <p class="mt-4 text-sm text-red-600 dark:text-red-400">Alasan pembatalan: {{ $bill->cancellation_reason }}</p>
            @endif
            @if ($bill->status === 'unpaid' && auth()->user()->student?->id === $bill->student_id)
                <form class="spp-screen mt-5" method="POST" action="{{ route('spp.pay', $bill) }}">
                    @csrf
                    <x-ui.button type="submit" class="w-full sm:w-auto">
                        <x-lucide-wallet class="w-4 h-4" />
                        Bayar
                    </x-ui.button>
                </form>
            @endif
        </x-ui.card>
    </div>
    <div class="spp-screen mt-5 space-y-5">
        <x-ui.card title="Riwayat Transaksi">
            <p class="mb-4 text-sm text-fg-muted">Status lunas diperbarui setelah verifikasi Xendit. Jika baru selesai membayar, tekan Periksa Status.</p>
            <x-ui.table :headers="[['label' => 'Referensi'], ['label' => 'Status'], ['label' => 'Keterangan'], ['label' => 'Aksi']]">
                @forelse ($attempts as $attempt)
                    <tr>
                        <td class="p-3">
                            <p class="max-w-56 break-all text-xs">{{ $attempt->reference_id }}</p>
                            <p class="mt-1 text-xs text-fg-muted">{{ $attempt->created_at->format('d/m/Y H:i') }}</p>
                        </td>
                        <td class="p-3">@include('pages.finance.partials.status', ['status' => $attempt->status])</td>
                        <td class="p-3">
                            <p class="max-w-sm text-xs">{{ $attempt->review_reason ?? ($attempt->expires_at ? 'Checkout berlaku sampai '.$attempt->expires_at->format('d/m/Y H:i') : '—') }}</p>
                        </td>
                        <td class="p-3">
                        @if ($canManage || auth()->user()->student?->id === $bill->student_id)
                            <form method="POST" action="{{ route('spp.reconcile', $attempt) }}" class="flex min-w-48 flex-wrap items-end gap-2">
                                @csrf
                                @if ($canManage && ! $attempt->gateway_session_id)
                                    <div class="w-60">
                                        <x-ui.input name="session_id" label="ID Payment Session" placeholder="ps-..." required />
                                    </div>
                                @endif
                                @if ($attempt->gateway_session_id || $canManage)
                                    <x-ui.button type="submit" variant="outline" size="sm">Periksa Status</x-ui.button>
                                @endif
                            </form>
                        @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-6 text-center text-fg-muted">Belum ada transaksi pembayaran.</td></tr>
                @endforelse
            </x-ui.table>
        </x-ui.card>
        @if ($canManage && $bill->status === 'unpaid')
            <x-ui.card title="Koreksi Tagihan">
                <form
                    method="POST"
                    action="{{ route('spp.cancel', $bill) }}"
                    class="max-w-xl space-y-3"
                    data-confirm="Batalkan tagihan ini? Pastikan seluruh transaksi sudah diperiksa."
                    data-confirm-button="Ya, batalkan tagihan"
                >
                    @csrf
                    <x-ui.input name="reason" label="Alasan Pembatalan" required minlength="5" maxlength="1000" />
                    <p class="text-xs text-fg-muted">Pembatalan hanya tersedia jika tidak ada transaksi aktif atau yang perlu pemeriksaan. Riwayat tetap disimpan.</p>
                    <x-ui.button type="submit" variant="danger" size="sm">Batalkan Tagihan</x-ui.button>
                </form>
            </x-ui.card>
        @endif
        @if ($canManage && $audit->isNotEmpty())
            <x-ui.card title="Riwayat Koreksi">
                @foreach ($audit as $log)
                    <p class="mb-2 text-sm">{{ $log->created_at->format('d/m/Y H:i') }} · {{ $log->action }} · {{ $log->reason }}</p>
                @endforeach
            </x-ui.card>
        @endif
    </div>
    <style>
        @media print {
            body * { visibility: hidden; }
            #spp-receipt, #spp-receipt * { visibility: visible; }
            #spp-receipt { position: absolute; left: 0; top: 0; width: 100%; max-width: none; color: black; }
            #spp-receipt .spp-screen, #spp-receipt .spp-screen * { display: none; }
        }
    </style>
</x-layout.main>
