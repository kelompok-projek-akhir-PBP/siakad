@props([
    'title' => null,
    'subtitle' => null,
    'header' => null,
    'footer' => null,
    'hover' => false,
    'flush' => false,
])

@php
    $hoverClass = $hover ? 'transition-all duration-200 hover:-translate-y-0.5 hover:border-primary/40 hover:shadow-md' : '';
@endphp

<div {{ $attributes->merge(['class' => "bg-surface border border-line rounded-xl shadow-xs overflow-hidden {$hoverClass}"]) }}>
    @if ($header || $title)
        <div class="px-5 py-4 border-b border-line flex items-center justify-between gap-3">
            @if ($header)
                {{ $header }}
            @else
                <div class="min-w-0">
                    <h3 class="text-[15px] font-semibold tracking-tight text-fg leading-tight">{{ $title }}</h3>
                    @if ($subtitle)
                        <p class="text-xs text-fg-muted mt-1">{{ $subtitle }}</p>
                    @endif
                </div>
            @endif
        </div>
    @endif

    <div class="{{ $flush ? '' : 'p-5' }}">
        {{ $slot }}
    </div>

    @if ($footer)
        <div class="px-5 py-3.5 bg-surface-muted/60 border-t border-line text-sm text-fg-soft">
            {{ $footer }}
        </div>
    @endif
</div>