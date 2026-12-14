@props([
    'title' => '',
    'heading' => '',
    'subheading' => null,
])

@php
    $backgrounds = [
        [
            'image' => asset('assets/login.jpg'),
            'credit' => 'Foto oleh William Corbett dari Unsplash',
            'url' => 'https://unsplash.com/photos/glass-doors-looking-onto-sunlit-street-QZzs9A5uOqA',
        ],
        [
            'image' => asset('assets/login2.jpg'),
            'credit' => 'Foto dari Pixabay',
            'url' => 'https://pixabay.com/photos/gallaudet-university-schools-1607734/',
        ],
    ];
    $nextIndex = (session('welcome_bg_index', -1) + 1) % count($backgrounds);
    session(['welcome_bg_index' => $nextIndex]);

    $selectedBg = $backgrounds[$nextIndex];
@endphp

<x-layout.app :title="$title">
    <div class="min-h-screen lg:grid lg:grid-cols-5">

        {{-- Panel kiri: hanya tampil di layar lebar --}}
        <aside class="relative hidden lg:flex lg:col-span-2 flex-col justify-between overflow-hidden bg-secondary p-10 text-white">
            @if ($selectedBg)
                <img src="{{ $selectedBg['image'] }}" alt="" class="absolute inset-0 h-full w-full object-cover">
                <div class="absolute inset-0 bg-secondary/85"></div>
            @endif

            <div class="relative flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-white text-secondary">
                    <x-lucide-graduation-cap class="h-5 w-5" />
                </span>
                <span class="text-sm font-semibold">SIAKAD SMK</span>
            </div>

            <div class="relative max-w-sm">
                <p class="text-3xl font-semibold leading-snug">Portal Akademik</p>
                <p class="mt-3 leading-relaxed text-white/85">
                    Tempat siswa dan guru membuka materi, mengerjakan tugas dan ujian, serta melihat nilai.
                </p>
                <p class="mt-6 text-sm text-white/70">
                    Belum punya akun atau lupa password? Tanya admin sekolah.
                </p>
            </div>

            <div class="flex items-center justify-between gap-3">
                <p class="relative text-xs text-white/60">&copy; {{ date('Y') }} SIAKAD SMK</p>
    
                <div class="relative z-10 flex justify-end">
                @if (!empty($selectedBg['credit']))
                    <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-medium bg-white/80 dark:bg-gray-900/80 text-gray-600 dark:text-gray-300 border border-gray-200/70 dark:border-gray-800/70 backdrop-blur-md shadow-2xs">
                        <x-lucide-camera class="w-3.5 h-3.5 text-primary shrink-0" />
                        @if (!empty($selectedBg['url']))
                            <a href="{{ $selectedBg['url'] }}" target="_blank" rel="noopener noreferrer" class="hover:text-primary hover:underline transition-colors">
                                {{ $selectedBg['credit'] }}
                            </a>
                        @else
                            <span>{{ $selectedBg['credit'] }}</span>
                        @endif
                    </div>
                @endif
            </div>
        </div>
        </aside>

        <main class="relative flex min-h-screen items-center justify-center overflow-hidden bg-secondary p-5 sm:p-10 lg:col-span-3 lg:min-h-0 lg:bg-canvas">
            @if ($selectedBg)
                <img src="{{ $selectedBg['image'] }}" alt="" class="absolute inset-0 h-full w-full object-cover lg:hidden">
                <div class="absolute inset-0 bg-secondary/75 lg:hidden"></div>
            @endif

            <div class="relative w-full max-w-sm">
                <div class="mb-6 flex items-center gap-3 text-white lg:hidden">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-white text-secondary">
                        <x-lucide-graduation-cap class="h-5 w-5" />
                    </span>
                    <span class="text-sm font-semibold">SIAKAD SMK</span>
                </div>

                <div class="rounded-xl border border-line bg-surface p-6 shadow-lg sm:p-8 lg:rounded-none lg:border-0 lg:bg-transparent lg:p-0 lg:shadow-none">
                    <h1 class="text-2xl font-semibold tracking-tight text-fg">{{ $heading }}</h1>
                    @if ($subheading)
                        <p class="mt-1.5 text-sm text-fg-muted">{{ $subheading }}</p>
                    @endif

                    <div class="mt-6 lg:mt-8">
                        {{ $slot }}
                    </div>
                </div>

                <div class="relative z-10 mt-6 flex justify-center lg:hidden">
                    @if (!empty($selectedBg['credit']))
                        <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-medium bg-white/80 dark:bg-gray-900/80 text-gray-600 dark:text-gray-300 border border-gray-200/70 dark:border-gray-800/70 backdrop-blur-md shadow-2xs">
                            <x-lucide-camera class="w-3.5 h-3.5 text-primary shrink-0" />
                            @if (!empty($selectedBg['url']))
                                <a href="{{ $selectedBg['url'] }}" target="_blank" rel="noopener noreferrer" class="hover:text-primary hover:underline transition-colors">
                                    {{ $selectedBg['credit'] }}
                                </a>
                            @else
                                <span>{{ $selectedBg['credit'] }}</span>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </main>
    </div>
</x-layout.app>