@use('App\Support\ClassroomName')

<x-layout.main title="Edit Kelas">
    <x-ui.page-header title="Edit kelas" :subtitle="ClassroomName::of($classroom)"
                      :back="route('classrooms.index')" back-label="Kelas" />

    <form action="{{ route('classrooms.update', $classroom->id) }}" method="POST" class="space-y-4">
        @csrf
        @method('PUT')

        <x-ui.card title="Informasi kelas" class="overflow-visible">
            @include('pages.academic.classroom._fields', ['classroom' => $classroom])
        </x-ui.card>

        @include('pages.academic.classroom._student_selector', [
            'students' => $students,
            'enrolledByYear' => $enrolledByYear,
            'selectedStudentIds' => $enrolledStudentIds,
            'isEdit' => true,
        ])

        <div class="flex gap-2">
            <x-ui.button type="submit">Simpan perubahan</x-ui.button>
            <x-ui.button variant="outline" :href="route('classrooms.index')">Batal</x-ui.button>
        </div>
    </form>
</x-layout.main>