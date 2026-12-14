@props(['name', 'subtitle' => null, 'avatar' => null])

<div class="flex min-w-0 items-center gap-3">
    @if ($avatar)
        <img src="{{ $avatar }}" alt="{{ $name }}" class="h-8 w-8 shrink-0 rounded-full border border-line object-cover">
    @else
        <x-ui.avatar :name="$name" size="sm" />
    @endif
    <div class="min-w-0 leading-tight">
        <p class="truncate text-sm font-medium text-fg">{{ $name }}</p>
        @if ($subtitle)
            <p class="mt-0.5 truncate text-xs text-fg-muted">{{ $subtitle }}</p>
        @endif
    </div>
</div>