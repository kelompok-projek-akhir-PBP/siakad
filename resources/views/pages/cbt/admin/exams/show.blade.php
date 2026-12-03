@use('App\Support\ClassroomName')

@php
    [$phaseLabel, $phaseVariant] = $exam->phase();

    $unpublishWarning = $exam->isOpen()
        ? 'Ujian sedang berlangsung. Siswa yang sedang mengerjakan akan langsung dihentikan dan tidak bisa melanjutkan sampai ujian diterbitkan kembali. Lanjutkan?'
        : ($exam->resultsAnnounced()
            ? 'Ujian ini sudah diumumkan. Siswa tidak akan bisa melihat nilainya sampai diterbitkan kembali. Lanjutkan?'
            : 'Kembalikan ujian ke draf? Siswa tidak akan melihatnya lagi.');
@endphp

<x-layout.main :title="$exam->title">
    <header class="mb-3">
        <a href="{{ route('cbt.admin.exams.index') }}" class="text-xs text-primary hover:underline">&larr; Daftar Ujian</a>
        <div class="flex items-center gap-2 mt-2">
            <h1 class="text-xl font-semibold text-gray-900 dark:text-white">{{ $exam->title }}</h1>
            <x-ui.badge :variant="$phaseVariant" size="sm" dot>{{ $phaseLabel }}</x-ui.badge>
        </div>
        <p class="text-sm text-gray-500 mt-1">{{ $exam->subject->name }} &middot; {{ $exam->category }} &middot; Semester {{ ucfirst($exam->semester->type) }}</p>
        <hr class="text-gray-200 dark:text-gray-800 my-5">
    </header>

    <div class="grid grid-cols-12 gap-4">
        {{-- Kolom kiri --}}
        <div class="col-span-12 lg:col-span-8 space-y-4">
            <x-ui.card title="Jadwal">
                <dl class="space-y-3 text-sm">
                    <div class="flex items-center justify-between">
                        <dt class="text-gray-500">Waktu buka</dt>
                        <dd class="font-semibold text-gray-800">{{ $exam->open_at->format('d M Y H:i') }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-gray-500">Waktu tutup</dt>
                        <dd class="font-semibold text-gray-800">{{ $exam->close_at->format('d M Y H:i') }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-gray-500">Durasi</dt>
                        <dd class="font-semibold text-gray-800">{{ intdiv($durationMinutes, 60) }} jam {{ $durationMinutes % 60 }} menit</dd>
                    </div>
                </dl>
            </x-ui.card>

            <x-ui.card title="Peserta" :subtitle="$participantCount.' siswa aktif'">
                <div class="flex flex-wrap gap-2">
                    @forelse ($exam->classrooms as $classroom)
                        <x-ui.badge variant="light">{{ ClassroomName::of($classroom) }}</x-ui.badge>
                    @empty
                        <p class="text-sm text-gray-500">Belum ada kelas peserta.</p>
                    @endforelse
                </div>
            </x-ui.card>

            <x-ui.card title="Soal">
                <p class="text-sm text-gray-600 mb-4">
                    {{ $exam->questions_count }} soal pilihan ganda.
                    @if ($locked)
                        Soal dan kunci jawaban terkunci karena ujian sedang diterbitkan atau sudah ada pengerjaan siswa. Sembunyikan ke draf untuk mengubahnya (hanya bisa jika belum ada pengerjaan).
                    @endif
                </p>
                <div class="flex gap-2">
                    <x-ui.button variant="outline" :href="route('cbt.admin.exams.questions.index', $exam)">Lihat Soal</x-ui.button>
                    @unless ($locked)
                        <x-ui.button :href="route('cbt.admin.exams.questions.edit', $exam)">Kelola Soal</x-ui.button>
                    @endunless
                </div>
            </x-ui.card>
        </div>

        {{-- Kolom kanan --}}
        <div class="col-span-12 lg:col-span-4 space-y-4">
            <x-ui.card title="Token Ujian">
                <p class="text-xs text-gray-500">Bagikan ke siswa di luar sistem (misalnya WhatsApp)</p>
                <p class="mt-2 text-3xl font-bold font-mono tracking-widest text-primary">{{ $exam->token }}</p>
                <p class="text-xs text-gray-400 mt-1">Diperbarui {{ $exam->token_updated_at->format('d M Y H:i') }}</p>

                <form action="{{ route('cbt.admin.exams.token', $exam) }}" method="POST" class="mt-3"
                      onsubmit="return confirm('Ganti token? Token lama langsung tidak berlaku untuk semua peserta.')">
                    @csrf
                    @method('PATCH')
                    <x-ui.button type="submit" variant="outline" class="w-full">Ganti Token</x-ui.button>
                </form>
            </x-ui.card>

            <x-ui.card title="Ringkasan">
                <dl class="space-y-3 text-sm">
                    <div class="flex items-center justify-between">
                        <dt class="text-gray-500">Jumlah soal</dt>
                        <dd class="font-semibold text-gray-800">{{ $exam->questions_count }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-gray-500">Peserta</dt>
                        <dd class="font-semibold text-gray-800">{{ $participantCount }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-gray-500">Sudah mengerjakan</dt>
                        <dd class="font-semibold text-gray-800">{{ $exam->attempts_count }}</dd>
                    </div>
                </dl>
            </x-ui.card>

            <x-ui.card title="Kelola">
                <div class="space-y-2">
                    @if (! $exam->isPublished())
                        <form action="{{ route('cbt.admin.exams.publish', $exam) }}" method="POST"
                              onsubmit="return confirm('Terbitkan ujian ini? Siswa pada kelas peserta akan melihatnya.')">
                            @csrf
                            @method('PATCH')
                            <x-ui.button type="submit" variant="success" class="w-full">Terbitkan</x-ui.button>
                        </form>
                    @else
                        <form action="{{ route('cbt.admin.exams.unpublish', $exam) }}" method="POST"
                              onsubmit="return confirm({{ \Illuminate\Support\Js::from($unpublishWarning) }})">
                            @csrf
                            @method('PATCH')
                            <x-ui.button type="submit" variant="outline-secondary" class="w-full">Sembunyikan (Simpan ke Draf)</x-ui.button>
                        </form>
                    @endif

                    <x-ui.button :href="route('cbt.admin.exams.results', $exam)" class="w-full">Peserta &amp; Hasil</x-ui.button>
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
                    <p class="text-xs text-gray-400 mt-3">Sudah ada pengerjaan siswa, ujian tidak dapat dihapus.</p>
                @endif
            </x-ui.card>
        </div>
    </div>
</x-layout.main>