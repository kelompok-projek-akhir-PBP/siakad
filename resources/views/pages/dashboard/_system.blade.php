@php
    $roleNames = ['admin' => 'Administrator', 'teacher' => 'Guru', 'student' => 'Siswa', 'staff-akademik' => 'Staff Akademik', 'staff-keuangan' => 'Staff Keuangan'];
    $issues = [
        ['label' => 'Pengguna tanpa role', 'count' => $system['noRole']],
        ['label' => 'Akun guru tanpa data guru', 'count' => $system['teacherNoProfile']],
        ['label' => 'Akun siswa tanpa data siswa', 'count' => $system['studentNoProfile']],
    ];
@endphp

<section class="mt-8">
    <h2 class="mb-3 text-sm font-semibold text-fg">Sistem dan akun</h2>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-ui.stat label="Total pengguna" :value="$system['users']" icon="users" :href="route('users.index')" />
        <x-ui.stat label="Role" :value="$system['roles']" icon="shield-check" :href="route('roles.index')" />
        <x-ui.stat label="Permission" :value="$system['permissions']" icon="key-round" :href="route('roles.index')" />
    </div>

    <div class="mt-4 grid grid-cols-12 gap-4">
        <div class="col-span-12 space-y-4 lg:col-span-5">
            <x-ui.card title="Akun per role" flush>
                @forelse ($system['byRole'] as $roleName => $total)
                    <div class="flex items-center justify-between border-b border-line px-5 py-3 text-sm last:border-b-0">
                        <span class="text-fg-soft">{{ $roleNames[$roleName] ?? ucfirst($roleName) }}</span>
                        <span class="font-semibold text-fg">{{ $total }}</span>
                    </div>
                @empty
                    <p class="px-5 py-8 text-center text-sm text-fg-muted">Belum ada akun yang punya role.</p>
                @endforelse
            </x-ui.card>

            <x-ui.card title="Perlu dicek" subtitle="Data akun yang tidak konsisten" flush>
                @foreach ($issues as $issue)
                    <div class="flex items-center justify-between border-b border-line px-5 py-3 text-sm last:border-b-0">
                        <span class="text-fg-soft">{{ $issue['label'] }}</span>
                        @if ($issue['count'] === 0)
                            <x-ui.badge variant="success" size="sm">Aman</x-ui.badge>
                        @else
                            <x-ui.badge variant="warning" size="sm">{{ $issue['count'] }} akun</x-ui.badge>
                        @endif
                    </div>
                @endforeach
            </x-ui.card>
        </div>

        <div class="col-span-12 lg:col-span-7">
            <x-ui.card title="Pengguna terbaru" flush>
                @foreach ($system['latest'] as $account)
                    <a href="{{ route('users.edit', $account->id) }}" class="flex items-center gap-3 border-b border-line px-5 py-3 last:border-b-0 hover:bg-surface-muted/60">
                        <x-ui.avatar :name="$account->display_name" size="sm" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-fg">{{ $account->display_name }}</p>
                            <p class="truncate text-xs text-fg-muted">{{ $account->email }}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            @foreach ($account->roles as $accountRole)
                                <x-ui.badge variant="secondary" size="sm">{{ $roleNames[$accountRole->name] ?? $accountRole->name }}</x-ui.badge>
                            @endforeach
                            <span class="hidden text-xs text-fg-muted sm:inline">{{ $account->created_at->locale('id')->diffForHumans() }}</span>
                        </div>
                    </a>
                @endforeach
            </x-ui.card>
        </div>
    </div>
</section>
