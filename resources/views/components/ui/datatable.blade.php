@props([
    'headers' => [],
    'searchUrl' => url()->current(),
    'bulkDeleteUrl' => null,
    'searchPlaceholder' => 'Cari data...',
    'perPageOptions' => [10, 25, 50, 100],
    'paginator' => null,
    'queryParams' => [],
    'emptyTitle' => 'Belum ada data',
    'emptyDescription' => null,
    'emptyMessage' => null,
])

@php
    $tableId = 'dt-'.uniqid();
    $currentPerPage = (int) request('per_page', 10);
    $columns = collect($headers)->map(fn ($h) => is_array($h) ? $h : ['label' => $h, 'align' => 'center']);
    $alignClass = fn ($a) => match ($a) {
        'center' => 'text-center',
        'right' => 'text-right',
        default => 'text-left',
    };
    $isEmpty = trim((string) $slot) === '';
    $colspan = max(1, $columns->count() + ($bulkDeleteUrl ? 1 : 0));
    $resolvedEmptyTitle = $emptyMessage ?? $emptyTitle;
@endphp

<div id="{{ $tableId }}" class="space-y-4">
    <form action="{{ $searchUrl }}" method="GET" class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        @foreach ($queryParams as $name => $value)
            @if (is_scalar($value))
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endif
        @endforeach

        <div class="flex flex-wrap items-center gap-2">
            {{ $filters ?? '' }}
        </div>

        <div class="flex items-center gap-2">
            <div class="w-full sm:w-64">
                <x-ui.input name="search" icon="search" :placeholder="$searchPlaceholder" value="{{ request('search') }}" />
            </div>
            <select name="per_page" onchange="this.form.submit()" title="Data per halaman"
                    class="rounded-lg border border-line-strong bg-surface px-2.5 py-2.5 text-sm text-fg shadow-xs focus:border-primary focus:outline-none focus:ring-4 focus:ring-primary/15">
                @foreach ($perPageOptions as $option)
                    <option value="{{ $option }}" @selected($currentPerPage === $option)>{{ $option }} / hal</option>
                @endforeach
            </select>
        </div>
    </form>

    {{-- Bar hapus massal (muncul saat ada baris terpilih) --}}
    @if ($bulkDeleteUrl)
        <form action="{{ $bulkDeleteUrl }}" method="POST" data-bulk-form
              class="hidden items-center justify-between gap-3 rounded-lg border border-primary/20 bg-primary/5 px-4 py-2.5">
            @csrf
            @method('DELETE')
            <div data-bulk-inputs></div>
            <p class="text-sm text-fg-soft"><span class="font-semibold text-fg" data-selected-count>0</span> data dipilih</p>
            <x-ui.button type="submit" variant="danger" size="sm">
                <x-lucide-trash-2 class="h-4 w-4" /> Hapus terpilih
            </x-ui.button>
        </form>
    @endif

    <div class="overflow-hidden rounded-xl border border-line bg-surface">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-fg-soft">
                @if ($columns->isNotEmpty())
                    <thead class="border-b border-line bg-surface-muted/70">
                        <tr>
                            @if ($bulkDeleteUrl)
                                <th scope="col" class="w-10 px-4 py-3 text-center">
                                    <input type="checkbox" data-select-all class="cursor-pointer rounded border-line-strong accent-primary">
                                </th>
                            @endif
                            @foreach ($columns as $col)
                                <th scope="col"
                                    @if (! empty($col['width'])) style="width: {{ $col['width'] }}" @endif
                                    class="whitespace-nowrap px-5 py-3 text-[11px] font-semibold uppercase tracking-wider text-fg-muted {{ $alignClass($col['align'] ?? 'left') }}">
                                    {{ $col['label'] }}
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                @endif

                <tbody class="divide-y divide-line [&_td]:px-5 [&_td]:py-3 [&_td]:align-middle [&>tr]:transition-colors [&>tr:hover]:bg-primary/5">
                    @if ($isEmpty)
                        <tr>
                            <td colspan="{{ $colspan }}">
                                <div class="py-12 text-center">
                                    <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-surface-muted text-fg-muted">
                                        <x-lucide-inbox class="h-5 w-5" />
                                    </span>
                                    <p class="mt-3 text-sm font-medium text-fg">
                                        {{ request('search') ? 'Tidak ada hasil yang cocok' : $resolvedEmptyTitle }}
                                    </p>
                                    <p class="mt-1 text-xs text-fg-muted">
                                        {{ request('search') ? 'Coba kata kunci atau filter lain.' : $emptyDescription }}
                                    </p>
                                </div>
                            </td>
                        </tr>
                    @else
                        {{ $slot }}
                    @endif
                </tbody>
            </table>
        </div>
    </div>

    @if ($paginator)
        <div class="flex flex-col gap-2 text-xs text-fg-muted sm:flex-row sm:items-center sm:justify-between">
            <p>
                @if ($paginator->total() > 0)
                    Menampilkan {{ $paginator->firstItem() }}-{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data
                @else
                    Tidak ada data
                @endif
            </p>
            {{ $paginator->links() }}
        </div>
    @endif
</div>

<script>
    (function () {
        const container = document.getElementById('{{ $tableId }}');
        if (!container) return;

        const perPageSelect = container.querySelector('select[name="per_page"]');
        if (!perPageSelect) return;

        perPageSelect.addEventListener('change', function () {
            const form = this.closest('form');
            if (!form) return;

            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }
        });
    })();
</script>

@if ($bulkDeleteUrl)
    <script>
        (function () {
            const container = document.getElementById('{{ $tableId }}');
            if (!container) return;

            const selectAll = container.querySelector('[data-select-all]');
            const bulkForm = container.querySelector('[data-bulk-form]');
            const bulkInputs = container.querySelector('[data-bulk-inputs]');
            const countEl = container.querySelector('[data-selected-count]');

            bulkForm.dataset.confirm = 'Data yang dihapus tidak dapat dikembalikan.';
            bulkForm.dataset.confirmVariant = 'danger';
            bulkForm.dataset.confirmButton = 'Ya, hapus';

            const rows = () => Array.from(container.querySelectorAll('input[data-row-checkbox]:not(:disabled)'));

            function sync() {
                const all = rows();
                const checked = all.filter(cb => cb.checked);

                selectAll.checked = all.length > 0 && checked.length === all.length;
                selectAll.indeterminate = checked.length > 0 && checked.length < all.length;

                countEl.textContent = checked.length;
                bulkForm.dataset.confirmTitle = 'Hapus ' + checked.length + ' data terpilih?';
                bulkInputs.replaceChildren(...checked.map(cb => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'ids[]';
                    input.value = cb.value;
                    return input;
                }));

                bulkForm.classList.toggle('hidden', checked.length === 0);
                bulkForm.classList.toggle('flex', checked.length > 0);
            }

            selectAll.addEventListener('change', () => {
                rows().forEach(cb => { cb.checked = selectAll.checked; });
                sync();
            });
            container.addEventListener('change', e => {
                if (e.target.matches('input[data-row-checkbox]')) sync();
            });
        })();
    </script>
@endif