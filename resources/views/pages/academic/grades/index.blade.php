<x-layout.main title="Penilaian">
    <header class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <h1 class="font-semibold text-gray-800 dark:text-gray-200">Penilaian · {{ \App\Support\ClassroomName::of($classroom) }}</h1>
        <x-ui.button :href="route('grades.index', ['semester_id' => $semester?->id])" variant="outline"><x-lucide-arrow-left class="w-4 h-4" />Kembali</x-ui.button>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">
    <x-ui.card title="Daftar Penugasan">
        @include('pages.academic.grades.semester-filter', ['filterRoute' => 'grades.index'])
        <x-ui.datatable :headers="['Semester', 'Kelas', 'Mata Pelajaran', 'Guru', 'Aksi']" :paginator="$assignments" :query-params="['classroom_id' => $classroom->id, 'semester_id' => $semester?->id]" search-placeholder="Cari mata pelajaran..." empty-message="Belum ada penugasan mengajar.">
            @forelse ($assignments as $assignment)
                <tr class="text-center">
                    <td class="px-4 py-3">{{ $assignment->semester->academic_year->name }} · {{ ucfirst($assignment->semester->type) }}</td>
                    <td class="px-4 py-3">{{ \App\Support\ClassroomName::of($assignment->classroom) }}</td>
                    <td class="px-4 py-3">{{ $assignment->subject->name }}</td>
                    <td class="px-4 py-3">{{ $assignment->teacher->name }}</td>
                    <td class="px-4 py-3"><x-ui.button :href="route('grades.show', $assignment)" size="sm"><x-lucide-pencil class="w-4 h-4" />Kelola Nilai</x-ui.button></td>
                </tr>
            @empty
                <tr><td colspan="5" class="p-6 text-center">Belum ada penugasan mengajar.</td></tr>
            @endforelse
        </x-ui.datatable>
    </x-ui.card>
</x-layout.main>
