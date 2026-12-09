<x-layout.main title="Tarif SPP">
    <header class="mb-3 flex flex-wrap items-center justify-between gap-3"><h1 class="font-semibold text-fg">Tarif SPP</h1><x-ui.button :href="route('spp.index')" variant="outline" size="sm">Tetapkan ke Siswa</x-ui.button></header>
    <hr class="my-5 border-line">
    @include('pages.finance.feedback')
    @if ($canManage)
        <div class="mb-5">
            <x-ui.card :title="$editing ? 'Ubah Tarif' : 'Tambah Tarif'">
                <form method="POST" action="{{ $editing ? route('spp.rates.update', $editing) : route('spp.rates.store') }}" class="max-w-2xl space-y-4">
                    @csrf
                    @if ($editing) @method('PUT') @endif
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-ui.input name="name" label="Nama Tarif" :value="old('name', $editing?->name)" maxlength="100" required />
                        <x-ui.input type="number" name="amount" label="Nominal Bulanan (Rp)" :value="old('amount', $editing?->amount)" min="1" max="100000000" required />
                        <x-ui.select name="is_active" label="Status" :searchable="false">
                            <x-ui.option value="1" :selected="(string) old('is_active', $editing?->is_active ?? 1) === '1'">Aktif</x-ui.option>
                            <x-ui.option value="0" :selected="(string) old('is_active', $editing?->is_active ?? 1) === '0'">Nonaktif</x-ui.option>
                        </x-ui.select>
                    </div>
                    <p class="text-xs text-fg-muted">Perubahan tarif tidak mengubah penetapan siswa maupun tagihan lama. Tetapkan kembali tarif ke siswa untuk periode berikutnya.</p>
                    <div class="flex gap-2"><x-ui.button type="submit" size="sm">Simpan Tarif</x-ui.button>@if ($editing)<x-ui.button :href="route('spp.rates')" variant="ghost" size="sm">Batal</x-ui.button>@endif</div>
                </form>
            </x-ui.card>
        </div>
    @endif
    <x-ui.card title="Daftar Tarif">
        <x-ui.datatable :headers="['Nama Tarif', 'Nominal Bulanan', 'Status', 'Aksi']" :paginator="$rates" search-placeholder="Cari nama tarif...">
            @forelse ($rates as $rate)
                <tr class="text-center"><td class="px-4 py-3 font-medium">{{ $rate->name }}</td><td class="px-4 py-3">Rp{{ number_format($rate->amount, 0, ',', '.') }}</td><td class="px-4 py-3"><x-ui.badge :variant="$rate->is_active ? 'success' : 'neutral'">{{ $rate->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.badge></td><td class="px-4 py-3">@if ($canManage)<x-ui.button :href="route('spp.rates', ['edit' => $rate->id])" size="sm" variant="outline">Ubah</x-ui.button>@else — @endif</td></tr>
            @empty
                <tr><td colspan="4" class="px-4 py-8 text-center text-fg-muted">Belum ada tarif SPP.</td></tr>
            @endforelse
        </x-ui.datatable>
    </x-ui.card>
</x-layout.main>
