<x-layout.main title="Edit Pengguna">
    <x-ui.page-header title="Edit pengguna" :subtitle="$user->email"
                      :back="route('users.index')" back-label="Pengguna" />

    @include('pages.administration.user._form', ['action' => route('users.update', $user->id), 'user' => $user])
</x-layout.main>