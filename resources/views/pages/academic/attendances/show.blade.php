<x-layout.main title="Isi Absensi Siswa">
    @php
        $assignment = $session->schedule?->teaching_assignment;
        $classroom = $assignment?->classroom;
        $isEditing = ! $isAttendanceComplete || request()->boolean('edit') || $errors->any();
    @endphp

    <header class="mb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-semibold text-gray-800 dark:text-gray-200">
                Absensi: {{ $assignment?->subject?->name ?? '-' }}
            </h1>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                Kelas {{ $classroom?->grade_level }} {{ $classroom?->major?->abbrevation ?? $classroom?->major?->code ?? '' }} {{ $classroom?->class_number }}
                &bull; {{ $session->session_date->translatedFormat('d F Y') }}
                &bull; {{ $session->schedule?->start_slot?->start_time ?? '-' }} - {{ $session->schedule?->end_slot?->end_time ?? '-' }}
                &bull; Guru: {{ $assignment?->teacher?->name ?? '-' }}
            </p>
        </div>
        <div class="flex items-center gap-2">
            <x-ui.button href="{{ route('attendances.index', ['date' => $session->session_date->toDateString()]) }}" variant="outline">
                <x-lucide-arrow-left class="w-4 h-4" />
                Kembali
            </x-ui.button>
            @if ($isEditing && $enrollments->isNotEmpty())
                <x-ui.button
                    type="button"
                    variant="primary"
                    id="btn-mark-all-hadir"
                >
                    Tandai Semua Hadir
                </x-ui.button>
            @elseif ($enrollments->isNotEmpty())
                <x-ui.button href="{{ route('attendances.show', ['attendanceSession' => $session, 'edit' => 1]) }}" variant="primary">
                    <x-lucide-pencil class="w-4 h-4" />
                    Edit Absensi
                </x-ui.button>
            @endif
        </div>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">

    <x-ui.card title="Daftar Hadir Siswa">
        @if ($errors->any())
            <x-ui.alert type="danger" title="Periksa kembali isian" class="mb-4">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif
        <form method="POST" action="{{ route('attendances.update', $session) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-800">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-900/50 text-gray-600 dark:text-gray-300">
                        <tr>
                            <th class="px-4 py-3 text-center font-semibold">No</th>
                            <th class="px-4 py-3 text-left font-semibold">Siswa</th>
                            <th class="px-4 py-3 text-left font-semibold">Status Kehadiran</th>
                            <th class="px-4 py-3 text-left font-semibold">Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-800 bg-white dark:bg-gray-900/20">
                        @forelse ($enrollments as $index => $enrollment)
                            @php
                                $student = $enrollment->student;
                                $record = $recordsByStudent->get($student->id);
                                $currentStatus = old("records.{$index}.status", $record?->status ?? 'hadir');
                                $currentNote = old("records.{$index}.note", $record?->note ?? '');
                            @endphp
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/40">
                                <td class="px-4 py-3 text-center text-gray-500 dark:text-gray-400">
                                    {{ $index + 1 }}
                                </td>
                                <td class="px-4 py-3">
                                    @php
                                        $studentName = $student->name ?? '-';
                                        $avatarPath = $student->user?->avatar;
                                        $initials = collect(explode(' ', trim($studentName)))
                                            ->filter()
                                            ->take(2)
                                            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                                            ->implode('');
                                    @endphp
                                    @if ($isEditing)
                                        <input type="hidden" name="records[{{ $index }}][student_id]" value="{{ $student->id }}" />
                                    @endif
                                    <div class="flex items-center gap-3">
                                        @if ($avatarPath)
                                            <img
                                                src="{{ Storage::url($avatarPath) }}"
                                                alt="{{ $studentName }}"
                                                class="h-9 w-9 rounded-full object-cover border border-gray-200 dark:border-gray-700"
                                            />
                                        @else
                                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-xs font-semibold text-indigo-700 dark:bg-indigo-900/50 dark:text-indigo-300">
                                                {{ $initials ?: '?' }}
                                            </div>
                                        @endif
                                        <div>
                                            <div class="font-medium text-gray-800 dark:text-gray-100">
                                                {{ $studentName }}
                                            </div>
                                            <div class="text-xs text-gray-500 dark:text-gray-400">
                                                NIS: {{ $student->nis ?? '-' }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    @if ($isEditing)
                                        <x-ui.select name="records[{{ $index }}][status]" :searchable="false" aria-label="Status kehadiran {{ $studentName }}" required>
                                            @foreach (['hadir' => 'Hadir', 'sakit' => 'Sakit', 'izin' => 'Izin', 'alpa' => 'Alpa'] as $value => $label)
                                                <x-ui.option :value="$value" :selected="$currentStatus === $value">{{ $label }}</x-ui.option>
                                            @endforeach
                                        </x-ui.select>
                                    @else
                                        <x-ui.badge :variant="match ($record->status) { 'hadir' => 'success', 'sakit' => 'warning', 'izin' => 'primary', 'alpa' => 'danger' }">
                                            {{ ucfirst($record->status) }}
                                        </x-ui.badge>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($isEditing)
                                        <x-ui.input
                                            name="records[{{ $index }}][note]"
                                            value="{{ $currentNote }}"
                                            placeholder="Keterangan (opsional)"
                                            maxlength="255"
                                            aria-label="Catatan untuk {{ $studentName }}"
                                        />
                                    @else
                                        <p class="whitespace-pre-wrap break-words text-gray-700 dark:text-gray-300">{{ $record->note ?? '-' }}</p>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="p-6 text-center text-gray-500 dark:text-gray-400">
                                    Belum ada siswa terdaftar di kelas ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($isEditing && $enrollments->isNotEmpty())
                <div class="flex justify-end gap-2">
                    @if ($isAttendanceComplete)
                        <x-ui.button href="{{ route('attendances.show', $session) }}" variant="outline">Batal</x-ui.button>
                    @endif
                    <x-ui.button type="submit" variant="primary">
                        Simpan Absensi
                    </x-ui.button>
                </div>
            @endif
        </form>
    </x-ui.card>

    <script>
        document.getElementById('btn-mark-all-hadir')?.addEventListener('click', function () {
            document.querySelectorAll('select[name$="[status]"]').forEach(function (select) {
                select.value = 'hadir';
                select.dispatchEvent(new Event('change', { bubbles: true }));
            });
        });
    </script>
</x-layout.main>
