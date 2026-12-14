@php
    $photo = $user->avatar_url;
    $initials = collect(preg_split('/\s+/', trim($person?->name ?? ''), -1, PREG_SPLIT_NO_EMPTY))
        ->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: '?';
    $classLabel = ($isStudent && ($enrollment ?? null)) ? \App\Support\ClassroomName::of($enrollment->classroom) : null;
@endphp

@if ($person)
    <section class="mb-5 rounded-2xl border border-line bg-surface shadow-xs">
        <div class="flex items-center gap-4 p-5">
            @if ($photo)
                <img src="{{ $photo }}" alt="Foto {{ $person->name }}" class="h-16 w-16 shrink-0 rounded-full border border-line object-cover">
            @else
                <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-surface-muted text-lg font-semibold text-fg-soft">{{ $initials }}</span>
            @endif

            <div class="min-w-0 flex-1">
                <h2 class="truncate text-base font-semibold text-fg sm:text-lg">{{ $person->name }}</h2>
                <p class="mt-0.5 text-sm text-fg-muted">{{ $isStudent ? 'NIS' : 'NIP' }} {{ $isStudent ? $person->nis : $person->nip }}</p>

                <div class="mt-2.5 flex flex-wrap gap-1.5">
                    @if ($isStudent)
                        @if ($classLabel)
                            <x-ui.badge variant="neutral" size="sm">Kelas {{ $classLabel }}</x-ui.badge>
                        @else
                            <x-ui.badge variant="warning" size="sm">Belum ditempatkan di kelas</x-ui.badge>
                        @endif
                        @if ($person->major)
                            <x-ui.badge variant="neutral" size="sm">{{ $person->major->name }}</x-ui.badge>
                        @endif
                    @else
                        <x-ui.badge variant="neutral" size="sm">Guru</x-ui.badge>
                    @endif
                    @if ($person->status !== 'aktif')
                        <x-ui.badge variant="danger" size="sm">{{ ucfirst(str_replace('_', ' ', $person->status)) }}</x-ui.badge>
                    @endif
                </div>
            </div>

            <div class="hidden shrink-0 items-center gap-2 sm:flex">
                <x-ui.button :href="route('profile.index')" variant="outline-secondary" size="sm">Profil</x-ui.button>
                <x-ui.button :href="route('dashboard.identity')" variant="outline-secondary" size="sm">
                    <x-lucide-download class="h-4 w-4" /> Kartu PDF
                </x-ui.button>
            </div>
        </div>

        <div class="flex gap-2 border-t border-line px-5 py-3 sm:hidden">
            <x-ui.button :href="route('profile.index')" variant="outline-secondary" size="sm" class="flex-1">Profil</x-ui.button>
            <x-ui.button :href="route('dashboard.identity')" variant="outline-secondary" size="sm" class="flex-1">
                <x-lucide-download class="h-4 w-4" /> Kartu PDF
            </x-ui.button>
        </div>

        <details class="group border-t border-line">
            <summary class="flex cursor-pointer select-none items-center justify-between px-5 py-3 text-xs font-medium text-fg-soft hover:bg-surface-muted/60">
                Lihat data diri
                <x-lucide-chevron-down class="h-4 w-4 text-fg-muted transition-transform group-open:rotate-180" />
            </summary>
            <dl class="grid grid-cols-1 gap-x-6 gap-y-3 px-5 pb-5 text-sm sm:grid-cols-2">
                <div><dt class="text-xs text-fg-muted">Tempat, tanggal lahir</dt><dd class="mt-0.5 text-fg">{{ $person->birth_place }}, {{ \Illuminate\Support\Carbon::parse($person->birth_date)->locale('id')->translatedFormat('d F Y') }}</dd></div>
                <div><dt class="text-xs text-fg-muted">Jenis kelamin</dt><dd class="mt-0.5 text-fg">{{ $person->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</dd></div>
                <div><dt class="text-xs text-fg-muted">Email</dt><dd class="mt-0.5 break-words text-fg">{{ $user->email }}</dd></div>
                <div><dt class="text-xs text-fg-muted">Telepon</dt><dd class="mt-0.5 text-fg">{{ $person->phone }}</dd></div>
            </dl>
        </details>
    </section>
@else
    <x-ui.alert type="warning" class="mb-5">
        Data {{ $isStudent ? 'siswa' : 'guru' }} belum terhubung ke akun ini. Hubungi admin untuk melengkapi profil.
    </x-ui.alert>
@endif