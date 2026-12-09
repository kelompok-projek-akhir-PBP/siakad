<x-layout.main title="Pratinjau Tagihan SPP">
    <h1 class="mb-3 font-semibold text-fg">Pratinjau Tagihan SPP</h1><hr class="my-5 border-line">
    @include('pages.finance.feedback')
    @php $eligible = $rows->filter(fn ($row) => $row['rate'] && (! $row['existing'] || $row['existing']->status === 'cancelled')); @endphp
    <x-ui.card title="Periksa Penerima & Nominal">
        <p class="mb-4 text-sm text-fg-muted">Periode {{ $data['period'] }} · Jatuh tempo {{ $data['due_date'] }} · {{ $eligible->count() }} dari {{ $rows->count() }} siswa dapat ditagih · Total Rp{{ number_format($eligible->sum(fn ($row) => $row['rate']->amount), 0, ',', '.') }}</p>
        <div class="max-h-96 overflow-auto rounded-lg border border-line"><table class="w-full text-sm text-left"><thead class="bg-surface-muted"><tr><th class="p-3">Siswa</th><th class="p-3">Tarif / Nominal</th><th class="p-3">Hasil</th></tr></thead><tbody class="divide-y divide-line">
            @forelse ($rows as $row)
                <tr><td class="p-3">{{ $row['student']->name }}<p class="text-xs text-fg-muted">{{ $row['student']->nis }}</p></td><td class="p-3">{{ $row['rate']?->rate_name ?? '—' }}<p>Rp{{ number_format($row['rate']?->amount ?? 0, 0, ',', '.') }}</p></td><td class="p-3">{{ ! $row['rate'] ? 'Dilewati: tarif belum ditetapkan' : ($row['existing'] && $row['existing']->status !== 'cancelled' ? 'Dilewati: tagihan sudah ada' : 'Siap dibuat') }}</td></tr>
            @empty <tr><td colspan="3" class="p-6 text-center">Tidak ada siswa yang sesuai pilihan.</td></tr> @endforelse
        </tbody></table></div>
        <form method="POST" action="{{ route('spp.bulk') }}" class="mt-5 flex flex-wrap gap-2">
            @csrf
            @foreach ($data as $key => $value)
                @if (is_array($value))@foreach ($value as $item)<input type="hidden" name="{{ $key }}[]" value="{{ $item }}">@endforeach
                @elseif ($value !== null)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
            @endforeach
            <x-ui.button type="submit" size="sm" :disabled="$eligible->isEmpty()">Simpan Draf Tagihan</x-ui.button>
            <x-ui.button :href="route('spp.index', \Illuminate\Support\Arr::only($data, ['academic_year_id', 'classroom_id', 'period']))" variant="outline" size="sm">Kembali</x-ui.button>
        </form>
        <p class="mt-3 text-xs text-fg-muted">Draf menyimpan nominal saat dibuat. Periksa kembali draf sebelum diterbitkan; perubahan tarif serentak dapat memengaruhi hasil pratinjau.</p>
    </x-ui.card>
</x-layout.main>
