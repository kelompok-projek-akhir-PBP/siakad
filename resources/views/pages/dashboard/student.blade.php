<x-ui.card flush>
    <x-slot:header>
        <h3 class="text-[15px] font-semibold leading-tight tracking-tight text-fg">Tagihan SPP</h3>
        @if ($student)
            <a href="{{ route('spp.mine') }}" class="text-xs font-medium text-primary hover:underline dark:text-primary-light">Semua tagihan</a>
        @endif
    </x-slot:header>

    <div class="border-b border-line px-5 py-4 {{ $outstanding > 0 ? 'bg-amber-500/5' : '' }}">
        <p class="text-xs text-fg-muted">Total belum lunas</p>
        <p class="mt-1 text-2xl font-semibold {{ $outstanding > 0 ? 'text-fg' : 'text-emerald-600 dark:text-emerald-400' }}">
            Rp{{ number_format($outstanding, 0, ',', '.') }}
        </p>
    </div>

    @forelse ($unpaidBills as $bill)
        @php $overdue = $bill->due_date->lt(today()); @endphp
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3.5 last:border-b-0">
            <div class="min-w-0">
                <p class="text-sm font-medium text-fg">{{ $bill->period->locale('id')->translatedFormat('F Y') }}</p>
                <p class="mt-0.5 text-xs text-fg-muted">
                    Jatuh tempo {{ $bill->due_date->locale('id')->isoFormat('D MMM YYYY') }}
                    @if ($overdue)
                        <x-ui.badge variant="danger" size="sm" class="ml-1">Menunggak</x-ui.badge>
                    @endif
                </p>
            </div>
            <div class="flex items-center gap-3">
                <span class="text-sm font-semibold text-fg">Rp{{ number_format($bill->amount, 0, ',', '.') }}</span>
                <x-ui.button :href="route('spp.show', $bill)" size="sm">Bayar</x-ui.button>
            </div>
        </div>
    @empty
        <x-ui.empty icon="check" title="Tidak ada tagihan" text="Semua SPP kamu sudah lunas." />
    @endforelse

    @if ($paidBills->isNotEmpty())
        <details class="group border-t border-line">
            <summary class="flex cursor-pointer select-none items-center justify-between px-5 py-3 text-xs font-medium text-primary hover:bg-surface-muted/60 dark:text-primary-light">
                Riwayat pembayaran ({{ $paidBills->count() }})
                <x-lucide-chevron-down class="h-4 w-4 transition-transform group-open:rotate-180" />
            </summary>
            @foreach ($paidBills as $bill)
                <a href="{{ route('spp.show', $bill) }}" class="flex items-center justify-between gap-3 border-t border-line px-5 py-3 hover:bg-surface-muted/60">
                    <div class="min-w-0">
                        <p class="text-sm text-fg">{{ $bill->period->locale('id')->translatedFormat('F Y') }}</p>
                        <p class="text-xs text-fg-muted">Dibayar {{ $bill->paid_at?->format('d/m/Y') ?? '-' }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-medium text-fg">Rp{{ number_format($bill->amount, 0, ',', '.') }}</span>
                        <x-ui.badge variant="success" size="sm">Lunas</x-ui.badge>
                    </div>
                </a>
            @endforeach
        </details>
    @endif
</x-ui.card>
