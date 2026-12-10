<x-layout.main title="Edit Tahun Ajaran">
    <x-ui.page-header title="Edit tahun ajaran" :subtitle="$academicYear->name"
                      :back="route('academic-years.index')" back-label="Tahun Ajaran" />

    <form action="{{ route('academic-years.update', $academicYear->id) }}" method="POST" class="max-w-2xl">
        @csrf
        @method('PUT')

        <x-ui.card>
            @include('pages.master-data.academic-year._fields', ['academicYear' => $academicYear])
        </x-ui.card>

        <div class="mt-4 flex gap-2">
            <x-ui.button type="submit">Simpan perubahan</x-ui.button>
            <x-ui.button variant="outline" :href="route('academic-years.index')">Batal</x-ui.button>
        </div>
    </form>
</x-layout.main>