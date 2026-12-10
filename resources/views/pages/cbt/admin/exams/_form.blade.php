@use('App\Support\ClassroomName')

@php
    $lockMode = $lockMode ?? null;
    $isEdit = $exam !== null;
    $contentLocked = $lockMode !== null;    // mapel, kategori, kelas
    $scheduleLocked = $lockMode === 'full'; // jadwal
    $selected = collect(old('classroom_ids', $selectedClassroomIds ?? []))->map(fn ($id) => (int) $id)->all();
@endphp

@if ($errors->any())
    <x-ui.alert type="danger" title="Ada isian yang perlu diperbaiki" class="mb-4">
        <ul class="ml-4 list-disc">
            @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
        </ul>
    </x-ui.alert>
@endif

@if ($lockMode === 'full')
    <x-ui.alert type="warning" title="Ujian sedang diterbitkan" class="mb-4">
        Hanya judul yang bisa diubah. Untuk mengubah jadwal, mapel, dan kelas peserta, klik
        <strong>Sembunyikan (Simpan ke Draf)</strong> di halaman detail ujian, lalu edit kembali.
    </x-ui.alert>
@elseif ($lockMode === 'content')
    <x-ui.alert type="warning" title="Sudah ada pengerjaan siswa" class="mb-4">
        Judul dan jadwal masih bisa diubah. Mapel, kategori, dan kelas peserta terkunci agar data pengerjaan siswa tetap konsisten.
    </x-ui.alert>
@endif

<form action="{{ $action }}" method="POST" class="space-y-4">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <x-ui.card title="Informasi ujian" class="overflow-visible">
        <div class="space-y-4">
            <x-ui.input name="title" label="Judul ujian" required placeholder="Contoh: UTS Ganjil Matematika"
                        value="{{ $exam?->title }}" />

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <x-ui.select name="subject_id" label="Mata pelajaran" required :disabled="$contentLocked" placeholder="Pilih mata pelajaran">
                        @foreach ($subjects as $subject)
                            <x-ui.option :value="$subject->id" :selected="(int) old('subject_id', $exam?->subject_id) === $subject->id">
                                {{ $subject->name }}
                            </x-ui.option>
                        @endforeach
                    </x-ui.select>
                </div>
                <x-ui.select name="category" label="Kategori" required :disabled="$contentLocked" placeholder="Pilih kategori"
                             hint="Hanya UTS dan UAS yang masuk nilai CBT di rapor.">
                    @foreach (['UTS' => 'UTS', 'UAS' => 'UAS', 'LAINNYA' => 'Lainnya'] as $value => $label)
                        <x-ui.option :value="$value" :selected="old('category', $exam?->category) === $value">{{ $label }}</x-ui.option>
                    @endforeach
                </x-ui.select>
            </div>
        </div>
    </x-ui.card>

    <x-ui.card title="Jadwal" subtitle="Siswa bisa mulai kapan saja selama ujian dibuka. Yang terlambat hanya mendapat sisa waktu sampai ditutup.">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <x-ui.input name="open_at" type="datetime-local" label="Waktu buka" required :disabled="$scheduleLocked"
                        value="{{ $exam?->open_at?->format('Y-m-d\TH:i') }}" />
            <x-ui.input name="close_at" type="datetime-local" label="Waktu tutup" required :disabled="$scheduleLocked"
                        value="{{ $exam?->close_at?->format('Y-m-d\TH:i') }}" />
        </div>

        <div class="mt-4 flex items-center gap-2 rounded-lg bg-surface-muted/60 px-3.5 py-2.5 text-sm">
            <x-lucide-clock class="h-4 w-4 shrink-0 text-fg-muted" />
            <p id="duration-info" class="font-medium text-fg-soft"></p>
        </div>

        <div id="confirm-box" class="{{ $errors->has('confirm_long_duration') ? '' : 'hidden' }} mt-3 rounded-lg border border-amber-500/30 bg-amber-500/10 p-3">
            <label class="flex cursor-pointer select-none items-start gap-2.5 text-sm text-amber-800 dark:text-amber-300">
                <input type="checkbox" name="confirm_long_duration" value="1" class="mt-0.5 h-4 w-4 rounded accent-amber-600" @checked(old('confirm_long_duration'))>
                <span>Durasi ujian sangat panjang atau melewati pergantian hari. Saya sudah memeriksanya dan ingin melanjutkan.</span>
            </label>
        </div>

        <p class="mt-3 text-xs text-fg-muted">
            Durasi dihitung otomatis dari selisih waktu buka dan tutup. Waktu buka boleh sama dengan sekarang, ujian mulai saat diterbitkan.
        </p>
    </x-ui.card>

    <x-ui.card title="Kelas peserta" subtitle="Peserta adalah siswa aktif pada kelas yang dipilih.">
        @if ($classrooms->isEmpty())
            <p class="text-sm text-fg-muted">Belum ada kelas pada tahun ajaran aktif.</p>
        @else
            @unless ($contentLocked)
                <div class="mb-3 flex items-center justify-between text-xs">
                    <span class="text-fg-muted"><span id="class-count" class="font-semibold text-fg">0</span> kelas dipilih</span>
                    <button type="button" id="toggle-classes" class="font-medium text-primary hover:underline dark:text-primary-light">Pilih semua</button>
                </div>
            @endunless

            <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($classrooms as $classroom)
                    <label class="flex cursor-pointer select-none items-center gap-2.5 rounded-lg border border-line px-3 py-2.5 text-sm text-fg-soft transition-colors hover:bg-surface-muted/60 has-[:checked]:border-primary/50 has-[:checked]:bg-primary/5 has-[:checked]:text-fg">
                        <input type="checkbox" name="classroom_ids[]" value="{{ $classroom->id }}"
                               class="class-checkbox h-4 w-4 rounded accent-primary"
                               @checked(in_array($classroom->id, $selected, true))
                               @disabled($contentLocked)>
                        {{ ClassroomName::of($classroom) }}
                    </label>
                @endforeach
            </div>
        @endif
    </x-ui.card>

    @unless ($isEdit)
        <x-ui.card title="Token" subtitle="Dibagikan ke siswa di luar sistem, misalnya lewat WhatsApp.">
            <div class="max-w-sm">
                <x-ui.input name="token" label="Token (opsional)" icon="key-round" placeholder="Kosongkan untuk dibuat otomatis"
                            hint="4-10 karakter huruf besar atau angka. Token bisa diganti kapan saja setelah ujian dibuat."
                            class="font-mono uppercase tracking-widest placeholder:normal-case placeholder:tracking-normal" />
            </div>
        </x-ui.card>
    @endunless

    <div class="flex gap-2">
        <x-ui.button type="submit">{{ $isEdit ? 'Simpan perubahan' : 'Simpan sebagai draf' }}</x-ui.button>
        <x-ui.button variant="outline" :href="$isEdit ? route('cbt.admin.exams.show', $exam) : route('cbt.admin.exams.index')">Batal</x-ui.button>
    </div>
</form>

<script>
    (function () {
        const open = document.getElementById('open_at');
        const close = document.getElementById('close_at');
        const info = document.getElementById('duration-info');
        const box = document.getElementById('confirm-box');
        const limit = {{ (int) $longExamHours }} * 60;

        function update() {
            if (!open.value || !close.value) {
                info.textContent = 'Isi waktu buka dan tutup untuk melihat durasi.';
                box.classList.add('hidden');
                return;
            }

            const minutes = Math.round((new Date(close.value) - new Date(open.value)) / 60000);
            if (minutes <= 0) {
                info.textContent = 'Waktu tutup harus setelah waktu buka.';
                box.classList.add('hidden');
                return;
            }

            const hours = Math.floor(minutes / 60);
            const rest = minutes % 60;
            info.textContent = 'Durasi: ' + (hours > 0 ? hours + ' jam ' : '') + (rest > 0 || hours === 0 ? rest + ' menit' : '');

            const crossesDay = open.value.slice(0, 10) !== close.value.slice(0, 10);
            box.classList.toggle('hidden', !(minutes > limit || crossesDay));
        }

        open.addEventListener('input', update);
        close.addEventListener('input', update);
        update();

        const boxes = Array.from(document.querySelectorAll('.class-checkbox'));
        const count = document.getElementById('class-count');
        const toggle = document.getElementById('toggle-classes');

        function refreshClasses() {
            if (!count) return;
            const checked = boxes.filter(b => b.checked).length;
            count.textContent = checked;
            toggle.textContent = checked === boxes.length ? 'Kosongkan semua' : 'Pilih semua';
        }

        if (toggle) {
            toggle.addEventListener('click', () => {
                const all = boxes.every(b => b.checked);
                boxes.forEach(b => { b.checked = !all; });
                refreshClasses();
            });
            boxes.forEach(b => b.addEventListener('change', refreshClasses));
            refreshClasses();
        }
    })();
</script>