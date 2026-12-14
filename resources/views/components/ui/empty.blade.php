@props(['icon' => 'inbox', 'title', 'text' => null])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center px-5 py-10 text-center']) }}>
    <span class="flex h-11 w-11 items-center justify-center rounded-full bg-surface-muted text-fg-muted">
        <x-dynamic-component :component="'lucide-'.$icon" class="h-5 w-5" />
    </span>
    <p class="mt-3 text-sm font-medium text-fg">{{ $title }}</p>
    @if ($text)
        <p class="mt-1 max-w-xs text-xs leading-relaxed text-fg-muted">{{ $text }}</p>
    @endif
</div>
