<x-layout.main title="Edit Ujian">
    <header class="mb-3">
        <a href="{{ route('cbt.admin.exams.show', $exam) }}" class="text-xs text-primary hover:underline">&larr; {{ $exam->title }}</a>
        <h1 class="text-xl font-semibold text-gray-900 dark:text-white mt-2">Edit Ujian</h1>
        <hr class="text-gray-200 dark:text-gray-800 my-5">
    </header>

    @include('pages.cbt.admin.exams._form', [
        'action' => route('cbt.admin.exams.update', $exam),
        'exam' => $exam,
    ])
</x-layout.main>