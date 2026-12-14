<x-layout.main title="Tarif SPP">
    <header class="mb-3 flex items-center justify-between gap-3">
        <h1 class="font-semibold text-gray-800 dark:text-gray-200">Tarif SPP</h1>
        <x-ui.button :href="route('spp.rates')" variant="outline">
            <x-lucide-arrow-left class="w-4 h-4" />
            Kembali
        </x-ui.button>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">
    @include('pages.finance.partials.feedback')
    <x-ui.card title="Ubah Tarif SPP">
        <form action="{{ route('spp.rates.update', $rate) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <x-ui.input name="name" label="Nama Tarif" :value="old('name', $rate->name)" maxlength="100" required />
            <x-ui.input type="number" name="amount" label="Nominal Bulanan (Rp)" :value="old('amount', $rate->amount)" min="1" max="100000000" required />
            <x-ui.select name="is_active" label="Status" :searchable="false">
                <x-ui.option value="1" :selected="(string) old('is_active', (int) $rate->is_active) === '1'">Aktif</x-ui.option>
                <x-ui.option value="0" :selected="(string) old('is_active', (int) $rate->is_active) === '0'">Nonaktif</x-ui.option>
            </x-ui.select>
            <p class="text-xs text-fg-muted">Perubahan tarif tidak mengubah penetapan siswa maupun tagihan lama. Tetapkan kembali tarif ke siswa untuk periode berikutnya.</p>
            <div class="my-5 grid gap-2">
                <x-ui.button type="submit" variant="primary" class="w-full">Kirim</x-ui.button>
                <x-ui.button type="reset" variant="outline" class="w-full">Reset</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layout.main>
