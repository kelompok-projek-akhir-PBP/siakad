<x-layout.main title="Edit Role">
    <header class="mb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-semibold text-gray-800 dark:text-gray-200">Edit Role</h1>
        </div>
        <div>
            <x-ui.button href="{{ route('roles.index') }}" variant="outline">
                <x-lucide-arrow-left class="w-4 h-4" />
                Kembali
            </x-ui.button>
        </div>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">

    <x-ui.card title="Edit Data Role">
        <form action="{{ route('roles.update', $role->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="mb-6 max-w-md">
                <x-ui.input
                    type="text"
                    name="name"
                    id="name"
                    label="Nama Role"
                    placeholder="Contoh: operator"
                    value="{{ old('name', $role->name) }}"
                    required
                />
            </div>

            <div class="mb-3">
                <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-3">
                    Permissions
                </h4>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach ($groupedPermissions as $group => $permissions)
                        <div class="p-4 rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30">
                            <h5 class="text-xs font-bold uppercase tracking-wider text-secondary dark:text-primary-light mb-3 pb-2 border-b border-gray-200 dark:border-gray-700">
                                {{ str_replace(['.', '-'], [' / ', ' '], $group) }}
                            </h5>
                            <div class="space-y-2">
                                @foreach ($permissions as $permission)
                                    @php
                                        $action = \Illuminate\Support\Str::afterLast($permission->name, '.');
                                        $checked = in_array($permission->name, old('permissions', $rolePermissions));
                                    @endphp
                                    <label class="flex items-center gap-2.5 text-sm text-gray-700 dark:text-gray-300 cursor-pointer select-none">
                                        <input
                                            type="checkbox"
                                            name="permissions[]"
                                            value="{{ $permission->name }}"
                                            {{ $checked ? 'checked' : '' }}
                                            class="rounded border-gray-300 dark:border-gray-600 dark:bg-gray-800 text-primary focus:ring-primary"
                                        >
                                        <span class="capitalize">{{ $action }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mt-6 flex flex-col sm:flex-row justify-end gap-2">
                <x-ui.button type="reset" variant="outline">Reset</x-ui.button>
                <x-ui.button type="submit" variant="primary">Simpan Perubahan</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layout.main>
