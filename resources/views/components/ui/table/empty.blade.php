@props(['colspan' => 1, 'title' => 'Belum ada data', 'description' => null])

<tr {{ $attributes }}>
    <td colspan="{{ $colspan }}">
        <div class="py-12 text-center">
            <p class="text-sm font-medium text-fg">{{ $title }}</p>
            @if ($description)
                <p class="mt-1 text-xs text-fg-muted">{{ $description }}</p>
            @endif
        </div>
    </td>
</tr>
