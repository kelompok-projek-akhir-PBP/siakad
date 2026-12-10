<x-layout.main title="Buat Ujian">
    <x-ui.page-header title="Buat ujian"
                      :subtitle="'Tahun ajaran '.$semester->academic_year->name.', Semester '.ucfirst($semester->type).'. Ujian dibuat sebagai draf, tambahkan soal lalu terbitkan.'"
                      :back="route('cbt.admin.exams.index')" back-label="Daftar ujian" />

    @include('pages.cbt.admin.exams._form', [
        'action' => route('cbt.admin.exams.store'),
        'exam' => null,
        'locked' => false,
        'selectedClassroomIds' => [],
    ])
</x-layout.main>