@props(['href', 'icon', 'label', 'badge' => null])

<a href="{{ $href }}"
   {{ $attributes->merge(['class' => 'relative flex flex-col items-center gap-2 rounded-xl border border-line bg-surface px-3 py-4 text-center text-sm font-medium text-fg-soft shadow-xs transition-colors hover:border-primary/40 hover:text-fg active:bg-surface-muted']) }}>
    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-primary/10 text-primary dark:text-primary-light">
        <x-dynamic-component :component="'lucide-'.$icon" class="h-5 w-5" />
    </span>
    {{ $label }}
    @if ($badge)
        <span class="absolute right-2 top-2 min-w-5 rounded-full bg-primary px-1.5 py-0.5 text-center text-[10px] font-semibold leading-none text-white">{{ $badge }}</span>
    @endif
</a>
