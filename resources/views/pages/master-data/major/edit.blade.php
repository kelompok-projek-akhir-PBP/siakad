<x-layout.main title="Edit Jurusan">
    <x-ui.page-header title="Edit jurusan" :subtitle="$major->name"
                      :back="route('majors.index')" back-label="Jurusan" />

    <form action="{{ route('majors.update', $major->id) }}" method="POST" class="max-w-2xl">
        @csrf
        @method('PUT')

        <x-ui.card>
            @include('pages.master-data.major._fields', ['major' => $major])
        </x-ui.card>

        <div class="mt-4 flex gap-2">
            <x-ui.button type="submit">Simpan perubahan</x-ui.button>
            <x-ui.button variant="outline" :href="route('majors.index')">Batal</x-ui.button>
        </div>
    </form>
</x-layout.main>