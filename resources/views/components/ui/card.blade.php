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
    $hoverClass = $hover ? 'transition-all duration-200 hover:border-primary/40 hover:shadow-md' : '';
    $overflowClass = $overflow === 'visible' ? 'overflow-visible' : 'overflow-hidden';
@endphp

<div {{ $attributes->merge(['class' => "bg-surface rounded-xl border border-line shadow-xs {$overflowClass} transition-colors duration-200 {$hoverClass}"]) }}>
    @if ($header || $title)
        <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between">
            @if ($header)
                {{ $header }}
            @else
                <div>
                    <h3 class="text-base font-semibold text-gray-800 dark:text-gray-100 leading-tight">
                        {{ $title }}
                    </h3>
                    @if ($subtitle)
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $subtitle }}</p>
                    @endif
                </div>
            @endif
        </div>
    @endif

    <div class="{{ $flush ? '' : 'p-5' }}">
        {{ $slot }}
    </div>

    @if ($footer)
        <div class="px-5 py-3.5 bg-gray-50/75 dark:bg-gray-800/40 border-t border-line text-fg text-gray-700 dark:text-gray-300">
            {{ $footer }}
        </div>
    @endif
</div>
