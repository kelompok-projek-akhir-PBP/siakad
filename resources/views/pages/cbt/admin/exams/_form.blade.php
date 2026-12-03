@use('App\Support\ClassroomName')

@php
    $lockMode = $lockMode ?? null;
    $isEdit = $exam !== null;
    $contentLocked = $lockMode !== null;   // mapel, kategori, kelas
    $scheduleLocked = $lockMode === 'full'; // jadwal
    $selected = collect(old('classroom_ids', $selectedClassroomIds ?? []))->map(fn ($id) => (int) $id)->all();
@endphp

@if ($errors->any())
    <x-ui.alert type="danger" title="Periksa kembali isian" class="mb-4">
        <ul class="list-disc ml-4">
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

<x-ui.card>
    <form action="{{ $action }}" method="POST" class="space-y-4">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <x-ui.input name="title" label="Judul Ujian" required placeholder="Contoh: UTS Ganjil Matematika"
                    value="{{ $exam?->title }}" />

        <div class="grid grid-cols-12 gap-4">
            <div class="col-span-12 md:col-span-8">
                <x-ui.select name="subject_id" label="Mata Pelajaran" required :disabled="$contentLocked" placeholder="-- Pilih mata pelajaran --">
                    @foreach ($subjects as $subject)
                        <x-ui.option :value="$subject->id" :selected="(int) old('subject_id', $exam?->subject_id) === $subject->id">
                            {{ $subject->name }}
                        </x-ui.option>
                    @endforeach
                </x-ui.select>
            </div>
            <div class="col-span-12 md:col-span-4">
                <x-ui.select name="category" label="Kategori" required :disabled="$contentLocked" placeholder="-- Pilih --">
                    @foreach (['UTS' => 'UTS', 'UAS' => 'UAS', 'LAINNYA' => 'Lainnya'] as $value => $label)
                        <x-ui.option :value="$value" :selected="old('category', $exam?->category) === $value">{{ $label }}</x-ui.option>
                    @endforeach
                </x-ui.select>
                <p class="text-[11px] text-gray-400 mt-1">Hanya UTS dan UAS yang masuk nilai CBT di rapor.</p>
            </div>
        </div>

        <div class="grid grid-cols-12 gap-4">
            <div class="col-span-12 md:col-span-6">
                <x-ui.input name="open_at" type="datetime-local" label="Waktu Buka" required :disabled="$scheduleLocked"
                            value="{{ $exam?->open_at?->format('Y-m-d\TH:i') }}" />
            </div>
            <div class="col-span-12 md:col-span-6">
                <x-ui.input name="close_at" type="datetime-local" label="Waktu Tutup" required :disabled="$scheduleLocked"
                            value="{{ $exam?->close_at?->format('Y-m-d\TH:i') }}" />
            </div>
        </div>

        <div>
            <p id="duration-info" class="text-sm font-medium text-gray-700"></p>
            <div id="confirm-box" class="{{ $errors->has('confirm_long_duration') ? '' : 'hidden' }} mt-2 p-3 rounded-lg border border-amber-200 bg-amber-50">
                <label class="flex items-start gap-2 text-sm text-amber-800 cursor-pointer select-none">
                    <input type="checkbox" name="confirm_long_duration" value="1" class="mt-1"
                           {{ old('confirm_long_duration') ? 'checked' : '' }}>
                    <span>Durasi ujian sangat panjang atau melewati pergantian hari. Saya sudah memeriksanya dan ingin melanjutkan.</span>
                </label>
            </div>
            <p class="text-[11px] text-gray-400 mt-1">
                Durasi dihitung otomatis dari selisih waktu buka dan tutup. Waktu buka boleh sama dengan sekarang,
                ujian mulai saat diterbitkan. Siswa yang terlambat hanya mendapat sisa waktu hingga tutup.
            </p>
        </div>

        <div>
            <x-ui.label value="Kelas Peserta" :required="true" />
            @if ($classrooms->isEmpty())
                <p class="text-sm text-gray-500">Belum ada kelas pada tahun ajaran aktif.</p>
            @else
                <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                    @foreach ($classrooms as $classroom)
                        <label class="flex items-center gap-2 text-sm text-gray-700 border border-gray-200 rounded-lg px-3 py-2 cursor-pointer select-none">
                            <input type="checkbox" name="classroom_ids[]" value="{{ $classroom->id }}"
                                   {{ in_array($classroom->id, $selected, true) ? 'checked' : '' }}
                                   {{ $contentLocked ? 'disabled' : '' }}>
                            {{ ClassroomName::of($classroom) }}
                        </label>
                    @endforeach
                </div>
            @endif
            <p class="text-[11px] text-gray-400 mt-1">Peserta adalah siswa aktif pada kelas yang dipilih.</p>
        </div>

        @unless ($isEdit)
            <x-ui.input name="token" label="Token (opsional)" placeholder="Kosongkan untuk dibuat otomatis"
                        hint="4-10 karakter huruf besar atau angka. Token bisa diganti kapan saja setelah ujian dibuat." />
        @endunless

        <div class="flex gap-2">
            <x-ui.button type="submit">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan sebagai Draf' }}</x-ui.button>
            <x-ui.button variant="outline" :href="$isEdit ? route('cbt.admin.exams.show', $exam) : route('cbt.admin.exams.index')">Batal</x-ui.button>
        </div>
    </form>
</x-ui.card>

<script>
    (function () {
        const open = document.getElementById('open_at');
        const close = document.getElementById('close_at');
        const info = document.getElementById('duration-info');
        const box = document.getElementById('confirm-box');
        const limit = {{ (int) $longExamHours }} * 60;

        function update() {
            if (!open.value || !close.value) {
                info.textContent = '';
                box.classList.add('hidden');
                return;
            }

            const minutes = Math.round((new Date(close.value) - new Date(open.value)) / 60000);
            if (minutes <= 0) {
                info.textContent = 'Waktu tutup harus setelah waktu buka.';
                box.classList.add('hidden');
                return;
            }

            info.textContent = 'Durasi: ' + Math.floor(minutes / 60) + ' jam ' + (minutes % 60) + ' menit';
            const crossesDay = open.value.slice(0, 10) !== close.value.slice(0, 10);
            box.classList.toggle('hidden', !(minutes > limit || crossesDay));
        }

        open.addEventListener('input', update);
        close.addEventListener('input', update);
        update();
    })();
</script>