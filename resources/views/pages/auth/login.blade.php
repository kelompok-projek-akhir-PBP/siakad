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
    
<x-layout.app title="Login SIAKAD">
    <div class="relative min-h-screen flex flex-col justify-between p-6 lg:p-8 bg-cover bg-center bg-no-repeat bg-fixed" style="background-image: url('{{ $selectedBg['image'] }}');">

        <div class="fixed inset-0 bg-white/75 dark:bg-[#0a0a0a]/80 pointer-events-none"></div>

        <div class="hidden md:block md:w-1/2 lg:w-5/12 relative">
            <div class="absolute inset-0 bg-slate-900/55"></div>

            <div class="absolute top-2 left-2 flex items-center gap-3 text-white">
                <div class="w-10 h-10 rounded-xl bg-white/15 backdrop-blur-sm border border-white/20 flex items-center justify-center">
                    <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />
                    </svg>
                </div>
                <div>
                    <p class="text-lg font-bold tracking-tight leading-none">{{ config('app.name', 'SIAKAD') }}</p>
                    <p class="text-xs text-white/80 mt-0.5">Sistem Informasi Akademik</p>
                </div>
            </div>
        </div>

        <div class="relative z-10 flex-1 flex items-center justify-center py-8">
            <div class="w-full max-w-md">
                <x-ui.card title="Login SIAKAD" subtitle="Silakan masuk menggunakan akun akademik Anda">
                    <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
                        @csrf

                        <div>
                            <x-ui.input
                                name="email"
                                label="Email"
                                type="email"
                                placeholder="example@gmail.com"
                                required
                                value="{{ old('email') }}"
                            />
                        </div>

                        <div>
                            <x-ui.input
                                name="password"
                                label="Password"
                                type="password"
                                placeholder="********"
                                min="3"
                                required
                            />
                        </div>

                        <div class="flex items-center justify-between text-sm pt-1">
                            <label for="remember" class="inline-flex items-center gap-2 text-gray-600 dark:text-gray-300 cursor-pointer select-none">
                                <input type="checkbox" name="remember" id="remember" class="rounded border-gray-300 text-primary focus:ring-primary">
                                <span>Ingat saya</span>
                            </label>

                            <a href="{{ route('password.request') }}" class="text-primary hover:underline font-medium">
                                Lupa Password?
                            </a>
                        </div>

                        <div class="pt-2">
                            <x-ui.button variant="primary" type="submit" class="w-full">
                                Login
                            </x-ui.button>
                        </div>
                    </form>

                    <div class="relative my-5">
                        <div class="absolute inset-0 flex items-center">
                            <div class="w-full border-t border-gray-200 dark:border-gray-800"></div>
                        </div>
                        <div class="relative flex justify-center text-xs uppercase">
                            <span class="bg-white dark:bg-gray-900 px-3 text-gray-400">atau</span>
                        </div>
                    </div>

                    <x-ui.button variant="outline-secondary" href="{{ route('login.google') }}" class="w-full">
                        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
                            <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24Z"/>
                            <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14Z"/>
                            <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96Z"/>
                        </svg>
                        <span>Login dengan Google</span>
                    </x-ui.button>
                </x-ui.card>
            </div>
        </div>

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

</x-layout.app>
