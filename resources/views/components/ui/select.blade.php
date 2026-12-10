@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'placeholder' => null,
    'required' => false,
    'disabled' => false,
    'error' => null,
    'hint' => null,
    'searchable' => true,
])

@php
    $selectId = $id ?? $name ?? 'select-' . uniqid();
    $wrapperId = 'select-wrapper-' . uniqid();
    $hasError = !empty($error) || ($name && $errors->has($name));
    $errorMessage = $error ?? ($name ? $errors->first($name) : null);

    $borderClasses = $hasError
        ? 'border-red-400 dark:border-red-500 focus:border-red-500 focus:ring-red-200 dark:focus:ring-red-900/50'
        : 'border-gray-300 dark:border-gray-700 focus:border-primary focus:ring-primary/20 dark:focus:ring-primary/30';
@endphp

<div class="w-full" id="{{ $wrapperId }}">
    @if ($label)
        <x-ui.label :for="$selectId" :value="$label" :required="$required" />
    @endif

    <div class="relative">
        {{-- Native select kept hidden for form submission & compatibility with <x-ui.option> --}}
        <select
            @if ($name) name="{{ $name }}" @endif
            id="{{ $selectId }}"
            @if ($required) required @endif
            @if ($disabled) disabled @endif
            data-native-select
            class="sr-only"
            tabindex="-1"
            aria-hidden="true"
        >
            @if ($placeholder)
                <option value="" disabled selected>{{ $placeholder }}</option>
            @endif
            {{ $slot }}
        </select>

        {{-- Custom Trigger Button --}}
        <button
            type="button"
            data-select-trigger
            @if ($disabled) disabled @endif
            {{ $attributes->merge([
                'class' => "w-full text-left text-sm text-gray-800 dark:text-gray-100 bg-white dark:bg-gray-800/60 border rounded-lg px-3.5 py-2.5 pr-10 transition-colors duration-150 focus:outline-none focus:ring-2 disabled:bg-gray-100 dark:disabled:bg-gray-800 disabled:cursor-not-allowed cursor-pointer flex items-center justify-between {$borderClasses}"
            ]) }}
        >
            <span data-select-label class="truncate text-gray-400 dark:text-gray-500">
                {{ $placeholder ?? 'Pilih...' }}
            </span>
            <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-gray-400 dark:text-gray-500">
                <svg class="h-4 w-4 transition-transform duration-150" data-select-chevron fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                </svg>
            </span>
        </button>

        {{-- Dropdown Panel --}}
        <div
            data-select-dropdown
            class="hidden absolute z-50 mt-1.5 w-full rounded-xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 shadow-lg overflow-hidden"
        >
            @if ($searchable)
                <div class="p-2 border-b border-gray-100 dark:border-gray-800 bg-gray-50/60 dark:bg-gray-800/40">
                    <div class="relative">
                        <svg class="w-4 h-4 text-gray-400 dark:text-gray-500 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input
                            type="text"
                            data-select-search
                            placeholder="Cari opsi..."
                            class="w-full pl-8 pr-3 py-1.5 text-xs text-gray-800 dark:text-gray-100 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary placeholder:text-gray-400 dark:placeholder:text-gray-500"
                        >
                    </div>
                </div>
            @endif

            <ul data-select-options class="max-h-56 overflow-y-auto py-1 divide-y divide-gray-50 dark:divide-gray-800/60"></ul>

            <div data-select-empty class="hidden px-3.5 py-3 text-xs text-center text-gray-500 dark:text-gray-400">
                Opsi tidak ditemukan.
            </div>
        </div>
    </div>

    @if ($errorMessage)
        <p class="text-xs text-red-600 dark:text-red-400 mt-1 font-medium">{{ $errorMessage }}</p>
    @elseif ($hint)
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ $hint }}</p>
    @endif
</div>

<script>
    (function () {
        const wrapper = document.getElementById('{{ $wrapperId }}');
        if (!wrapper) return;

        const nativeSelect = wrapper.querySelector('[data-native-select]');
        const trigger = wrapper.querySelector('[data-select-trigger]');
        const labelEl = wrapper.querySelector('[data-select-label]');
        const chevron = wrapper.querySelector('[data-select-chevron]');
        const dropdown = wrapper.querySelector('[data-select-dropdown]');
        const searchInput = wrapper.querySelector('[data-select-search]');
        const optionsList = wrapper.querySelector('[data-select-options]');
        const emptyEl = wrapper.querySelector('[data-select-empty]');
        const defaultPlaceholder = @json($placeholder ?? 'Pilih...');

        function renderOptions(filter = '') {
            optionsList.innerHTML = '';
            const term = filter.trim().toLowerCase();
            let visibleCount = 0;

            Array.from(nativeSelect.options).forEach((opt) => {
                if (opt.disabled && opt.value === '') return;

                const text = opt.textContent.trim();
                if (term && !text.toLowerCase().includes(term)) return;

                visibleCount++;
                const isSelected = opt.value === nativeSelect.value && nativeSelect.value !== '';

                const li = document.createElement('li');
                li.className = [
                    'px-3.5 py-2 text-sm cursor-pointer flex items-center justify-between gap-2 transition-colors',
                    isSelected
                        ? 'bg-primary/10 dark:bg-primary/20 text-primary dark:text-primary-light font-medium'
                        : 'text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-800'
                ].join(' ');

                const span = document.createElement('span');
                span.className = 'truncate';
                span.textContent = text;
                li.appendChild(span);

                if (isSelected) {
                    li.insertAdjacentHTML('beforeend', '<svg class="w-4 h-4 shrink-0 text-primary dark:text-primary-light" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>');
                }

                li.addEventListener('click', () => {
                    nativeSelect.value = opt.value;
                    nativeSelect.dispatchEvent(new Event('change', { bubbles: true }));
                    syncLabel();
                    closeDropdown();
                });

                optionsList.appendChild(li);
            });

            if (visibleCount === 0) {
                emptyEl.classList.remove('hidden');
            } else {
                emptyEl.classList.add('hidden');
            }
        }

        function syncLabel() {
            const selectedOption = nativeSelect.options[nativeSelect.selectedIndex];
            if (selectedOption && selectedOption.value !== '') {
                labelEl.textContent = selectedOption.textContent.trim();
                labelEl.classList.remove('text-gray-400', 'dark:text-gray-500');
                labelEl.classList.add('text-gray-800', 'dark:text-gray-100');
            } else {
                labelEl.textContent = defaultPlaceholder;
                labelEl.classList.add('text-gray-400', 'dark:text-gray-500');
                labelEl.classList.remove('text-gray-800', 'dark:text-gray-100');
            }
        }

        function openDropdown() {
            if (trigger.disabled) return;
            dropdown.classList.remove('hidden');
            chevron.classList.add('rotate-180');
            renderOptions(searchInput ? searchInput.value : '');
            if (searchInput) {
                setTimeout(() => searchInput.focus(), 10);
            }
        }

        function closeDropdown() {
            dropdown.classList.add('hidden');
            chevron.classList.remove('rotate-180');
            if (searchInput) {
                searchInput.value = '';
            }
        }

        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            if (dropdown.classList.contains('hidden')) {
                openDropdown();
            } else {
                closeDropdown();
            }
        });

        if (searchInput) {
            searchInput.addEventListener('input', (e) => {
                renderOptions(e.target.value);
            });
            searchInput.addEventListener('click', (e) => e.stopPropagation());
        }

        document.addEventListener('click', (e) => {
            if (!wrapper.contains(e.target)) {
                closeDropdown();
            }
        });

        const form = wrapper.closest('form');
        nativeSelect.addEventListener('change', syncLabel);
        if (form) {
            form.addEventListener('reset', () => {
                setTimeout(syncLabel, 0);
            });
        }

        syncLabel();
    })();
</script>
