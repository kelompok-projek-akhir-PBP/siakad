<x-layout.main title="Pengguna">
    <x-ui.page-header title="Pengguna" subtitle="Semua akun yang bisa masuk ke SIAKAD, beserta role-nya.">
        <x-slot:actions>
            <x-ui.button :href="route('users.create')">
                <x-lucide-plus class="h-4 w-4" /> Tambah pengguna
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card>
        <x-ui.datatable
            :headers="['No', ['label' => 'Pengguna', 'align' => 'left'], 'Role', 'Aksi']"
            :search-url="route('users.index')"
            :bulk-delete-url="route('users.destroy', 'bulk')"
            search-placeholder="Cari nama atau email..."
            :paginator="$users"
        >
            @foreach ($users as $index => $item)
                @php $isMe = $item->id === auth()->id(); @endphp
                <tr class="text-center">
                    <td class="px-4 py-3">
                        <input type="checkbox" value="{{ $item->id }}" data-row-checkbox @disabled($isMe)
                               class="cursor-pointer rounded border-line-strong accent-primary disabled:cursor-not-allowed disabled:opacity-40">
                    </td>
                    <td>{{ $users->firstItem() + $index }}</td>
                    <td class="text-left">
                        <div class="flex items-center gap-2">
                            <x-ui.person :name="$item->display_name" :subtitle="$item->email" :avatar="$item->avatar_url" />
                            @if ($isMe)
                                <x-ui.badge variant="neutral" size="sm">Anda</x-ui.badge>
                            @endif
                        </div>
                    </td>
                    <td>
                        <div class="flex flex-wrap justify-center gap-1">
                            @foreach ($item->roles as $role)
                                <x-ui.badge :variant="$role->name === 'admin' ? 'primary' : 'secondary'" size="sm" class="capitalize">{{ $role->name }}</x-ui.badge>
                            @endforeach
                        </div>
                    </td>
                    <td>
                        <div class="flex items-center justify-center gap-0.5">
                            <x-ui.icon-button icon="pencil" title="Edit" :href="route('users.edit', $item->id)" />
                            @unless ($isMe)
                                <form action="{{ route('users.destroy', $item->id) }}" method="POST" class="delete-form">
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