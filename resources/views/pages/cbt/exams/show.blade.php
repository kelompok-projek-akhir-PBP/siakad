@php
    $stateMap = [
        'upcoming' => ['Belum dibuka', 'neutral'],
        'can_start' => ['Sedang dibuka', 'warning'],
        'in_progress' => ['Sedang dikerjakan', 'primary'],
        'submitted' => ['Sudah dikumpulkan', 'success'],
        'result' => ['Nilai tersedia', 'success'],
        'missed' => ['Tidak mengikuti', 'danger'],
    ];
    [$stateLabel, $stateVariant] = $stateMap[$state];
@endphp

<x-layout.main :title="$exam->title">
    <header class="mb-3">
        <a href="{{ route('cbt.exams.index') }}" class="text-xs text-primary hover:underline">&larr; Ujian Saya</a>
        <div class="flex items-center gap-2 mt-2">
            <h1 class="text-xl font-semibold text-gray-900 dark:text-white">{{ $exam->title }}</h1>
            <x-ui.badge :variant="$stateVariant" size="sm" dot>{{ $stateLabel }}</x-ui.badge>
        </div>
        <p class="text-sm text-gray-500 mt-1">{{ $exam->subject->name }} &middot; {{ $exam->category }}</p>
        <hr class="text-gray-200 dark:text-gray-800 my-5">
    </header>

    <div class="grid grid-cols-12 gap-4">
        <div class="col-span-12 lg:col-span-5 space-y-4">
            <x-ui.card title="Informasi Ujian">
                <dl class="space-y-3 text-sm">
                    <div class="flex items-center justify-between">
                        <dt class="text-gray-500">Dibuka</dt>
                        <dd class="font-semibold text-gray-800">{{ $exam->open_at->format('d M Y H:i') }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-gray-500">Ditutup</dt>
                        <dd class="font-semibold text-gray-800">{{ $exam->close_at->format('d M Y H:i') }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-gray-500">Rentang waktu</dt>
                        <dd class="font-semibold text-gray-800">{{ intdiv($durationMinutes, 60) }} jam {{ $durationMinutes % 60 }} menit</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-gray-500">Jumlah soal</dt>
                        <dd class="font-semibold text-gray-800">{{ $exam->questions_count }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-gray-500">Kesempatan</dt>
                        <dd class="font-semibold text-gray-800">1 kali</dd>
                    </div>
                </dl>
            </x-ui.card>
        </div>

        <div class="col-span-12 lg:col-span-7 space-y-4">
            <x-ui.card title="Pengerjaan">
                @if ($state === 'upcoming')
                    <p class="text-sm text-gray-600">
                        Ujian ini dibuka pada <strong>{{ $exam->open_at->format('d M Y H:i') }}</strong>.
                        Kembali ke halaman ini saat waktunya tiba.
                    </p>

                @elseif (in_array($state, ['can_start', 'in_progress']))
                    @if ($attempt?->is_locked)
                        <x-ui.alert type="danger" title="Kamu dikeluarkan dari sesi" class="mb-4">
                            Pelanggaran mencapai batas. Hubungi pengawas, lalu masukkan token terbaru untuk melanjutkan. Waktu ujian tetap berjalan.
                        </x-ui.alert>
                    @endif
                    <ul class="list-disc ml-5 text-sm text-gray-600 space-y-1 mb-4">
                        <li>Waktu ujian dihitung sampai <strong>{{ $exam->close_at->format('d M Y H:i') }}</strong>, bukan sejak kamu mulai. Mulai terlambat berarti waktumu lebih singkat.</li>
                        <li>Hanya ada satu kesempatan. Setelah dikumpulkan, jawaban tidak bisa diubah.</li>
                        <li>Soal yang tidak dijawab dianggap salah.</li>
                    </ul>

                    <form action="{{ route('cbt.exams.start', $exam) }}" method="POST" class="space-y-4">
                        @csrf
                        <x-ui.input name="token" label="Token Ujian" required autocomplete="off"
                                    placeholder="Masukkan token dari pengawas" />
                        <x-ui.button type="submit" class="w-full">
                            {{ $state === 'in_progress' ? 'Lanjutkan Ujian' : 'Mulai Ujian' }}
                        </x-ui.button>
                    </form>

                @elseif ($state === 'submitted')
                    <p class="text-sm text-gray-600">
                        Jawabanmu sudah dikumpulkan. Nilai akan terlihat setelah admin mengumumkan hasil ujian.
                    </p>
                    @if ($attempt?->submitted_at)
                        <p class="text-xs text-gray-400 mt-2">
                            Dikumpulkan {{ $attempt->submitted_at->format('d M Y H:i') }}
                            @if ($attempt->submit_type === 'otomatis') (otomatis, waktu habis) @endif
                        </p>
                    @endif

                @elseif ($state === 'result')
                    <p class="text-xs text-gray-500">Nilai kamu</p>
                    <p class="text-5xl font-bold text-primary mt-1">{{ (float) $attempt->score }}</p>
                    <p class="text-sm text-gray-600 mt-2">
                        {{ $attempt->correct_count }} benar dari {{ $attempt->total_questions }} soal
                    </p>

                @else
                    <x-ui.badge variant="danger" dot>Tidak Mengikuti</x-ui.badge>
                    <p class="text-sm text-gray-600 mt-3">Ujian ini sudah ditutup dan kamu tidak mengerjakannya.</p>
                @endif
            </x-ui.card>
        </div>
    </div>
</x-layout.main>