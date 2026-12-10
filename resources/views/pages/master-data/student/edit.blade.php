<x-layout.main title="Edit Siswa">
    <x-ui.page-header title="Edit siswa" :subtitle="$student->name . ' - ' . $student->nis"
                      :back="route('students.index')" back-label="Siswa" />

    @include('pages.master-data.student._form', ['action' => route('students.update', $student->id), 'student' => $student])
</x-layout.main>