<x-ui.card :title="$isStudent ? 'Kartu Identitas Siswa' : 'Kartu Identitas Guru'">
    @if ($person)
        <div class="flex flex-col gap-6 sm:flex-row">
            <div class="shrink-0">
                @if ($user->avatar_url)
                    <img src="{{ $user->avatar_url }}" alt="Foto {{ $person->name }}" class="h-40 w-32 rounded-xl border border-line object-cover" />
                @else
                    <div class="flex h-40 w-32 flex-col items-center justify-center gap-2 rounded-xl border border-line bg-primary/10 text-primary">
                        <x-lucide-user-round class="h-12 w-12" />
                        <span class="text-xs">Belum ada foto</span>
                    </div>
                @endif
                <x-ui.button :href="route('profile.index')" variant="ghost" size="sm" class="mt-2">Ubah Foto</x-ui.button>
            </div>
            <div class="min-w-0 flex-1">
                <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-primary">{{ config('app.name') }}</p>
                        <h2 class="mt-1 text-xl font-semibold text-fg">{{ $person->name }}</h2>
                        <p class="mt-1 text-sm text-fg-muted">{{ $isStudent ? 'NIS' : 'NIP' }} · {{ $isStudent ? $person->nis : $person->nip }}</p>
                    </div>
                    <x-ui.badge :variant="$person->status === 'aktif' ? 'success' : 'neutral'" dot>{{ ucfirst(str_replace('_', ' ', $person->status)) }}</x-ui.badge>
                </div>
                <dl class="grid grid-cols-1 gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                    @if ($isStudent)
                        <div><dt class="text-fg-muted">Kelas</dt><dd class="mt-1 font-medium text-fg">{{ $enrollment ? \App\Support\ClassroomName::of($enrollment->classroom) : 'Belum ditempatkan pada semester aktif' }}</dd></div>
                        <div><dt class="text-fg-muted">Jurusan</dt><dd class="mt-1 font-medium text-fg">{{ $person->major?->name ?? '—' }}</dd></div>
                    @endif
                        <div><dt class="text-fg-muted">Tempat, Tanggal Lahir</dt><dd class="mt-1 text-fg">{{ $person->birth_place }}, {{ \Illuminate\Support\Carbon::parse($person->birth_date)->locale('id')->translatedFormat('d F Y') }}</dd></div>
                    <div><dt class="text-fg-muted">Jenis Kelamin</dt><dd class="mt-1 text-fg">{{ $person->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</dd></div>
                    <div><dt class="text-fg-muted">Email</dt><dd class="mt-1 break-words text-fg">{{ $user->email }}</dd></div>
                    <div><dt class="text-fg-muted">Telepon</dt><dd class="mt-1 text-fg">{{ $person->phone }}</dd></div>
                </dl>
                <div class="mt-5 flex flex-wrap gap-2">
                    <x-ui.button :href="route('dashboard.identity')"><x-lucide-download class="h-4 w-4" />Unduh Kartu PDF</x-ui.button>
                </div>
            </div>
        </div>
    @else
        <x-ui.alert type="warning">Data {{ $isStudent ? 'siswa' : 'guru' }} belum terhubung ke akun ini. Hubungi admin untuk melengkapi profil.</x-ui.alert>
    @endif
</x-ui.card>
