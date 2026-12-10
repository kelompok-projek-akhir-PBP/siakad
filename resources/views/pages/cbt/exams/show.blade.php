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
    $rowClass = 'flex items-center justify-between gap-4 py-2.5';
@endphp

<x-layout.main :title="$exam->title">
    <x-ui.page-header :title="$exam->title" :subtitle="$exam->subject->name.' - '.$exam->category"
                      :back="route('cbt.exams.index')" back-label="Ujian Saya">
        <x-slot:actions>
            <x-ui.badge :variant="$stateVariant" dot>{{ $stateLabel }}</x-ui.badge>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid grid-cols-12 gap-4">
        <div class="col-span-12 lg:col-span-7">
            <x-ui.card title="Pengerjaan">
                @if ($state === 'upcoming')
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-surface-muted text-fg-muted">
                            <x-lucide-clock class="h-5 w-5" />
                        </span>
                        <div>
                            <p class="text-sm font-medium text-fg">Ujian belum dibuka</p>
                            <p class="mt-1 text-sm text-fg-soft">
                                Dibuka pada <strong class="text-fg">{{ $exam->open_at->locale('id')->isoFormat('D MMM YYYY, HH.mm') }}</strong>.
                                Kembali ke halaman ini saat waktunya tiba.
                            </p>
                        </div>
                    </div>

                @elseif (in_array($state, ['can_start', 'in_progress']))
                    @if ($attempt?->is_locked)
                        <x-ui.alert type="danger" title="Kamu dikeluarkan dari sesi" class="mb-4">
                            Pelanggaran mencapai batas. Hubungi pengawas, lalu masukkan token terbaru untuk melanjutkan. Waktu ujian tetap berjalan.
                        </x-ui.alert>
                    @endif

                    <div class="rounded-lg bg-surface-muted/60 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-fg-muted">Sebelum mulai</p>
                        <ul class="mt-2 list-disc space-y-1.5 pl-5 text-sm text-fg-soft">
                            <li>Waktu dihitung sampai <strong class="text-fg">{{ $exam->close_at->locale('id')->isoFormat('D MMM YYYY, HH.mm') }}</strong>, bukan sejak kamu mulai. Mulai terlambat berarti waktumu lebih singkat.</li>
                            <li>Ujian berjalan dalam layar penuh. Pindah tab atau keluar dari layar penuh dicatat sebagai pelanggaran.</li>
                            <li>Hanya ada satu kesempatan. Setelah dikumpulkan, jawaban tidak bisa diubah.</li>
                            <li>Soal yang tidak dijawab dianggap salah.</li>
                        </ul>
                    </div>

                    <form action="{{ route('cbt.exams.start', $exam) }}" method="POST" class="mt-5 space-y-4">
                        @csrf
                        <x-ui.input name="token" label="Token ujian" icon="key-round" required autocomplete="off"
                                    placeholder="Masukkan token dari pengawas"
                                    class="font-mono uppercase tracking-widest placeholder:normal-case placeholder:tracking-normal" />
                        <x-ui.button type="submit" size="lg" class="w-full">
                            {{ $state === 'in_progress' ? 'Lanjutkan ujian' : 'Mulai ujian' }}
                        </x-ui.button>
                    </form>

                @elseif ($state === 'submitted')
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
                            <x-lucide-check class="h-5 w-5" />
                        </span>
                        <div>
                            <p class="text-sm font-medium text-fg">Jawabanmu sudah dikumpulkan</p>
                            <p class="mt-1 text-sm text-fg-soft">Nilai akan terlihat setelah admin mengumumkan hasil ujian.</p>
                            @if ($attempt?->submitted_at)
                                <p class="mt-2 text-xs text-fg-muted">
                                    Dikumpulkan {{ $attempt->submitted_at->locale('id')->isoFormat('D MMM YYYY, HH.mm') }}
                                    @if ($attempt->submit_type === 'otomatis') (otomatis, waktu habis) @endif
                                </p>
                            @endif
                        </div>
                    </div>

                @elseif ($state === 'result')
                    <div class="grid grid-cols-3 gap-px overflow-hidden rounded-xl border border-line bg-line">
                        <div class="bg-surface px-4 py-5 text-center">
                            <p class="text-xs text-fg-muted">Nilai</p>
                            <p class="mt-1 text-3xl font-semibold text-primary dark:text-primary-light">{{ (float) $attempt->score }}</p>
                        </div>
                        <div class="bg-surface px-4 py-5 text-center">
                            <p class="text-xs text-fg-muted">Benar</p>
                            <p class="mt-1 text-3xl font-semibold text-fg">{{ $attempt->correct_count }}</p>
                        </div>
                        <div class="bg-surface px-4 py-5 text-center">
                            <p class="text-xs text-fg-muted">Jumlah soal</p>
                            <p class="mt-1 text-3xl font-semibold text-fg">{{ $attempt->total_questions }}</p>
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-fg-muted">Soal yang tidak dijawab dihitung salah.</p>

                @else
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-red-500/10 text-red-600 dark:text-red-400">
                            <x-lucide-x class="h-5 w-5" />
                        </span>
                        <div>
                            <p class="text-sm font-medium text-fg">Kamu tidak mengikuti ujian ini</p>
                            <p class="mt-1 text-sm text-fg-soft">Ujian sudah ditutup dan kamu tidak mengerjakannya.</p>
                        </div>
                    </div>
                @endif
            </x-ui.card>
        </div>

        <div class="col-span-12 lg:col-span-5">
            <x-ui.card title="Informasi ujian">
                <dl class="divide-y divide-line text-sm">
                    <div class="{{ $rowClass }}">
                        <dt class="text-fg-muted">Dibuka</dt>
                        <dd class="text-right font-medium text-fg">{{ $exam->open_at->locale('id')->isoFormat('D MMM YYYY, HH.mm') }}</dd>
                    </div>
                    <div class="{{ $rowClass }}">
                        <dt class="text-fg-muted">Ditutup</dt>
                        <dd class="text-right font-medium text-fg">{{ $exam->close_at->locale('id')->isoFormat('D MMM YYYY, HH.mm') }}</dd>
                    </div>
                    <div class="{{ $rowClass }}">
                        <dt class="text-fg-muted">Rentang waktu</dt>
                        <dd class="font-medium text-fg">{{ $exam->durationLabel() }}</dd>
                    </div>
                    <div class="{{ $rowClass }}">
                        <dt class="text-fg-muted">Jumlah soal</dt>
                        <dd class="font-medium text-fg">{{ $exam->questions_count }}</dd>
                    </div>
                    <div class="{{ $rowClass }}">
                        <dt class="text-fg-muted">Kesempatan</dt>
                        <dd class="font-medium text-fg">1 kali</dd>
                    </div>
                </dl>
            </x-ui.card>
        </div>
    </div>
</x-layout.main>