<x-layout.main title="Edit Jam Pelajaran">
    <x-ui.page-header title="Edit slot jam pelajaran" :subtitle="$periodSlot->label"
                      :back="route('period-slots.index')" back-label="Jam Pelajaran" />

    <form action="{{ route('period-slots.update', $periodSlot->id) }}" method="POST" class="max-w-2xl">
        @csrf
        @method('PUT')

        <x-ui.card>
            @include('pages.master-data.period-slot._fields', ['periodSlot' => $periodSlot])
        </x-ui.card>

        <div class="mt-4 flex gap-2">
            <x-ui.button type="submit">Simpan perubahan</x-ui.button>
            <x-ui.button variant="outline" :href="route('period-slots.index')">Batal</x-ui.button>
        </div>
    </form>
</x-layout.main>