@props([
    'type' => 'text',
    'name' => null,
    'id' => null,
    'label' => null,
    'value' => null,
    'placeholder' => '',
    'required' => false,
    'disabled' => false,
    'error' => null,
    'hint' => null,
    'icon' => null,
])

@php
    $inputId = $id ?? $name ?? 'input-' . uniqid();
    $isPassword = $type === 'password';
    $hasError = !empty($error) || ($name && $errors->has($name));
    $errorMessage = $error ?? ($name ? $errors->first($name) : null);

    $paddingClasses = match (true) {
        $icon && $isPassword => 'pl-10 pr-10 py-2.5',
        (bool) $icon => 'pl-10 pr-3.5 py-2.5',
        $isPassword => 'pl-3.5 pr-10 py-2.5',
        default => 'px-3.5 py-2.5',
    };

    $borderClasses = $hasError
        ? 'border-red-400 dark:border-red-500 focus:border-red-500 focus:ring-red-200 dark:focus:ring-red-900/50'
        : 'border-gray-300 dark:border-gray-700 focus:border-primary focus:ring-primary/20 dark:focus:ring-primary/30';
@endphp

<div class="w-full">
    @if ($label)
        <x-ui.label :for="$inputId" :value="$label" :required="$required" />
    @endif

    <div class="relative rounded-lg">
        @if ($icon)
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400 dark:text-gray-500">
                {!! $icon !!}
            </div>
        @endif

        <input
            type="{{ $type }}"
            @if ($name) name="{{ $name }}" @endif
            id="{{ $inputId }}"
            value="{{ old($name, $value) }}"
            placeholder="{{ $placeholder }}"
            @if ($required) required @endif
            @if ($disabled) disabled @endif
            {{ $attributes->merge([
                'class' => "w-full text-sm text-gray-800 dark:text-gray-100 bg-white dark:bg-gray-800/60 placeholder:text-gray-400 dark:placeholder:text-gray-500 border rounded-lg transition-colors duration-150 focus:outline-none focus:ring-2 disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:cursor-not-allowed {$paddingClasses} {$borderClasses}"
            ]) }}
        />

        @if ($isPassword)
            <button
                type="button"
                onclick="const i = document.getElementById('{{ $inputId }}'); const show = i.type === 'password'; i.type = show ? 'text' : 'password'; this.querySelector('.eye-open').classList.toggle('hidden', show); this.querySelector('.eye-closed').classList.toggle('hidden', !show);"
                class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 dark:text-gray-500 dark:hover:text-gray-300 focus:outline-none cursor-pointer"
                aria-label="Toggle password visibility"
            >
                <svg class="w-4 h-4 eye-open" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <svg class="w-4 h-4 eye-closed hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                </svg>
            </button>
        @endif
    </div>

    @if ($errorMessage)
        <p class="text-xs text-red-600 dark:text-red-400 mt-1 flex items-center gap-1 font-medium">
            <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
            </svg>
            <span>{{ $errorMessage }}</span>
        </p>
    @elseif ($hint)
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ $hint }}</p>
    @endif
</div>
