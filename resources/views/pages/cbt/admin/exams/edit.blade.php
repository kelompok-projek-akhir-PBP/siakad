<x-layout.main title="Edit Ujian">
    <x-ui.page-header title="Edit ujian" :subtitle="$exam->title"
                      :back="route('cbt.admin.exams.show', $exam)" back-label="Detail ujian" />

    @include('pages.cbt.admin.exams._form', [
        'action' => route('cbt.admin.exams.update', $exam),
        'exam' => $exam,
    ])
</x-layout.main>