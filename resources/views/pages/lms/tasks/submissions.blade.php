@use('App\Support\ClassroomName')

<x-layout.main :title="'Rekap '.$task->title">
    <header class="mb-3">
        <a href="{{ route('lms.tasks.show', $task) }}" class="text-xs text-primary hover:underline">
            ← {{ $task->title }}
        </a>
        <h1 class="text-xl font-semibold text-gray-900 dark:text-white mt-2">Rekap Pengumpulan</h1>
        <p class="text-sm text-gray-500 mt-1">
            {{ $room->subject->name }} — {{ ClassroomName::of($room->classroom) }} ·
            Tenggat {{ $task->due_at->format('d M Y H:i') }} · {{ $task->questions_count }} soal
        </p>
        <hr class="text-gray-200 dark:text-gray-800 my-5">
    </header>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
        <x-ui.card>
            <p class="text-xs text-gray-500">Sudah mengumpulkan</p>
            <p class="text-2xl font-bold text-gray-800 mt-1">{{ $stats['submitted'] }}<span class="text-sm font-medium text-gray-400"> / {{ $stats['total'] }}</span></p>
        </x-ui.card>
        <x-ui.card>
            <p class="text-xs text-gray-500">Rata-rata</p>
            <p class="text-2xl font-bold text-primary mt-1">{{ $stats['average'] ?? '-' }}</p>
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

    <x-ui.card title="Daftar Siswa">
        @if ($rows->isEmpty())
            <p class="text-sm text-gray-500">Belum ada siswa yang terdaftar di kelas ini.</p>
        @else
            <x-ui.table :striped="true" :headers="['No', 'NIS', 'Nama', 'Status', 'Benar', 'Nilai', 'Dikumpulkan']">
                @foreach ($rows as $i => $row)
                    @php($submission = $row['submission'])
                    <tr>
                        <td class="px-5 py-3 text-center">{{ $i + 1 }}</td>
                        <td class="px-5 py-3 text-center font-mono text-xs">{{ $row['student']->nis }}</td>
                        <td class="px-5 py-3 font-medium text-gray-800">{{ $row['student']->name }}</td>
                        <td class="px-5 py-3 text-center">
                            @if ($submission)
                                <x-ui.badge variant="success" size="sm" dot>Sudah</x-ui.badge>
                            @elseif ($task->due_at->isPast())
                                <x-ui.badge variant="danger" size="sm" dot>Tidak Mengumpulkan</x-ui.badge>
                            @else
                                <x-ui.badge variant="warning" size="sm" dot>Belum</x-ui.badge>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-center">
                            {{ $submission ? $submission->correct_count.' / '.$submission->total_questions : '-' }}
                        </td>
                        <td class="px-5 py-3 text-center font-semibold text-gray-800">
                            {{ $submission ? (float) $submission->score : '-' }}
                        </td>
                        <td class="px-5 py-3 text-center text-xs text-gray-500">
                            {{ $submission ? $submission->submitted_at->format('d M Y H:i') : '-' }}
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
            <p class="text-xs text-gray-400 mt-3">
                Rata-rata, tertinggi, dan terendah dihitung dari siswa yang sudah mengumpulkan.
            </p>
        @endif
    </x-ui.card>
</x-layout.main>