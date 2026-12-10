<x-layout.main title="Tambah Role">
    <x-ui.page-header title="Tambah role" subtitle="Tentukan nama role dan hak aksesnya."
                      :back="route('roles.index')" back-label="Role" />

    @include('pages.administration.role._form', [
        'action' => route('roles.store'),
        'role' => null,
    ])
</x-layout.main>