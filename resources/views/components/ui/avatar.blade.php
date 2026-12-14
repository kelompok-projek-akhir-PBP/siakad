@props([
    'name' => '',
    'size' => 'md',
])

@php
    $palette = [
        'bg-sky-500/15 text-sky-700 dark:text-sky-300',
        'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300',
        'bg-amber-500/15 text-amber-700 dark:text-amber-300',
        'bg-violet-500/15 text-violet-700 dark:text-violet-300',
        'bg-rose-500/15 text-rose-700 dark:text-rose-300',
        'bg-teal-500/15 text-teal-700 dark:text-teal-300',
        'bg-indigo-500/15 text-indigo-700 dark:text-indigo-300',
    ];
    $color = $palette[crc32($name) % count($palette)];

    $initials = collect(preg_split('/\s+/', trim($name), -1, PREG_SPLIT_NO_EMPTY))
        ->take(2)
        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
        ->implode('');

    $sizeClass = match ($size) {
        'xs' => 'h-6 w-6 text-[10px]',
        'sm' => 'h-8 w-8 text-xs',
        'lg' => 'h-14 w-14 text-lg',
        default => 'h-11 w-11 text-sm',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex shrink-0 select-none items-center justify-center rounded-full font-semibold {$color} {$sizeClass}"]) }} title="{{ $name }}">
    {{ $initials !== '' ? $initials : '?' }}
</span>