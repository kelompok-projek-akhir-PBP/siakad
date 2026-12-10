@php
    $stateMap = [
        'submitted' => ['Sudah mengumpulkan', 'success'],
        'working' => ['Sedang mengerjakan', 'primary'],
        'locked' => ['Terkunci', 'danger'],
        'not_started' => ['Belum mulai', 'neutral'],
        'missed' => ['Tidak mengerjakan', 'danger'],
    ];

    $announceWarning = 'Umumkan hasil? Nilai langsung terlihat oleh siswa. Peserta yang tidak mengerjakan dihitung 0.';
@endphp

<x-layout.main :title="'Hasil '.$exam->title">
    <x-ui.page-header title="Peserta dan hasil"
                      :subtitle="$exam->title.' - '.$exam->subject->name.' - '.$exam->category"
                      :back="route('cbt.admin.exams.show', $exam)" back-label="Detail ujian">
        @if ($exam->resultsAnnounced())
            <x-slot:actions>
                <x-ui.badge variant="success" dot>Diumumkan</x-ui.badge>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    {{-- Pengumuman hasil --}}
    <x-ui.card title="Pengumuman hasil" :subtitle="$exam->scheduleLabel()" class="mb-4">
        @if ($exam->resultsAnnounced())
            <p class="mb-3 text-sm text-fg-soft">
                Diumumkan pada {{ $exam->results_announced_at->locale('id')->isoFormat('D MMM YYYY, HH.mm') }}. Siswa dapat melihat nilai akhirnya.
            </p>
            <form action="{{ route('cbt.admin.exams.unannounce', $exam) }}" method="POST"
                  data-confirm="Tarik pengumuman? Siswa tidak akan melihat nilainya lagi sampai diumumkan kembali.">
                @csrf
                @method('PATCH')
                <x-ui.button type="submit" variant="outline-secondary">Tarik pengumuman</x-ui.button>
            </form>
        @elseif ($canAnnounce)
            <p class="mb-3 text-sm text-fg-soft">
                Ujian sudah ditutup. Pengerjaan yang belum dikumpulkan akan diselesaikan otomatis saat diumumkan.
            </p>
            <form action="{{ route('cbt.admin.exams.announce', $exam) }}" method="POST"
                  data-confirm="{{ $announceWarning }}" data-confirm-title="Umumkan hasil?">
                @csrf
                @method('PATCH')
                <x-ui.button type="submit" variant="success">Umumkan hasil</x-ui.button>
            </form>
        @elseif (! $exam->isPublished())
            <p class="text-sm text-fg-muted">Ujian sedang disembunyikan (draf). Terbitkan dulu agar hasil bisa diumumkan.</p>
        @elseif ($closed)
            <p class="text-sm text-fg-muted">Menyelesaikan pengumpulan terakhir. Muat ulang halaman ini beberapa detik lagi.</p>
        @else
            <p class="text-sm text-fg-muted">
                Tombol umumkan hasil muncul setelah ujian ditutup pada {{ $exam->close_at->locale('id')->isoFormat('D MMM YYYY, HH.mm') }}.
            </p>
        @endif
    </x-ui.card>

    {{-- Susulan: perpanjang waktu tutup --}}
    @if ($exam->isPublished() && $exam->isLocked() && ! $exam->resultsAnnounced())
        <x-ui.card title="Ujian susulan" subtitle="Buka kembali ujian ini dengan memperpanjang waktu tutup" class="mb-4">
            <form action="{{ route('cbt.admin.exams.extend', $exam) }}" method="POST" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                @csrf
                @method('PATCH')
                <div class="w-full sm:max-w-xs">
                    <x-ui.input name="close_at" type="datetime-local" label="Waktu tutup baru" required />
                </div>
                <x-ui.button type="submit" variant="outline">Perpanjang</x-ui.button>
            </form>
            <p class="mt-2 text-xs text-fg-muted">Siswa yang belum mengerjakan bisa mulai, dan siswa yang direset bisa mengulang.</p>
        </x-ui.card>
    @endif

    {{-- Statistik --}}
    <div class="mb-4 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-ui.stat label="Peserta" :value="$stats['participants']" icon="users" />
        <x-ui.stat label="Sudah mengumpulkan" :value="$stats['submitted']" icon="check" tone="success" />
        <x-ui.stat label="Sedang mengerjakan" :value="$stats['working']" icon="pencil" />
        <x-ui.stat label="Belum atau tidak mengerjakan" :value="$stats['pending']" icon="x" tone="danger" />
    </div>

    <div class="mb-4 overflow-hidden rounded-xl border border-line bg-line shadow-xs">
        <dl class="grid grid-cols-3 gap-px">
            <div class="bg-surface px-5 py-4">
                <dt class="text-xs text-fg-muted">Rata-rata</dt>
                <dd class="mt-1 text-2xl font-semibold text-primary dark:text-primary-light">{{ $stats['average'] ?? '-' }}</dd>
            </div>
            <div class="bg-surface px-5 py-4">
                <dt class="text-xs text-fg-muted">Tertinggi</dt>
                <dd class="mt-1 text-2xl font-semibold text-emerald-600 dark:text-emerald-400">{{ $stats['highest'] ?? '-' }}</dd>
            </div>
            <div class="bg-surface px-5 py-4">
                <dt class="text-xs text-fg-muted">Terendah</dt>
                <dd class="mt-1 text-2xl font-semibold text-red-600 dark:text-red-400">{{ $stats['lowest'] ?? '-' }}</dd>
            </div>
        </dl>
    </div>

    {{-- Daftar peserta --}}
    <x-ui.table
        :striped="true"
        :headers="['No', 'Kelas', ['label' => 'Peserta', 'align' => 'left'], 'Status', 'Mulai', 'Dikumpulkan', 'Pelanggaran', 'Nilai', 'Aksi']"
        empty-title="Belum ada peserta"
        empty-description="Belum ada siswa aktif pada kelas peserta."
    >
        @foreach ($rows as $i => $row)
            @php
                $attempt = $row['attempt'];
                [$label, $variant] = $stateMap[$row['state']];
                $resetWarning = 'Reset pengerjaan '.$row['student']->name.'? Jawaban, nilai, dan pelanggarannya dihapus. '
                    .($exam->resultsAnnounced()
                        ? 'Hasil sudah diumumkan, jadi untuk mengulang tarik pengumuman dan perpanjang waktu tutup dulu.'
                        : ($exam->isOpen() ? 'Siswa bisa langsung mengerjakan ulang.' : 'Agar bisa mengulang, perpanjang waktu tutup ujian.'));
            @endphp
            <tr>
                <td class="text-center">{{ $i + 1 }}</td>
                <td class="whitespace-nowrap text-center text-xs">{{ \App\Support\ClassroomName::of($row['classroom']) }}</td>
                <td><x-ui.person :name="$row['student']->name" :subtitle="$row['student']->nis" /></td>
                <td class="text-center">
                    <x-ui.badge :variant="$variant" size="sm" dot>{{ $label }}</x-ui.badge>
                </td>
                <td class="whitespace-nowrap text-center text-xs text-fg-muted">
                    {{ $attempt ? $attempt->started_at->locale('id')->isoFormat('D MMM, HH.mm') : '-' }}
                </td>
                <td class="whitespace-nowrap text-center text-xs text-fg-muted">
                    @if ($attempt?->submitted_at)
                        {{ $attempt->submitted_at->locale('id')->isoFormat('D MMM, HH.mm') }}
                        @if ($attempt->submit_type === 'otomatis')
                            <span class="block text-[11px] text-amber-600 dark:text-amber-400">otomatis</span>
                        @endif
                    @else
                        -
                    @endif
                </td>
                <td class="text-center">
                    @if ($attempt)
                        <span class="{{ $attempt->violations_count >= $warningLimit ? 'font-semibold text-red-600 dark:text-red-400' : '' }}">{{ $attempt->violations_count }}</span>
                    @else
                        -
                    @endif
                </td>
                <td class="text-center font-semibold text-fg">{{ $attempt?->isSubmitted() ? (float) $attempt->score : '-' }}</td>
                <td class="text-center">
                    @if ($attempt)
                        <form action="{{ route('cbt.admin.exams.attempts.reset', [$exam, $attempt]) }}" method="POST" class="inline"
                              data-confirm="{{ $resetWarning }}" data-confirm-variant="danger" data-confirm-button="Ya, reset">
                            @csrf
                            @method('DELETE')
                            <x-ui.button type="submit" size="sm" variant="outline">Reset</x-ui.button>
                        </form>
                    @else
                        <span class="text-xs text-fg-muted">-</span>
                    @endif
                </td>
            </tr>
        @endforeach
    </x-ui.table>

    @if ($rows->isNotEmpty())
        <p class="mt-3 text-xs text-fg-muted">
            Peserta yang tidak mengerjakan hingga ujian ditutup dihitung nilai 0 pada rapor. Rata-rata, tertinggi, dan terendah dihitung dari siswa yang sudah mengumpulkan.
            Status "sedang mengerjakan" berarti pengerjaan sudah dimulai tetapi belum dikumpulkan.
        </p>
    @endif
</x-layout.main>