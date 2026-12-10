@props([
    'label',
    'value' => 0,
    'icon' => null,
    'href' => null,
    'hint' => null,
    'tone' => 'primary',
])

@php
    $toneClass = match ($tone) {
        'success' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
        'warning' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400',
        'danger' => 'bg-red-500/10 text-red-600 dark:text-red-400',
        default => 'bg-primary/10 text-primary dark:text-primary-light',
    };
    $tag = $href ? 'a' : 'div';
    $base = 'flex items-center gap-4 rounded-xl border border-line bg-surface p-4 shadow-xs'.($href ? ' transition-colors hover:border-primary/40' : '');
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => $base]) }}>
    @if ($icon)
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg {{ $toneClass }}">
            <x-dynamic-component :component="'lucide-'.$icon" class="h-5 w-5" />
        </span>
    @endif
    <div class="min-w-0">
        <p class="text-xs text-fg-muted">{{ $label }}</p>
        <p class="mt-0.5 text-2xl font-semibold leading-none text-fg">{{ $value }}</p>
        @if ($hint)
            <p class="mt-1.5 truncate text-xs text-fg-muted">{{ $hint }}</p>
        @endif
    </div>
</{{ $tag }}>