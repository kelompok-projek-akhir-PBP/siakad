@props([
    'variant' => 'primary',
    'size' => 'md',
    'dot' => false,
])

@php
    $baseClasses = 'inline-flex items-center font-medium rounded-md whitespace-nowrap';

    $sizeClasses = match ($size) {
        'sm' => 'text-[11px] px-2 py-0.5 gap-1',
        default => 'text-xs px-2.5 py-1 gap-1.5',
    };

    $variantClasses = match ($variant) {
        'secondary' => 'bg-secondary/10 dark:bg-secondary/30 text-secondary dark:text-blue-300 border border-secondary/20 dark:border-secondary/40',
        'light' => 'bg-primary-subtle dark:bg-primary/20 text-secondary dark:text-primary-light border border-primary-light/40 dark:border-primary/30 font-semibold',
        'success' => 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60',
        'warning' => 'bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60',
        'danger' => 'bg-red-50 dark:bg-red-950/60 text-red-700 dark:text-red-300 border border-red-200 dark:border-red-800/60',
        'neutral' => 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 border border-gray-200 dark:border-gray-700',
        default => 'bg-primary-subtle dark:bg-primary/20 text-primary dark:text-primary-light border border-primary-light/60 dark:border-primary/30',
    };

    /*
    $dotColor = match ($variant) {
        'secondary' => 'bg-secondary dark:bg-primary-light',
        'light' => 'bg-secondary dark:bg-primary-light',
        'success' => 'bg-emerald-500',
        'warning' => 'bg-amber-500',
        'danger' => 'bg-red-500',
        'neutral' => 'bg-slate-400',
        default => 'bg-primary',
    };
    */
@endphp

<span {{ $attributes->merge(['class' => "{$baseClasses} {$sizeClasses} {$variantClasses}"]) }}>
    {{--
    @if ($dot)
        <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $dotColor }}"></span>
    @endif
    --}}

    {{ $slot }}
</span>