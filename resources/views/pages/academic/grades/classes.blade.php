<x-layout.main :title="$title">
    <header class="mb-3">
        <h1 class="font-semibold text-gray-800 dark:text-gray-200">{{ $title }}</h1>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">

    @include('pages.academic.grades.feedback')
    <x-ui.card title="Daftar Kelas">
        @include('pages.academic.grades.semester-filter', ['filterRoute' => $section.'.index'])
        <x-ui.datatable :headers="['No', 'Kelas', 'Wali Kelas', 'Jumlah Siswa', 'Aksi']" :paginator="$classrooms" :query-params="['semester_id' => $semester?->id]" search-placeholder="Cari tingkat atau jurusan..." empty-message="Belum ada kelas untuk semester ini.">
            @forelse ($classrooms as $index => $classroom)
                <tr class="text-center">
                    <td class="px-4 py-3">{{ $classrooms->firstItem() + $index }}</td>
                    <td class="px-4 py-3 font-semibold text-gray-900 dark:text-gray-100">{{ \App\Support\ClassroomName::of($classroom) }}</td>
                    <td class="px-4 py-3">{{ $classroom->teacher?->name ?? '—' }}</td>
                    <td class="px-4 py-3"><x-ui.badge variant="neutral">{{ $classroom->class_enrollments_count }} Siswa</x-ui.badge></td>
                    <td class="px-4 py-3"><x-ui.button :href="route($section.'.index', ['classroom_id' => $classroom->id, 'semester_id' => $semester?->id])" size="sm"><x-lucide-eye class="w-4 h-4" />Buka Kelas</x-ui.button></td>
                </tr>
            @empty
                <tr><td colspan="5" class="p-6 text-center text-gray-500 dark:text-gray-400">Belum ada kelas untuk semester ini.</td></tr>
            @endforelse
        </x-ui.datatable>
    </x-ui.card>
</x-layout.main>
