@props([
    'for' => null,
    'value' => null,
    'required' => false,
])

<label @if($for) for="{{ $for }}" @endif {{ $attributes->merge(['class' => 'block text-[13px] font-medium text-fg-soft mb-1.5']) }}>
    {{ $value ?? $slot }}
    @if ($required)
        <span class="text-red-500 ml-0.5">*</span>
    @endif
</label>