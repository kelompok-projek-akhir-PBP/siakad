@php
    $isEdit = $role !== null;
    $selected = old('permissions', $rolePermissions ?? []);
    $actionLabels = ['view' => 'Lihat', 'create' => 'Tambah', 'edit' => 'Ubah', 'delete' => 'Hapus'];
@endphp

@if ($errors->any())
    <x-ui.alert type="danger" title="Ada isian yang perlu diperbaiki" class="mb-4">
        <ul class="ml-4 list-disc">
            @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
        </ul>
    </x-ui.alert>
@endif

<form action="{{ $action }}" method="POST" class="space-y-4">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <x-ui.card title="Informasi role">
        <div class="max-w-md">
            <x-ui.input name="name" label="Nama role" placeholder="Contoh: operator" value="{{ $role?->name }}" required />
        </div>
    </x-ui.card>

    <x-ui.card title="Hak akses" subtitle="Centang menu dan aksi yang boleh diakses role ini.">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($groupedPermissions as $group => $permissions)
                <div data-group class="rounded-xl border border-line bg-surface-muted/40 p-4">
                    <label class="mb-3 flex cursor-pointer select-none items-center justify-between gap-2 border-b border-line pb-3">
                        <span class="text-sm font-semibold text-fg">
                            {{ \Illuminate\Support\Str::headline(str_replace(['.', '-'], ' ', $group)) }}
                        </span>
                        <span class="flex items-center gap-1.5 text-xs text-fg-muted">
                            Semua
                            <input type="checkbox" data-toggle-all class="h-4 w-4 rounded accent-primary">
                        </span>
                    </label>

                    <div class="space-y-2">
                        @foreach ($permissions as $permission)
                            @php $action = \Illuminate\Support\Str::afterLast($permission->name, '.'); @endphp
                            <label class="flex cursor-pointer select-none items-center gap-2.5 text-sm text-fg-soft">
                                <input type="checkbox" name="permissions[]" value="{{ $permission->name }}"
                                       @checked(in_array($permission->name, $selected, true))
                                       class="h-4 w-4 rounded accent-primary">
                                {{ $actionLabels[$action] ?? ucfirst($action) }}
                            </label>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </x-ui.card>

    <div class="flex gap-2">
        <x-ui.button type="submit">{{ $isEdit ? 'Simpan perubahan' : 'Simpan role' }}</x-ui.button>
        <x-ui.button variant="outline" :href="route('roles.index')">Batal</x-ui.button>
    </div>
</form>

<script>
    document.querySelectorAll('[data-group]').forEach(card => {
        const boxes = [...card.querySelectorAll('input[name="permissions[]"]')];
        const all = card.querySelector('[data-toggle-all]');
        const sync = () => { all.checked = boxes.every(b => b.checked); };

        all.addEventListener('change', () => boxes.forEach(b => { b.checked = all.checked; }));
        boxes.forEach(b => b.addEventListener('change', sync));
        sync();
    });
</script>