@php $protected = ['superadmin', 'admin', 'teacher', 'student']; @endphp

<x-layout.main title="Role">
    <x-ui.page-header title="Role" subtitle="Kelompok hak akses pengguna. Role bawaan tidak bisa dihapus.">
        <x-slot:actions>
            <x-ui.button :href="route('roles.create')">
                <x-lucide-plus class="h-4 w-4" /> Tambah role
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card>
        <x-ui.datatable
            :headers="['No', ['label' => 'Nama Role', 'align' => 'left'], 'Hak Akses', 'Aksi']"
            :search-url="route('roles.index')"
            :bulk-delete-url="route('roles.destroy', 'bulk')"
            search-placeholder="Cari role..."
            :paginator="$roles"
        >
            @foreach ($roles as $index => $item)
                @php $isProtected = in_array($item->name, $protected, true); @endphp
                <tr class="text-center">
                    <td class="px-4 py-3">
                        <input type="checkbox" value="{{ $item->id }}" data-row-checkbox
                               @disabled($isProtected)
                               class="cursor-pointer rounded border-line-strong accent-primary disabled:cursor-not-allowed disabled:opacity-40">
                    </td>
                    <td>{{ $roles->firstItem() + $index }}</td>
                    <td class="text-left">
                        <span class="font-medium capitalize text-fg">{{ $item->name }}</span>
                        @if ($isProtected)
                            <x-ui.badge variant="neutral" size="sm" class="ml-2">Bawaan</x-ui.badge>
                        @endif
                    </td>
                    <td><x-ui.badge variant="light" size="sm">{{ $item->permissions_count }} izin</x-ui.badge></td>
                    <td>
                        <div class="flex items-center justify-center gap-0.5">
                            <x-ui.icon-button icon="pencil" title="Edit" :href="route('roles.edit', $item->id)" />
                            @unless ($isProtected)
                                <form action="{{ route('roles.destroy', $item->id) }}" method="POST" class="delete-form">
                                    @csrf
                                    @method('DELETE')
                                    <x-ui.icon-button icon="trash-2" title="Hapus" tone="danger" type="submit" />
                                </form>
                            @endunless
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-ui.datatable>
    </x-ui.card>
</x-layout.main>