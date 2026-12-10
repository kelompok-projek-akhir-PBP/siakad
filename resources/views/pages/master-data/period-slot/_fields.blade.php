@php $item = $periodSlot ?? null; @endphp

<div class="space-y-4">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <x-ui.input name="slot_number" type="number" min="1" label="Urutan slot" placeholder="Contoh: 1"
                    value="{{ $item?->slot_number }}" required />
        <x-ui.input name="label" label="Label" placeholder="Contoh: Jam ke-1 atau Istirahat"
                    value="{{ $item?->label }}" required />
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <x-ui.input name="start_time" type="time" label="Jam mulai" required
                    value="{{ $item ? \Carbon\Carbon::parse($item->start_time)->format('H:i') : '' }}" />
        <x-ui.input name="end_time" type="time" label="Jam selesai" required
                    value="{{ $item ? \Carbon\Carbon::parse($item->end_time)->format('H:i') : '' }}" />
    </div>

    <x-ui.checkbox name="is_break_checkbox" label="Slot istirahat"
                   hint="Slot istirahat tidak bisa dipakai untuk jadwal pelajaran."
                   :checked="(bool) $item?->is_break" />
</div>