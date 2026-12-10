<x-layout.main title="Edit Mata Pelajaran">
    <x-ui.page-header title="Edit mata pelajaran" :subtitle="$subject->name"
                      :back="route('subjects.index')" back-label="Mata Pelajaran" />

    <form action="{{ route('subjects.update', $subject->id) }}" method="POST" class="max-w-2xl">
        @csrf
        @method('PUT')

        <x-ui.card>
            @include('pages.master-data.subject._fields', ['subject' => $subject])
        </x-ui.card>

        <div class="mt-4 flex gap-2">
            <x-ui.button type="submit">Simpan perubahan</x-ui.button>
            <x-ui.button variant="outline" :href="route('subjects.index')">Batal</x-ui.button>
        </div>
    </form>
</x-layout.main>