@php $isEdit = $user !== null; @endphp

<form action="{{ $action }}" method="POST" enctype="multipart/form-data"
      class="grid grid-cols-1 gap-4 lg:grid-cols-3 lg:items-start">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <x-ui.card title="Data akun" class="lg:col-span-2">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <x-ui.input name="name" label="Nama lengkap" placeholder="Contoh: Budi Santoso" value="{{ $user?->name }}" required />
            <x-ui.input type="email" name="email" label="Email" placeholder="staff@sekolah.sch.id" value="{{ $user?->email }}" required />
            <x-ui.input type="password" name="password" :label="$isEdit ? 'Password baru' : 'Password'"
                        :placeholder="$isEdit ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter'"
                        :required="! $isEdit" autocomplete="new-password" />
            <x-ui.select name="role" label="Role" placeholder="Pilih role" required>
                @foreach ($roles as $role)
                    <x-ui.option value="{{ $role->name }}" :selected="old('role', $user?->roles->first()?->name) === $role->name">
                        {{ ucfirst($role->name) }}
                    </x-ui.option>
                @endforeach
            </x-ui.select>
        </div>
    </x-ui.card>

    <x-ui.card title="Foto profil">
        <x-ui.avatar-field :name="$user?->name ?? 'Pengguna baru'" :current="$user?->avatar_url"
                           :hint="$isEdit ? 'Kosongkan jika tidak ingin mengubah foto.' : 'Opsional. JPG, PNG, atau WEBP, maksimal 2 MB.'" />
    </x-ui.card>

    <div class="flex gap-2 lg:col-span-3">
        <x-ui.button type="submit">{{ $isEdit ? 'Simpan perubahan' : 'Simpan pengguna' }}</x-ui.button>
        <x-ui.button variant="outline" :href="route('users.index')">Batal</x-ui.button>
    </div>
</form>