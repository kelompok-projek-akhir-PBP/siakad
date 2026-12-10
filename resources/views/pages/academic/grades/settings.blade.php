<x-layout.main title="Pengaturan Penilaian">
    <header class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-semibold text-gray-800 dark:text-gray-200">Pengaturan Penilaian</h1>
            <p class="text-sm text-gray-500">{{ $assignment->subject->name }} · {{ \App\Support\ClassroomName::of($assignment->classroom) }} · {{ $assignment->semester->academic_year->name }} {{ ucfirst($assignment->semester->type) }}</p>
        </div>
        <x-ui.button :href="route('grades.show', $assignment)" variant="outline"><x-lucide-arrow-left class="w-4 h-4" />Kembali ke Penilaian</x-ui.button>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">
    @include('pages.academic.grades.feedback')
    <div class="space-y-5">
        @if ($locked)
            <x-ui.alert type="info">Nilai sudah diajukan sehingga pengaturan dan sumber penilaian dikunci. Buka kembali nilai dari halaman penilaian bila perlu dikoreksi.</x-ui.alert>
        @endif

        <x-ui.card title="Aturan Penilaian">
            <form action="{{ route('grades.update', $assignment) }}" method="POST">
                @csrf
                <input type="hidden" name="operation" value="policy">
                <fieldset @disabled($locked)>
                    <div class="grid max-w-3xl grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach (['kkm' => 'KKM', 'weight_activity' => 'Bobot aktivitas (%)', 'weight_lesson' => 'Bobot tugas (%)', 'weight_exam' => 'Bobot ujian (%)', 'weight_uts' => 'Bobot UTS dalam ujian (%)', 'weight_uas' => 'Bobot UAS dalam ujian (%)'] as $field => $label)
                            <x-ui.input type="number" :name="$field" :label="$label" min="0" max="100" :value="old($field, $policy->$field)" required />
                        @endforeach
                    </div>
                    <p class="mt-3 text-sm text-gray-500">Total bobot aktivitas, tugas, dan ujian harus 100%. Total bobot UTS dan UAS juga harus 100%. Nilai kosong tidak dianggap 0.</p>
                    @unless ($locked)
                        <div class="mt-5 flex justify-end gap-2">
                            <x-ui.button type="reset" variant="outline">Reset</x-ui.button>
                            <x-ui.button type="submit">Simpan Aturan</x-ui.button>
                        </div>
                    @endunless
                </fieldset>
            </form>
        </x-ui.card>

        <x-ui.card title="Sumber Penilaian" overflow="visible">
            <p class="mb-4 text-sm text-gray-500">Ambil daftar tugas terbit dan ujian yang hasilnya sudah diumumkan. Sumber baru belum otomatis masuk rapor; pilih sumber yang akan dihitung. Untuk susulan, nonaktifkan sumber lama lalu gunakan penggantinya.</p>
            @unless ($locked)
                <form action="{{ route('grades.update', $assignment) }}" method="POST" class="mb-4">
                    @csrf
                    <input type="hidden" name="operation" value="sync">
                    <x-ui.button type="submit" variant="outline"><x-lucide-refresh-cw class="w-4 h-4" />Ambil Sumber LMS / CBT</x-ui.button>
                </form>
            @endunless
            <div class="space-y-3">
                @forelse ($assessments as $assessment)
                    <form action="{{ route('grades.update', $assignment) }}" method="POST" class="rounded-lg border border-gray-200 p-4 dark:border-gray-800">
                        @csrf
                        <input type="hidden" name="operation" value="assessment">
                        <input type="hidden" name="assessment_id" value="{{ $assessment->id }}">
                        <fieldset @disabled($locked) class="grid max-w-5xl grid-cols-1 items-end gap-3 sm:grid-cols-2 lg:grid-cols-5">
                            <x-ui.input name="title" label="Nama penilaian" :value="$assessment->title" required />
                            <x-ui.select name="category" label="Komponen" :searchable="false">
                                @foreach (['activity' => 'Aktivitas', 'lesson' => 'Tugas', 'uts' => 'UTS', 'uas' => 'UAS'] as $value => $label)
                                    <x-ui.option :value="$value" :selected="$assessment->category === $value">{{ $label }}</x-ui.option>
                                @endforeach
                            </x-ui.select>
                            <x-ui.input type="number" name="weight" label="Bobot relatif" min="0.01" max="9999" step="0.01" :value="$assessment->weight" required />
                            <label class="py-3 text-sm"><input type="checkbox" name="is_included" value="1" @checked($assessment->is_included)> Masuk rapor</label>
                            @unless ($locked)<x-ui.button type="submit" variant="outline">Simpan</x-ui.button>@endunless
                        </fieldset>
                        <p class="mt-2 text-xs text-gray-500">Sumber: {{ $assessment->lms_task_id ? 'LMS' : ($assessment->exam_id ? 'CBT' : 'Manual') }}</p>
                    </form>
                @empty
                    <p class="text-sm text-gray-500">Belum ada penilaian. Tambahkan penilaian manual atau ambil sumber LMS/CBT.</p>
                @endforelse
                @unless ($locked)
                    <details class="rounded-lg border border-gray-200 p-4 dark:border-gray-800">
                        <summary class="cursor-pointer font-medium">Tambah Penilaian Manual</summary>
                        <form action="{{ route('grades.update', $assignment) }}" method="POST" class="mt-4 grid max-w-4xl grid-cols-1 items-end gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            @csrf
                            <input type="hidden" name="operation" value="assessment">
                            <input type="hidden" name="is_included" value="1">
                            <x-ui.input name="title" label="Nama penilaian" placeholder="Praktik / aktivitas / tugas luring" required />
                            <x-ui.select name="category" label="Komponen" :searchable="false">
                                @foreach (['activity' => 'Aktivitas', 'lesson' => 'Tugas', 'uts' => 'UTS', 'uas' => 'UAS'] as $value => $label)
                                    <x-ui.option :value="$value">{{ $label }}</x-ui.option>
                                @endforeach
                            </x-ui.select>
                            <x-ui.input type="number" name="weight" label="Bobot relatif" value="1" min="0.01" max="9999" step="0.01" required />
                            <x-ui.button type="submit">Tambah Penilaian</x-ui.button>
                        </form>
                    </details>
                @endunless
            </div>
        </x-ui.card>
    </div>
</x-layout.main>
