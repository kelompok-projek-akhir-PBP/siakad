<x-layout.main title="Dashboard Guru">
    <header class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-lg font-semibold text-fg">Halo, {{ $teacher?->name ?? $user->name }}</h1><p class="mt-1 text-sm text-fg-muted">Ringkasan kegiatan mengajar dan kelas Anda.</p></div>
        <p class="text-sm text-fg-muted">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</p>
    </header>
    <div class="space-y-5">
        @include('pages.dashboard.identity', ['person' => $teacher, 'isStudent' => false])
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            @foreach (['Penugasan Mengajar' => $assignments->count(), 'Kelas yang Diajar' => $assignments->pluck('classroom_id')->unique()->count(), 'Kelas Wali' => $homerooms->count()] as $label => $count)
                <x-ui.card><p class="text-sm text-fg-muted">{{ $label }}</p><p class="mt-2 text-3xl font-semibold text-fg">{{ $count }}</p><p class="mt-1 text-xs text-fg-muted">Semester aktif</p></x-ui.card>
            @endforeach
        </div>
        @include('pages.dashboard.schedule', ['isStudent' => false])
        <div class="grid grid-cols-1 items-start gap-5 xl:grid-cols-2">
            <x-ui.card title="Mata Pelajaran Saya">
                <x-ui.table :headers="['Mata Pelajaran', 'Kelas', 'Aksi']" empty-title="Belum ada penugasan pada semester aktif.">
                    @foreach ($assignments as $assignment)
                        <tr class="text-center"><td>{{ $assignment->subject->name }}</td><td>{{ \App\Support\ClassroomName::of($assignment->classroom) }}</td><td><x-ui.button :href="route('grades.show', $assignment)" variant="outline" size="sm">Penilaian</x-ui.button></td></tr>
                    @endforeach
                </x-ui.table>
            </x-ui.card>
            <x-ui.card title="Kelas Wali Saya">
                <x-ui.table :headers="['Kelas', 'Siswa', 'Aksi']" empty-title="Anda belum menjadi wali kelas pada tahun ajaran aktif.">
                    @foreach ($homerooms as $classroom)
                        <tr class="text-center"><td>{{ \App\Support\ClassroomName::of($classroom) }}</td><td>{{ $classroom->class_enrollments_count }}</td><td><x-ui.button :href="route('reports.index', ['classroom_id' => $classroom->id, 'semester_id' => $semester?->id])" variant="outline" size="sm">Rapor</x-ui.button></td></tr>
                    @endforeach
                </x-ui.table>
            </x-ui.card>
        </div>
    </div>
</x-layout.main>
