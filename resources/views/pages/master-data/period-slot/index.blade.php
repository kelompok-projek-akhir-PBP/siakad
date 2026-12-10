<x-layout.main title="Jam Pelajaran">
    <header class="mb-3">
        <h1 class="font-semibold text-gray-800 dark:text-gray-200">Jam Pelajaran</h1>
        <hr class="border-gray-200 dark:border-gray-800 my-5">
    </header>
    <div class="grid grid-cols-12 gap-4">
        <div class="col-span-12 md:col-span-4">
            @can('master-data.period-slot.create')
            <x-ui.card title="Buat Slot Jam Pelajaran">
                <form action="{{ route('period-slots.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <x-ui.input
                            name="slot_number"
                            id="slot_number"
                            type="number"
                            label="Urutan Slot"
                            placeholder="Contoh: 1"
                            value="{{ old('slot_number') }}"
                            required
                        />
                    </div>
                    <div class="mb-3">
                        <x-ui.input
                            name="label"
                            id="label"
                            type="text"
                            label="Label"
                            placeholder="Contoh: Jam ke-1 atau Istirahat"
                            value="{{ old('label') }}"
                            required
                        />
                    </div>
                    <div class="grid grid-cols-12 gap-4 mb-3">
                        <div class="col-span-12 md:col-span-6">
                            <x-ui.input
                                name="start_time"
                                id="start_time"
                                type="time"
                                label="Jam Mulai"
                                value="{{ old('start_time') }}"
                                required
                            />
                        </div>
                        <div class="col-span-12 md:col-span-6">
                            <x-ui.input
                                name="end_time"
                                id="end_time"
                                type="time"
                                label="Jam Selesai"
                                value="{{ old('end_time') }}"
                                required
                            />
                        </div>
                    </div>
                    <div class="mb-3 text-end">
                        <input id="is_break" name="is_break_checkbox" type="checkbox" class="rounded border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-primary focus:ring-primary">
                        <label for="is_break" class="select-none cursor-pointer text-sm text-gray-700 dark:text-gray-300">Jam Istirahat</label>
                    </div>
                    <div class="my-5 grid grid-cols-12 gap-2">
                        <div class="col-span-12">
                            <x-ui.button type="submit" variant="primary" class="w-full">Kirim</x-ui.button>
                        </div>
                        <div class="col-span-12">
                            <x-ui.button type="reset" variant="outline" class="w-full">Reset</x-ui.button>
                        </div>
                    </div>
                </form>
            </x-ui.card>
            @endcan
        </div>
        <div class="col-span-12 md:col-span-8">
            <x-ui.card title="Data Slot Jam Pelajaran">
                <x-ui.datatable
                    :headers="['Slot', 'Label', 'Jam Mulai', 'Jam Selesai', 'Tipe', 'Aksi']"
                    :search-url="route('period-slots.index')"
                    :bulk-delete-url="auth()->user()?->can('master-data.period-slot.delete') ? route('period-slots.destroy', 'bulk') : null"
                    search-placeholder="Cari label atau urutan slot..."
                    :paginator="$periodSlots"
                    empty-message="Belum ada data slot jam pelajaran."
                >
                    @forelse ($periodSlots as $item)
                        <tr class="text-center">
                            <td class="px-4 py-3">
                                <input
                                    type="checkbox"
                                    value="{{ $item->id }}"
                                    data-row-checkbox
                                    class="rounded border-gray-300 dark:border-gray-600 dark:bg-gray-800 text-primary focus:ring-primary cursor-pointer"
                                >
                            </td>
                            <td class="p-3 font-semibold text-gray-800 dark:text-gray-100">{{ $item->slot_number }}</td>
                            <td class="text-left font-medium text-gray-800 dark:text-gray-100">{{ $item->label }}</td>
                            <td>{{ \Carbon\Carbon::parse($item->start_time)->format('H:i') }}</td>
                            <td>{{ \Carbon\Carbon::parse($item->end_time)->format('H:i') }}</td>
                            <td>
                                @if ($item->is_break)
                                    <x-ui.badge variant="warning">
                                        <x-lucide-coffee class="w-3.5 h-3.5" />
                                        Istirahat
                                    </x-ui.badge>
                                @else
                                    <x-ui.badge variant="primary">
                                        <x-lucide-book-open class="w-3.5 h-3.5" />
                                        Pelajaran
                                    </x-ui.badge>
                                @endif
                            </td>
                            <td class="px-3">
                                <div class="flex gap-1 items-center justify-center">
                                    @can('master-data.period-slot.edit')
                                    <x-ui.button onclick="window.location.href='{{ route('period-slots.edit', $item->id) }}'" type="button" variant="primary" size="sm">
                                        <x-lucide-pencil class="w-4 h-4" />
                                    </x-ui.button>
                                    @endcan
                                    @can('master-data.period-slot.delete')
                                    <form action="{{ route('period-slots.destroy', $item->id) }}" method="POST" class="delete-form">
                                        @csrf
                                        @method('DELETE')
                                        <x-ui.button type="submit" variant="danger" size="sm">
                                            <x-lucide-trash class="w-4 h-4" />
                                        </x-ui.button>
                                    </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-6 text-center text-gray-500 dark:text-gray-400">
                                Belum ada data slot jam pelajaran.
                            </td>
                        </tr>
                    @endforelse
                </x-ui.datatable>
            </x-ui.card>
        </div>
    </div>
</x-layout.main>
