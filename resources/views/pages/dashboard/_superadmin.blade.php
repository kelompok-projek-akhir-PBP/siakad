@php
    $system = $data['system'];
    $roleNames = ['superadmin' => 'Super Administrator', 'admin' => 'Administrator', 'staff' => 'Staff', 'teacher' => 'Guru', 'student' => 'Siswa', 'staff-akademik' => 'Staff Akademik', 'staff-keuangan' => 'Staff Keuangan'];
    $issueTotal = collect($data['health'])->sum('count');
@endphp

@if (! empty($data['warnings']))
    <x-ui.alert type="warning" title="Perlu dicek sebelum dipakai pengguna" class="mb-4">
        <ul class="ml-4 list-disc space-y-0.5">
            @foreach ($data['warnings'] as $warning)
                <li>{{ $warning }}</li>
            @endforeach
        </ul>
    </x-ui.alert>
@endif

<div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
    <x-ui.stat label="Total pengguna" :value="$system['users']" icon="users" :href="route('users.index')" />
    <x-ui.stat label="Role" :value="$system['roles']" icon="shield-check" :href="route('roles.index')" />
    <x-ui.stat label="Permission" :value="$system['permissions']" icon="key-round" :href="route('roles.index')" />
    <x-ui.stat label="Perlu perhatian" :value="$issueTotal" icon="clipboard-check" :tone="$issueTotal > 0 ? 'warning' : 'success'" :hint="$issueTotal > 0 ? 'Lihat daftar di bawah' : 'Semua beres'" />
</div>

<div class="mt-4 grid grid-cols-12 gap-4">
    <div class="col-span-12 space-y-4 lg:col-span-7">
        <x-ui.card title="Perlu perhatian" subtitle="Data dan akun yang tidak konsisten" flush>
            @foreach ($data['health'] as $item)
                @php $tag = $item['href'] ? 'a' : 'div'; @endphp
                <{{ $tag }} @if ($item['href']) href="{{ $item['href'] }}" @endif
                    class="flex items-center gap-3 border-b border-line px-5 py-3.5 last:border-b-0 {{ $item['href'] ? 'hover:bg-surface-muted/60' : '' }}">
                    @if ($item['count'] === 0)
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                            <x-lucide-check class="h-4 w-4" />
                        </span>
                    @else
                        <span class="flex h-8 min-w-8 shrink-0 items-center justify-center rounded-full bg-amber-500/15 px-2 text-xs font-semibold text-amber-700 dark:text-amber-400">{{ $item['count'] }}</span>
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium text-fg">{{ $item['label'] }}</p>
                        <p class="text-xs text-fg-muted">{{ $item['count'] === 0 ? 'Aman' : $item['hint'] }}</p>
                    </div>
                    @if ($item['href'])
                        <x-lucide-chevron-right class="h-4 w-4 shrink-0 text-fg-muted" />
                    @endif
                </{{ $tag }}>
            @endforeach
        </x-ui.card>

        <x-ui.card title="Aktivitas terbaru" subtitle="Perubahan akademik dan keuangan yang tercatat" flush>
            @forelse ($data['activity'] as $entry)
                <div class="flex items-start gap-3 border-b border-line px-5 py-3.5 last:border-b-0">
                    <x-ui.badge :variant="$entry['area'] === 'Keuangan' ? 'secondary' : 'light'" size="sm" class="mt-0.5">{{ $entry['area'] }}</x-ui.badge>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium text-fg">{{ $entry['label'] }}</p>
                        <p class="mt-0.5 text-xs text-fg-muted">
                            {{ $entry['actor'] }}, {{ $entry['at']->locale('id')->diffForHumans() }}
                        </p>
                        @if ($entry['reason'])
                            <p class="mt-1 line-clamp-2 text-xs text-fg-soft">{{ $entry['reason'] }}</p>
                        @endif
                    </div>
                </div>
            @empty
                <x-ui.empty icon="clipboard-list" title="Belum ada aktivitas tercatat" text="Penerbitan rapor, perubahan nilai, dan transaksi SPP akan muncul di sini." />
            @endforelse
        </x-ui.card>
    </div>

    <div class="col-span-12 space-y-4 lg:col-span-5">
        <x-ui.card title="Status sistem" flush>
            @foreach ($data['runtime'] as $item)
                <div class="flex items-center justify-between gap-4 border-b border-line px-5 py-3 text-sm last:border-b-0">
                    <span class="text-fg-muted">{{ $item['label'] }}</span>
                    <span class="flex items-center gap-2 text-right font-medium text-fg">
                        {{ $item['value'] }}
                        @if ($item['ok'] === true)
                            <x-ui.badge variant="success" size="sm">Baik</x-ui.badge>
                        @elseif ($item['ok'] === false)
                            <x-ui.badge variant="warning" size="sm">Cek</x-ui.badge>
                        @endif
                    </span>
                </div>
            @endforeach
        </x-ui.card>

        <x-ui.card title="Akun per role" flush>
            @forelse ($system['byRole'] as $roleName => $total)
                <div class="flex items-center justify-between border-b border-line px-5 py-3 text-sm last:border-b-0">
                    <span class="text-fg-soft">{{ $roleNames[$roleName] ?? ucfirst($roleName) }}</span>
                    <span class="font-semibold text-fg">{{ $total }}</span>
                </div>
            @empty
                <x-ui.empty icon="users" title="Belum ada akun yang punya role" />
            @endforelse
        </x-ui.card>

        <x-ui.card title="Pengguna terbaru" flush>
            @foreach ($system['latest'] as $account)
                <a href="{{ route('users.edit', $account->id) }}" class="flex items-center gap-3 border-b border-line px-5 py-3 last:border-b-0 hover:bg-surface-muted/60">
                    <x-ui.avatar :name="$account->display_name" size="sm" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-fg">{{ $account->display_name }}</p>
                        <p class="truncate text-xs text-fg-muted">{{ $account->email }}</p>
                    </div>
                    <div class="flex shrink-0 flex-col items-end gap-1">
                        @foreach ($account->roles as $accountRole)
                            <x-ui.badge variant="secondary" size="sm">{{ $roleNames[$accountRole->name] ?? $accountRole->name }}</x-ui.badge>
                        @endforeach
                    </div>
                </a>
            @endforeach
        </x-ui.card>
    </div>
</div>

<h2 class="mb-3 mt-8 text-sm font-semibold text-fg">Operasional sekolah</h2>
@include('pages.dashboard._admin', ['data' => $data['operational']])