@props(['action'])

<form method="GET" action="{{ $action }}" {{ $attributes->merge(['class' => 'mb-4 flex flex-wrap items-end gap-3']) }}>
    {{ $slot }}
    <div class="flex gap-2">
        <x-ui.button type="submit" variant="outline">Terapkan</x-ui.button>
        @if (request()->query())
            <x-ui.button :href="$action" variant="ghost">Reset</x-ui.button>
        @endif
    </div>
</form>