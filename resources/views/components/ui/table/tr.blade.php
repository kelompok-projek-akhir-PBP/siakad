@props(['active' => false])

<tr {{ $attributes->class(['bg-primary/10' => $active]) }}>{{ $slot }}</tr>
