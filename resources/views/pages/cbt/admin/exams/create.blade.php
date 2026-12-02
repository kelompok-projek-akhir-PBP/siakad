<x-layout.main title="Buat Ujian">
    <header class="mb-3">
        <a href="{{ route('cbt.admin.exams.index') }}" class="text-xs text-primary hover:underline">&larr; Daftar Ujian</a>
        <h1 class="text-xl font-semibold text-gray-900 dark:text-white mt-2">Buat Ujian</h1>
        <p class="text-sm text-gray-500 mt-1">
            Semester aktif: {{ ucfirst($semester->type) }} &middot; Ujian dibuat sebagai draf, tambahkan soal lalu terbitkan.
        </p>
        <hr class="text-gray-200 dark:text-gray-800 my-5">
    </header>

    @include('pages.cbt.admin.exams._form', [
        'action' => route('cbt.admin.exams.store'),
        'exam' => null,
        'locked' => false,
        'selectedClassroomIds' => [],
    ])
</x-layout.main>