<x-layout.main title="Tambah Siswa">
    <x-ui.page-header title="Tambah siswa" subtitle="Akun login dibuat otomatis: username NIS."
                      :back="route('students.index')" back-label="Siswa" />

    @include('pages.master-data.student._form', ['action' => route('students.store'), 'student' => null])
</x-layout.main>