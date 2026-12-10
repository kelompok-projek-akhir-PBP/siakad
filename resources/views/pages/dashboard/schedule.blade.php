<x-ui.card :title="$isStudent ? 'Jadwal Pelajaran' : 'Jadwal Mengajar'" overflow="visible">
    <div class="mb-5 flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="font-medium text-fg">{{ $days[$day] }}</p>
            <p class="mt-1 text-sm text-fg-muted">{{ $semester ? $semester->academic_year->name.' · '.ucfirst($semester->type) : 'Belum ada semester aktif' }}</p>
        </div>
        <form method="GET" action="{{ route('dashboard.index') }}" class="flex w-full items-end gap-2 sm:w-auto">
            <div class="w-full sm:w-44">
                <x-ui.select name="day" id="schedule_day" label="Hari" :searchable="false">
                    @foreach ($days as $number => $label)
                        <x-ui.option :value="$number" :selected="$day === $number">{{ $label }}</x-ui.option>
                    @endforeach
                </x-ui.select>
            </div>
            <x-ui.button type="submit" variant="outline">Tampilkan</x-ui.button>
        </form>
    </div>
    <x-ui.table :headers="['Jam', 'Mata Pelajaran', $isStudent ? 'Guru' : 'Kelas']" empty-title="Tidak ada jadwal pada hari ini." empty-description="Pilih hari lain untuk melihat jadwal semester aktif.">
        @foreach ($schedules as $schedule)
            <tr>
                <td class="whitespace-nowrap text-center font-medium text-fg">{{ substr($schedule->start_slot->start_time, 0, 5) }} – {{ substr($schedule->end_slot->end_time, 0, 5) }}</td>
                <td class="text-center">{{ $schedule->teaching_assignment->subject->name }}</td>
                <td class="text-center">{{ $isStudent ? $schedule->teaching_assignment->teacher?->name : \App\Support\ClassroomName::of($schedule->teaching_assignment->classroom) }}</td>
            </tr>
        @endforeach
    </x-ui.table>
</x-ui.card>
