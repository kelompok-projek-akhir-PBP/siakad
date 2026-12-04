@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'value' => null,
    'rows' => 3,
    'placeholder' => '',
    'required' => false,
    'disabled' => false,
    'error' => null,
    'hint' => null,
])

@php
    $textareaId = $id ?? $name ?? 'textarea-' . uniqid();
    $hasError = !empty($error) || ($name && $errors->has($name));
    $errorMessage = $error ?? ($name ? $errors->first($name) : null);

    $borderClasses = $hasError
        ? 'border-red-400 focus:border-red-500 focus:ring-red-500/15'
        : 'border-line-strong focus:border-primary focus:ring-primary/15';
@endphp

<div class="w-full">
    @if ($label)
        <x-ui.label :for="$textareaId" :value="$label" :required="$required" />
    @endif

    <textarea
        @if ($name) name="{{ $name }}" @endif
        id="{{ $textareaId }}"
        rows="{{ $rows }}"
        placeholder="{{ $placeholder }}"
        @if ($required) required @endif
        @if ($disabled) disabled @endif
        {{ $attributes->merge([
            'class' => "w-full text-sm text-fg bg-surface placeholder:text-fg-muted border rounded-lg shadow-xs px-3.5 py-2.5 transition duration-150 focus:outline-none focus:ring-4 disabled:bg-surface-muted disabled:text-fg-muted disabled:cursor-not-allowed {$borderClasses}"
        ]) }}
    >{{ old($name, $value ?? $slot) }}</textarea>

    @if ($errorMessage)
        <p class="text-xs text-red-600 dark:text-red-400 mt-1.5 font-medium">{{ $errorMessage }}</p>
    @elseif ($hint)
        <p class="text-xs text-fg-muted mt-1.5">{{ $hint }}</p>
    @endif
</div>