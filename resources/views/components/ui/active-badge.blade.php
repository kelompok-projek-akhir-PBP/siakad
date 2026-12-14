@props(['active' => false])

@if ($active)
    <x-ui.badge variant="success" size="sm" dot>Aktif</x-ui.badge>
@else
    <x-ui.badge variant="neutral" size="sm">Nonaktif</x-ui.badge>
@endif