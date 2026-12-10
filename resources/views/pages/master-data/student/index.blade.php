<x-layout.main title="Siswa">
    <header class="mb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-semibold text-gray-800 dark:text-gray-200">Siswa</h1>
        </div>
        <div class="flex items-center gap-2">
            @can('master-data.student.import')
            <x-ui.button href="{{ route('students.import') }}" variant="outline-secondary">
                <x-lucide-upload class="w-4 h-4" />
                Import
            </x-ui.button>
            @endcan
            @can('master-data.student.create')
            <x-ui.button href="{{ route('students.create') }}" variant="primary">
                <x-lucide-plus class="w-4 h-4" />
                Tambah Siswa
            </x-ui.button>
            @endcan
        </div>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">

    <x-ui.card title="Data Siswa">
        <form method="GET" action="{{ route('students.index') }}" class="mb-4 flex flex-wrap items-end gap-2">
            @if (request('search'))
                <input type="hidden" name="search" value="{{ request('search') }}">
            @endif
            @if (request('per_page'))
                <input type="hidden" name="per_page" value="{{ request('per_page') }}">
            @endif
            <div class="w-full sm:w-64">
                <x-ui.select
                    name="major_id"
                    id="filter_major_id"
                    label="Filter Jurusan"
                    placeholder="Semua Jurusan"
                >
                    @foreach ($majors as $major)
                        <x-ui.option value="{{ $major->id }}" :selected="request('major_id') == $major->id">
                            {{ $major->name }} ({{ $major->abbrevation }})
                        </x-ui.option>
                    @endforeach
                </x-ui.select>
            </div>
            <x-ui.button type="submit" variant="primary">
                Filter
            </x-ui.button>
            <x-ui.button href="{{ route('students.index') }}" variant="outline">
                Reset
            </x-ui.button>
        </form>

        <x-ui.datatable
            :headers="['No', 'Siswa', 'L/P', 'Jurusan', 'No. Telepon', 'Status', 'Aksi']"
            :search-url="route('students.index')"
            :bulk-delete-url="auth()->user()?->can('master-data.student.delete') ? route('students.destroy', 'bulk') : null"
            search-placeholder="Cari berdasarkan nama, NIS, atau no. telepon..."
            :paginator="$students"
            empty-message="Belum ada data siswa."
        >
            @forelse ($students as $index => $item)
                <tr class="text-center">
                    <td class="px-4 py-3">
                        <input
                            type="checkbox"
                            value="{{ $item->id }}"
                            data-row-checkbox
                            class="rounded border-gray-300 dark:border-gray-600 dark:bg-gray-800 text-primary focus:ring-primary cursor-pointer"
                        >
                    </td>
                    <td class="p-3">{{ $students->firstItem() + $index }}</td>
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
                                    {{ $item->user?->getInitial() ?? 'S' }}
                                </div>
                            @endif
                            <div class="leading-tight">
                                <div>{{ $item->name }}</div>
                                <div class="text-xs text-gray-500 dark:text-gray-400 font-normal mt-0.5">{{ $item->nis }}</div>
                            </div>
                        </div>
                    </td>
                    <td>{{ $item->gender }}</td>
                    <td>{{ $item->major?->name ?? '-' }}</td>
                    <td>{{ $item->phone }}</td>
                    <td>
                        @if ($item->status === 'aktif')
                            <x-ui.badge variant="success" :dot="true">Aktif</x-ui.badge>
                        @elseif ($item->status === 'lulus')
                            <x-ui.badge variant="primary" :dot="true">Lulus</x-ui.badge>
                        @else
                            <x-ui.badge variant="danger" :dot="true">Tidak Aktif</x-ui.badge>
                        @endif
                    </td>
                    <td class="px-3">
                        <div class="flex gap-1 items-center justify-center">
                            @can('master-data.student.edit')
                            <x-ui.button
                                onclick="window.location.href='{{ route('students.edit', $item->id) }}'"
                                type="button"
                                variant="primary"
                                size="sm"
                            >
                                <x-lucide-pencil class="w-4 h-4" />
                            </x-ui.button>
                            @endcan

                            @can('master-data.student.delete')
                            <form action="{{ route('students.destroy', $item->id) }}" method="POST" class="delete-form">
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
                    <td colspan="9" class="p-6 text-center text-gray-500 dark:text-gray-400">
                        Belum ada data siswa.
                    </td>
                </tr>
            @endforelse
        </x-ui.datatable>
    </x-ui.card>
</x-layout.main>
