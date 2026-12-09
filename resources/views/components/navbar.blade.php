@php
    $segments = request()->segments();

    $labels = [
        'dashboard' => 'Dashboard', 'notifikasi' => 'Notifikasi', 'roles' => 'Role',
        'academic-years' => 'Tahun Ajaran', 'semesters' => 'Semester', 'majors' => 'Jurusan', 'subjects' => 'Mata Pelajaran',
        'lms' => 'Pembelajaran', 'mengajar' => 'Ruang Mengajar', 'belajar' => 'Ruang Belajar',
        'rooms' => 'Ruang', 'materials' => 'Materi', 'tasks' => 'Tugas', 'submissions' => 'Rekap', 'work' => 'Mengerjakan',
        'cbt' => 'CBT', 'exams' => 'Ujian', 'ujian' => 'Ujian', 'questions' => 'Soal', 'hasil' => 'Hasil',
        'create' => 'Tambah', 'edit' => 'Edit', 'show' => 'Detail',
    ];
    $hiddenSegments = ['admin'];

    // Hanya jadikan tautan jika path-nya memang route GET yang ada.
    $routes = app('router')->getRoutes();
    $linkable = function (string $path) use ($routes) {
        try {
            $routes->match(\Illuminate\Http\Request::create($path, 'GET'));

            return true;
        } catch (\Throwable $e) {
            return false;
        }
    };

    $crumbs = [['label' => 'Dashboard', 'path' => '/dashboard']];
    $path = '';
    foreach ($segments as $segment) {
        $path .= '/'.$segment;
        if ($segment === 'dashboard' || in_array($segment, $hiddenSegments, true)) {
            continue;
        }
        $crumbs[] = [
            'label' => is_numeric($segment)
                ? '#'.$segment
                : ($labels[strtolower($segment)] ?? ucwords(str_replace(['-', '_'], ' ', $segment))),
            'path' => $path,
        ];
    }
    $lastIndex = array_key_last($crumbs);
@endphp

<header {{ $attributes->merge(['class' => 'h-16 bg-surface border-b border-line px-4 sm:px-6 flex items-center justify-between shrink-0 select-none z-30 sticky top-0']) }}>
    <div class="flex items-center gap-2 sm:gap-3 min-w-0">
        <button type="button" id="navbar-sidebar-toggle" onclick="window.toggleSidebar()" title="Perkecil atau perbesar menu" class="p-2 -ml-1.5 rounded-lg text-fg-muted hover:text-fg hover:bg-surface-muted transition-colors cursor-pointer focus:outline-none shrink-0">
            <x-lucide-panel-left class="w-5 h-5" />
        </button>

        <nav class="flex items-center min-w-0">
            <ol class="flex items-center gap-1.5 text-sm min-w-0">
                @foreach ($crumbs as $i => $crumb)
                    @php
                        $isLast = $i === $lastIndex;
                        $href = (! $isLast && $linkable($crumb['path'])) ? url($crumb['path']) : null;
                    @endphp
                    <li class="{{ $isLast ? 'inline-flex' : 'hidden sm:inline-flex' }} items-center gap-1.5 min-w-0">
                        @if ($i > 0)
                            <x-lucide-chevron-right class="w-3.5 h-3.5 text-fg-muted shrink-0 hidden sm:block" />
                        @endif

                        @if ($isLast)
                            <span class="font-semibold text-fg truncate max-w-48 sm:max-w-xs" aria-current="page">{{ $crumb['label'] }}</span>
                        @elseif ($href)
                            <a href="{{ $href }}" class="text-fg-muted hover:text-primary font-medium transition-colors truncate">{{ $crumb['label'] }}</a>
                        @else
                            <span class="text-fg-muted font-medium truncate">{{ $crumb['label'] }}</span>
                        @endif
                    </li>
                @endforeach
            </ol>
        </nav>
    </div>

    <div class="flex items-center gap-1 sm:gap-1.5">
        <x-notification-bell />

        <button type="button" id="theme-toggle" title="Ganti tampilan" class="p-2 rounded-lg text-fg-muted hover:text-fg hover:bg-surface-muted transition-colors cursor-pointer focus:outline-none">
            <x-lucide-sun class="w-5 h-5 hidden dark:block" />
            <x-lucide-moon class="w-5 h-5 block dark:hidden" />
        </button>
    </div>
</header>

<script>
    (function () {
        const notifWrapper = document.getElementById('notification-wrapper');
        const notifButton = document.getElementById('notification-button');
        const notifMenu = document.getElementById('notification-menu');

        if (notifButton && notifMenu) {
            const close = () => {
                notifMenu.classList.add('hidden');
                notifButton.setAttribute('aria-expanded', 'false');
            };

            notifButton.addEventListener('click', function (e) {
                e.stopPropagation();
                const willOpen = notifMenu.classList.contains('hidden');
                notifMenu.classList.toggle('hidden', !willOpen);
                notifButton.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            });

            document.addEventListener('click', function (e) {
                if (notifWrapper && !notifWrapper.contains(e.target)) close();
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') close();
            });
        }

        const themeToggle = document.getElementById('theme-toggle');
        if (themeToggle) {
            themeToggle.addEventListener('click', function () {
                const toDark = !document.documentElement.classList.contains('dark');
                document.documentElement.classList.toggle('dark', toDark);
                localStorage.setItem('theme', toDark ? 'dark' : 'light');
            });
        }
    })();
</script>