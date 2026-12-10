@use('App\Support\ClassroomName')

<x-layout.main title="Atur Mapel Kelas">
    <x-ui.page-header :title="'Mapel '.ClassroomName::of($classroom)"
                      :subtitle="($classroom->major->name ?? '-').' - '.($classroom->academic_year->name ?? '-').' - Wali kelas: '.($classroom->teacher->name ?? '-')"
                      :back="route('teaching-assignments.index', ['semester_id' => $selectedSemesterId])" back-label="Penugasan Mengajar" />

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3 lg:items-start">
        <x-ui.card title="Tambah mata pelajaran" class="overflow-visible">
            <form action="{{ route('teaching-assignments.store') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="classroom_id" value="{{ $classroom->id }}">

                <x-ui.select name="semester_id" label="Semester" placeholder="Pilih semester" required>
                    @foreach ($semesters as $semester)
                        <x-ui.option value="{{ $semester->id }}" :selected="old('semester_id', $selectedSemesterId) == $semester->id">
                            {{ $semester->academic_year->name ?? '-' }} - {{ ucfirst($semester->type) }}
                        </x-ui.option>
                    @endforeach
                </x-ui.select>

                <x-ui.select name="subject_id" label="Mata pelajaran" placeholder="Pilih mata pelajaran" required>
                    @foreach ($subjects as $subject)
                        <x-ui.option value="{{ $subject->id }}" :selected="old('subject_id') == $subject->id">{{ $subject->name }}</x-ui.option>
                    @endforeach
                </x-ui.select>

                <x-ui.select name="teacher_id" label="Guru pengampu" placeholder="Pilih guru" required>
                    @foreach ($teachers as $teacher)
                        <x-ui.option value="{{ $teacher->id }}" :selected="old('teacher_id') == $teacher->id">
                            {{ $teacher->name }} ({{ $teacher->nip }})
                        </x-ui.option>
                    @endforeach
                </x-ui.select>

                <x-ui.input name="weekly_jp_target" type="number" min="1" max="40" label="Target JP per minggu"
                            placeholder="Contoh: 4" value="{{ old('weekly_jp_target', 2) }}" required />

                <x-ui.button type="submit" class="w-full">
                    <x-lucide-plus class="h-4 w-4" /> Tambahkan ke kelas
                </x-ui.button>
            </form>
        </x-ui.card>

        <div class="lg:col-span-2">
            <x-ui.table
                :headers="['No', ['label' => 'Mata Pelajaran', 'align' => 'left'], ['label' => 'Guru Pengampu', 'align' => 'left'], 'JP/Minggu', 'Aksi']"
                empty-title="Belum ada mata pelajaran"
                empty-description="Tambahkan lewat form di samping untuk semester yang dipilih."
            >
                @foreach ($assignments as $index => $item)
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td class="font-medium text-fg">{{ $item->subject->name ?? '-' }}</td>
                        <td class="text-fg-soft">{{ $item->teacher->name ?? '-' }}</td>
                        <td class="text-center"><x-ui.badge variant="light" size="sm">{{ $item->weekly_jp_target }} JP</x-ui.badge></td>
                        <td>
                            <div class="flex items-center justify-center gap-0.5">
                                <x-ui.icon-button icon="pencil" title="Edit" :href="route('teaching-assignments.edit', $item->id)" />
                                <form action="{{ route('teaching-assignments.destroy', $item->id) }}" method="POST"
                                      data-confirm="Hapus penugasan {{ $item->subject->name ?? '' }} dari kelas ini?"
                                      data-confirm-variant="danger" data-confirm-button="Ya, hapus">
                                    @csrf
                                    @method('DELETE')
                                    <x-ui.icon-button icon="trash-2" title="Hapus" tone="danger" type="submit" />
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>

            @if ($assignments->isNotEmpty())
                <p class="mt-3 text-xs text-fg-muted">
                    {{ $assignments->count() }} mata pelajaran, total {{ $assignments->sum('weekly_jp_target') }} JP per minggu.
                </p>
            @endif
        </div>
    </div>
</x-layout.main>