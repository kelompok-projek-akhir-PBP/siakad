<x-layout.main title="Edit Role">
    <x-ui.page-header title="Edit role" :subtitle="ucfirst($role->name)"
                      :back="route('roles.index')" back-label="Role" />

    @include('pages.administration.role._form', [
        'action' => route('roles.update', $role->id),
        'role' => $role,
    ])
</x-layout.main>