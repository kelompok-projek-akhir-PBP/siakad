<x-layout.main title="Tarif SPP">
    <header class="mb-3">
        <h1 class="font-semibold text-gray-800 dark:text-gray-200">Tarif SPP</h1>
        <hr class="border-gray-200 dark:border-gray-800 my-5">
    </header>
    @include('pages.finance.partials.feedback')
    <div class="grid grid-cols-12 gap-4">
        @if ($canManage)
        <div class="col-span-12 md:col-span-4">
            <x-ui.card title="Buat Tarif SPP Baru">
                <form method="POST" action="{{ route('spp.rates.store') }}" class="space-y-4">
                    @csrf
                    <div class="space-y-4">
                        <x-ui.input
                            name="name"
                            label="Nama Tarif"
                            :value="old('name')"
                            maxlength="100"
                            required
                        />
                        <x-ui.input
                            type="number"
                            name="amount"
                            label="Nominal Bulanan (Rp)"
                            :value="old('amount')"
                            min="1"
                            max="100000000"
                            required
                        />
                        <x-ui.select name="is_active" label="Status" :searchable="false">
                            <x-ui.option value="1" :selected="(string) old('is_active', 1) === '1'">Aktif</x-ui.option>
                            <x-ui.option value="0" :selected="(string) old('is_active', 1) === '0'">Nonaktif</x-ui.option>
                        </x-ui.select>
                    </div>
                    <p class="text-xs text-fg-muted">Perubahan tarif tidak mengubah penetapan siswa maupun tagihan lama. Tetapkan kembali tarif ke siswa untuk periode berikutnya.</p>
                    <div class="my-5 grid gap-2">
                        <x-ui.button type="submit" variant="primary" class="w-full">Kirim</x-ui.button>
                        <x-ui.button type="reset" variant="outline" class="w-full">Reset</x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        </div>
        @endif
        <div class="col-span-12 {{ $canManage ? 'md:col-span-8' : '' }}">
            <x-ui.card title="Data Tarif SPP">
                <x-ui.datatable
                    :headers="['No', 'Nama Tarif', 'Nominal Bulanan', 'Status', 'Aksi']"
                    :search-url="route('spp.rates')"
                    :bulk-delete-url="$canManage ? route('spp.rates.destroy', 'bulk') : null"
                    :paginator="$rates"
                    search-placeholder="Cari nama tarif..."
                    empty-message="Belum ada tarif SPP."
                >
                    @foreach ($rates as $index => $rate)
                        <tr class="text-center">
                            @if ($canManage)
                                <td class="px-4 py-3">
                                    <input type="checkbox" value="{{ $rate->id }}" data-row-checkbox class="rounded border-gray-300 dark:border-gray-600 dark:bg-gray-800 text-primary focus:ring-primary cursor-pointer">
                                </td>
                            @endif
                            <td class="p-3">{{ $rates->firstItem() + $index }}</td>
                            <td class="px-4 py-3 font-medium">{{ $rate->name }}</td>
                            <td class="px-4 py-3">Rp{{ number_format($rate->amount, 0, ',', '.') }}</td>
                            <td class="px-4 py-3">
                                <x-ui.badge :variant="$rate->is_active ? 'success' : 'neutral'">
                                    {{ $rate->is_active ? 'Aktif' : 'Nonaktif' }}
                                </x-ui.badge>
                            </td>
                            <td class="px-4 py-3">
                                @if ($canManage)
                                    <div class="flex gap-1 items-center justify-center">
                                        <x-ui.button :href="route('spp.rates.edit', $rate)" variant="primary" aria-label="Ubah tarif">
                                            <x-lucide-pencil class="w-4 h-4" />
                                        </x-ui.button>
                                        <form action="{{ route('spp.rates.destroy', $rate) }}" method="POST" class="delete-form">
                                            @csrf
                                            @method('DELETE')
                                            <x-ui.button type="submit" variant="danger" aria-label="Hapus tarif">
                                                <x-lucide-trash class="w-4 h-4" />
                                            </x-ui.button>
                                        </form>
                                    </div>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </x-ui.datatable>
            </x-ui.card>
        </div>
    </div>
</x-layout.main>
