@php
    $displayName = $user->student?->name ?? $user->teacher?->name ?? $user->name;
    $roleNames = $user->getRoleNames();
    $fmtDate = fn ($d) => $d ? \Carbon\Carbon::parse($d)->locale('id')->translatedFormat('d F Y') : '-';
    $genderLabel = fn ($g) => ['L' => 'Laki-laki', 'P' => 'Perempuan'][$g] ?? '-';

    $detail = null;
    if ($user->student) {
        $s = $user->student;
        $detail = ['title' => 'Data siswa', 'subtitle' => 'Informasi akademik, hanya bisa diubah admin.', 'rows' => [
            'NIS' => $s->nis,
            'Nama lengkap' => $s->name,
            'Jurusan' => $s->major?->name ?? '-',
            'Jenis kelamin' => $genderLabel($s->gender),
            'Tempat, tanggal lahir' => ($s->birth_place ?? '-').', '.$fmtDate($s->birth_date),
            'No. telepon' => $s->phone ?? '-',
        ], 'status' => $s->status];
    } elseif ($user->teacher) {
        $t = $user->teacher;
        $detail = ['title' => 'Data guru', 'subtitle' => 'Informasi kepegawaian, hanya bisa diubah admin.', 'rows' => [
            'NIP' => $t->nip,
            'Nama lengkap' => $t->name,
            'Jenis kelamin' => $genderLabel($t->gender),
            'Tempat, tanggal lahir' => ($t->birth_place ?? '-').', '.$fmtDate($t->birth_date),
            'No. telepon' => $t->phone ?? '-',
        ], 'status' => $t->status];
    }
@endphp

<x-layout.main title="Profil Saya">
    <x-ui.page-header title="Profil saya" subtitle="Kelola foto dan password akunmu." />

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-12 lg:items-start">
        {{-- Kiri: foto --}}
        <div class="lg:col-span-4">
            <x-ui.card>
                <form action="{{ route('profile.avatar.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <x-ui.avatar-field :name="$displayName" :current="$user->avatar_url" :required="true" />

                    <div class="mt-5 border-t border-line pt-5 text-center">
                        <p class="font-semibold text-fg">{{ $displayName }}</p>
                        <p class="mt-0.5 text-sm text-fg-muted">{{ $user->email }}</p>
                        <div class="mt-3 flex flex-wrap justify-center gap-1.5">
                            @foreach ($roleNames as $role)
                                <x-ui.badge variant="light" size="sm" class="capitalize">{{ $role }}</x-ui.badge>
                            @endforeach
                        </div>
                    </div>

                    <x-ui.button type="submit" class="mt-5 w-full">Simpan foto</x-ui.button>
                </form>
            </x-ui.card>
        </div>

        <div class="space-y-4 lg:col-span-8">
            @if ($detail)
                <x-ui.card :title="$detail['title']" :subtitle="$detail['subtitle']">
                    <dl class="divide-y divide-line text-sm">
                        @foreach ($detail['rows'] as $label => $value)
                            <div class="flex justify-between gap-4 py-2.5">
                                <dt class="text-fg-muted">{{ $label }}</dt>
                                <dd class="text-right font-medium text-fg">{{ $value }}</dd>
                            </div>
                        @endforeach
                        <div class="flex items-center justify-between gap-4 py-2.5">
                            <dt class="text-fg-muted">Status</dt>
                            <dd><x-ui.person-status :status="$detail['status']" /></dd>
                        </div>
                    </dl>
                </x-ui.card>
            @else
                <x-ui.card title="Informasi akun">
                    <dl class="divide-y divide-line text-sm">
                        <div class="flex justify-between gap-4 py-2.5">
                            <dt class="text-fg-muted">Nama</dt>
                            <dd class="font-medium text-fg">{{ $user->name }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-2.5">
                            <dt class="text-fg-muted">Email</dt>
                            <dd class="font-medium text-fg">{{ $user->email }}</dd>
                        </div>
                    </dl>
                </x-ui.card>
            @endif

            <x-ui.card title="Ganti password" subtitle="Gunakan password yang kuat dan tidak dipakai di tempat lain.">
                <form action="{{ route('profile.password.update') }}" method="POST" class="max-w-md space-y-4">
                    @csrf
                    @method('PUT')

                    <x-ui.input name="current_password" type="password" label="Password saat ini" autocomplete="current-password" required />
                    <x-ui.input name="password" type="password" label="Password baru" hint="Minimal 8 karakter." autocomplete="new-password" required />
                    <x-ui.input name="password_confirmation" type="password" label="Ulangi password baru" autocomplete="new-password" required />

                    <x-ui.button type="submit">Simpan password</x-ui.button>
                </form>
            </x-ui.card>
        </div>
    </div>
</x-layout.main>