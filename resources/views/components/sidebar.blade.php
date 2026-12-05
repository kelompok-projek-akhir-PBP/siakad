@php
    $currentUser = auth()->user();
    $onLms = request()->routeIs('lms.*');
    $isTeacherUser = $currentUser?->hasRole('teacher') ?? false;

    $menuGroups = [
        [
            'group' => 'Utama',
            'items' => [
                [
                    'label' => 'Dashboard',
                    'icon' => 'layout-dashboard',
                    'url' => route('dashboard.index'),
                    'active' => request()->routeIs('dashboard.*'),
                ],
            ],
        ],
        [
            'group' => 'Master Data',
            'items' => [
                [
                    'label' => 'Tahun Ajaran',
                    'icon' => 'calendar',
                    'url' => route('academic-years.index'),
                    'active' => request()->routeIs('academic-years.*'),
                    'roles' => ['superadmin', 'admin'],
                ],
            ],
        ],
        [
            'group' => 'Pembelajaran',
            'items' => [
                [
                    'label' => 'Ruang Mengajar',
                    'icon' => 'graduation-cap',
                    'url' => route('lms.teaching.index'),
                    'active' => request()->routeIs('lms.teaching.*') || ($onLms && ! request()->routeIs('lms.learning.*') && $isTeacherUser),
                    'can' => 'lms.mengajar',
                ],
                [
                    'label' => 'Ruang Belajar',
                    'icon' => 'book-open',
                    'url' => route('lms.learning.index'),
                    'active' => request()->routeIs('lms.learning.*') || ($onLms && ! request()->routeIs('lms.teaching.*') && ! $isTeacherUser),
                    'can' => 'lms.belajar',
                ],
                [
                    'label' => 'Kelola Ujian',
                    'icon' => 'clipboard-list',
                    'url' => route('cbt.admin.exams.index'),
                    'active' => request()->routeIs('cbt.admin.*'),
                    'can' => 'cbt.kelola',
                ],
                [
                    'label' => 'Ujian Saya',
                    'icon' => 'clipboard-check',
                    'url' => route('cbt.exams.index'),
                    'active' => request()->routeIs('cbt.exams.*'),
                    'can' => 'cbt.ikut',
                ],
            ],
        ],
    ];

    $menuGroups = collect($menuGroups)
        ->map(function ($group) use ($currentUser) {
            $group['items'] = array_values(array_filter(
                $group['items'],
                fn ($item) => (empty($item['can']) || $currentUser?->can($item['can']))
                    && (empty($item['roles']) || $currentUser?->hasAnyRole($item['roles']))
            ));

            return $group;
        })
        ->filter(fn ($group) => ! empty($group['items']))
        ->values()
        ->all();

    $roleLabel = match ($currentUser?->getRoleNames()->first()) {
        'superadmin' => 'Super Admin',
        'admin' => 'Administrator',
        'teacher' => 'Guru',
        'student' => 'Siswa',
        default => 'Pengguna',
    };
    $userName = $currentUser?->name ?? 'Pengguna';
    $userInitials = strtoupper(mb_substr($userName, 0, 2));
@endphp

<div id="sidebar-backdrop"
     onclick="window.closeMobileSidebar()"
     class="fixed inset-0 bg-slate-950/50 z-40 hidden md:hidden"></div>

<aside id="main-sidebar"
       {{ $attributes->merge(['class' => 'w-64 bg-surface border-r border-line flex flex-col h-screen shrink-0 font-sans select-none transition-all duration-300 ease-in-out fixed md:sticky md:top-0 inset-y-0 left-0 z-50 -translate-x-full md:translate-x-0']) }}>

    <div id="sidebar-header" class="h-16 flex items-center justify-between px-4 border-b border-line">
        <a href="{{ route('dashboard.index') }}" class="flex items-center gap-3 min-w-0" title="SIAKAD SMK">
            <div class="w-9 h-9 rounded-lg bg-primary flex items-center justify-center text-white shadow-sm shrink-0">
                <x-lucide-graduation-cap class="w-5 h-5" />
            </div>
            <div class="flex flex-col sidebar-text">
                <span class="text-[15px] font-semibold tracking-tight text-fg leading-none">SIAKAD</span>
                <span class="text-[11px] text-fg-muted leading-tight mt-1">Sistem Informasi Akademik</span>
            </div>
        </a>

        <button type="button"
                onclick="window.closeMobileSidebar()"
                title="Tutup menu"
                class="p-1.5 rounded-lg text-fg-muted hover:text-fg hover:bg-surface-muted md:hidden flex items-center justify-center">
            <x-lucide-chevron-left class="w-5 h-5" />
        </button>
    </div>

    <nav class="flex-1 overflow-y-auto px-3 py-5 space-y-6">
        @foreach ($menuGroups as $group)
            <div>
                <p class="sidebar-text px-3 mb-2 text-[11px] font-semibold tracking-wider uppercase text-fg-muted">
                    {{ $group['group'] }}
                </p>
                <div class="sidebar-divider hidden my-2 mx-1 border-t border-line"></div>

                <ul class="space-y-0.5">
                    @foreach ($group['items'] as $item)
                        @php $isActive = $item['active'] ?? false; @endphp
                        <li>
                            <a href="{{ $item['url'] }}"
                               title="{{ $item['label'] }}"
                               @if ($isActive) aria-current="page" @endif
                               class="sidebar-nav-item group relative flex items-center justify-between px-3 py-2 rounded-lg text-sm font-medium transition-colors {{ $isActive
                                   ? 'bg-primary/10 text-primary dark:text-primary-light before:absolute before:left-0 before:top-1/2 before:-translate-y-1/2 before:h-5 before:w-0.5 before:rounded-full before:bg-primary'
                                   : 'text-fg-soft hover:bg-surface-muted hover:text-fg' }}">
                                <div class="flex items-center gap-3 min-w-0">
                                    <x-dynamic-component :component="'lucide-' . $item['icon']"
                                        class="w-[18px] h-[18px] shrink-0 {{ $isActive ? '' : 'text-fg-muted group-hover:text-fg' }}" />
                                    <span class="sidebar-text truncate">{{ $item['label'] }}</span>
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    <div class="p-3 border-t border-line">
        <div id="sidebar-profile-card" class="flex items-center justify-between p-2 rounded-lg border border-line bg-surface-muted/50">
            <div class="flex items-center gap-2.5 min-w-0" title="{{ $userName }} ({{ $roleLabel }})">
                <div class="w-9 h-9 rounded-full bg-primary/10 text-primary dark:text-primary-light font-semibold flex items-center justify-center text-xs shrink-0">
                    {{ $userInitials }}
                </div>
                <div class="sidebar-text min-w-0 flex-1">
                    <p class="text-xs font-semibold text-fg truncate leading-tight">{{ $userName }}</p>
                    <p class="text-[11px] text-fg-muted truncate leading-tight mt-0.5">{{ $roleLabel }}</p>
                </div>
            </div>

            <form method="POST" action="{{ route('logout.post') }}" class="sidebar-text m-0">
                @csrf
                <button type="submit"
                        title="Keluar"
                        class="p-2 text-fg-muted hover:text-red-600 dark:hover:text-red-400 hover:bg-red-500/10 rounded-lg transition-colors cursor-pointer">
                    <x-lucide-log-out class="w-4 h-4" />
                </button>
            </form>
        </div>
    </div>
</aside>

<script>
    (function () {
        const sidebar = document.getElementById('main-sidebar');
        const backdrop = document.getElementById('sidebar-backdrop');
        const header = document.getElementById('sidebar-header');
        const profileCard = document.getElementById('sidebar-profile-card');

        function setSidebarCollapsedState(isCollapsed) {
            if (!sidebar) return;

            if (isCollapsed) {
                sidebar.classList.remove('w-64');
                sidebar.classList.add('w-20');
                sidebar.setAttribute('data-collapsed', 'true');

                sidebar.querySelectorAll('.sidebar-text').forEach(el => el.classList.add('hidden'));

                sidebar.querySelectorAll('.sidebar-nav-item').forEach(el => {
                    el.classList.add('justify-center', 'px-0');
                    el.classList.remove('justify-between', 'px-3');
                });

                sidebar.querySelectorAll('.sidebar-divider').forEach(el => el.classList.remove('hidden'));

                if (header) {
                    header.classList.add('justify-center', 'px-2');
                    header.classList.remove('justify-between', 'px-4');
                }

                if (profileCard) {
                    profileCard.classList.add('justify-center', 'p-1.5');
                    profileCard.classList.remove('justify-between', 'p-2');
                }

                localStorage.setItem('sidebar-collapsed', 'true');
            } else {
                sidebar.classList.remove('w-20');
                sidebar.classList.add('w-64');
                sidebar.setAttribute('data-collapsed', 'false');

                sidebar.querySelectorAll('.sidebar-text').forEach(el => el.classList.remove('hidden'));

                sidebar.querySelectorAll('.sidebar-nav-item').forEach(el => {
                    el.classList.remove('justify-center', 'px-0');
                    el.classList.add('justify-between', 'px-3');
                });

                sidebar.querySelectorAll('.sidebar-divider').forEach(el => el.classList.add('hidden'));

                if (header) {
                    header.classList.remove('justify-center', 'px-2');
                    header.classList.add('justify-between', 'px-4');
                }

                if (profileCard) {
                    profileCard.classList.remove('justify-center', 'p-1.5');
                    profileCard.classList.add('justify-between', 'p-2');
                }

                localStorage.setItem('sidebar-collapsed', 'false');
            }
        }

        window.toggleSidebar = function () {
            if (window.innerWidth < 768) {
                const isOpen = !sidebar.classList.contains('-translate-x-full');
                if (isOpen) {
                    window.closeMobileSidebar();
                } else {
                    window.openMobileSidebar();
                }
            } else {
                const isCollapsed = sidebar.getAttribute('data-collapsed') === 'true';
                setSidebarCollapsedState(!isCollapsed);
            }
        };

        window.openMobileSidebar = function () {
            if (!sidebar) return;
            sidebar.classList.remove('-translate-x-full');
            if (backdrop) backdrop.classList.remove('hidden');
        };

        window.closeMobileSidebar = function () {
            if (!sidebar) return;
            sidebar.classList.add('-translate-x-full');
            if (backdrop) backdrop.classList.add('hidden');
        };

        const storedCollapsed = localStorage.getItem('sidebar-collapsed') === 'true';
        if (window.innerWidth >= 768 && storedCollapsed) {
            setSidebarCollapsedState(true);
        }
    })();
</script>