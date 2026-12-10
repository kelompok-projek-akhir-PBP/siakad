<x-layout.main title="Edit Semester">
    <x-ui.page-header title="Edit semester"
                      :subtitle="($semester->academic_year?->name ?? '').' - '.ucfirst($semester->type)"
                      :back="route('semesters.index')" back-label="Semester" />

    <form action="{{ route('semesters.update', $semester->id) }}" method="POST" class="max-w-2xl">
        @csrf
        @method('PUT')

        <x-ui.card>
            @include('pages.master-data.semester._fields', ['semester' => $semester])
        </x-ui.card>

        <div class="mt-4 flex gap-2">
            <x-ui.button type="submit">Simpan perubahan</x-ui.button>
            <x-ui.button variant="outline" :href="route('semesters.index')">Batal</x-ui.button>
        </div>
    </form>
</x-layout.main>