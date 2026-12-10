<x-layout.main title="Edit Penugasan Mengajar">
    <x-ui.page-header title="Edit penugasan"
                      :subtitle="($assignment->subject->name ?? '').' - '.\App\Support\ClassroomName::of($assignment->classroom)"
                      :back="route('teaching-assignments.manage', ['classroom' => $assignment->classroom_id, 'semester_id' => $assignment->semester_id])"
                      back-label="Atur mapel kelas" />

    <form action="{{ route('teaching-assignments.update', $assignment->id) }}" method="POST" class="max-w-2xl">
        @csrf
        @method('PUT')

        <x-ui.card class="overflow-visible">
            <div class="space-y-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-ui.select name="semester_id" label="Semester" placeholder="Pilih semester" required>
                        @foreach ($semesters as $semester)
                            <x-ui.option value="{{ $semester->id }}" :selected="old('semester_id', $assignment->semester_id) == $semester->id">
                                {{ $semester->academic_year->name ?? '' }} - {{ ucfirst($semester->type) }}
                            </x-ui.option>
                        @endforeach
                    </x-ui.select>

                    <x-ui.select name="classroom_id" label="Kelas" placeholder="Pilih kelas" required>
                        @foreach ($classrooms as $classroom)
                            <x-ui.option value="{{ $classroom->id }}" :selected="old('classroom_id', $assignment->classroom_id) == $classroom->id">
                                {{ \App\Support\ClassroomName::of($classroom) }}
                            </x-ui.option>
                        @endforeach
                    </x-ui.select>
                </div>

                <x-ui.select name="subject_id" label="Mata pelajaran" placeholder="Pilih mata pelajaran" required>
                    @foreach ($subjects as $subject)
                        <x-ui.option value="{{ $subject->id }}" :selected="old('subject_id', $assignment->subject_id) == $subject->id">{{ $subject->name }}</x-ui.option>
                    @endforeach
                </x-ui.select>

                <x-ui.select name="teacher_id" label="Guru pengampu" placeholder="Pilih guru" required
                             hint="Mengganti guru memindahkan hak kelola ruang LMS ke guru baru. Materi dan tugas lama tetap ada.">
                    @foreach ($teachers as $teacher)
                        <x-ui.option value="{{ $teacher->id }}" :selected="old('teacher_id', $assignment->teacher_id) == $teacher->id">
                            {{ $teacher->name }} ({{ $teacher->nip }})
                        </x-ui.option>
                    @endforeach
                </x-ui.select>

                <x-ui.input name="weekly_jp_target" type="number" min="1" max="40" label="Target JP per minggu"
                            value="{{ old('weekly_jp_target', $assignment->weekly_jp_target) }}" required />
            </div>
        </x-ui.card>

        <div class="mt-4 flex gap-2">
            <x-ui.button type="submit">Simpan perubahan</x-ui.button>
            <x-ui.button variant="outline" :href="route('teaching-assignments.manage', ['classroom' => $assignment->classroom_id, 'semester_id' => $assignment->semester_id])">Batal</x-ui.button>
        </div>
    </form>
</x-layout.main>