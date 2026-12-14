@props(['align' => 'left', 'sortable' => false, 'sorted' => null])

@php
    $alignment = match ($align) {
        'center' => 'text-center',
        'right' => 'text-right',
        default => 'text-left',
    };
    $sortOrder = match ($sorted) {
        'asc' => 'ascending',
        'desc' => 'descending',
        default => 'none',
    };
@endphp

<th scope="col" @if ($sortable) aria-sort="{{ $sortOrder }}" @endif {{ $attributes->class(['px-5 py-3 text-[11px] font-semibold uppercase tracking-wider text-fg-muted whitespace-nowrap', $alignment]) }}>
    {{ $slot }}
</th>
