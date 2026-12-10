@props(['status'])

@php
    [$label, $variant] = match ($status) {
        'aktif' => ['Aktif', 'success'],
        'lulus' => ['Lulus', 'primary'],
        default => ['Nonaktif', 'neutral'],
    };
@endphp

<x-ui.badge :variant="$variant" size="sm" :dot="$status === 'aktif'">{{ $label }}</x-ui.badge>