@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
    'disabled' => false,
    'icon' => null,
])

@php
    $baseClasses = 'inline-flex items-center justify-center gap-2 font-medium select-none cursor-pointer transition-colors duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-offset-surface disabled:opacity-50 disabled:cursor-not-allowed';

    $sizeClasses = match ($size) {
        'sm' => 'px-3 py-1.5 text-xs rounded-md',
        'lg' => 'px-5 py-2.5 text-base rounded-xl',
        default => 'px-4 py-2 text-sm rounded-lg',
    };

    $variantClasses = match ($variant) {
        'secondary' => 'bg-secondary text-white shadow-sm hover:bg-[#244f93] active:bg-[#1d4079] focus-visible:ring-secondary/50',
        'light' => 'bg-primary/10 text-primary hover:bg-primary/15 focus-visible:ring-primary/40 dark:text-primary-light',
        'outline' => 'border border-line-strong bg-surface text-fg shadow-xs hover:bg-surface-muted focus-visible:ring-primary/40',
        'outline-secondary' => 'border border-secondary/40 text-secondary hover:bg-secondary/10 focus-visible:ring-secondary/40 dark:border-primary-light/40 dark:text-primary-light dark:hover:bg-primary-light/10',
        'ghost' => 'text-fg-soft hover:bg-surface-muted hover:text-fg focus-visible:ring-primary/30',
        'danger' => 'bg-red-600 text-white shadow-sm hover:bg-red-700 active:bg-red-800 focus-visible:ring-red-500/50',
        'success' => 'bg-emerald-600 text-white shadow-sm hover:bg-emerald-700 active:bg-emerald-800 focus-visible:ring-emerald-500/50',
        default => 'bg-primary text-white shadow-sm hover:bg-[#117ec2] active:bg-[#0e6ba6] focus-visible:ring-primary/50',
    };

    $classes = "{$baseClasses} {$sizeClasses} {$variantClasses}";
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)
            <span class="shrink-0">{!! $icon !!}</span>
        @endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $disabled ? 'disabled' : '' }} {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)
            <span class="shrink-0">{!! $icon !!}</span>
        @endif
        {{ $slot }}
    </button>
@endif