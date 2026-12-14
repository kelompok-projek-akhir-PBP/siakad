@props([
    'title' => '',
    'heading' => '',
    'subheading' => null,
])

@php
    $photo = file_exists(public_path('assets/login_banner.jpg')) ? asset('assets/login_banner.jpg') : null;
@endphp

<x-layout.app :title="$title">
    <div class="min-h-screen lg:grid lg:grid-cols-5">

        {{-- Panel kiri: hanya tampil di layar lebar --}}
        <aside class="relative hidden lg:flex lg:col-span-2 flex-col justify-between overflow-hidden bg-secondary p-10 text-white">
            @if ($photo)
                <img src="{{ $photo }}" alt="" class="absolute inset-0 h-full w-full object-cover">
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

            <p class="relative text-xs text-white/60">&copy; {{ date('Y') }} SIAKAD SMK</p>
        </aside>

        <main class="relative flex min-h-screen items-center justify-center overflow-hidden bg-secondary p-5 sm:p-10 lg:col-span-3 lg:min-h-0 lg:bg-canvas">
            @if ($photo)
                <img src="{{ $photo }}" alt="" class="absolute inset-0 h-full w-full object-cover lg:hidden">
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
            </div>
        </main>
    </div>
</x-layout.app>