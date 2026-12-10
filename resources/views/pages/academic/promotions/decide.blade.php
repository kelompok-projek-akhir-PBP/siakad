<x-layout.main title="Keputusan Kenaikan Kelas">
    <header class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-semibold text-gray-800 dark:text-gray-200">Keputusan · {{ $enrollment->student->name }}</h1>
            <p class="text-sm text-gray-500">{{ \App\Support\ClassroomName::of($enrollment->classroom) }} · {{ $semester->academic_year->name }} {{ ucfirst($semester->type) }}</p>
        </div>
        <x-ui.button :href="route('promotions.index', ['semester_id' => $semester->id, 'classroom_id' => $enrollment->classroom_id])" variant="outline"><x-lucide-arrow-left class="w-4 h-4" />Kembali</x-ui.button>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">
    @include('pages.academic.grades.feedback')
    <div class="space-y-5">
        <x-ui.card title="Ringkasan Evaluasi">
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                <div class="text-sm">
                    <p class="font-medium text-gray-800 dark:text-gray-200">Kelengkapan Rapor</p>
                    <p class="mt-2">
                        <x-ui.badge :variant="$evaluation['complete'] ? 'success' : 'warning'" dot>{{ $evaluation['complete'] ? 'Rapor ganjil dan genap lengkap' : 'Rapor belum lengkap' }}</x-ui.badge>
                    </p>
                    @unless ($evaluation['complete'])
                        <p class="mt-2 text-xs text-amber-600 dark:text-amber-400">Keputusan hanya dapat ditetapkan setelah rapor ganjil dan genap terbit.</p>
                    @endunless
                </div>
                <div class="text-sm">
                    <p class="font-medium text-gray-800 dark:text-gray-200">Rekomendasi Sistem</p>
                    <p class="mt-2">
                        <x-ui.badge :variant="$evaluation['recommendation'] === 'direkomendasikan' ? 'success' : ($evaluation['recommendation'] === 'tidak_direkomendasikan' ? 'danger' : 'warning')">
                            {{ ucfirst(str_replace('_', ' ', $evaluation['recommendation'])) }}
                        </x-ui.badge>
                    </p>
                    <p class="mt-2 text-xs text-gray-500">Batas {{ $evaluation['max_failed'] }} mapel-semester dan {{ $evaluation['max_alpa'] }}% alpa.</p>
                </div>
                <div class="text-sm">
                    <p class="font-medium text-gray-800 dark:text-gray-200">Hasil Evaluasi</p>
                    <p class="mt-2 text-gray-600 dark:text-gray-300">{{ $evaluation['failed_subject_semesters'] }} mapel-semester belum tuntas</p>
                    <p class="text-gray-600 dark:text-gray-300">Alpa {{ $evaluation['alpa_percentage'] }}% · {{ $evaluation['attendance_missing'] }} pertemuan tanpa catatan</p>
                </div>
            </div>
        </x-ui.card>

        <x-ui.card title="Form Keputusan">
            <form action="{{ route('promotions.decide', $enrollment) }}" method="POST" class="space-y-4 max-w-2xl">@csrf
                <input type="hidden" name="semester_id" value="{{ $semester->id }}">
                <x-ui.select name="decision" label="Keputusan" :searchable="false" placeholder="Pilih keputusan" required>
                    @foreach (['naik_kelas' => 'Naik kelas', 'tidak_naik_kelas' => 'Tidak naik kelas', 'lulus' => 'Lulus'] as $value => $label)
                        <x-ui.option :value="$value" :selected="old('decision', $decision?->final_decision) === $value">{{ $label }}</x-ui.option>
                    @endforeach
                </x-ui.select>
                <x-ui.select name="target_classroom_id" label="Kelas tujuan tahun berikutnya">
                    <x-ui.option value="">Tanpa kelas tujuan (lulus)</x-ui.option>
                    @foreach ($targets->where('major_id', $enrollment->classroom->major_id) as $target)
                        <x-ui.option :value="$target->id" :selected="(int) old('target_classroom_id', $decision?->target_classroom_id) === $target->id">
                            {{ $target->academic_year->name }} · {{ \App\Support\ClassroomName::of($target) }}
                        </x-ui.option>
                    @endforeach
                </x-ui.select>
                <x-ui.textarea name="reason" label="Alasan keputusan" :value="old('reason', $decision?->reason)" rows="3" required />
                <x-ui.alert type="info" title="Dua tahap">
                    Menyimpan form ini menetapkan keputusan. Setelah itu admin menerapkan penempatan dari daftar evaluasi untuk membuat keanggotaan kelas berikutnya atau menandai siswa lulus.
                </x-ui.alert>
                <div class="flex flex-wrap justify-end gap-2">
                    <x-ui.button :href="route('promotions.index', ['semester_id' => $semester->id, 'classroom_id' => $enrollment->classroom_id])" variant="outline">Batal</x-ui.button>
                    <x-ui.button type="submit" :disabled="! $evaluation['complete']"><x-lucide-save class="w-4 h-4" />Simpan Keputusan</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layout.main>
