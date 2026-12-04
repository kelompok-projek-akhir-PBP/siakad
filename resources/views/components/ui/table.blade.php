@props([
    'headers' => [],
    'striped' => false,
    'emptyTitle' => null,
    'emptyDescription' => null,
    'footer' => null,
])

<div {{ $attributes->merge(['class' => 'w-full overflow-hidden rounded-xl border border-gray-200/80 dark:border-gray-800 bg-white dark:bg-gray-900 shadow-2xs transition-colors duration-200']) }}>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
            @if (!empty($headers))
                <thead class="bg-gray-50/80 dark:bg-gray-800/60 border-b border-gray-200 dark:border-gray-800 text-xs font-semibold uppercase tracking-wider text-secondary dark:text-gray-300">
                    <tr>
                        @foreach ($headers as $header)
                            @php
                                $label = is_array($header) ? ($header['label'] ?? '') : $header;
                                $align = is_array($header) ? ($header['align'] ?? 'center') : 'center';
                                $width = is_array($header) && !empty($header['width']) ? "width: {$header['width']};" : '';
                            @endphp
                            <th
                                scope="col" class="px-5 py-3.5 text-{{ $align }}"
                                @if($width) style="{{ $width }}"@endif>
                                {{ $label }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
            @endif
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800 {{ $striped ? '[&>tr:nth-child(even)]:bg-gray-50/40 dark:[&>tr:nth-child(even)]:bg-gray-800/30' : '' }}">
                {{ $slot }}
            </tbody>
        </table>
    </div>

    @if ($footer)
        <div class="border-t border-line bg-surface-muted/60 px-5 py-3 text-xs text-fg-muted">
            {{ $footer }}
        </div>
    @endif
</div>