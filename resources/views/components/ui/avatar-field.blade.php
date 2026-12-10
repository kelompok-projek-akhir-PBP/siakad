@props(['name' => 'Pengguna', 'current' => null, 'required' => false, 'hint' => 'JPG, PNG, atau WEBP. Maksimal 2 MB.'])

@php
    $uid = 'avatar-'.uniqid();
    $initials = collect(preg_split('/\s+/', trim($name), -1, PREG_SPLIT_NO_EMPTY))
        ->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: '?';
@endphp

<div class="flex flex-col items-center text-center">
    <div id="{{ $uid }}-preview">
        @if ($current)
            <img src="{{ $current }}" alt="{{ $name }}" class="h-24 w-24 rounded-full border border-line object-cover">
        @else
            <span class="flex h-24 w-24 items-center justify-center rounded-full bg-primary/10 text-2xl font-semibold text-primary dark:text-primary-light">{{ $initials }}</span>
        @endif
    </div>

    <input id="{{ $uid }}" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" @required($required)
           class="mt-4 block w-full text-sm text-fg-soft">
    <p class="mt-2 text-xs text-fg-muted">{{ $hint }}</p>
    @error('avatar')
        <p class="mt-1 text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
    @enderror
</div>

<script>
    document.getElementById('{{ $uid }}').addEventListener('change', function () {
        const file = this.files[0];
        if (!file) return;
        const img = document.createElement('img');
        img.src = URL.createObjectURL(file);
        img.className = 'h-24 w-24 rounded-full border border-line object-cover';
        document.getElementById('{{ $uid }}-preview').replaceChildren(img);
    });
</script>