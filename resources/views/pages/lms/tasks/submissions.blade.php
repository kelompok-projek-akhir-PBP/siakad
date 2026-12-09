@use('App\Support\ClassroomName')

@php
    $stateMap = [
        'submitted' => ['Sudah mengumpulkan', 'success'],
        'working' => ['Sedang mengerjakan', 'primary'],
        'not_started' => ['Belum mulai', 'warning'],
        'missed' => ['Tidak mengumpulkan', 'danger'],
    ];
    $deadlineNote = $closed
        ? ' Tenggat sudah lewat, jadi siswa baru bisa mengerjakan lagi kalau tenggat diperpanjang.'
        : ' Setelah itu siswa bisa langsung mengerjakan ulang.';
@endphp

<x-layout.main :title="'Rekap '.$task->title">
    <header class="mb-6">
        <a href="{{ route('lms.tasks.show', $task) }}" class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline dark:text-primary-light">
            <x-lucide-arrow-left class="h-3.5 w-3.5" /> {{ $task->title }}
        </a>

        <div class="mt-3 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold tracking-tight text-fg">Rekap nilai</h1>
                <p class="mt-1 text-sm text-fg-muted">
                    {{ $room->subject->name }} - {{ ClassroomName::of($room->classroom) }} -
                    Tenggat {{ $task->due_at->locale('id')->isoFormat('D MMM YYYY, HH.mm') }} - {{ $task->questions_count }} soal
                </p>
            </div>

            @if ($stats['submitted'] + $stats['working'] > 0)
                <form action="{{ route('lms.tasks.submissions.reset-all', $task) }}" method="POST"
                      onsubmit="return confirm({{ \Illuminate\Support\Js::from('Reset semua pengerjaan? Jawaban dan nilai semua siswa dihapus.'.$deadlineNote) }})">
                    @csrf
                    @method('DELETE')
                    <x-ui.button type="submit" variant="outline">Reset semua pengerjaan</x-ui.button>
                </form>
            @endif
        </div>
    </header>

    {{-- Angka ringkas --}}
    <div class="mb-4 overflow-hidden rounded-xl border border-line bg-line shadow-xs">
        <dl class="grid grid-cols-2 gap-px lg:grid-cols-5">
            <div class="bg-surface px-5 py-4">
                <dt class="text-xs text-fg-muted">Sudah mengumpulkan</dt>
                <dd class="mt-1 text-2xl font-semibold text-fg">{{ $stats['submitted'] }}<span class="text-sm font-normal text-fg-muted"> / {{ $stats['total'] }}</span></dd>
            </div>
            <div class="bg-surface px-5 py-4">
                <dt class="text-xs text-fg-muted">Sedang mengerjakan</dt>
                <dd class="mt-1 text-2xl font-semibold text-fg">{{ $stats['working'] }}</dd>
            </div>
            <div class="bg-surface px-5 py-4">
                <dt class="text-xs text-fg-muted">Rata-rata</dt>
                <dd class="mt-1 text-2xl font-semibold text-primary dark:text-primary-light">{{ $stats['average'] ?? '-' }}</dd>
            </div>
            <div class="bg-surface px-5 py-4">
                <dt class="text-xs text-fg-muted">Tertinggi</dt>
                <dd class="mt-1 text-2xl font-semibold text-emerald-600 dark:text-emerald-400">{{ $stats['highest'] ?? '-' }}</dd>
            </div>
            <div class="col-span-2 bg-surface px-5 py-4 lg:col-span-1">
                <dt class="text-xs text-fg-muted">Terendah</dt>
                <dd class="mt-1 text-2xl font-semibold text-red-600 dark:text-red-400">{{ $stats['lowest'] ?? '-' }}</dd>
            </div>
        </dl>
    </div>

    @if ($rows->isEmpty())
        <x-ui.card>
            <p class="text-sm text-fg-muted">Belum ada siswa yang terdaftar di kelas ini.</p>
        </x-ui.card>
    @else
        <x-ui.table
            :striped="true"
            :headers="[
                ['label' => 'No', 'align' => 'center', 'width' => '60px'],
                ['label' => 'NIS'],
                ['label' => 'Nama'],
                ['label' => 'Status', 'align' => 'center'],
                ['label' => 'Benar', 'align' => 'center'],
                ['label' => 'Nilai', 'align' => 'center'],
                ['label' => 'Dikumpulkan', 'align' => 'center'],
                ['label' => 'Aksi', 'align' => 'right'],
            ]"
        >
            @foreach ($rows as $i => $row)
                @php
                    $student = $row['student'];
                    $submission = $row['submission'];
                    [$stateLabel, $stateVariant] = $stateMap[$row['state']];
                    $resetMessage = $row['state'] === 'submitted'
                        ? 'Reset pengerjaan '.$student->name.'? Jawaban dan nilainya dihapus.'.$deadlineNote
                        : 'Hapus jawaban sementara '.$student->name.'?'.$deadlineNote;
                @endphp
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td class="font-mono text-xs">{{ $student->nis }}</td>
                    <td>
                        <div class="flex items-center gap-3">
                            <x-ui.avatar :name="$student->name" size="sm" />
                            <span class="font-medium text-fg">{{ $student->name }}</span>
                        </div>
                    </td>
                    <td class="text-center">
                        <x-ui.badge :variant="$stateVariant" size="sm" dot>{{ $stateLabel }}</x-ui.badge>
                    </td>
                    <td class="text-center">{{ $submission ? $submission->correct_count.' / '.$submission->total_questions : '-' }}</td>
                    <td class="text-center font-semibold text-fg">{{ $submission ? (float) $submission->score : '-' }}</td>
                    <td class="text-center text-xs text-fg-muted">
                        {{ $submission ? $submission->submitted_at->locale('id')->isoFormat('D MMM, HH.mm') : '-' }}
                    </td>
                    <td class="text-right">
                        @if (in_array($row['state'], ['submitted', 'working'], true))
                            <form action="{{ route('lms.tasks.students.reset', [$task, $student]) }}" method="POST" class="inline"
                                  onsubmit="return confirm({{ \Illuminate\Support\Js::from($resetMessage) }})">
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

        <p class="mt-3 text-xs text-fg-muted">
            Rata-rata, tertinggi, dan terendah dihitung dari siswa yang sudah mengumpulkan. Kalau semua pengerjaan sudah direset, tugas bisa dihapus lagi, dan soalnya bisa diedit saat tugas disembunyikan.
        </p>
    @endif
</x-layout.main>