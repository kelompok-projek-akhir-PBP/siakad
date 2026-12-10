<x-layout.main title="Tambah Guru">
    <x-ui.page-header title="Tambah guru" subtitle="Akun login dibuat otomatis: username NIP."
                      :back="route('teachers.index')" back-label="Guru" />

    @include('pages.master-data.teacher._form', ['action' => route('teachers.store'), 'teacher' => null])
</x-layout.main>