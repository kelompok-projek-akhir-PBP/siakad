<x-layout.main title="Penilaian Mata Pelajaran">
    <header class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-semibold text-gray-800 dark:text-gray-200">{{ $assignment->subject->name }} · {{ \App\Support\ClassroomName::of($assignment->classroom) }}</h1>
            <p class="text-sm text-gray-500">{{ $assignment->semester->academic_year->name }} · {{ ucfirst($assignment->semester->type) }} · {{ $locked ? 'Nilai sudah diajukan' : 'Draf penilaian' }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('academic.gradebook.manage')
            <x-ui.button :href="route('grades.settings', $assignment)" variant="outline"><x-lucide-settings class="w-4 h-4" />Pengaturan Penilaian</x-ui.button>
            @endcan
            <x-ui.button :href="route('grades.index', ['classroom_id' => $assignment->classroom_id, 'semester_id' => $assignment->semester_id])" variant="outline"><x-lucide-arrow-left class="w-4 h-4" />Kembali</x-ui.button>
        </div>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">
    @include('pages.academic.grades.feedback')
    <div class="space-y-5">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <x-ui.card>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Kelas dan Semester</p>
                <p class="mt-1 font-semibold text-gray-900 dark:text-gray-100">{{ \App\Support\ClassroomName::of($assignment->classroom) }}</p>
                <p class="text-sm text-gray-500">{{ $assignment->semester->academic_year->name }} · {{ ucfirst($assignment->semester->type) }}</p>
            </x-ui.card>
            <x-ui.card>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Nilai Lengkap</p>
                <p class="mt-1 font-semibold text-gray-900 dark:text-gray-100">{{ $completedStudents }} / {{ $totalStudents }} siswa</p>
                <p class="text-sm text-gray-500">{{ $totalStudents > 0 && $completedStudents === $totalStudents ? 'Siap diajukan ke rapor' : 'Lengkapi nilai yang masih kosong' }}</p>
            </x-ui.card>
            <x-ui.card>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Status</p>
                <p class="mt-2">
                    <x-ui.badge :variant="$locked ? 'success' : 'warning'" dot>{{ $locked ? 'Sudah diajukan' : 'Draf penilaian' }}</x-ui.badge>
                </p>
                <p class="mt-1 text-sm text-gray-500">{{ $locked ? 'Nilai terkunci dan masuk perhitungan rapor.' : 'Nilai masih dapat diubah sebelum diajukan.' }}</p>
            </x-ui.card>
        </div>

        @if ($assessments->isEmpty())
            <x-ui.alert type="info" title="Belum ada penilaian">
                Tambahkan penilaian manual atau ambil sumber dari LMS/CBT melalui halaman Pengaturan Penilaian.
            </x-ui.alert>
            @can('academic.gradebook.manage')
            <div class="flex justify-end">
                <x-ui.button :href="route('grades.settings', $assignment)"><x-lucide-settings class="w-4 h-4" />Buka Pengaturan Penilaian</x-ui.button>
            </div>
            @endcan
        @else
            <x-ui.card title="Input Nilai">
                <form action="{{ route('grades.show', $assignment) }}" method="GET" class="mb-4 flex flex-wrap items-end gap-3">
                    <div class="w-full sm:w-80">
                        <x-ui.select name="assessment_id" label="Pilih penilaian" :searchable="false">
                            @foreach ($assessments as $assessment)
                                <x-ui.option :value="$assessment->id" :selected="$activeAssessment?->id === $assessment->id">
                                    {{ $assessment->title }} · {{ ucfirst($assessment->category) }}{{ $assessment->is_included ? '' : ' (tidak masuk rapor)' }}
                                </x-ui.option>
                            @endforeach
                        </x-ui.select>
                    </div>
                    <x-ui.button type="submit" variant="outline"><x-lucide-search class="w-4 h-4" />Tampilkan</x-ui.button>
                </form>
                @if ($activeAssessment)
                    <div class="mb-4 flex flex-wrap items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                        <span class="font-medium text-gray-900 dark:text-gray-100">{{ $activeAssessment->title }}</span>
                        <x-ui.badge variant="neutral" size="sm">{{ ucfirst($activeAssessment->category) }}</x-ui.badge>
                        <x-ui.badge :variant="$activeAssessment->is_included ? 'success' : 'neutral'" size="sm">{{ $activeAssessment->is_included ? 'Masuk rapor' : 'Tidak masuk rapor' }}</x-ui.badge>
                        <span class="text-xs text-gray-500">Sumber: {{ $activeAssessment->lms_task_id ? 'LMS' : ($activeAssessment->exam_id ? 'CBT' : 'Manual') }}</span>
                    </div>
                    @unless ($activeAssessment->is_included)
                        <x-ui.alert type="warning" class="mb-4">Penilaian ini belum masuk perhitungan rapor. Aktifkan pada Pengaturan Penilaian jika ingin dihitung.</x-ui.alert>
                    @endunless
                    @can('academic.gradebook.manage')
                    @unless ($locked)
                        <form action="{{ route('grades.update', $assignment) }}" method="POST" class="space-y-4">@csrf
                            <input type="hidden" name="operation" value="scores">
                            <input type="hidden" name="assessment_id" value="{{ $activeAssessment->id }}">
                            <x-ui.table :headers="['Siswa', 'Nilai Saat Ini', 'Nilai Baru']">
                                @forelse ($enrollments as $enrollment)
                                    @php($savedScore = $scores->get($activeAssessment->id.':'.$enrollment->student_id))
                                    @php($source = collect($results[$enrollment->student_id]['sources'] ?? [])->firstWhere('id', $activeAssessment->id))
                                    <tr class="text-center">
                                        <td class="px-4 py-3 text-left">
                                            <p class="font-medium text-gray-900 dark:text-gray-100">{{ $enrollment->student->name }}</p>
                                            <p class="text-xs text-gray-500">{{ $enrollment->student->nis }}</p>
                                        </td>
                                        <td class="px-4 py-3">
                                            @if ($source['exempt'] ?? false)
                                                <x-ui.badge variant="neutral" size="sm">Dikecualikan</x-ui.badge>
                                            @else
                                                {{ ($source['score'] ?? null) !== null ? $source['score'] : '—' }}
                                            @endif
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="mx-auto w-28">
                                                <x-ui.input type="number" :name="'scores['.$enrollment->student_id.']'" :value="$savedScore?->score" min="0" max="100" step="0.01" placeholder="—" />
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="p-6 text-center text-gray-500 dark:text-gray-400">Belum ada siswa.</td></tr>
                                @endforelse
                            </x-ui.table>
                            <div class="flex flex-wrap items-end justify-between gap-3">
                                <div class="w-full sm:w-96">
                                    <x-ui.input name="reason" label="Catatan penyimpanan (opsional)" placeholder="Contoh: Input nilai tugas 1" />
                                </div>
                                <div class="flex gap-2">
                                    <p class="text-xs text-gray-500 sm:self-center">Nilai kosong tidak akan mengubah nilai yang sudah tersimpan.</p>
                                    <x-ui.button type="submit"><x-lucide-save class="w-4 h-4" />Simpan Nilai</x-ui.button>
                                </div>
                            </div>
                        </form>
                        <div class="mt-3">{{ $enrollments->links() }}</div>
                    @else
                        <x-ui.alert type="info">Nilai sudah diajukan sehingga input dikunci. Buka kembali nilai untuk melakukan koreksi.</x-ui.alert>
                    @endunless
                    @else
                        <x-ui.alert type="info">Anda hanya memiliki akses melihat nilai.</x-ui.alert>
                    @endcan
                @endif
            </x-ui.card>
        @endif

        <x-ui.card title="Rekap Nilai Siswa">
            <x-ui.datatable :headers="['Siswa', 'Aktivitas', 'Tugas', 'UTS', 'UAS', 'Akhir', 'Ketuntasan']" :paginator="$enrollments" search-placeholder="Cari siswa..." empty-message="Belum ada data siswa.">
                @forelse ($enrollments as $enrollment)
                    @php($result = $results[$enrollment->student_id])
                    <tr class="text-center">
                        <td class="px-4 py-3 text-left font-medium text-gray-900 dark:text-gray-100">{{ $enrollment->student->name }}</td>
                        @foreach (['activity', 'lesson', 'uts', 'uas'] as $component)<td class="px-4 py-3">{{ $result['components'][$component] ?? '—' }}</td>@endforeach
                        <td class="px-4 py-3 font-semibold">{{ $result['final_score'] ?? '—' }}</td>
                        <td class="px-4 py-3">
                            @if (! $result['complete'])
                                <x-ui.badge variant="warning" size="sm">Belum lengkap</x-ui.badge>
                            @else
                                <x-ui.badge :variant="$result['final_score'] >= $result['kkm'] ? 'success' : 'danger'" size="sm">{{ $result['final_score'] >= $result['kkm'] ? 'Tuntas' : 'Belum tuntas' }}</x-ui.badge>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="p-6 text-center text-gray-500 dark:text-gray-400">Belum ada siswa.</td></tr>
                @endforelse
            </x-ui.datatable>
        </x-ui.card>

        <x-ui.card title="Deskripsi Capaian">
            <p class="mb-4 text-sm text-gray-500">Deskripsi ini akan tampil pada rapor siswa. Simpan per siswa setelah selesai menulis.</p>
            <div class="space-y-3">
                @foreach ($enrollments as $enrollment)
                    <details class="rounded-lg border border-gray-200 p-4 dark:border-gray-800">
                        <summary class="cursor-pointer text-sm font-medium text-gray-800 dark:text-gray-200">{{ $enrollment->student->name }}</summary>
                        <form action="{{ route('grades.update', $assignment) }}" method="POST" class="mt-3 space-y-3">
                            @csrf
                            <input type="hidden" name="operation" value="description">
                            <input type="hidden" name="student_id" value="{{ $enrollment->student_id }}">
                            <x-ui.textarea name="description" label="Deskripsi capaian" :value="$grades->get($enrollment->student_id)?->description" :disabled="$locked || ! auth()->user()->can('academic.gradebook.manage')" rows="2" />
                            @can('academic.gradebook.manage')
                            @unless ($locked)
                                <div class="flex justify-end"><x-ui.button type="submit" variant="outline" size="sm">Simpan Deskripsi</x-ui.button></div>
                            @endunless
                            @endcan
                        </form>
                    </details>
                @endforeach
            </div>
        </x-ui.card>

        @can('academic.gradebook.manage')
        @unless ($locked)
            <x-ui.card title="Ajukan Nilai">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-sm text-gray-600 dark:text-gray-300">
                        Ajukan setelah seluruh komponen berbobot terisi. Nilai yang sudah diajukan akan terkunci untuk rapor.
                        @if ($completedStudents < $totalStudents)
                            <span class="font-medium text-amber-600 dark:text-amber-400">Masih ada {{ $totalStudents - $completedStudents }} siswa yang nilainya belum lengkap.</span>
                        @endif
                    </p>
                    <form action="{{ route('grades.update', $assignment) }}" method="POST">@csrf
                        <input type="hidden" name="operation" value="submit">
                        <x-ui.button type="submit" :disabled="$totalStudents === 0 || $completedStudents < $totalStudents"><x-lucide-check class="w-4 h-4" />Ajukan Nilai untuk Rapor</x-ui.button>
                    </form>
                </div>
            </x-ui.card>
        @else
            @if (app(\App\Services\Academic\AcademicAccess::class)->isAdmin(auth()->user()) || auth()->user()->teacher?->id === $assignment->classroom->teacher_id)
                <x-ui.card title="Koreksi Nilai">
                    <form action="{{ route('grades.update', $assignment) }}" method="POST" class="flex flex-wrap items-end gap-3">@csrf
                        <input type="hidden" name="operation" value="reopen">
                        <div class="w-full sm:w-80"><x-ui.input name="reason" label="Alasan membuka nilai" required /></div>
                        <x-ui.button type="submit" variant="outline">Buka Kembali Nilai</x-ui.button>
                    </form>
                </x-ui.card>
            @endif
        @endunless
        @endcan
    </div>
</x-layout.main>
