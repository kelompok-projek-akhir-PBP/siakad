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
    <header class="mb-3">
        <a href="{{ route('cbt.admin.exams.show', $exam) }}" class="text-xs text-primary hover:underline">&larr; {{ $exam->title }}</a>
        <div class="flex items-center gap-2 mt-2">
            <h1 class="text-xl font-semibold text-gray-900 dark:text-white">Peserta &amp; Hasil</h1>
            @if ($exam->resultsAnnounced())
                <x-ui.badge variant="success" size="sm" dot>Diumumkan</x-ui.badge>
            @endif
        </div>
        <p class="text-sm text-gray-500 mt-1">
            {{ $exam->subject->name }} &middot; {{ $exam->category }} &middot;
            {{ $exam->open_at->format('d M Y H:i') }} &ndash; {{ $exam->close_at->format('d M Y H:i') }}
        </p>
        <hr class="text-gray-200 dark:text-gray-800 my-5">
    </header>

    {{-- Pengumuman hasil --}}
    <x-ui.card title="Pengumuman Hasil" class="mb-4">
        @if ($exam->resultsAnnounced())
            <p class="text-sm text-gray-600 mb-3">
                Diumumkan pada {{ $exam->results_announced_at->format('d M Y H:i') }}. Siswa dapat melihat nilai akhirnya.
            </p>
            <form action="{{ route('cbt.admin.exams.unannounce', $exam) }}" method="POST"
                  onsubmit="return confirm('Tarik pengumuman? Siswa tidak akan melihat nilainya lagi sampai diumumkan kembali.')">
                @csrf
                @method('PATCH')
                <x-ui.button type="submit" variant="outline-secondary">Tarik Pengumuman</x-ui.button>
            </form>
        @elseif ($canAnnounce)
            <p class="text-sm text-gray-600 mb-3">
                Ujian sudah ditutup. Pengerjaan yang belum dikumpulkan akan diselesaikan otomatis saat diumumkan.
            </p>
            <form action="{{ route('cbt.admin.exams.announce', $exam) }}" method="POST"
                  onsubmit="return confirm({{ \Illuminate\Support\Js::from($announceWarning) }})">
                @csrf
                @method('PATCH')
                <x-ui.button type="submit" variant="success">Umumkan Hasil</x-ui.button>
            </form>
        @elseif (! $exam->isPublished())
            <p class="text-sm text-gray-500">Ujian sedang disembunyikan (draf). Terbitkan dulu agar hasil bisa diumumkan.</p>
        @elseif ($closed)
            <p class="text-sm text-gray-500">Menyelesaikan pengumpulan terakhir. Muat ulang halaman ini beberapa detik lagi.</p>
        @else
            <p class="text-sm text-gray-500">
                Tombol Umumkan Hasil muncul setelah ujian ditutup pada {{ $exam->close_at->format('d M Y H:i') }}.
            </p>
        @endif
    </x-ui.card>

    {{-- Susulan: perpanjang waktu tutup --}}
    @if ($exam->isPublished() && $exam->isLocked() && ! $exam->resultsAnnounced())
        <x-ui.card title="Ujian Susulan" subtitle="Buka kembali ujian ini dengan memperpanjang waktu tutup" class="mb-4">
            <form action="{{ route('cbt.admin.exams.extend', $exam) }}" method="POST" class="grid grid-cols-12 gap-3 items-end">
                @csrf
                @method('PATCH')
                <div class="col-span-12 md:col-span-6">
                    <x-ui.input name="close_at" type="datetime-local" label="Waktu Tutup Baru" required
                                hint="Siswa yang belum mengerjakan bisa mulai, dan siswa yang direset bisa mengulang." />
                </div>
                <div class="col-span-12 md:col-span-3">
                    <x-ui.button type="submit" variant="outline" class="w-full">Perpanjang</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    @endif

    {{-- Statistik --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
        <x-ui.card>
            <p class="text-xs text-gray-500">Peserta</p>
            <p class="text-2xl font-bold text-gray-800 mt-1">{{ $stats['participants'] }}</p>
        </x-ui.card>
        <x-ui.card>
            <p class="text-xs text-gray-500">Sudah mengumpulkan</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1">{{ $stats['submitted'] }}</p>
        </x-ui.card>
        <x-ui.card>
            <p class="text-xs text-gray-500">Sedang mengerjakan</p>
            <p class="text-2xl font-bold text-primary mt-1">{{ $stats['working'] }}</p>
        </x-ui.card>
        <x-ui.card>
            <p class="text-xs text-gray-500">Belum / tidak mengerjakan</p>
            <p class="text-2xl font-bold text-red-600 mt-1">{{ $stats['pending'] }}</p>
        </x-ui.card>
    </div>

    <div class="grid grid-cols-3 gap-4 mb-4">
        <x-ui.card>
            <p class="text-xs text-gray-500">Rata-rata</p>
            <p class="text-2xl font-bold text-gray-800 mt-1">{{ $stats['average'] ?? '-' }}</p>
        </x-ui.card>
        <x-ui.card>
            <p class="text-xs text-gray-500">Tertinggi</p>
            <p class="text-2xl font-bold text-emerald-600 mt-1">{{ $stats['highest'] ?? '-' }}</p>
        </x-ui.card>
        <x-ui.card>
            <p class="text-xs text-gray-500">Terendah</p>
            <p class="text-2xl font-bold text-red-600 mt-1">{{ $stats['lowest'] ?? '-' }}</p>
        </x-ui.card>
    </div>

    {{-- Daftar peserta --}}
    <x-ui.card title="Daftar Peserta">
        @if ($rows->isEmpty())
            <p class="text-sm text-gray-500">Belum ada siswa aktif pada kelas peserta.</p>
        @else
            <x-ui.table :striped="true" :headers="['No', 'Kelas', 'NIS', 'Nama', 'Status', 'Mulai', 'Dikumpulkan', 'Pelanggaran', 'Nilai', 'Aksi']">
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
                        <td class="px-5 py-3 text-center">{{ $i + 1 }}</td>
                        <td class="px-5 py-3 text-center text-xs">{{ \App\Support\ClassroomName::of($row['classroom']) }}</td>
                        <td class="px-5 py-3 text-center font-mono text-xs">{{ $row['student']->nis }}</td>
                        <td class="px-5 py-3 font-medium text-gray-800">{{ $row['student']->name }}</td>
                        <td class="px-5 py-3 text-center">
                            <x-ui.badge :variant="$variant" size="sm" dot>{{ $label }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3 text-center text-xs text-gray-500">
                            {{ $attempt ? $attempt->started_at->format('d M H:i') : '-' }}
                        </td>
                        <td class="px-5 py-3 text-center text-xs text-gray-500">
                            @if ($attempt?->submitted_at)
                                {{ $attempt->submitted_at->format('d M H:i') }}
                                @if ($attempt->submit_type === 'otomatis')
                                    <span class="block text-[11px] text-amber-600">otomatis</span>
                                @endif
                            @else
                                -
                            @endif
                        </td>
                        <td class="px-5 py-3 text-center">
                            @if ($attempt)
                                <span class="{{ $attempt->violations_count >= $warningLimit ? 'font-semibold text-red-600' : '' }}">
                                    {{ $attempt->violations_count }}
                                </span>
                            @else
                                -
                            @endif
                        </td>
                        <td class="px-5 py-3 text-center font-semibold text-gray-800">
                            {{ $attempt?->isSubmitted() ? (float) $attempt->score : '-' }}
                        </td>
                        <td class="px-5 py-3 text-center">
                            @if ($attempt)
                                <form action="{{ route('cbt.admin.exams.attempts.reset', [$exam, $attempt]) }}" method="POST"
                                      onsubmit="return confirm({{ \Illuminate\Support\Js::from($resetWarning) }})">
                                    @csrf
                                    @method('DELETE')
                                    <x-ui.button type="submit" size="sm" variant="danger">Reset</x-ui.button>
                                </form>
                            @else
                                <span class="text-xs text-gray-400">-</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>

            <p class="text-xs text-gray-400 mt-3">
                Peserta yang tidak mengerjakan hingga ujian ditutup dihitung nilai 0 pada rapor. Rata-rata, tertinggi, dan terendah dihitung dari siswa yang sudah mengumpulkan.
                Status "sedang mengerjakan" berarti pengerjaan sudah dimulai tetapi belum dikumpulkan.
            </p>
        @endif
    </x-ui.card>
</x-layout.main>