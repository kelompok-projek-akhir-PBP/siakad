@if ($paginator->hasPages())
    @php
        $base = 'inline-flex h-8 min-w-8 items-center justify-center rounded-lg border px-2 text-xs font-medium transition-colors';
    @endphp

    <nav role="navigation" aria-label="Paginasi" class="flex flex-wrap items-center gap-1">
        @if ($paginator->onFirstPage())
            <span class="{{ $base }} cursor-not-allowed border-line text-fg-muted opacity-50"><x-lucide-chevron-left class="h-4 w-4" /></span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Sebelumnya"
               class="{{ $base }} border-line bg-surface text-fg-soft hover:bg-surface-muted"><x-lucide-chevron-left class="h-4 w-4" /></a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="{{ $base }} border-transparent text-fg-muted">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span aria-current="page" class="{{ $base }} border-primary bg-primary text-white">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" aria-label="Halaman {{ $page }}"
                           class="{{ $base }} border-line bg-surface text-fg-soft hover:bg-surface-muted">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Berikutnya"
               class="{{ $base }} border-line bg-surface text-fg-soft hover:bg-surface-muted"><x-lucide-chevron-right class="h-4 w-4" /></a>
        @else
            <span class="{{ $base }} cursor-not-allowed border-line text-fg-muted opacity-50"><x-lucide-chevron-right class="h-4 w-4" /></span>
        @endif
    </nav>
@endif