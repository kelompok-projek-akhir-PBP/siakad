<x-layout.main title="Tambah Kelas">
    <x-ui.page-header title="Tambah kelas" subtitle="Siswa bisa ditempatkan sekarang atau nanti lewat Edit kelas."
                      :back="route('classrooms.index')" back-label="Kelas" />

    <form action="{{ route('classrooms.store') }}" method="POST" class="space-y-4">
        @csrf

        <x-ui.card title="Informasi kelas" class="overflow-visible">
            @include('pages.academic.classroom._fields')
        </x-ui.card>

        @include('pages.academic.classroom._student_selector', [
            'students' => $students,
            'enrolledByYear' => $enrolledByYear,
            'selectedStudentIds' => [],
        ])

        <div class="flex gap-2">
            <x-ui.button type="submit">Simpan kelas</x-ui.button>
            <x-ui.button variant="outline" :href="route('classrooms.index')">Batal</x-ui.button>
        </div>
    </form>
</x-layout.main>