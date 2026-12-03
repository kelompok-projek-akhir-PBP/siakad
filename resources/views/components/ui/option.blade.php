@props([
    'value' => '',
    'selected' => false,
])

<option value="{{ $value }}" {{ $selected ? 'selected' : '' }} {{ $attributes->merge(['class' => 'bg-white dark:bg-gray-900 text-gray-800 dark:text-gray-100']) }}>
    {{ $slot }}
</option>
