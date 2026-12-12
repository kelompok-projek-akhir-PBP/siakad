@php
    $photo = $user->avatar_url;
    $initials = collect(preg_split('/\s+/', trim($person?->name ?? ''), -1, PREG_SPLIT_NO_EMPTY))
        ->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
        ->implode('') ?: '?';
    $classLabel = ($isStudent && ($enrollment ?? null))
        ? \App\Support\ClassroomName::of($enrollment->classroom)
        : null;
@endphp

@if ($person)
    <section class="mb-5 overflow-hidden rounded-xl border border-line bg-surface shadow-xs">
        <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
            {{-- Info Utama & Avatar --}}
            <div class="flex items-center gap-4 min-w-0">
                @if ($photo)
                    <img src="{{ $photo }}"
                         alt="Foto {{ $person->name }}"
                         class="h-16 w-16 shrink-0 rounded-full border border-line object-cover ring-4 ring-primary/10 sm:h-[72px] sm:w-[72px]">
                @else
                    <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full border border-primary/20 bg-primary/10 text-lg font-semibold text-primary dark:text-primary-light sm:h-[72px] sm:w-[72px] sm:text-xl">
                        {{ $initials }}
                    </span>
                @endif

                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="truncate text-base font-semibold tracking-tight text-fg sm:text-lg">
                            {{ $person->name }}
                        </h2>
                        @if ($person->status !== 'aktif')
                            <x-ui.badge variant="danger" size="sm">
                                {{ ucfirst(str_replace('_', ' ', $person->status)) }}
                            </x-ui.badge>
                        @endif
                    </div>

                    <p class="mt-0.5 text-xs font-medium text-fg-muted sm:text-sm">
                        {{ $isStudent ? 'NIS' : 'NIP' }} · {{ $isStudent ? $person->nis : $person->nip }}
                    </p>

                    <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                        @if ($isStudent)
                            @if ($classLabel)
                                <x-ui.badge variant="light" size="sm">Kelas {{ $classLabel }}</x-ui.badge>
                            @else
                                <x-ui.badge variant="warning" size="sm">Belum ditempatkan di kelas</x-ui.badge>
                            @endif

                            @if ($person->major)
                                <x-ui.badge variant="neutral" size="sm">{{ $person->major->name }}</x-ui.badge>
                            @endif
                        @else
                            <x-ui.badge variant="light" size="sm">Guru</x-ui.badge>
                        @endif
                    </div>
                </div>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2 sm:justify-end">
                <a href="{{ route('profile.index') }}"
                   class="inline-flex items-center gap-1.5 rounded-lg border border-line bg-surface px-3.5 py-2 text-xs font-medium text-fg shadow-xs transition-colors hover:bg-surface-muted">
                    <x-lucide-user-round class="h-4 w-4 text-fg-muted" />
                    Profil dan foto
                </a>
                <a href="{{ route('dashboard.identity') }}"
                   class="inline-flex items-center gap-1.5 rounded-lg bg-primary px-3.5 py-2 text-xs font-medium text-white shadow-xs transition-colors hover:bg-primary/90">
                    <x-lucide-download class="h-4 w-4" />
                    Kartu identitas (PDF)
                </a>
            </div>
        </div>

        <details class="group border-t border-line bg-surface-muted/40">
            <summary class="flex cursor-pointer select-none items-center justify-between px-5 py-2.5 text-xs font-medium text-fg-soft transition-colors hover:bg-surface-muted/80 hover:text-fg sm:px-6">
                <span>Lihat data diri</span>
                <x-lucide-chevron-down class="h-4 w-4 text-fg-muted transition-transform duration-200 group-open:rotate-180" />
            </summary>

            <dl class="grid grid-cols-1 gap-4 border-t border-line/70 px-5 py-4 text-sm sm:grid-cols-2 lg:grid-cols-4 sm:px-6">
                <div>
                    <dt class="text-[11px] font-medium uppercase tracking-wider text-fg-muted">Tempat, tanggal lahir</dt>
                    <dd class="mt-1 font-medium text-fg">
                        {{ $person->birth_place }}, {{ \Illuminate\Support\Carbon::parse($person->birth_date)->locale('id')->translatedFormat('d F Y') }}
                    </dd>
                </div>
                <div>
                    <dt class="text-[11px] font-medium uppercase tracking-wider text-fg-muted">Jenis kelamin</dt>
                    <dd class="mt-1 font-medium text-fg">{{ $person->gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-medium uppercase tracking-wider text-fg-muted">Email</dt>
                    <dd class="mt-1 break-words font-medium text-fg">{{ $user->email }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] font-medium uppercase tracking-wider text-fg-muted">Telepon</dt>
                    <dd class="mt-1 font-medium text-fg">{{ $person->phone ?: '—' }}</dd>
                </div>
            </dl>
        </details>
    </section>
@else
    <x-ui.alert type="warning" class="mb-5">
        Data {{ $isStudent ? 'siswa' : 'guru' }} belum terhubung ke akun ini. Hubungi admin untuk melengkapi profil.
    </x-ui.alert>
@endif