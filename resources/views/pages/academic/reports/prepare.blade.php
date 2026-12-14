<x-layout.main title="Periksa Rapor">
    <header class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-semibold text-gray-800 dark:text-gray-200">{{ $enrollment->student->name }} · {{ \App\Support\ClassroomName::of($enrollment->classroom) }}</h1>
            <p class="text-sm text-gray-500">Periksa kelengkapan nilai sebelum menerbitkan rapor.</p>
        </div>
        <x-ui.button :href="route('reports.index', ['semester_id' => $semester->id, 'classroom_id' => $enrollment->classroom_id])" variant="outline"><x-lucide-arrow-left class="w-4 h-4" />Kembali</x-ui.button>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">
    @include('pages.academic.grades.feedback')
    <div class="space-y-5">
        <x-ui.card title="Identitas dan Kehadiran">
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <div class="grid grid-cols-1 gap-2 text-sm sm:grid-cols-2">
                    @php($identity = [
                        'name' => $report?->identity_snapshot['name'] ?? $enrollment->student->name,
                        'nis' => $report?->identity_snapshot['nis'] ?? $enrollment->student->nis,
                        'classroom' => $report?->identity_snapshot['classroom'] ?? \App\Support\ClassroomName::of($enrollment->classroom),
                        'academic_year' => $report?->identity_snapshot['academic_year'] ?? $semester->academic_year->name,
                        'semester' => $report?->identity_snapshot['semester'] ?? ucfirst($semester->type),
                        'homeroom_teacher' => $report?->identity_snapshot['homeroom_teacher'] ?? $enrollment->classroom->teacher?->name,
                    ])
                    @foreach (['name' => 'Nama', 'nis' => 'NIS', 'classroom' => 'Kelas', 'academic_year' => 'Tahun Ajaran', 'semester' => 'Semester', 'homeroom_teacher' => 'Wali Kelas'] as $field => $label)
                        <p><span class="text-gray-500">{{ $label }}:</span> {{ $identity[$field] ?? '—' }}</p>
                    @endforeach
                </div>
                <div class="text-sm">
                    <p class="font-medium text-gray-800 dark:text-gray-200">Kehadiran (pertemuan pelajaran)</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <x-ui.badge variant="success">Hadir {{ $attendance['hadir'] }}</x-ui.badge>
                        <x-ui.badge variant="neutral">Sakit {{ $attendance['sakit'] }}</x-ui.badge>
                        <x-ui.badge variant="neutral">Izin {{ $attendance['izin'] }}</x-ui.badge>
                        <x-ui.badge variant="danger">Alpa {{ $attendance['alpa'] }}</x-ui.badge>
                    </div>
                    @if (($attendance['missing'] ?? 0) > 0)
                        <p class="mt-2 text-xs text-amber-600 dark:text-amber-400">{{ $attendance['missing'] }} pertemuan belum memiliki catatan absensi siswa ini.</p>
                    @endif
                </div>
            </div>
        </x-ui.card>

        <x-ui.card title="Kelengkapan Nilai">
            <x-ui.table :headers="['Mata Pelajaran', 'Guru', 'Status', 'Nilai Akhir', 'KKM', 'Ketuntasan', 'Aksi']" empty-title="Belum ada penugasan mengajar." empty-description="Tambahkan penugasan mengajar pada semester ini terlebih dahulu.">
                @foreach ($assignments as $assignment)
                    @php($grade = $grades->get($assignment->id))
                    @php($submitted = $grade?->status === 'submitted' && $grade?->final_score !== null)
                    <tr class="text-center">
                        <td class="px-4 py-3 text-left font-medium">{{ $assignment->subject->name }}</td>
                        <td class="px-4 py-3">{{ $assignment->teacher?->name ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <x-ui.badge :variant="$submitted ? 'success' : 'warning'" size="sm">{{ $submitted ? 'Sudah diajukan' : 'Belum diajukan' }}</x-ui.badge>
                        </td>
                        <td class="px-4 py-3 font-semibold">{{ $submitted ? $grade->final_score : '—' }}</td>
                        <td class="px-4 py-3">{{ $submitted ? $grade->calculation['kkm'] : '—' }}</td>
                        <td class="px-4 py-3">{{ $submitted ? ($grade->final_score >= $grade->calculation['kkm'] ? 'Tuntas' : 'Belum tuntas') : '—' }}</td>
                        <td class="px-4 py-3">
                            @if (! $submitted)
                                <x-ui.button :href="route('grades.show', ['assignment' => $assignment, 'semester_id' => $semester->id])" size="sm" variant="outline">Isi Nilai</x-ui.button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
            @unless ($complete)
                <x-ui.alert type="warning" class="mt-4" title="Rapor belum dapat diterbitkan">
                    {{ $missing->count() }} mata pelajaran belum memiliki nilai final. Minta guru menyelesaikan dan mengajukan nilai terlebih dahulu.
                </x-ui.alert>
            @endunless
        </x-ui.card>

        @if ($report?->status === 'published')
            <x-ui.card title="Rapor Sudah Terbit">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-sm text-gray-600 dark:text-gray-300">Rapor terbit pada {{ $report->published_at?->format('d/m/Y H:i') }} · revisi {{ $report->revision }}.</p>
                    <div class="flex flex-wrap gap-2">
                        <x-ui.button :href="route('reports.show', $report)"><x-lucide-eye class="w-4 h-4" />Lihat Rapor</x-ui.button>
                        @if (! auth()->user()->student || app(\App\Services\Academic\AcademicAccess::class)->isAdmin(auth()->user()))
                            <form action="{{ route('reports.reopen', $report) }}" method="POST" class="flex flex-wrap items-end gap-2">@csrf
                                <div class="w-full sm:w-64"><x-ui.input name="reason" label="Alasan revisi rapor" required /></div>
                                <x-ui.button type="submit" variant="outline">Buka Kembali</x-ui.button>
                            </form>
                        @endif
                    </div>
                </div>
            </x-ui.card>
        @elseif (! auth()->user()->student || app(\App\Services\Academic\AcademicAccess::class)->isAdmin(auth()->user()))
            <x-ui.card title="Terbitkan Rapor">
                <form action="{{ route('reports.publish', $enrollment) }}" method="POST" class="space-y-4 max-w-2xl">@csrf
                    <input type="hidden" name="semester_id" value="{{ $semester->id }}">
                    <x-ui.textarea name="homeroom_note" label="Catatan wali kelas (opsional)" :value="$report?->homeroom_note" rows="3" />
                    <div class="flex justify-end">
                        <x-ui.button type="submit" :disabled="! $complete"><x-lucide-check class="w-4 h-4" />Terbitkan Rapor</x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        @endif

        @if ($report && (! auth()->user()->student || app(\App\Services\Academic\AcademicAccess::class)->isAdmin(auth()->user())))
            <details class="rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-5">
                <summary class="cursor-pointer font-medium text-gray-800 dark:text-gray-200">Riwayat Penerbitan dan Revisi</summary>
                <div class="mt-4 space-y-4">
                    @foreach ($history as $entry)
                        <div class="border-b border-gray-200 pb-3 text-sm dark:border-gray-800">
                            <p>{{ $entry->created_at->format('d/m/Y H:i') }} · {{ $entry->action === 'report.published' ? 'Rapor diterbitkan' : 'Rapor dibuka kembali' }} · {{ $entry->reason }}</p>
                        </div>
                    @endforeach
                </div>
            </details>
        @endif
    </div>
</x-layout.main>
