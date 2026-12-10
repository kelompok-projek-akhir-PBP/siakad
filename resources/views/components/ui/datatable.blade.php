@props([
    'headers' => [],
    'striped' => true,
    'searchUrl' => url()->current(),
    'bulkDeleteUrl' => null,
    'searchPlaceholder' => 'Cari data...',
    'perPageOptions' => [10, 25, 50, 100],
    'paginator' => null,
    'queryParams' => [],
    'emptyMessage' => 'Belum ada data.',
])

@php
    $tableId = 'dt-' . uniqid();
    $currentPerPage = (int) request('per_page', 10);
@endphp

<div id="{{ $tableId }}" class="space-y-4">
    {{-- Toolbar: Per Page, Bulk Delete, Search --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <form action="{{ $searchUrl }}" method="GET" class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
            @if (request('search'))
                <input type="hidden" name="search" value="{{ request('search') }}">
            @endif
            @foreach ($queryParams as $name => $value)
                @if (is_scalar($value))
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                @endif
            @endforeach
            <span>Tampilkan</span>
            <div class="w-24 shrink-0">
                <x-ui.select name="per_page" :searchable="false" aria-label="Jumlah data per halaman">
                    @foreach ($perPageOptions as $option)
                        <x-ui.option :value="$option" :selected="$currentPerPage === $option">
                            {{ $option }}
                        </x-ui.option>
                    @endforeach
                </x-ui.select>
            </div>
            <span>data</span>
        </form>

        <div class="flex flex-wrap items-center gap-3 sm:ml-auto">
            @if ($bulkDeleteUrl)
                <form
                    action="{{ $bulkDeleteUrl }}"
                    method="POST"
                    data-bulk-form
                    class="hidden"
                >
                    @csrf
                    @method('DELETE')
                    <div data-bulk-inputs></div>
                    <x-ui.button type="submit" variant="danger" size="sm">
                        <x-lucide-trash-2 class="w-4 h-4" />
                        Hapus Terpilih (<span data-selected-count>0</span>)
                    </x-ui.button>
                </form>
            @endif

            <form action="{{ $searchUrl }}" method="GET" class="w-full sm:w-64">
                @if (request('per_page'))
                    <input type="hidden" name="per_page" value="{{ $currentPerPage }}">
                @endif
                @foreach ($queryParams as $name => $value)
                    @if (is_scalar($value))
                        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                    @endif
                @endforeach
                <x-ui.input
                    name="search"
                    placeholder="{{ $searchPlaceholder }}"
                    value="{{ request('search') }}"
                />
                <button type="submit" class="hidden"></button>
            </form>
        </div>
    </div>

    {{-- Table --}}
    <div class="w-full overflow-hidden rounded-xl border border-gray-200/80 dark:border-gray-800 bg-white dark:bg-gray-900 shadow-2xs transition-colors duration-200">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                @if (!empty($headers))
                    <thead class="bg-gray-50/80 dark:bg-gray-800/60 border-b border-gray-200 dark:border-gray-800 text-xs font-semibold uppercase tracking-wider text-secondary dark:text-gray-300">
                        <tr>
                            @if ($bulkDeleteUrl)
                                <th scope="col" class="px-4 py-3.5 w-10 text-center">
                                    <input
                                        type="checkbox"
                                        data-select-all
                                        class="rounded border-gray-300 dark:border-gray-600 dark:bg-gray-800 text-primary focus:ring-primary cursor-pointer"
                                    >
                                </th>
                            @endif
                            @foreach ($headers as $header)
                                @php
                                    $label = is_array($header) ? ($header['label'] ?? '') : $header;
                                    $align = is_array($header) ? ($header['align'] ?? 'center') : 'center';
                                    $width = is_array($header) && !empty($header['width']) ? "width: {$header['width']};" : '';
                                @endphp
                                <th
                                    scope="col"
                                    class="px-5 py-3.5 text-{{ $align }}"
                                    @if ($width) style="{{ $width }}" @endif
                                >
                                    {{ $label }}
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                @endif
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800 {{ $striped ? '[&>tr:nth-child(even)]:bg-gray-50/40 dark:[&>tr:nth-child(even)]:bg-gray-800/30' : '' }}">
                    @if ($paginator && $paginator->count() === 0)
                        <tr>
                            <td colspan="{{ count($headers) + ($bulkDeleteUrl ? 1 : 0) }}" class="p-6 text-center text-gray-500 dark:text-gray-400">
                                {{ $emptyMessage }}
                            </td>
                        </tr>
                    @else
                        {{ $slot }}
                    @endif
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination & Info --}}
    @if ($paginator)
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs text-gray-500 dark:text-gray-400">
            <div>
                @if ($paginator->total() > 0)
                    Menampilkan {{ $paginator->firstItem() }} sampai {{ $paginator->lastItem() }} dari {{ $paginator->total() }} data
                @else
                    Tidak ada data yang ditampilkan
                @endif
            </div>
            <div>
                {{ $paginator->links() }}
            </div>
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
            const countSpan = container.querySelector('[data-selected-count]');

            function getRowCheckboxes() {
                return Array.from(container.querySelectorAll('input[data-row-checkbox]'));
            }

            function syncBulkState() {
                const checkboxes = getRowCheckboxes();
                const checked = checkboxes.filter((cb) => cb.checked);

                if (selectAll) {
                    selectAll.checked = checkboxes.length > 0 && checked.length === checkboxes.length;
                    selectAll.indeterminate = checked.length > 0 && checked.length < checkboxes.length;
                }

                if (bulkForm && bulkInputs && countSpan) {
                    countSpan.textContent = checked.length;
                    bulkInputs.innerHTML = '';

                    if (checked.length > 0) {
                        bulkForm.classList.remove('hidden');
                        checked.forEach((cb) => {
                            const input = document.createElement('input');
                            input.type = 'hidden';
                            input.name = 'ids[]';
                            input.value = cb.value;
                            bulkInputs.appendChild(input);
                        });
                    } else {
                        bulkForm.classList.add('hidden');
                    }
                }
            }

            if (selectAll) {
                selectAll.addEventListener('change', function () {
                    getRowCheckboxes().forEach((cb) => {
                        cb.checked = selectAll.checked;
                    });
                    syncBulkState();
                });
            }

            container.addEventListener('change', function (e) {
                if (e.target && e.target.matches('input[data-row-checkbox]')) {
                    syncBulkState();
                }
            });

            if (bulkForm) {
                bulkForm.addEventListener('submit', function (e) {
                    e.preventDefault();
                    const count = bulkForm.querySelectorAll('input[name="ids[]"]').length;
                    if (count === 0) return;

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'Hapus ' + count + ' data terpilih?',
                            text: 'Data yang dihapus tidak dapat dikembalikan!',
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#dc2626',
                            cancelButtonColor: '#6b7280',
                            confirmButtonText: 'Ya, hapus!',
                            cancelButtonText: 'Batal',
                            reverseButtons: true,
                        }).then((result) => {
                            if (result.isConfirmed) {
                                bulkForm.submit();
                            }
                        });
                    } else if (confirm('Apakah Anda yakin ingin menghapus ' + count + ' data terpilih?')) {
                        bulkForm.submit();
                    }
                });
            }
        })();
    </script>
@endif
