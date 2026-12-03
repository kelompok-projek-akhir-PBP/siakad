<x-layout.main title="Edit Pengguna">
    <header class="mb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-semibold text-gray-800 dark:text-gray-200">Edit Pengguna</h1>
        </div>
        <div>
            <x-ui.button href="{{ route('users.index') }}" variant="outline">
                <x-lucide-arrow-left class="w-4 h-4" />
                Kembali
            </x-ui.button>
        </div>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">

    <x-ui.card title="Edit Data Pengguna">
        <form action="{{ route('users.update', $user->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-12 gap-4">
                <div class="col-span-12 md:col-span-6">
                    <x-ui.input
                        type="text"
                        name="name"
                        id="name"
                        label="Nama Lengkap"
                        placeholder="Contoh: Budi Santoso"
                        value="{{ old('name', $user->name) }}"
                        required
                    />
                </div>

                <div class="col-span-12 md:col-span-6">
                    <x-ui.input
                        type="email"
                        name="email"
                        id="email"
                        label="Email"
                        placeholder="Contoh: staff@sekolah.sch.id"
                        value="{{ old('email', $user->email) }}"
                        required
                    />
                </div>

                <div class="col-span-12 md:col-span-6">
                    <x-ui.input
                        type="password"
                        name="password"
                        id="password"
                        label="Password (Opsional)"
                        placeholder="Kosongkan jika tidak ingin mengubah"
                    />
                </div>

                <div class="col-span-12 md:col-span-6">
                    <x-ui.select name="role" id="role" label="Role" placeholder="Pilih Role" required>
                        @foreach ($roles as $role)
                            <x-ui.option value="{{ $role->name }}" :selected="old('role', $user->roles->first()?->name) === $role->name">
                                {{ ucfirst($role->name) }}
                            </x-ui.option>
                        @endforeach
                    </x-ui.select>
                </div>

                <div class="col-span-12 md:col-span-6">
                    <div class="flex items-center gap-4">
                        @if ($user->avatar_url)
                            <img
                                src="{{ $user->avatar_url }}"
                                alt="{{ $user->name }}"
                                class="w-14 h-14 rounded-full object-cover border border-gray-200 dark:border-gray-700 shrink-0"
                            >
                        @else
                            <div class="w-14 h-14 rounded-full bg-primary/15 dark:bg-primary/25 text-primary dark:text-primary-light font-semibold text-lg flex items-center justify-center border border-primary/20 dark:border-primary/30 shrink-0">
                                {{ $user->getInitial() }}
                            </div>
                        @endif
                        <div class="flex-1">
                            <x-ui.input
                                type="file"
                                name="avatar"
                                id="avatar"
                                label="Foto Profil (Opsional)"
                                accept="image/*"
                                hint="Kosongkan jika tidak ingin mengubah foto. Maksimal 2MB."
                            />
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-6 flex flex-col sm:flex-row justify-end gap-2">
                <x-ui.button type="reset" variant="outline">Reset</x-ui.button>
                <x-ui.button type="submit" variant="primary">Simpan Perubahan</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layout.main>
