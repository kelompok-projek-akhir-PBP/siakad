@forelse ($bills as $bill)
    <tr class="text-center">
        <td class="px-4 py-3 text-left"><p class="font-medium">{{ $bill->identity_snapshot['name'] }}</p><p class="text-xs text-fg-muted">{{ $bill->identity_snapshot['nis'] }} · {{ $bill->identity_snapshot['classroom'] }}</p></td>
        <td class="px-4 py-3">{{ $bill->period->format('m/Y') }}</td>
        <td class="px-4 py-3">Rp{{ number_format($bill->amount, 0, ',', '.') }}</td>
        <td class="px-4 py-3">{{ $bill->due_date->format('d/m/Y') }}</td>
        <td class="px-4 py-3">@include('pages.finance.status', ['status' => $bill->status]) @if ($bill->status === 'unpaid' && $bill->due_date->lt(today()))<p class="mt-1 text-xs text-red-600 dark:text-red-400">Menunggak</p>@endif</td>
        <td class="px-4 py-3"><x-ui.button :href="route('spp.show', $bill)" size="sm" variant="outline">Detail</x-ui.button></td>
    </tr>
@empty
    <tr><td colspan="6" class="px-4 py-8 text-center text-fg-muted">Belum ada tagihan.</td></tr>
@endforelse
