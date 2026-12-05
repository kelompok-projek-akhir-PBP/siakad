@props([
    'title' => '',
    'heading' => '',
    'subheading' => null,
])

@php
    $photo = file_exists(public_path('assets/login_banner.jpg')) ? asset('assets/login_banner.jpg') : null;
@endphp

<x-layout.app :title="$title">
    <div class="min-h-screen bg-canvas lg:grid lg:grid-cols-5">

        <aside class="relative hidden lg:flex lg:col-span-2 flex-col justify-between overflow-hidden bg-secondary p-10 text-white">
            @if ($photo)
                <img src="{{ $photo }}" alt="" class="absolute inset-0 h-full w-full object-cover">
                <div class="absolute inset-0 bg-secondary/85"></div>
            @endif

            <div class="relative flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-white text-secondary">
                    <x-lucide-graduation-cap class="h-5 w-5" />
                </span>
                <div class="flex flex-col sidebar-text">
                    <span class="text-[15px] font-semibold tracking-tight text-fg leading-none">SIAKAD</span>
                    <span class="text-[11px] text-fg-muted leading-tight mt-1">Sistem Informasi Akademik</span>
                </div>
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

            <p class="relative text-xs text-white/60">&copy; {{ date('Y') }} SIAKAD SMK</p>
        </aside>

        <main class="flex min-h-screen items-center justify-center p-6 sm:p-10 lg:col-span-3 lg:min-h-0">
            <div class="w-full max-w-sm">
                <div class="mb-8 flex items-center gap-3 lg:hidden">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary text-white">
                        <x-lucide-graduation-cap class="h-5 w-5" />
                    </span>
                    <span class="text-sm font-semibold text-fg">SIAKAD SMK</span>
                </div>

                <h1 class="text-2xl font-semibold tracking-tight text-fg">{{ $heading }}</h1>
                @if ($subheading)
                    <p class="mt-1.5 text-sm text-fg-muted">{{ $subheading }}</p>
                @endif

                <div class="mt-8">
                    {{ $slot }}
                </div>
            </div>
        </main>
    </div>
</x-layout.app>