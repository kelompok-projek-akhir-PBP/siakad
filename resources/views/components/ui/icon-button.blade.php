@props(['icon', 'title', 'href' => null, 'tone' => 'default', 'type' => 'button'])

@php
    $cls = 'inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-fg-muted transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 '
        .($tone === 'danger'
            ? 'hover:bg-red-500/10 hover:text-red-600 dark:hover:text-red-400'
            : 'hover:bg-surface-muted hover:text-fg');
@endphp

@if ($href)
    <a href="{{ $href }}" title="{{ $title }}" aria-label="{{ $title }}" {{ $attributes->merge(['class' => $cls]) }}>
        <x-dynamic-component :component="'lucide-'.$icon" class="h-4 w-4" />
    </a>
@else
    <button type="{{ $type }}" title="{{ $title }}" aria-label="{{ $title }}" {{ $attributes->merge(['class' => $cls]) }}>
        <x-dynamic-component :component="'lucide-'.$icon" class="h-4 w-4" />
    </button>
@endif