@props([
    'code',
    'title',
    'message',
    'icon' => 'compass',
    'tone' => 'primary',
    'retry' => false,
])

@php
    [$iconClass, $codeClass] = match ($tone) {
        'danger'  => ['bg-red-500/10 text-red-600 dark:text-red-400', 'text-red-500/10'],
        'warning' => ['bg-amber-500/10 text-amber-600 dark:text-amber-400', 'text-amber-500/10'],
        default   => ['bg-primary/10 text-primary dark:text-primary-light', 'text-primary/10'],
    };
@endphp

<x-layout.app>
    <div class="relative flex min-h-screen items-center justify-center overflow-hidden bg-canvas px-5 py-10 font-sans">

        <div aria-hidden="true" class="pointer-events-none absolute inset-0 flex select-none items-center justify-center">
            <span class="text-[min(45vw,24rem)] font-bold leading-none tracking-tighter {{ $codeClass }}">{{ $code }}</span>
        </div>

        <div class="relative w-full max-w-md">
            <a href="{{ url('/') }}" class="mb-6 flex items-center justify-center gap-3" title="SIAKAD">
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary text-white shadow-sm">
                    <x-lucide-graduation-cap class="h-5 w-5" />
                </span>
                <span class="text-[15px] font-semibold tracking-tight text-fg">SIAKAD</span>
            </a>

            <div class="rounded-2xl border border-line bg-surface/90 p-8 text-center shadow-lg backdrop-blur">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full {{ $iconClass }}">
                    <x-dynamic-component :component="'lucide-'.$icon" class="h-7 w-7" />
                </span>

                <p class="mt-5 text-xs font-semibold uppercase tracking-wider text-fg-muted">Error {{ $code }}</p>
                <h1 class="mt-1 text-xl font-semibold tracking-tight text-fg">{{ $title }}</h1>
                <p class="mt-2 text-sm leading-relaxed text-fg-soft">{{ $message }}</p>

                <div class="mt-7 flex flex-col-reverse gap-2 sm:flex-row sm:justify-center">
                    @if ($retry)
                        <x-ui.button variant="outline" onclick="location.reload()">Muat ulang</x-ui.button>
                    @else
                        <x-ui.button variant="outline" onclick="if (history.length > 1) history.back(); else location.href='{{ url('/') }}'">Kembali</x-ui.button>
                    @endif
                    <x-ui.button :href="url('/')">Ke beranda</x-ui.button>
                </div>
            </div>

            <p class="mt-6 text-center text-xs text-fg-muted">&copy; {{ date('Y') }} SIAKAD SMK</p>
        </div>
    </div>
</x-layout.app>