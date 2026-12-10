<x-layout.main title="Kenaikan Kelas">
    <header class="mb-5"><h1 class="font-semibold text-gray-800 dark:text-gray-200">Kenaikan Kelas dan Kelulusan</h1></header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">
    @include('pages.academic.grades.feedback')
    <div class="space-y-5">
        @if (app(\App\Services\Academic\AcademicAccess::class)->isAdmin(auth()->user()))
            <x-ui.card title="Kriteria Rekomendasi">
                <form action="{{ route('promotions.settings') }}" method="POST">@csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 max-w-3xl"><x-ui.input type="number" name="max_failed" label="Maksimal mapel-semester belum tuntas" min="0" max="100" :value="$settings['promotion.max_failed'] ?? 3" required /><x-ui.input type="number" name="max_alpa" label="Maksimal alpa (%)" min="0" max="100" step="0.01" :value="$settings['promotion.max_alpa'] ?? 10" required /><x-ui.input type="number" name="graduation_level" label="Tingkat akhir / kelulusan" min="1" max="12" :value="$settings['promotion.graduation_level'] ?? 12" required /></div>
                    <p class="text-sm text-gray-500 mt-3">Mapel yang belum tuntas pada dua semester dihitung dua kali. Rekomendasi memakai rapor ganjil dan genap yang sudah terbit. Kehadiran dihitung per pertemuan tercatat; tanpa catatan kehadiran perlu evaluasi.</p>
                    <div class="mt-5 flex justify-end gap-2"><x-ui.button type="reset" variant="outline">Reset</x-ui.button><x-ui.button type="submit">Simpan Kriteria</x-ui.button></div>
                </form>
            </x-ui.card>
        @endif
        <x-ui.card title="Evaluasi Kenaikan Kelas">
            @include('pages.academic.grades.semester-filter', ['filterRoute' => 'promotions.index'])
            <x-ui.datatable :headers="['Siswa / Kelas', 'Evaluasi', 'Keputusan', 'Tindakan']" :paginator="$enrollments" :query-params="['semester_id' => $semester?->id]" search-placeholder="Cari siswa..." empty-message="Belum ada siswa untuk evaluasi.">
                @forelse ($enrollments as $enrollment)
                    @php($evaluation = $evaluations[$enrollment->id])
                    @php($decision = $decisions->get($enrollment->id))
                    <tr class="text-center align-top">
                        <td class="px-4 py-3">{{ $enrollment->student->name }}<p class="text-xs text-gray-500">{{ \App\Support\ClassroomName::of($enrollment->classroom) }}</p></td>
                        <td class="px-4 py-3">{{ ucfirst(str_replace('_', ' ', $evaluation['recommendation'])) }}<p class="text-xs text-gray-500">{{ $evaluation['failed_subject_semesters'] }} mapel-semester belum tuntas · Alpa {{ $evaluation['alpa_percentage'] }}%</p>@unless ($evaluation['complete'])<p class="text-xs text-red-500">Rapor belum lengkap</p>@endunless</td>
                        <td class="px-4 py-3">{{ $decision ? ucfirst(str_replace('_', ' ', $decision->final_decision)) : 'Belum diputuskan' }}<p class="text-xs text-gray-500">{{ $decision?->status }}</p><p class="text-xs">{{ $decision?->reason }}</p></td>
                        <td class="px-4 py-3 text-left">
                            @if ($decision?->status !== 'applied')
                                <details><summary class="cursor-pointer">{{ $decision ? 'Koreksi Keputusan' : 'Tetapkan Keputusan' }}</summary>
                                    <form action="{{ route('promotions.decide', $enrollment) }}" method="POST" class="mt-3 space-y-3 w-72 max-w-full">@csrf<input type="hidden" name="semester_id" value="{{ $semester->id }}">
                                        <x-ui.select name="decision" label="Keputusan" :searchable="false">@foreach (['naik_kelas' => 'Naik kelas', 'tidak_naik_kelas' => 'Tidak naik kelas', 'lulus' => 'Lulus'] as $value => $label)<x-ui.option :value="$value" :selected="$decision?->final_decision === $value">{{ $label }}</x-ui.option>@endforeach</x-ui.select>
                                        <x-ui.select name="target_classroom_id" label="Kelas tujuan (kosong untuk lulus)" placeholder="Pilih kelas tujuan"><x-ui.option value="">Tanpa kelas tujuan</x-ui.option>@foreach ($targets->where('major_id', $enrollment->classroom->major_id) as $target)<x-ui.option :value="$target->id" :selected="$decision?->target_classroom_id === $target->id">{{ $target->academic_year->name }} · {{ \App\Support\ClassroomName::of($target) }}</x-ui.option>@endforeach</x-ui.select>
                                        <x-ui.input name="reason" label="Alasan keputusan / koreksi" :value="$decision?->reason" required /><x-ui.button type="submit" size="sm">Simpan Keputusan</x-ui.button>
                                    </form>
                                </details>
                                @if ($decision?->status === 'final' && app(\App\Services\Academic\AcademicAccess::class)->isAdmin(auth()->user()))
                                    <form action="{{ route('promotions.apply', $decision) }}" method="POST" class="mt-3">@csrf<x-ui.button type="submit" size="sm">Terapkan Penempatan / Kelulusan</x-ui.button></form>
                                @endif
                                @if ($decision?->status === 'final')
                                    <details class="mt-3"><summary class="cursor-pointer text-sm">Buka Kembali untuk Revisi Rapor</summary><form action="{{ route('promotions.retract', $decision) }}" method="POST" class="space-y-3 mt-3">@csrf<x-ui.input name="reason" label="Alasan evaluasi ulang" required /><x-ui.button type="submit" variant="outline" size="sm">Buka Keputusan</x-ui.button></form></details>
                                @endif
                            @else<span class="text-sm text-green-600">Sudah diterapkan</span>@endif
                        </td>
                    </tr>
                @empty<tr><td colspan="4" class="p-6 text-center">Belum ada siswa atau semester genap.</td></tr>@endforelse
            </x-ui.datatable>
        </x-ui.card>
    </div>
</x-layout.main>
