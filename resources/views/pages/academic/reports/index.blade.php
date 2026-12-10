<x-layout.main title="Rapor Semester">
    <header class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <h1 class="font-semibold text-gray-800 dark:text-gray-200">Rapor · {{ \App\Support\ClassroomName::of($classroom) }}</h1>
        <x-ui.button :href="route('reports.index', ['semester_id' => $semester?->id])" variant="outline"><x-lucide-arrow-left class="w-4 h-4" />Kembali</x-ui.button>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">
    @include('pages.academic.grades.feedback')
    <x-ui.card title="Daftar Rapor">
        @include('pages.academic.grades.semester-filter', ['filterRoute' => 'reports.index'])
        <x-ui.datatable :headers="['Siswa', 'Kelas', 'Status', 'Aksi']" :paginator="$enrollments" :query-params="['semester_id' => $semester?->id, 'classroom_id' => $classroom->id]" search-placeholder="Cari siswa..." empty-message="Belum ada data rapor.">
            @forelse ($enrollments as $enrollment)
                @php($report = $reports->get($enrollment->id))
                <tr class="text-center">
                    <td class="px-4 py-3">{{ $enrollment->student->name }}</td><td class="px-4 py-3">{{ \App\Support\ClassroomName::of($enrollment->classroom) }}</td>
                    <td class="px-4 py-3">{{ $report?->status === 'published' ? 'Terbit · revisi '.$report->revision : 'Belum terbit' }}</td>
                    <td class="px-4 py-3">
                        @if (! auth()->user()->student || app(\App\Services\Academic\AcademicAccess::class)->isAdmin(auth()->user()))
                            <details class="text-left mb-3"><summary class="cursor-pointer text-sm">Kelengkapan Nilai: {{ $submitted->get($enrollment->student_id, collect())->count() }} / {{ $assignments->get($enrollment->classroom_id, collect())->count() }} mapel</summary><div class="space-y-2 mt-2">
                                @foreach ($assignments->get($enrollment->classroom_id, collect()) as $assignment)
                                    <p class="text-sm"><a class="text-primary underline" href="{{ route('grades.show', $assignment) }}">{{ $assignment->subject->name }}</a> · {{ $submitted->get($enrollment->student_id, collect())->contains('teaching_assignment_id', $assignment->id) ? 'Sudah diajukan' : 'Belum diajukan' }}</p>
                                @endforeach
                            </div></details>
                        @endif
                        @if ($report?->status === 'published')
                            <x-ui.button :href="route('reports.show', $report)" size="sm" variant="outline"><x-lucide-eye class="w-4 h-4" />Lihat Rapor</x-ui.button>
                        @elseif (! auth()->user()->student || app(\App\Services\Academic\AcademicAccess::class)->isAdmin(auth()->user()))
                            <details class="text-left"><summary class="cursor-pointer">Terbitkan Rapor</summary><form action="{{ route('reports.publish', $enrollment) }}" method="POST" class="space-y-3 mt-3 w-72 max-w-full">@csrf<input type="hidden" name="semester_id" value="{{ $semester?->id }}"><x-ui.input name="homeroom_note" label="Catatan wali kelas" :value="$report?->homeroom_note" /><x-ui.button type="submit" size="sm">Terbitkan</x-ui.button></form></details>
                        @else<span class="text-gray-500">Menunggu penerbitan</span>@endif
                    </td>
                </tr>
            @empty<tr><td colspan="4" class="p-6 text-center">Belum ada data siswa untuk semester ini.</td></tr>@endforelse
        </x-ui.datatable>
    </x-ui.card>
</x-layout.main>
