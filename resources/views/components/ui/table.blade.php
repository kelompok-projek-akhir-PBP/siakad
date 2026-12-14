@props([
    'headers' => [],
    'striped' => false,
    'hover' => true,
    'size' => 'md',
    'header' => null,
    'toolbar' => null,
    'emptyTitle' => null,
    'emptyDescription' => null,
    'footer' => null,
])

@php
    // Header string = rata tengah (perilaku lama). Header array default rata kiri.
    $columns = collect($headers)->map(fn ($h) => is_array($h) ? $h : ['label' => $h, 'align' => 'center']);
    $alignClass = fn ($align) => match ($align) {
        'center' => 'text-center',
        'right' => 'text-right',
        default => 'text-left',
    };
    $isEmpty = trim((string) $slot) === '';
    $cellSpacing = match ($size) {
        'sm' => '[&_td]:px-3.5 [&_td]:py-2',
        'lg' => '[&_td]:px-6 [&_td]:py-4',
        default => '[&_td]:px-5 [&_td]:py-3',
    };
@endphp

<div {{ $attributes->merge(['class' => 'w-full overflow-hidden rounded-xl border border-line bg-surface shadow-xs']) }}>
    @if ($toolbar)
        <div class="border-b border-line px-5 py-3">{{ $toolbar }}</div>
    @endif
    <div class="overflow-x-auto">
        <table class="w-full border-collapse text-sm text-fg-soft">
            @if ($header)
                <thead class="bg-surface-muted/70 border-b border-line">{{ $header }}</thead>
            @elseif ($columns->isNotEmpty())
                <thead class="bg-surface-muted/70 border-b border-line">
                    <tr>
                        @foreach ($columns as $col)
                            <th scope="col" @if (! empty($col['width'])) style="width: {{ $col['width'] }};" @endif class="px-5 py-3 text-[11px] font-semibold uppercase tracking-wider text-fg-muted whitespace-nowrap {{ $alignClass($col['align'] ?? 'left') }} {{ $col['class'] ?? '' }}">
                                {{ $col['label'] }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
            @endif

            @if ($isEmpty)
                <tbody>
                    <tr>
                        <td colspan="{{ max(1, $columns->count()) }}">
                            <div class="py-12 text-center">
                                <p class="text-sm font-medium text-fg">{{ $emptyTitle ?? 'Belum ada data' }}</p>
                                @if ($emptyDescription)
                                    <p class="text-xs text-fg-muted mt-1">{{ $emptyDescription }}</p>
                                @endif
                            </div>
                        </td>
                    </tr>
                </tbody>
            @else
                <tbody class="divide-y divide-line {{ $cellSpacing }} [&_td]:align-middle [&>tr]:transition-colors {{ $hover ? '[&>tr:hover]:bg-primary/5' : '' }} {{ $striped ? '[&>tr:nth-child(even)]:bg-surface-muted/40' : '' }}">
                    {{ $slot }}
                </tbody>
            @endif
        </table>
    </div>

    @if ($footer)
        <div class="border-t border-line bg-surface-muted/60 px-5 py-3 text-xs text-fg-muted">
            {{ $footer }}
        </div>
    @endif
</div>
