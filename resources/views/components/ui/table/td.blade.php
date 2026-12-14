@props(['align' => 'left'])

@php
    $alignment = match ($align) {
        'center' => 'text-center',
        'right' => 'text-right',
        default => 'text-left',
    };
@endphp

<td {{ $attributes->class([$alignment]) }}>{{ $slot }}</td>
