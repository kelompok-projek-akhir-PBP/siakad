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

<x-layout.app title="Reset Password">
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
                <x-ui.card title="Reset Password" subtitle="Buat password baru untuk akun akademik Anda">
                    <form action="{{ route('password.update') }}" method="POST" class="space-y-4">
                        @csrf

                        <input type="hidden" name="token" value="{{ $token }}">

                        <div>
                            <x-ui.input
                                name="email"
                                label="Email"
                                type="email"
                                placeholder="example@gmail.com"
                                required
                                value="{{ old('email', request('email')) }}"
                            />
                        </div>

                        <div>
                            <x-ui.input
                                name="password"
                                label="Password Baru"
                                type="password"
                                placeholder="********"
                                min="3"
                                required
                            />
                        </div>

                        <div>
                            <x-ui.input
                                name="password_confirmation"
                                label="Konfirmasi Password"
                                type="password"
                                placeholder="********"
                                min="3"
                                required
                            />
                        </div>

                        <div class="pt-1">
                            <x-ui.button variant="primary" type="submit" class="w-full">
                                Reset Password
                            </x-ui.button>
                        </div>

                        <div class="text-center pt-2">
                            <a href="{{ route('login') }}" class="text-sm text-primary hover:underline font-medium">
                                Kembali ke Login
                            </a>
                        </div>
                    </form>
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