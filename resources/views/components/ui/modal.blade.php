@props([
    'id',
    'title' => null,
    'maxWidth' => 'md',
    'footer' => null,
])

@php
    $maxWidthClass = match ($maxWidth) {
        'sm' => 'max-w-sm',
        'lg' => 'max-w-lg',
        'xl' => 'max-w-xl',
        '2xl' => 'max-w-2xl',
        default => 'max-w-md',
    };
@endphp

<dialog id="{{ $id }}" onclick="if (event.target === this) this.close()" class="w-full {{ $maxWidthClass }} m-auto p-0 rounded-2xl bg-surface text-fg shadow-2xl border border-line backdrop:bg-slate-950/50">
    <div class="flex flex-col">
        <div class="px-6 py-4 border-b border-line flex items-center justify-between">
            <h3 class="text-[15px] font-semibold tracking-tight text-fg">
                {{ $title ?? 'Modal' }}
            </h3>
            <button type="button" onclick="document.getElementById('{{ $id }}').close()" class="text-fg-muted hover:text-fg rounded-lg p-1 hover:bg-surface-muted cursor-pointer" aria-label="Tutup">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="p-6 text-sm text-fg-soft leading-relaxed">
            {{ $slot }}
        </div>

        @if ($footer)
            <div class="px-6 py-3.5 bg-surface-muted/60 border-t border-line flex items-center justify-end gap-2.5 rounded-b-2xl">
                {{ $footer }}
            </div>
        @endif
    </div>
</dialog>