<x-layout.main title="Tambah Pengguna">
    <x-ui.page-header title="Tambah pengguna" subtitle="Untuk akun staf atau admin. Akun guru dan siswa dibuat dari menu Guru dan Siswa."
                      :back="route('users.index')" back-label="Pengguna" />

    @include('pages.administration.user._form', ['action' => route('users.store'), 'user' => null])
</x-layout.main>