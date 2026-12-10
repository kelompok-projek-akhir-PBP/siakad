<x-layout.main title="Pengguna">
    <header class="mb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-semibold text-gray-800 dark:text-gray-200">Pengguna</h1>
        </div>
        <div>
            @can('administration.user.create')
            <x-ui.button href="{{ route('users.create') }}" variant="primary">
                <x-lucide-plus class="w-4 h-4" />
                Tambah Pengguna
            </x-ui.button>
            @endcan
        </div>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">

    <x-ui.card title="Data Pengguna">
        <x-ui.datatable
            :headers="['No', 'Nama', 'Email', 'Role', 'Aksi']"
            :search-url="route('users.index')"
            :bulk-delete-url="auth()->user()?->can('administration.user.delete') ? route('users.destroy', 'bulk') : null"
            search-placeholder="Cari berdasarkan nama atau email..."
            :paginator="$users"
            empty-message="Belum ada data pengguna."
        >
            @forelse ($users as $index => $item)
                <tr class="text-center">
                    <td class="px-4 py-3">
                        <input
                            type="checkbox"
                            value="{{ $item->id }}"
                            data-row-checkbox
                            class="rounded border-gray-300 dark:border-gray-600 dark:bg-gray-800 text-primary focus:ring-primary cursor-pointer"
                        >
                    </td>
                    <td class="p-3">{{ $users->firstItem() + $index }}</td>
                    <td class="text-left font-medium text-gray-800 dark:text-gray-100">
                        <div class="flex items-center gap-2.5">
                            @if ($item->avatar_url)
                                <img
                                    src="{{ $item->avatar_url }}"
                                    alt="{{ $item->name }}"
                                    class="w-8 h-8 rounded-full object-cover border border-gray-200 dark:border-gray-700 shrink-0"
                                >
                            @else
                                <div class="w-8 h-8 rounded-full bg-primary/15 dark:bg-primary/25 text-primary dark:text-primary-light font-semibold text-xs flex items-center justify-center border border-primary/20 dark:border-primary/30 shrink-0">
                                    {{ $item->getInitial() }}
                                </div>
                            @endif
                            <span>{{ $item->name }}</span>
                        </div>
                    </td>
                    <td>{{ $item->email }}</td>
                    <td>
                        @foreach ($item->roles as $role)
                            <x-ui.badge variant="{{ $role->name === 'admin' ? 'primary' : 'secondary' }}" class="capitalize">
                                {{ $role->name }}
                            </x-ui.badge>
                        @endforeach
                    </td>
                    <td class="px-3">
                        <div class="flex gap-1 items-center justify-center">
                            @can('administration.user.edit')
                            <x-ui.button
                                onclick="window.location.href='{{ route('users.edit', $item->id) }}'"
                                type="button"
                                variant="primary"
                                size="sm"
                            >
                                <x-lucide-pencil class="w-4 h-4" />
                            </x-ui.button>
                            @endcan

                            @can('administration.user.delete')
                            <form action="{{ route('users.destroy', $item->id) }}" method="POST" class="delete-form">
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
                    <td colspan="6" class="p-6 text-center text-gray-500 dark:text-gray-400">
                        Belum ada data pengguna.
                    </td>
                </tr>
            @endforelse
        </x-ui.datatable>
    </x-ui.card>
</x-layout.main>
