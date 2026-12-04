@props([
    'variant' => 'primary',
    'size' => 'md',
    'dot' => false,
])

@php
    $baseClasses = 'inline-flex items-center font-medium rounded-md ring-1 ring-inset whitespace-nowrap';

    $sizeClasses = match ($size) {
        'sm' => 'text-[11px] px-2 py-0.5 gap-1',
        default => 'text-xs px-2.5 py-1 gap-1.5',
    };

    $variantClasses = match ($variant) {
        'secondary' => 'bg-secondary/10 text-secondary ring-secondary/20 dark:text-primary-light dark:ring-primary-light/25',
        'light' => 'bg-primary/10 text-secondary ring-primary/20 dark:text-primary-light',
        'success' => 'bg-emerald-500/10 text-emerald-700 ring-emerald-600/20 dark:text-emerald-400 dark:ring-emerald-400/25',
        'warning' => 'bg-amber-500/10 text-amber-700 ring-amber-600/25 dark:text-amber-400 dark:ring-amber-400/25',
        'danger' => 'bg-red-500/10 text-red-700 ring-red-600/20 dark:text-red-400 dark:ring-red-400/25',
        'neutral' => 'bg-slate-500/10 text-fg-soft ring-slate-500/20',
        default => 'bg-primary/10 text-primary ring-primary/25 dark:text-primary-light',
    };

    $dotColor = match ($variant) {
        'secondary' => 'bg-secondary dark:bg-primary-light',
        'light' => 'bg-secondary dark:bg-primary-light',
        'success' => 'bg-emerald-500',
        'warning' => 'bg-amber-500',
        'danger' => 'bg-red-500',
        'neutral' => 'bg-slate-400',
        default => 'bg-primary',
    };
@endphp

<span {{ $attributes->merge(['class' => "{$baseClasses} {$sizeClasses} {$variantClasses}"]) }}>
    @if ($dot)
        <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $dotColor }}"></span>
    @endif
    {{ $slot }}
</span>