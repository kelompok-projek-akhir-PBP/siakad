<x-layout.main title="Rapor Semester">
    <header class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-semibold text-gray-800 dark:text-gray-200">Rapor · {{ \App\Support\ClassroomName::of($classroom) }}</h1>
            <p class="text-sm text-gray-500">{{ $semester?->academic_year->name }} · {{ ucfirst($semester?->type ?? '') }} · Pilih siswa untuk memeriksa kelengkapan nilai lalu terbitkan rapor.</p>
        </div>
        <x-ui.button :href="route('reports.index', ['semester_id' => $semester?->id])" variant="outline"><x-lucide-arrow-left class="w-4 h-4" />Kembali</x-ui.button>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">
    @include('pages.academic.grades.feedback')
    <x-ui.card title="Daftar Rapor">
        @include('pages.academic.grades.semester-filter', ['filterRoute' => 'reports.index'])
        <x-ui.datatable :headers="['Siswa', 'Kelengkapan Nilai', 'Status Rapor', 'Aksi']" :paginator="$enrollments" :query-params="['semester_id' => $semester?->id, 'classroom_id' => $classroom->id]" search-placeholder="Cari siswa..." empty-message="Belum ada data rapor.">
            @forelse ($enrollments as $enrollment)
                @php($report = $reports->get($enrollment->id))
                @php($classAssignments = $assignments->get($enrollment->classroom_id, collect()))
                @php($studentSubmitted = $submitted->get($enrollment->student_id, collect()))
                @php($isComplete = $classAssignments->isNotEmpty() && $studentSubmitted->count() >= $classAssignments->count())
                <tr class="text-center">
                    <td class="px-4 py-3 text-left">
                        <p class="font-medium text-gray-900 dark:text-gray-100">{{ $enrollment->student->name }}</p>
                        <p class="text-xs text-gray-500">{{ $enrollment->student->nis }}</p>
                    </td>
                    <td class="px-4 py-3">
                        <x-ui.badge :variant="$isComplete ? 'success' : 'warning'">{{ $studentSubmitted->count() }} / {{ $classAssignments->count() }} mapel</x-ui.badge>
                        <p class="mt-1 text-xs text-gray-500">{{ $isComplete ? 'Semua nilai sudah diajukan' : 'Masih ada nilai yang belum diajukan' }}</p>
                    </td>
                    <td class="px-4 py-3">
                        @if ($report?->status === 'published')
                            <x-ui.badge variant="success" dot>Sudah terbit</x-ui.badge>
                            <p class="mt-1 text-xs text-gray-500">Revisi {{ $report->revision }}</p>
                        @elseif ($report)
                            <x-ui.badge variant="warning" dot>Draf revisi</x-ui.badge>
                        @else
                            <x-ui.badge variant="neutral" dot>Belum terbit</x-ui.badge>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex flex-wrap items-center justify-center gap-2">
                            @if ($report?->status === 'published')
                                <x-ui.button :href="route('reports.show', $report)" size="sm" variant="outline"><x-lucide-eye class="w-4 h-4" />Lihat</x-ui.button>
                            @endif
                            @if (! auth()->user()->student || app(\App\Services\Academic\AcademicAccess::class)->isAdmin(auth()->user()))
                                <x-ui.button :href="route('reports.prepare', ['enrollment' => $enrollment, 'semester_id' => $semester?->id])" size="sm">
                                    <x-lucide-file-check class="w-4 h-4" />Periksa
                                </x-ui.button>
                            @elseif (! $report)
                                <span class="text-sm text-gray-500">Menunggu penerbitan</span>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="p-6 text-center text-gray-500 dark:text-gray-400">Belum ada data siswa untuk semester ini.</td></tr>
            @endforelse
        </x-ui.datatable>
    </x-ui.card>
</x-layout.main>
