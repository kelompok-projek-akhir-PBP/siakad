<x-layout.main title="Edit Jam Pelajaran">
    <header class="mb-3 flex items-center justify-between gap-3">
        <div>
            <h1 class="font-semibold text-gray-800 dark:text-gray-200">Jam Pelajaran</h1>
        </div>
        <div>
            <x-ui.button href="{{ route('period-slots.index') }}" variant="outline">
                <x-lucide-arrow-left class="w-4 h-4" />
                Kembali
            </x-ui.button>
        </div>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">
    <div>
        <x-ui.card title="Edit Slot Jam Pelajaran">
            <form action="{{ route('period-slots.update', $periodSlot->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-12 gap-4 mb-3">
                    <div class="col-span-12 md:col-span-6">
                        <x-ui.input
                            name="slot_number"
                            id="slot_number"
                            type="number"
                            label="Urutan Slot"
                            value="{{ old('slot_number', $periodSlot->slot_number) }}"
                            required
                        />
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <x-ui.input
                            name="label"
                            id="label"
                            type="text"
                            label="Label"
                            value="{{ old('label', $periodSlot->label) }}"
                            required
                        />
                    </div>
                </div>
                <div class="grid grid-cols-12 gap-4 mb-3">
                    <div class="col-span-12 md:col-span-6">
                        <x-ui.input
                            name="start_time"
                            id="start_time"
                            type="time"
                            label="Jam Mulai"
                            value="{{ old('start_time', \Carbon\Carbon::parse($periodSlot->start_time)->format('H:i')) }}"
                            required
                        />
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <x-ui.input
                            name="end_time"
                            id="end_time"
                            type="time"
                            label="Jam Selesai"
                            value="{{ old('end_time', \Carbon\Carbon::parse($periodSlot->end_time)->format('H:i')) }}"
                            required
                        />
                    </div>
                </div>
                <div class="mb-3 text-end">
                    <input id="is_break" name="is_break_checkbox" type="checkbox" {{ $periodSlot->is_break ? 'checked' : '' }} class="rounded border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-primary focus:ring-primary">
                    <label for="is_break" class="select-none cursor-pointer text-sm text-gray-700 dark:text-gray-300">Jam Istirahat</label>
                </div>
                <div class="mt-5 flex flex-wrap justify-end gap-2">
                    <x-ui.button type="reset" variant="outline">Reset</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Simpan Perubahan</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layout.main>
