<x-layout.main title="Penilaian Mata Pelajaran">
    <header class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="font-semibold text-gray-800 dark:text-gray-200">{{ $assignment->subject->name }} · {{ \App\Support\ClassroomName::of($assignment->classroom) }}</h1>
            <p class="text-sm text-gray-500">{{ $assignment->semester->academic_year->name }} · {{ ucfirst($assignment->semester->type) }} · {{ $locked ? 'Nilai sudah diajukan' : 'Draf penilaian' }}</p></div>
        <x-ui.button :href="route('grades.index', ['classroom_id' => $assignment->classroom_id, 'semester_id' => $assignment->semester_id])" variant="outline"><x-lucide-arrow-left class="w-4 h-4" />Kembali</x-ui.button>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">
    @include('pages.academic.grades.feedback')
    <div class="space-y-5">
        <x-ui.card title="Aturan Penilaian">
            <form action="{{ route('grades.update', $assignment) }}" method="POST">
                @csrf <input type="hidden" name="operation" value="policy">
                <fieldset @disabled($locked)>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 max-w-3xl">
                        @foreach (['kkm' => 'KKM', 'weight_activity' => 'Bobot aktivitas (%)', 'weight_lesson' => 'Bobot tugas (%)', 'weight_exam' => 'Bobot ujian (%)', 'weight_uts' => 'Bobot UTS dalam ujian (%)', 'weight_uas' => 'Bobot UAS dalam ujian (%)'] as $field => $label)
                            <x-ui.input type="number" :name="$field" :label="$label" min="0" max="100" :value="old($field, $policy->$field)" required />
                        @endforeach
                    </div>
                    <p class="text-sm text-gray-500 mt-3">Total bobot aktivitas, tugas, dan ujian harus 100%. Total bobot UTS dan UAS juga harus 100%. Nilai kosong tidak dianggap 0.</p>
                    @unless ($locked)<div class="mt-5 flex justify-end gap-2"><x-ui.button type="reset" variant="outline">Reset</x-ui.button><x-ui.button type="submit">Simpan Aturan</x-ui.button></div>@endunless
                </fieldset>
            </form>
        </x-ui.card>
        <x-ui.card title="Sumber Penilaian">
            <p class="text-sm text-gray-500 mb-4">Ambil daftar tugas terbit dan ujian yang hasilnya sudah diumumkan. Pilih sumber yang akan dihitung; sumber baru belum otomatis masuk rapor. Untuk susulan, nonaktifkan sumber lama lalu gunakan penggantinya.</p>
            @unless ($locked)
                <form action="{{ route('grades.update', $assignment) }}" method="POST" class="mb-4">@csrf<input type="hidden" name="operation" value="sync"><x-ui.button type="submit" variant="outline"><x-lucide-refresh-cw class="w-4 h-4" />Ambil Sumber LMS / CBT</x-ui.button></form>
            @endunless
            <div class="space-y-3">
                @foreach ($assessments as $assessment)
                    <form action="{{ route('grades.update', $assignment) }}" method="POST" class="rounded-lg border border-gray-200 dark:border-gray-800 p-4">
                        @csrf<input type="hidden" name="operation" value="assessment"><input type="hidden" name="assessment_id" value="{{ $assessment->id }}">
                        <fieldset @disabled($locked) class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 items-end gap-3 max-w-5xl">
                            <x-ui.input name="title" label="Nama penilaian" :value="$assessment->title" required />
                            <x-ui.select name="category" label="Komponen" :searchable="false">@foreach (['activity' => 'Aktivitas', 'lesson' => 'Tugas', 'uts' => 'UTS', 'uas' => 'UAS'] as $value => $label)<x-ui.option :value="$value" :selected="$assessment->category === $value">{{ $label }}</x-ui.option>@endforeach</x-ui.select>
                            <x-ui.input type="number" name="weight" label="Bobot relatif" min="0.01" max="9999" step="0.01" :value="$assessment->weight" required />
                            <label class="text-sm py-3"><input type="checkbox" name="is_included" value="1" @checked($assessment->is_included)> Masuk rapor</label>
                            @unless ($locked)<x-ui.button type="submit" variant="outline">Simpan</x-ui.button>@endunless
                        </fieldset>
                        <p class="text-xs text-gray-500 mt-2">{{ $assessment->lms_task_id ? 'LMS' : ($assessment->exam_id ? 'CBT' : 'Manual') }}</p>
                    </form>
                @endforeach
                @unless ($locked)
                    <details class="rounded-lg border border-gray-200 dark:border-gray-800 p-4"><summary class="cursor-pointer font-medium">Tambah Penilaian Manual</summary>
                        <form action="{{ route('grades.update', $assignment) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 items-end gap-3 mt-4 max-w-4xl">
                            @csrf<input type="hidden" name="operation" value="assessment"><input type="hidden" name="is_included" value="1">
                            <x-ui.input name="title" label="Nama penilaian" placeholder="Praktik / aktivitas / tugas luring" required />
                            <x-ui.select name="category" label="Komponen" :searchable="false">@foreach (['activity' => 'Aktivitas', 'lesson' => 'Tugas', 'uts' => 'UTS', 'uas' => 'UAS'] as $value => $label)<x-ui.option :value="$value">{{ $label }}</x-ui.option>@endforeach</x-ui.select>
                            <x-ui.input type="number" name="weight" label="Bobot relatif" value="1" min="0.01" max="9999" step="0.01" required />
                            <x-ui.button type="submit">Tambah Penilaian</x-ui.button>
                        </form>
                    </details>
                @endunless
            </div>
        </x-ui.card>
        <x-ui.card title="Rekap Nilai Siswa">
            <x-ui.datatable :headers="['Siswa', 'Aktivitas', 'Tugas', 'UTS', 'UAS', 'Akhir', 'Ketuntasan']" :paginator="$enrollments" search-placeholder="Cari siswa..." empty-message="Belum ada data siswa.">
                @forelse ($enrollments as $enrollment)
                    @php($result = $results[$enrollment->student_id])
                    <tr class="text-center">
                        <td class="px-4 py-3">{{ $enrollment->student->name }}</td>
                        @foreach (['activity', 'lesson', 'uts', 'uas'] as $component)<td class="px-4 py-3">{{ $result['components'][$component] ?? '—' }}</td>@endforeach
                        <td class="px-4 py-3 font-semibold">{{ $result['final_score'] ?? '—' }}</td>
                        <td class="px-4 py-3">{{ ! $result['complete'] ? 'Belum lengkap' : ($result['final_score'] >= $result['kkm'] ? 'Tuntas' : 'Belum tuntas') }}</td>
                    </tr>
                @empty<tr><td colspan="7" class="p-6 text-center">Belum ada siswa.</td></tr>@endforelse
            </x-ui.datatable>
        </x-ui.card>
        @foreach ($enrollments as $enrollment)
            <details class="rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-5">
                <summary class="cursor-pointer font-medium text-gray-800 dark:text-gray-200">{{ $enrollment->student->name }} · Rincian Nilai</summary>
                <div class="space-y-3 mt-4">
                    @foreach ($assessments->where('is_included', true) as $assessment)
                        @php($savedScore = $scores->get($assessment->id.':'.$enrollment->student_id))
                        @php($source = collect($results[$enrollment->student_id]['sources'])->firstWhere('id', $assessment->id))
                        <div class="border-b border-gray-200 dark:border-gray-800 pb-4">
                            <p class="text-sm mb-2">{{ $assessment->title }}: <strong>{{ ($source['exempt'] ?? false) ? 'Dikecualikan' : ($source['score'] ?? 'Belum ada nilai') }}</strong></p>
                            @unless ($locked)
                                <form action="{{ route('grades.update', $assignment) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 items-end gap-3 max-w-4xl">
                                    @csrf<input type="hidden" name="operation" value="score"><input type="hidden" name="assessment_id" value="{{ $assessment->id }}"><input type="hidden" name="student_id" value="{{ $enrollment->student_id }}">
                                    <x-ui.input name="score" type="number" label="Nilai manual / remedial" min="0" max="100" step="0.01" :value="$savedScore?->score" />
                                    <x-ui.input name="reason" label="Alasan / catatan penilaian" :value="$savedScore?->reason" required />
                                    <label class="text-sm py-3"><input name="is_exempt" type="checkbox" value="1" @checked($savedScore?->is_exempt)> Dikecualikan</label>
                                    <x-ui.button type="submit" variant="outline">Simpan Nilai</x-ui.button>
                                </form>
                            @endunless
                        </div>
                    @endforeach
                    <form action="{{ route('grades.update', $assignment) }}" method="POST" class="space-y-3 max-w-md">
                        @csrf<input type="hidden" name="operation" value="description"><input type="hidden" name="student_id" value="{{ $enrollment->student_id }}">
                        <x-ui.input name="description" label="Deskripsi capaian" :value="$grades->get($enrollment->student_id)?->description" :disabled="$locked" />
                        @unless ($locked)<div class="flex justify-end"><x-ui.button type="submit" variant="outline">Simpan Deskripsi</x-ui.button></div>@endunless
                    </form>
                </div>
            </details>
        @endforeach
        @unless ($locked)
            <form action="{{ route('grades.update', $assignment) }}" method="POST" class="flex justify-end">@csrf<input type="hidden" name="operation" value="submit"><x-ui.button type="submit"><x-lucide-check class="w-4 h-4" />Ajukan Nilai untuk Rapor</x-ui.button></form>
        @else
            @if (app(\App\Services\Academic\AcademicAccess::class)->isAdmin(auth()->user()) || auth()->user()->teacher?->id === $assignment->classroom->teacher_id)
                <x-ui.card title="Koreksi Nilai"><form action="{{ route('grades.update', $assignment) }}" method="POST" class="flex flex-wrap items-end gap-3">@csrf<input type="hidden" name="operation" value="reopen"><div class="w-full sm:w-80"><x-ui.input name="reason" label="Alasan membuka nilai" required /></div><x-ui.button type="submit" variant="outline">Buka Kembali Nilai</x-ui.button></form></x-ui.card>
            @endif
        @endunless
    </div>
</x-layout.main>
