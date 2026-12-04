<x-layout.main title="Profil Saya">
    <header class="mb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-semibold text-gray-800 dark:text-gray-200">Profil Saya</h1>
        </div>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">

    @php
        $displayName = $user->student?->name ?? $user->teacher?->name ?? $user->name;
        $initials = strtoupper(substr($displayName, 0, 2));
        $roles = method_exists($user, 'getRoleNames') ? $user->getRoleNames()->implode(', ') : null;
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        {{-- Kolom Kiri: Foto Profil & Data Akun User --}}
        <div class="lg:col-span-5 space-y-5">
            <x-ui.card title="Foto Profil">
                <div class="flex flex-col sm:flex-row items-center gap-4 mb-5">
                    @if ($user->avatar_url)
                        <img
                            src="{{ $user->avatar_url }}"
                            alt="{{ $displayName }}"
                            class="w-20 h-20 rounded-full object-cover border border-gray-200 dark:border-gray-700 shrink-0"
                        >
                    @else
                        <div class="w-20 h-20 rounded-full bg-primary/10 border border-primary/20 text-primary font-semibold flex items-center justify-center text-xl shrink-0">
                            {{ $initials }}
                        </div>
                    @endif
                    <div class="text-center sm:text-left">
                        <h3 class="font-semibold text-gray-900 dark:text-gray-100">{{ $displayName }}</h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ $user->email }}</p>
                    </div>
                </div>

                <form action="{{ route('profile.avatar.update') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="avatar" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Upload Foto Baru
                        </label>
                        <input
                            type="file"
                            name="avatar"
                            id="avatar"
                            accept="image/jpeg,image/png,image/webp"
                            class="block w-full text-sm text-gray-500 dark:text-gray-400 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20 cursor-pointer"
                            required
                        >
                        @error('avatar')
                            <p class="text-xs text-red-500 mt-1">{{ $message }}</p>
                        @enderror
                        <p class="text-xs text-gray-400 mt-1">Format: JPG, PNG, WEBP. Maksimal 2MB.</p>
                    </div>
                    <x-ui.button type="submit" variant="primary" class="w-full justify-center">
                        Simpan Foto Profil
                    </x-ui.button>
                </form>
            </x-ui.card>

            <x-ui.card title="Informasi Akun" subtitle="Data akun pengguna">
                <dl class="divide-y divide-gray-100 dark:divide-gray-800 text-sm">
                    <div class="py-2.5 flex justify-between gap-4">
                        <dt class="text-gray-500 dark:text-gray-400">Nama Akun</dt>
                        <dd class="font-medium text-gray-900 dark:text-gray-100">{{ $user->name ?? '-' }}</dd>
                    </div>
                    <div class="py-2.5 flex justify-between gap-4">
                        <dt class="text-gray-500 dark:text-gray-400">Email</dt>
                        <dd class="font-medium text-gray-900 dark:text-gray-100">{{ $user->email ?? '-' }}</dd>
                    </div>
                    @if ($roles)
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="text-gray-500 dark:text-gray-400">Role</dt>
                            <dd class="font-medium text-gray-900 dark:text-gray-100">{{ $roles }}</dd>
                        </div>
                    @endif
                </dl>
            </x-ui.card>
        </div>

        {{-- Kolom Kanan: Data Student/Teacher & Ganti Password --}}
        <div class="lg:col-span-7 space-y-5">
            @if ($user->student)
                <x-ui.card title="Data Siswa" subtitle="Informasi akademik (hanya baca)">
                    <dl class="divide-y divide-gray-100 dark:divide-gray-800 text-sm">
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="text-gray-500 dark:text-gray-400">NIS</dt>
                            <dd class="font-medium text-gray-900 dark:text-gray-100">{{ $user->student->nis ?? '-' }}</dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="text-gray-500 dark:text-gray-400">Nama Lengkap</dt>
                            <dd class="font-medium text-gray-900 dark:text-gray-100">{{ $user->student->name ?? '-' }}</dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="text-gray-500 dark:text-gray-400">Jurusan</dt>
                            <dd class="font-medium text-gray-900 dark:text-gray-100">{{ $user->student->major->name ?? '-' }}</dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="text-gray-500 dark:text-gray-400">Jenis Kelamin</dt>
                            <dd class="font-medium text-gray-900 dark:text-gray-100">{{ $user->student->gender ?? '-' }}</dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="text-gray-500 dark:text-gray-400">Tempat, Tanggal Lahir</dt>
                            <dd class="font-medium text-gray-900 dark:text-gray-100">
                                {{ $user->student->birth_place ?? '-' }}, {{ $user->student->birth_date ? \Carbon\Carbon::parse($user->student->birth_date)->format('d M Y') : '-' }}
                            </dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="text-gray-500 dark:text-gray-400">No. Telepon</dt>
                            <dd class="font-medium text-gray-900 dark:text-gray-100">{{ $user->student->phone ?? '-' }}</dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="text-gray-500 dark:text-gray-400">Status</dt>
                            <dd class="font-medium text-gray-900 dark:text-gray-100">{{ ucfirst($user->student->status ?? '-') }}</dd>
                        </div>
                    </dl>
                </x-ui.card>
            @elseif ($user->teacher)
                <x-ui.card title="Data Guru" subtitle="Informasi kepegawaian (hanya baca)">
                    <dl class="divide-y divide-gray-100 dark:divide-gray-800 text-sm">
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="text-gray-500 dark:text-gray-400">NIP</dt>
                            <dd class="font-medium text-gray-900 dark:text-gray-100">{{ $user->teacher->nip ?? '-' }}</dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="text-gray-500 dark:text-gray-400">Nama Lengkap</dt>
                            <dd class="font-medium text-gray-900 dark:text-gray-100">{{ $user->teacher->name ?? '-' }}</dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="text-gray-500 dark:text-gray-400">Jenis Kelamin</dt>
                            <dd class="font-medium text-gray-900 dark:text-gray-100">{{ $user->teacher->gender ?? '-' }}</dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="text-gray-500 dark:text-gray-400">Tempat, Tanggal Lahir</dt>
                            <dd class="font-medium text-gray-900 dark:text-gray-100">
                                {{ $user->teacher->birth_place ?? '-' }}, {{ $user->teacher->birth_date ? \Carbon\Carbon::parse($user->teacher->birth_date)->format('d M Y') : '-' }}
                            </dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="text-gray-500 dark:text-gray-400">No. Telepon</dt>
                            <dd class="font-medium text-gray-900 dark:text-gray-100">{{ $user->teacher->phone ?? '-' }}</dd>
                        </div>
                        <div class="py-2.5 flex justify-between gap-4">
                            <dt class="text-gray-500 dark:text-gray-400">Status</dt>
                            <dd class="font-medium text-gray-900 dark:text-gray-100">{{ ucfirst($user->teacher->status ?? '-') }}</dd>
                        </div>
                    </dl>
                </x-ui.card>
            @endif

            <x-ui.card title="Ganti Password" subtitle="Pastikan akun Anda menggunakan password yang kuat.">
                <form action="{{ route('profile.password.update') }}" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <x-ui.input
                            name="current_password"
                            id="current_password"
                            type="password"
                            label="Password Saat Ini"
                            placeholder="Masukkan password saat ini"
                            required
                        />
                    </div>

                    <div>
                        <x-ui.input
                            name="password"
                            id="password"
                            type="password"
                            label="Password Baru"
                            placeholder="Minimal 8 karakter"
                            required
                        />
                    </div>

                    <div>
                        <x-ui.input
                            name="password_confirmation"
                            id="password_confirmation"
                            type="password"
                            label="Konfirmasi Password Baru"
                            placeholder="Ulangi password baru"
                            required
                        />
                    </div>

                    <div class="flex justify-end pt-2">
                        <x-ui.button type="submit" variant="primary">
                            Simpan Password Baru
                        </x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        </div>
    </div>
</x-layout.main>
