@php
    $currentUser = auth()->user();
    $onLms = request()->routeIs('lms.*');
    $isTeacherUser = $currentUser?->hasRole('teacher') ?? false;

    $menuGroups = [
        [
            'group' => 'Utama',
            'items' => [
                ['label' => 'Dashboard', 'icon' => 'layout-dashboard', 'url' => route('dashboard.index'), 'active' => request()->routeIs('dashboard.*'), 'can' => 'dashboard.view'],
            ],
        ],
        [
            'group' => 'Master Data',
            'items' => [
                ['label' => 'Tahun Ajaran', 'icon' => 'calendar', 'url' => route('academic-years.index'), 'active' => request()->routeIs('academic-years.*'), 'can' => 'master-data.academic-year.view'],
                ['label' => 'Semester', 'icon' => 'calendar-days', 'url' => route('semesters.index'), 'active' => request()->routeIs('semesters.*'), 'can' => 'master-data.semester.view'],
                ['label' => 'Mata Pelajaran', 'icon' => 'book-open', 'url' => route('subjects.index'), 'active' => request()->routeIs('subjects.*'), 'can' => 'master-data.subject.view'],
                ['label' => 'Jam Pelajaran', 'icon' => 'clock', 'url' => route('period-slots.index'), 'active' => request()->routeIs('period-slots.*'), 'can' => 'master-data.period-slot.view'],
                ['label' => 'Jurusan', 'icon' => 'graduation-cap', 'url' => route('majors.index'), 'active' => request()->routeIs('majors.*'), 'can' => 'master-data.major.view'],
                ['label' => 'Siswa', 'icon' => 'users', 'url' => route('students.index'), 'active' => request()->routeIs('students.*'), 'can' => 'master-data.student.view'],
                ['label' => 'Guru', 'icon' => 'user-check', 'url' => route('teachers.index'), 'active' => request()->routeIs('teachers.*'), 'can' => 'master-data.teacher.view'],
            ],
        ],
        [
            'group' => 'Akademik',
            'items' => [
                ['label' => 'Kelas', 'icon' => 'school', 'url' => route('classrooms.index'), 'active' => request()->routeIs('classrooms.*'), 'can' => 'academic.classroom.view'],
                ['label' => 'Penugasan Mengajar', 'icon' => 'book-open', 'url' => route('teaching-assignments.index'), 'active' => request()->routeIs('teaching-assignments.*'), 'can' => 'academic.teaching-assignment.view'],
                ['label' => 'Jadwal Pelajaran', 'icon' => 'calendar-days', 'url' => route('schedules.index'), 'active' => request()->routeIs('schedules.*'), 'can' => ['academic.schedule.view', 'academic.schedule.self'], 'roles' => ['superadmin', 'admin', 'staff', 'teacher']],
                ['label' => 'Absensi', 'icon' => 'clipboard-check', 'url' => route('attendances.index'), 'active' => request()->routeIs('attendances.*'), 'can' => 'academic.attendance.view'],
                ['label' => 'Penilaian', 'icon' => 'list-checks', 'url' => route('grades.index'), 'active' => request()->routeIs('grades.*'), 'can' => 'academic.gradebook.view'],
                ['label' => 'Rapor', 'icon' => 'file-text', 'url' => route('reports.index'), 'active' => request()->routeIs('reports.*'), 'can' => ['academic.report-card.view', 'academic.report-card.self']],
                ['label' => 'Kenaikan Kelas', 'icon' => 'graduation-cap', 'url' => route('promotions.index'), 'active' => request()->routeIs('promotions.*'), 'can' => 'academic.promotion.view'],
                ['label' => 'Ruang Mengajar', 'icon' => 'graduation-cap', 'url' => route('lms.teaching.index'), 'active' => request()->routeIs('lms.teaching.*') || ($onLms && ! request()->routeIs('lms.learning.*') && $isTeacherUser), 'can' => 'lms.mengajar', 'roles' => ['teacher']],
                ['label' => 'Ruang Belajar', 'icon' => 'book-open', 'url' => route('lms.learning.index'), 'active' => request()->routeIs('lms.learning.*') || ($onLms && ! request()->routeIs('lms.teaching.*') && ! $isTeacherUser), 'can' => 'lms.belajar', 'roles' => ['student']],
                ['label' => 'Kelola Ujian', 'icon' => 'clipboard-list', 'url' => route('cbt.admin.exams.index'), 'active' => request()->routeIs('cbt.admin.*'), 'can' => 'cbt.kelola'],
                ['label' => 'Ujian Saya', 'icon' => 'clipboard-check', 'url' => route('cbt.exams.index'), 'active' => request()->routeIs('cbt.exams.*'), 'can' => 'cbt.ikut', 'roles' => ['student']],
            ],
        ],
        [
            'group' => 'Keuangan',
            'items' => [
                ['label' => 'Tarif SPP', 'icon' => 'wallet', 'url' => route('spp.rates'), 'active' => request()->routeIs('spp.rates*'), 'can' => 'finance.spp.view', 'roles' => ['admin', 'staff', 'staff-keuangan']],
                ['label' => 'Tagihan SPP', 'icon' => 'receipt', 'url' => route('spp.index'), 'active' => request()->routeIs('spp.index', 'spp.show', 'spp.assign', 'spp.store'), 'can' => 'finance.spp.view', 'roles' => ['admin', 'staff', 'staff-keuangan']],
                ['label' => 'Laporan SPP', 'icon' => 'chart-column', 'url' => route('spp.report'), 'active' => request()->routeIs('spp.report'), 'can' => 'finance.spp.view', 'roles' => ['admin', 'staff', 'staff-keuangan']],
                ['label' => 'SPP Saya', 'icon' => 'wallet', 'url' => route('spp.mine'), 'active' => request()->routeIs('spp.mine'), 'can' => 'finance.spp.self', 'roles' => ['student']],
            ],
        ],
        [
            'group' => 'Sistem',
            'items' => [
                ['label' => 'Pengguna', 'icon' => 'shield-check', 'url' => route('users.index'), 'active' => request()->routeIs('users.*'), 'can' => 'administration.user.view'],
                ['label' => 'Role', 'icon' => 'key-round', 'url' => route('roles.index'), 'active' => request()->routeIs('roles.*'), 'can' => 'administration.role.view'],
            ],
        ],
    ];

    $menuGroups = collect($menuGroups)
        ->map(function ($group) use ($currentUser) {
            $group['items'] = array_values(array_filter(
                $group['items'],
                function ($item) use ($currentUser) {
                    if (! $currentUser) {
                        return false;
                    }
                    if (! empty($item['roles']) && ! $currentUser->hasAnyRole($item['roles'])) {
                        return false;
                    }
                    if ($currentUser->hasRole('superadmin') && ($item['allow_superadmin'] ?? false)) {
                        return true;
                    }
                    if (empty($item['can'])) {
                        return true;
                    }
                    return is_array($item['can'])
                        ? $currentUser->hasAnyPermission($item['can'])
                        : $currentUser->can($item['can']);
                }
            ));

            return $group;
        })
        ->filter(fn ($group) => ! empty($group['items']))
        ->values()
        ->all();

    $roleLabel = match ($currentUser?->getRoleNames()->first()) {
        'superadmin' => 'Super Administrator',
        'admin' => 'Administrator',
        'staff' => 'Staff',
        'teacher' => 'Guru',
        'student' => 'Siswa',
        'staff-akademik' => 'Staff Akademik',
        'staff-keuangan' => 'Staff Keuangan',
        default => 'Pengguna',
    };
    $userName = $currentUser?->student?->name ?? $currentUser?->teacher?->name ?? $currentUser?->name ?? 'Pengguna';
    $userInitials = strtoupper(mb_substr($userName, 0, 2));
@endphp

<div id="sidebar-backdrop" onclick="window.closeMobileSidebar()" class="fixed inset-0 bg-slate-950/50 z-40 hidden md:hidden"></div>
<aside id="main-sidebar" {{ $attributes->merge(['class' => 'w-64 bg-surface border-r border-line flex flex-col h-dvh shrink-0 font-sans select-none transition-all duration-300 ease-in-out fixed md:sticky md:top-0 inset-y-0 left-0 z-50 -translate-x-full md:translate-x-0']) }}>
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

        <button type="button" onclick="window.closeMobileSidebar()" title="Tutup menu" class="p-1.5 rounded-lg text-fg-muted hover:text-fg hover:bg-surface-muted md:hidden flex items-center justify-center">
            <x-lucide-chevron-left class="w-5 h-5" />
        </button>
    </div>

    <nav class="flex-1 min-h-0 overflow-y-auto px-3 py-5 space-y-6">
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

    <div class="shrink-0 p-3 border-t border-line pb-[max(0.75rem,env(safe-area-inset-bottom))]">
        <div id="sidebar-profile-card" class="flex items-center justify-between p-2 rounded-lg border border-line bg-surface-muted/50">
            <a href="{{ route('profile.index') }}" class="flex min-w-0 flex-1 items-center gap-2.5" title="{{ $userName }} ({{ $roleLabel }})">
                @if ($currentUser?->avatar_url)
                    <img src="{{ $currentUser->avatar_url }}" alt="{{ $userName }}" class="h-9 w-9 shrink-0 rounded-full object-cover">
                @else
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-semibold text-primary dark:text-primary-light">
                        {{ $userInitials }}
                    </div>
                @endif
                <div class="sidebar-text min-w-0 flex-1">
                    <p class="truncate text-xs font-semibold leading-tight text-fg">{{ $userName }}</p>
                    <p class="mt-0.5 truncate text-[11px] leading-tight text-fg-muted">{{ $roleLabel }}</p>
                </div>
            </a>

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