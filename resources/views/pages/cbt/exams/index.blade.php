@php
    $stateMap = [
        'upcoming' => ['Belum dibuka', 'neutral'],
        'can_start' => ['Sedang dibuka', 'warning'],
        'in_progress' => ['Sedang dikerjakan', 'primary'],
        'submitted' => ['Sudah dikumpulkan', 'success'],
        'result' => ['Nilai tersedia', 'success'],
        'missed' => ['Tidak mengikuti', 'danger'],
    ];
@endphp

<x-layout.main title="Ujian Saya">
    <header class="mb-3">
        <h1 class="text-xl font-semibold text-gray-900 dark:text-white">Ujian Saya</h1>
        <p class="text-sm text-gray-500 mt-1">Daftar ujian CBT untuk kelasmu pada semester aktif.</p>
        <hr class="text-gray-200 dark:text-gray-800 my-5">
    </header>

    @if ($rows->isEmpty())
        <x-ui.card>
            <p class="text-sm text-gray-500">Belum ada ujian untuk kelasmu.</p>
        </x-ui.card>
    @else
        <x-ui.card>
            <x-ui.table :striped="true" :headers="['Ujian', 'Mapel', 'Jadwal', 'Status', 'Aksi']">
                @foreach ($rows as $row)
                    @php
                        $exam = $row['exam'];
                        [$label, $variant] = $stateMap[$row['state']];
                    @endphp
                    <tr>
                        <td class="px-5 py-3 font-medium text-gray-800">
                            {{ $exam->title }}
                            <span class="block text-xs font-normal text-gray-400">{{ $exam->category }} &middot; {{ $exam->questions_count }} soal</span>
                        </td>
                        <td class="px-5 py-3 text-center">{{ $exam->subject->name }}</td>
                        <td class="px-5 py-3 text-center text-xs text-gray-600">
                            {{ $exam->open_at->format('d M Y H:i') }}
                            &ndash;
                            {{ $exam->close_at->isSameDay($exam->open_at) ? $exam->close_at->format('H:i') : $exam->close_at->format('d M Y H:i') }}
                        </td>
                        <td class="px-5 py-3 text-center">
                            <x-ui.badge :variant="$variant" size="sm" dot>{{ $label }}</x-ui.badge>
                        </td>
                        <td class="px-5 py-3 text-center">
                            <x-ui.button size="sm"
                                         :variant="in_array($row['state'], ['can_start', 'in_progress']) ? 'primary' : 'outline'"
                                         :href="route('cbt.exams.show', $exam)">
                                {{ in_array($row['state'], ['can_start', 'in_progress']) ? 'Buka' : 'Detail' }}
                            </x-ui.button>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>
    @endif
</x-layout.main>