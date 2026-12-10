<x-layout.main title="Guru">
    <header class="mb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-semibold text-gray-800 dark:text-gray-200">Guru</h1>
        </div>
        <div class="flex items-center gap-2">
            @can('master-data.teacher.import')
            <x-ui.button href="{{ route('teachers.import') }}" variant="outline-secondary">
                <x-lucide-upload class="w-4 h-4" />
                Import
            </x-ui.button>
            @endcan
            @can('master-data.teacher.create')
            <x-ui.button href="{{ route('teachers.create') }}" variant="primary">
                <x-lucide-plus class="w-4 h-4" />
                Tambah Guru
            </x-ui.button>
            @endcan
        </div>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">

    <x-ui.card title="Data Guru">
        <x-ui.datatable
            :headers="['No', 'Guru', 'L/P', 'No. Telepon', 'Status', 'Aksi']"
            :search-url="route('teachers.index')"
            :bulk-delete-url="auth()->user()?->can('master-data.teacher.delete') ? route('teachers.destroy', 'bulk') : null"
            search-placeholder="Cari berdasarkan nama, NIP, atau no. telepon..."
            :paginator="$teachers"
            empty-message="Belum ada data guru."
        >
            @forelse ($teachers as $index => $item)
                <tr class="text-center">
                    <td class="px-4 py-3">
                        <input
                            type="checkbox"
                            value="{{ $item->id }}"
                            data-row-checkbox
                            class="rounded border-gray-300 dark:border-gray-600 dark:bg-gray-800 text-primary focus:ring-primary cursor-pointer"
                        >
                    </td>
                    <td class="p-3">{{ $teachers->firstItem() + $index }}</td>
                    <td class="text-left font-medium text-gray-800 dark:text-gray-100 py-2.5">
                        <div class="flex items-center gap-3">
                            @if ($item->user?->avatar_url)
                                <img
                                    src="{{ $item->user->avatar_url }}"
                                    alt="{{ $item->name }}"
                                    class="w-10 h-10 rounded-full object-cover border border-gray-200 dark:border-gray-700 shrink-0"
                                >
                            @else
                                <div class="w-10 h-10 rounded-full bg-primary/15 dark:bg-primary/25 text-primary dark:text-primary-light font-semibold text-sm flex items-center justify-center border border-primary/20 dark:border-primary/30 shrink-0">
                                    {{ $item->user?->getInitial() ?? 'G' }}
                                </div>
                            @endif
                            <div class="leading-tight">
                                <div>{{ $item->name }}</div>
                                <div class="text-xs text-gray-500 dark:text-gray-400 font-normal mt-0.5">{{ $item->nip }}</div>
                            </div>
                        </div>
                    </td>
                    <td>{{ $item->gender }}</td>
                    <td>{{ $item->phone }}</td>
                    <td>
                        @if ($item->status === 'aktif')
                            <x-ui.badge variant="success">
                                <x-lucide-check-circle class="w-3.5 h-3.5" />
                                Aktif
                            </x-ui.badge>
                        @else
                            <x-ui.badge variant="danger">
                                <x-lucide-x-circle class="w-3.5 h-3.5" />
                                Tidak Aktif
                            </x-ui.badge>
                        @endif
                    </td>
                    <td class="px-3">
                        <div class="flex gap-1 items-center justify-center">
                            @can('master-data.teacher.edit')
                            <x-ui.button
                                onclick="window.location.href='{{ route('teachers.edit', $item->id) }}'"
                                type="button"
                                variant="primary"
                                size="sm"
                            >
                                <x-lucide-pencil class="w-4 h-4" />
                            </x-ui.button>
                            @endcan

                            @can('master-data.teacher.delete')
                            <form action="{{ route('teachers.destroy', $item->id) }}" method="POST" class="delete-form">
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
                    <td colspan="8" class="p-6 text-center text-gray-500 dark:text-gray-400">
                        Belum ada data guru.
                    </td>
                </tr>
            @endforelse
        </x-ui.datatable>
    </x-ui.card>
</x-layout.main>
