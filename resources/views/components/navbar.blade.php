@php
    $segments = request()->segments();
    $dashboardUrl = Route::has('dashboard.index') ? route('dashboard.index') : url('/dashboard');

    $breadcrumbs = [];

    if (empty($segments) || (count($segments) === 1 && $segments[0] === 'dashboard')) {
        $breadcrumbs[] = [
            'label' => 'Dashboard',
            'url' => null,
        ];
    } else {
        $breadcrumbs[] = [
            'label' => 'Dashboard',
            'url' => $dashboardUrl,
        ];

        $customLabels = [
            'create' => 'Tambah Data',
            'edit' => 'Edit Data',
            'show' => 'Detail',
        ];

        $accumulated = '';
        foreach ($segments as $index => $segment) {
            if ($segment === 'dashboard') {
                continue;
            }

            $accumulated .= '/' . $segment;
            $isLast = ($index === array_key_last($segments));

            if (is_numeric($segment)) {
                $label = 'id#' . $segment;
            } else {
                $key = strtolower($segment);
                $label = $customLabels[$key] ?? ucwords(str_replace(['-', '_'], ' ', $segment));
            }

            $breadcrumbs[] = [
                'label' => $label,
                'url' => $isLast ? null : url($accumulated),
            ];
        }
    }

@endphp

<header {{ $attributes->merge(['class' => 'h-16 bg-white dark:bg-gray-900 border-b border-gray-200/80 dark:border-gray-800 px-4 sm:px-6 flex items-center justify-between shrink-0 select-none transition-colors duration-200 z-30 sticky top-0']) }}>
    <div class="flex items-center gap-2 sm:gap-3 min-w-0">
        <button type="button"
                id="navbar-sidebar-toggle"
                onclick="window.toggleSidebar()"
                title="Ciutkan / Rentangkan Sidebar"
                class="p-2 -ml-1.5 rounded-xl text-gray-500 dark:text-gray-400 hover:text-primary dark:hover:text-primary hover:bg-slate-100 dark:hover:bg-gray-800 transition-colors cursor-pointer focus:outline-none shrink-0">
            <x-lucide-panel-left class="w-5 h-5" />
        </button>

        <nav class="flex items-center min-w-0" aria-label="Breadcrumb">
            <ol class="flex items-center gap-1.5 sm:gap-2 text-xs sm:text-sm">
                @foreach ($breadcrumbs as $crumb)
                    @php
                        $isLast = $loop->last;
                    @endphp

                    <li class="inline-flex items-center gap-1.5 sm:gap-2 min-w-0">
                        @if (!$loop->first)
                            <x-lucide-chevron-right class="w-3.5 h-3.5 text-gray-400 dark:text-gray-600 shrink-0" />
                        @endif

                        @if ($isLast || empty($crumb['url']))
                            <span class="font-semibold text-gray-800 dark:text-gray-100 truncate max-w-40 sm:max-w-xs" aria-current="page">
                                {{ $crumb['label'] }}
                            </span>
                        @else
                            <a href="{{ $crumb['url'] }}" class="inline-flex items-center gap-1.5 text-gray-500 dark:text-gray-400 hover:text-primary dark:hover:text-primary transition-colors font-medium truncate max-w-30 sm:max-w-none">
                                <span class="truncate">{{ $crumb['label'] }}</span>
                            </a>
                        @endif
                    </li>
                @endforeach
            </ol>
        </nav>
    </div>

    <div class="flex items-center gap-1.5 sm:gap-2.5">
        <x-notification-bell />

        <button type="button"
                id="theme-toggle"
                aria-label="Toggle Light and Dark Mode"
                title="Ganti Tema (Light/Dark)"
                class="p-2 rounded-xl text-gray-500 dark:text-gray-400 hover:text-primary dark:hover:text-primary hover:bg-slate-100 dark:hover:bg-gray-800 transition-colors cursor-pointer focus:outline-none">
            <x-lucide-sun class="w-5 h-5 hidden dark:block text-gray-400 hover:text-primary transition-transform duration-200 hover:rotate-45" />

            <x-lucide-moon class="w-5 h-5 block dark:hidden text-gray-600 hover:text-primary transition-transform duration-200 hover:-rotate-12" />
        </button>
    </div>
</header>

<script>
    (function () {
        const notifWrapper = document.getElementById('notification-wrapper');
        const notifButton = document.getElementById('notification-button');
        const notifMenu = document.getElementById('notification-menu');
        const notifDot = document.getElementById('notification-dot');
        const notifBadge = document.getElementById('notification-count-badge');
        const markAllReadBtn = document.getElementById('mark-all-read-btn');

        if (notifButton && notifMenu) {
            notifButton.addEventListener('click', function (e) {
                e.stopPropagation();
                const isHidden = notifMenu.classList.contains('hidden');
                if (isHidden) {
                    notifMenu.classList.remove('hidden');
                    notifButton.setAttribute('aria-expanded', 'true');
                } else {
                    notifMenu.classList.add('hidden');
                    notifButton.setAttribute('aria-expanded', 'false');
                }
            });

            document.addEventListener('click', function (e) {
                if (notifWrapper && !notifWrapper.contains(e.target)) {
                    notifMenu.classList.add('hidden');
                    notifButton.setAttribute('aria-expanded', 'false');
                }
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && !notifMenu.classList.contains('hidden')) {
                    notifMenu.classList.add('hidden');
                    notifButton.setAttribute('aria-expanded', 'false');
                }
            });

            if (markAllReadBtn) {
                markAllReadBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    document.querySelectorAll('.unread-indicator').forEach(el => el.remove());
                    if (notifDot) notifDot.remove();
                    if (notifBadge) {
                        notifBadge.textContent = '0 Baru';
                        notifBadge.classList.replace('text-primary', 'text-gray-400');
                        notifBadge.classList.replace('bg-primary/10', 'bg-gray-100');
                    }
                });
            }
        }

        const themeToggle = document.getElementById('theme-toggle');

        function updateTheme(isDark) {
            if (isDark) {
                document.documentElement.classList.add('dark');
                localStorage.setItem('theme', 'dark');
            } else {
                document.documentElement.classList.remove('dark');
                localStorage.setItem('theme', 'light');
            }
        }

        if (themeToggle) {
            themeToggle.addEventListener('click', function () {
                const isDark = document.documentElement.classList.contains('dark');
                updateTheme(!isDark);
            });
        }
    })();
</script>
