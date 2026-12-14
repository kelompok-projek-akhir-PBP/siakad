<x-layout.main title="Kenaikan Kelas">
    <header class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-semibold text-gray-800 dark:text-gray-200">Kenaikan Kelas · {{ \App\Support\ClassroomName::of($classroom) }}</h1>
            <p class="text-sm text-gray-500">{{ $semester?->academic_year->name }} · {{ ucfirst($semester?->type ?? '') }} · Tetapkan keputusan, lalu terapkan penempatan.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if (app(\App\Services\Academic\AcademicAccess::class)->isAdmin(auth()->user()))
                <x-ui.button :href="route('promotions.settings.edit')" variant="outline"><x-lucide-settings class="w-4 h-4" />Kriteria</x-ui.button>
            @endif
            <x-ui.button :href="route('promotions.index', ['semester_id' => $semester?->id])" variant="outline"><x-lucide-arrow-left class="w-4 h-4" />Kembali</x-ui.button>
        </div>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">
    @include('pages.academic.grades.feedback')
    <x-ui.card title="Evaluasi Kenaikan Kelas">
        @include('pages.academic.grades.semester-filter', ['filterRoute' => 'promotions.index'])
        <x-ui.datatable :headers="['Siswa', 'Kelengkapan Rapor', 'Rekomendasi', 'Keputusan', 'Aksi']" :paginator="$enrollments" :query-params="['semester_id' => $semester?->id, 'classroom_id' => $classroom->id]" search-placeholder="Cari siswa..." empty-message="Belum ada siswa untuk evaluasi.">
            @forelse ($enrollments as $enrollment)
                @php($evaluation = $evaluations[$enrollment->id])
                @php($decision = $decisions->get($enrollment->id))
                @php($recommendationLabels = ['direkomendasikan' => 'Direkomendasikan', 'perlu_evaluasi' => 'Perlu evaluasi', 'tidak_direkomendasikan' => 'Tidak direkomendasikan'])
                @php($decisionLabels = ['naik_kelas' => 'Naik kelas', 'tidak_naik_kelas' => 'Tidak naik kelas', 'lulus' => 'Lulus'])
                <tr class="text-center align-top">
                    <td class="px-4 py-3 text-left">
                        <p class="font-medium text-gray-900 dark:text-gray-100">{{ $enrollment->student->name }}</p>
                        <p class="text-xs text-gray-500">{{ $enrollment->student->nis }}</p>
                    </td>
                    <td class="px-4 py-3">
                        <x-ui.badge :variant="$evaluation['complete'] ? 'success' : 'warning'" size="sm">{{ $evaluation['complete'] ? 'Lengkap' : 'Belum lengkap' }}</x-ui.badge>
                        <p class="mt-1 text-xs text-gray-500">{{ $evaluation['failed_subject_semesters'] }} mapel-semester belum tuntas · Alpa {{ $evaluation['alpa_percentage'] }}%</p>
                    </td>
                    <td class="px-4 py-3">
                        <x-ui.badge :variant="$evaluation['recommendation'] === 'direkomendasikan' ? 'success' : ($evaluation['recommendation'] === 'tidak_direkomendasikan' ? 'danger' : 'warning')" size="sm">
                            {{ $recommendationLabels[$evaluation['recommendation']] ?? ucfirst(str_replace('_', ' ', $evaluation['recommendation'])) }}
                        </x-ui.badge>
                    </td>
                    <td class="px-4 py-3">
                        @if ($decision?->final_decision)
                            <p class="font-medium text-gray-900 dark:text-gray-100">{{ $decisionLabels[$decision->final_decision] ?? ucfirst(str_replace('_', ' ', $decision->final_decision)) }}</p>
                            <x-ui.badge :variant="$decision->status === 'applied' ? 'success' : 'warning'" size="sm">{{ $decision->status === 'applied' ? 'Sudah diterapkan' : 'Keputusan ditetapkan' }}</x-ui.badge>
                            @if ($decision->reason)
                                <p class="mt-1 text-xs text-gray-500">{{ $decision->reason }}</p>
                            @endif
                        @else
                            <x-ui.badge variant="neutral" size="sm">Belum diputuskan</x-ui.badge>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        @if ($decision?->status === 'applied')
                            <span class="text-sm text-emerald-600 dark:text-emerald-400">Selesai</span>
                        @else
                            <div class="flex flex-col items-center gap-2">
                                <x-ui.button :href="route('promotions.decide.form', ['enrollment' => $enrollment, 'semester_id' => $semester?->id])" size="sm" variant="outline">
                                    <x-lucide-clipboard-check class="w-4 h-4" />{{ $decision?->final_decision ? 'Koreksi' : 'Tetapkan' }}
                                </x-ui.button>
                                @if ($decision?->status === 'final' && app(\App\Services\Academic\AcademicAccess::class)->isAdmin(auth()->user()))
                                    <form action="{{ route('promotions.apply', $decision) }}" method="POST">@csrf
                                        <x-ui.button type="submit" size="sm">Terapkan Penempatan</x-ui.button>
                                    </form>
                                @endif
                                @if ($decision?->status === 'final')
                                    <details class="w-full text-left">
                                        <summary class="cursor-pointer text-xs text-gray-500">Buka kembali untuk revisi</summary>
                                        <form action="{{ route('promotions.retract', $decision) }}" method="POST" class="mt-2 space-y-2">@csrf
                                            <x-ui.input name="reason" label="Alasan evaluasi ulang" required />
                                            <x-ui.button type="submit" variant="outline" size="sm">Buka Keputusan</x-ui.button>
                                        </form>
                                    </details>
                                @endif
                            </div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="p-6 text-center text-gray-500 dark:text-gray-400">Belum ada siswa atau semester genap.</td></tr>
            @endforelse
        </x-ui.datatable>
    </x-ui.card>
</x-layout.main>
