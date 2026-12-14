@props(['name', 'label', 'hint' => null, 'checked' => false, 'id' => null])

@php
    $id ??= $name;
    $isChecked = session()->hasOldInput() ? old($name) !== null : (bool) $checked;
@endphp

<label for="{{ $id }}" class="flex cursor-pointer select-none items-start gap-3 rounded-lg border border-line p-3 transition-colors hover:bg-surface-muted/60">
    <input id="{{ $id }}" type="checkbox" name="{{ $name }}" value="1" @checked($isChecked) class="mt-0.5 h-4 w-4 rounded accent-primary">
    <span class="min-w-0">
        <span class="block text-sm font-medium text-fg">{{ $label }}</span>
        @if ($hint)
            <span class="mt-0.5 block text-xs text-fg-muted">{{ $hint }}</span>
        @endif
    </span>
</label>