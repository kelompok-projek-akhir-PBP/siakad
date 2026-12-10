@props([
    'title' => null,
    'subtitle' => null,
    'header' => null,
    'footer' => null,
    'hover' => false,
    'flush' => false,
    'overflow' => 'hidden',
])

@php
    $hoverClass = $hover ? 'transition-colors hover:border-primary/40' : '';
    $overflowClass = $overflow === 'visible' ? 'overflow-visible' : 'overflow-hidden';
@endphp

<div {{ $attributes->merge(['class' => "{$overflowClass} rounded-xl border border-line bg-surface shadow-xs {$hoverClass}"]) }}>
    @if ($header || $title)
        <div class="flex items-center justify-between border-b border-line px-5 py-4">
            @if ($header)
                {{ $header }}
            @else
                <div>
                    <h3 class="text-[15px] font-semibold leading-tight tracking-tight text-fg">{{ $title }}</h3>
                    @if ($subtitle)
                        <p class="mt-0.5 text-xs text-fg-muted">{{ $subtitle }}</p>
                    @endif
                </div>
            @endif
        </div>
    @endif

    <div class="{{ $flush ? '' : 'p-5' }}">{{ $slot }}</div>

    @if ($footer)
        <div class="border-t border-line bg-surface-muted/60 px-5 py-3.5 text-sm text-fg-soft">{{ $footer }}</div>
    @endif
</div>