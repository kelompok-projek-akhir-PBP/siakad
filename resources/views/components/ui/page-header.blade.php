@props(['title', 'subtitle' => null, 'back' => null, 'backLabel' => 'Kembali'])

<header {{ $attributes->merge(['class' => 'mb-6']) }}>
    @if ($back)
        <a href="{{ $back }}" class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline dark:text-primary-light">
            <x-lucide-arrow-left class="h-3.5 w-3.5" /> {{ $backLabel }}
        </a>
    @endif

    <div class="{{ $back ? 'mt-3 ' : '' }}flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <h1 class="text-xl font-semibold tracking-tight text-fg">{{ $title }}</h1>
            @if ($subtitle)
                <p class="mt-1 text-sm text-fg-muted">{{ $subtitle }}</p>
            @endif
        </div>

        @isset($actions)
            <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
        @endisset
    </div>
</header>