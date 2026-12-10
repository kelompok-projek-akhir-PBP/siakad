@use('App\Support\ClassroomName')

@php
    [$phaseLabel, $phaseVariant] = $exam->phase();

    $unpublishWarning = $exam->isOpen()
        ? 'Ujian sedang berlangsung. Siswa yang sedang mengerjakan akan langsung dihentikan dan tidak bisa melanjutkan sampai ujian diterbitkan kembali. Lanjutkan?'
        : ($exam->resultsAnnounced()
            ? 'Ujian ini sudah diumumkan. Siswa tidak akan bisa melihat nilainya sampai diterbitkan kembali. Lanjutkan?'
            : 'Kembalikan ujian ke draf? Siswa tidak akan melihatnya lagi.');

    $rowClass = 'flex items-center justify-between gap-4 py-2.5';
@endphp

<x-layout.main :title="$exam->title">
    <x-ui.page-header :title="$exam->title"
                      :subtitle="$exam->subject->name.' - '.$exam->category.' - '.$exam->semester->label"
                      :back="route('cbt.admin.exams.index')" back-label="Daftar ujian">
        <x-slot:actions>
            <x-ui.badge :variant="$phaseVariant" dot>{{ $phaseLabel }}</x-ui.badge>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid grid-cols-12 gap-4">
        {{-- Kiri --}}
        <div class="col-span-12 space-y-4 lg:col-span-8">
            <x-ui.card title="Jadwal">
                <dl class="divide-y divide-line text-sm">
                    <div class="{{ $rowClass }}">
                        <dt class="text-fg-muted">Waktu buka</dt>
                        <dd class="font-medium text-fg">{{ $exam->open_at->locale('id')->isoFormat('dddd, D MMM YYYY, HH.mm') }}</dd>
                    </div>
                    <div class="{{ $rowClass }}">
                        <dt class="text-fg-muted">Waktu tutup</dt>
                        <dd class="font-medium text-fg">{{ $exam->close_at->locale('id')->isoFormat('dddd, D MMM YYYY, HH.mm') }}</dd>
                    </div>
                    <div class="{{ $rowClass }}">
                        <dt class="text-fg-muted">Durasi</dt>
                        <dd class="font-medium text-fg">{{ $exam->durationLabel() }}</dd>
                    </div>
                </dl>
            </x-ui.card>

            <x-ui.card title="Peserta" :subtitle="$participantCount.' siswa aktif'">
                <div class="flex flex-wrap gap-2">
                    @forelse ($exam->classrooms as $classroom)
                        <x-ui.badge variant="light">{{ ClassroomName::of($classroom) }}</x-ui.badge>
                    @empty
                        <p class="text-sm text-fg-muted">Belum ada kelas peserta.</p>
                    @endforelse
                </div>
            </x-ui.card>

            <x-ui.card title="Soal" :subtitle="$exam->questions_count.' soal pilihan ganda'">
                @if ($locked)
                    <p class="mb-4 text-sm text-fg-soft">
                        Soal dan kunci jawaban terkunci karena ujian sedang diterbitkan atau sudah ada pengerjaan siswa.
                        Sembunyikan ke draf untuk mengubahnya (hanya bisa jika belum ada pengerjaan).
                    </p>
                @else
                    <p class="mb-4 text-sm text-fg-soft">Soal masih bisa diubah selama ujian berstatus draf dan belum ada pengerjaan.</p>
                @endif
                <div class="flex flex-wrap gap-2">
                    <x-ui.button variant="outline" :href="route('cbt.admin.exams.questions.index', $exam)">Lihat soal</x-ui.button>
                    @unless ($locked)
                        <x-ui.button :href="route('cbt.admin.exams.questions.edit', $exam)">Kelola soal</x-ui.button>
                    @endunless
                </div>
            </x-ui.card>
        </div>

        {{-- Kanan --}}
        <div class="col-span-12 space-y-4 lg:col-span-4">
            <x-ui.card title="Token ujian" subtitle="Bagikan ke siswa di luar sistem">
                <div class="flex items-center justify-between gap-3 rounded-lg bg-surface-muted/60 px-4 py-3">
                    <p id="token-value" class="font-mono text-2xl font-semibold tracking-widest text-primary dark:text-primary-light">{{ $exam->token }}</p>
                    <button type="button" id="copy-token"
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-line-strong bg-surface px-2.5 py-1.5 text-xs font-medium text-fg-soft transition-colors hover:bg-surface-muted">
                        <x-lucide-copy class="h-3.5 w-3.5" />
                        <span id="copy-label">Salin</span>
                    </button>
                </div>
                <p class="mt-2 text-xs text-fg-muted">Diperbarui {{ $exam->token_updated_at->locale('id')->isoFormat('D MMM YYYY, HH.mm') }}</p>

                <form action="{{ route('cbt.admin.exams.token', $exam) }}" method="POST" class="mt-3"
                      data-confirm="Ganti token? Token lama langsung tidak berlaku untuk semua peserta.">
                    @csrf
                    @method('PATCH')
                    <x-ui.button type="submit" variant="outline" class="w-full">Ganti token</x-ui.button>
                </form>
            </x-ui.card>

            <x-ui.card title="Ringkasan">
                <dl class="divide-y divide-line text-sm">
                    <div class="{{ $rowClass }}">
                        <dt class="text-fg-muted">Jumlah soal</dt>
                        <dd class="font-semibold text-fg">{{ $exam->questions_count }}</dd>
                    </div>
                    <div class="{{ $rowClass }}">
                        <dt class="text-fg-muted">Peserta</dt>
                        <dd class="font-semibold text-fg">{{ $participantCount }}</dd>
                    </div>
                    <div class="{{ $rowClass }}">
                        <dt class="text-fg-muted">Sudah mengerjakan</dt>
                        <dd class="font-semibold text-fg">{{ $exam->attempts_count }}</dd>
                    </div>
                </dl>
            </x-ui.card>

            <x-ui.card title="Kelola">
                <div class="space-y-2">
                    @if (! $exam->isPublished())
                        <form action="{{ route('cbt.admin.exams.publish', $exam) }}" method="POST" data-confirm="Terbitkan ujian ini?">
                            @csrf
                            @method('PATCH')
                            <x-ui.button type="submit" variant="success" class="w-full">Terbitkan</x-ui.button>
                        </form>
                    @else
                        <form action="{{ route('cbt.admin.exams.unpublish', $exam) }}" method="POST" data-confirm="{{ $unpublishWarning }}">
                            @csrf
                            @method('PATCH')
                            <x-ui.button type="submit" variant="outline-secondary" class="w-full">Sembunyikan (simpan ke draf)</x-ui.button>
                        </form>
                    @endif

                    <x-ui.button :href="route('cbt.admin.exams.results', $exam)" class="w-full">Peserta dan hasil</x-ui.button>
                    <x-ui.button variant="outline" :href="route('cbt.admin.exams.edit', $exam)" class="w-full">Edit</x-ui.button>

                    @if ($exam->attempts_count === 0)
                        <form action="{{ route('cbt.admin.exams.destroy', $exam) }}" method="POST" class="delete-form"
                              data-title="Hapus ujian ini?" data-text="Seluruh soal dan pengaturan peserta ikut terhapus.">
                            @csrf
                            @method('DELETE')
                            <x-ui.button type="submit" variant="danger" class="w-full">Hapus</x-ui.button>
                        </form>
                    @endif
                </div>

                @if ($exam->attempts_count > 0)
                    <p class="mt-3 text-xs text-fg-muted">Sudah ada pengerjaan siswa, ujian tidak dapat dihapus.</p>
                @endif
            </x-ui.card>
        </div>
    </div>

    <script>
        document.getElementById('copy-token').addEventListener('click', async function () {
            const label = document.getElementById('copy-label');
            try {
                await navigator.clipboard.writeText(document.getElementById('token-value').textContent.trim());
                label.textContent = 'Tersalin';
            } catch (e) {
                label.textContent = 'Gagal menyalin';
            }
            setTimeout(() => { label.textContent = 'Salin'; }, 1800);
        });
    </script>
</x-layout.main>