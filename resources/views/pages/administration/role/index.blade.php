<x-layout.main title="Role">
    <header class="mb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-semibold text-gray-800 dark:text-gray-200">Role</h1>
        </div>
        <div>
            @can('administration.role.create')
            <x-ui.button href="{{ route('roles.create') }}" variant="primary">
                <x-lucide-plus class="w-4 h-4" />
                Tambah Role
            </x-ui.button>
            @endcan
        </div>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">

    <x-ui.card title="Data Role">
        <x-ui.datatable
            :headers="['No', 'Nama Role', 'Jumlah Permission', 'Aksi']"
            :search-url="route('roles.index')"
            :bulk-delete-url="auth()->user()?->can('administration.role.delete') ? route('roles.destroy', 'bulk') : null"
            search-placeholder="Cari Role..."
            :paginator="$roles"
            empty-message="Belum ada data role."
        >
            @forelse ($roles as $index => $item)
                <tr class="text-center">
                    <td class="px-4 py-3">
                        <input
                            type="checkbox"
                            value="{{ $item->id }}"
                            data-row-checkbox
                            class="rounded border-gray-300 dark:border-gray-600 dark:bg-gray-800 text-primary focus:ring-primary cursor-pointer"
                        >
                    </td>
                    <td class="p-3">{{ $roles->firstItem() + $index }}</td>
                    <td class="font-medium text-gray-800 dark:text-gray-100 capitalize">{{ $item->name }}</td>
                    <td>
                        <x-ui.badge variant="primary">
                            {{ $item->permissions_count }} Permission
                        </x-ui.badge>
                    </td>
                    <td class="px-3">
                        <div class="flex gap-1 items-center justify-center">
                            @can('administration.role.edit')
                            <x-ui.button
                                onclick="window.location.href='{{ route('roles.edit', $item->id) }}'"
                                type="button"
                                variant="primary"
                                size="sm"
                            >
                                <x-lucide-pencil class="w-4 h-4" />
                            </x-ui.button>
                            @endcan

                            @can('administration.role.delete')
                            <form action="{{ route('roles.destroy', $item->id) }}" method="POST" class="delete-form">
                                @csrf
                                @method('DELETE')
                                <x-ui.button type="submit" variant="danger" size="sm">
                                    <x-lucide-trash class="w-4 h-4" />
                                </x-ui.button>
                            </form>
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="p-6 text-center text-gray-500 dark:text-gray-400">
                        Belum ada data role.
                    </td>
                </tr>
            @endforelse
        </x-ui.datatable>
    </x-ui.card>
</x-layout.main>
