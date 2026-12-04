<x-layout.app title="Reset Password">

    <div class="flex flex-col md:flex-row min-h-screen md:h-screen md:overflow-hidden bg-slate-100 dark:bg-gray-950">

        <div class="hidden md:block md:w-1/2 lg:w-5/12 relative">
            <img src="{{ asset('assets/login_banner.jpg') }}" alt="Login Banner" class="w-full h-full object-cover">
            <div class="absolute inset-0 bg-slate-900/55"></div>

            <div class="absolute top-6 left-6 flex items-center gap-3 text-white">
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

        <div class="w-full md:w-1/2 lg:w-7/12 min-h-screen flex items-center justify-center p-6 sm:p-10">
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

    </div>

</x-layout.app>