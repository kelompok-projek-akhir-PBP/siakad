<x-layout.main title="Mata Pelajaran">
    <header class="mb-3">
        <h1 class="font-semibold text-gray-800 dark:text-gray-200">Mata Pelajaran</h1>
        <hr class="border-gray-200 dark:border-gray-800 my-5">
    </header>
    <div class="grid grid-cols-12 gap-4">
        <div class="col-span-12 md:col-span-4">
            @can('master-data.subject.create')
            <x-ui.card title="Buat Mata Pelajaran Baru">
                <form action="{{ route('subjects.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <x-ui.input
                            name="name"
                            id="name"
                            type="text"
                            label="Nama Mata Pelajaran"
                            placeholder="Contoh: Matematika"
                            value="{{ old('name') }}"
                            required
                        />
                    </div>
                    <div class="mb-3">
                        <x-ui.input
                            name="kkm"
                            id="kkm"
                            type="number"
                            label="KKM"
                            placeholder="Contoh: 75"
                            value="{{ old('kkm', 75) }}"
                            required
                        />
                    </div>
                    <div class="grid grid-cols-12 gap-2 mb-3">
                        <div class="col-span-4">
                            <x-ui.input
                                name="weight_activity"
                                id="weight_activity"
                                type="number"
                                label="Bobot Aktif (%)"
                                value="{{ old('weight_activity', 20) }}"
                                required
                            />
                        </div>
                        <div class="col-span-4">
                            <x-ui.input
                                name="weight_lesson"
                                id="weight_lesson"
                                type="number"
                                label="Bobot Tugas (%)"
                                value="{{ old('weight_lesson', 30) }}"
                                required
                            />
                        </div>
                        <div class="col-span-4">
                            <x-ui.input
                                name="weight_exam"
                                id="weight_exam"
                                type="number"
                                label="Bobot Ujian (%)"
                                value="{{ old('weight_exam', 50) }}"
                                required
                            />
                        </div>
                    </div>
                    <div class="mb-3 text-end">
                        <input id="is_active" name="is_active_checkbox" type="checkbox" class="rounded border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-primary focus:ring-primary">
                        <label for="is_active" class="select-none cursor-pointer text-sm text-gray-700 dark:text-gray-300">Mata Pelajaran Aktif</label>
                    </div>
                    <div class="my-5 grid grid-cols-12 gap-2">
                        <div class="col-span-12">
                            <x-ui.button type="submit" variant="primary" class="w-full">Kirim</x-ui.button>
                        </div>
                        <div class="col-span-12">
                            <x-ui.button type="reset" variant="outline" class="w-full">Reset</x-ui.button>
                        </div>
                    </div>
                </form>
            </x-ui.card>
            @endcan
        </div>
        <div class="col-span-12 md:col-span-8">
            <x-ui.card title="Data Mata Pelajaran">
                <x-ui.datatable
                    :headers="['No', 'Nama', 'KKM', 'Bobot (A/T/U)', 'Aktif', 'Aksi']"
                    :search-url="route('subjects.index')"
                    :bulk-delete-url="auth()->user()?->can('master-data.subject.delete') ? route('subjects.destroy', 'bulk') : null"
                    search-placeholder="Cari Mata Pelajaran..."
                    :paginator="$subjects"
                    empty-message="Belum ada data mata pelajaran."
                >
                    @foreach ($subjects as $index => $item)
                        <tr class="text-center">
                            <td class="px-4 py-3">
                                <input
                                    type="checkbox"
                                    value="{{ $item->id }}"
                                    data-row-checkbox
                                    class="rounded border-gray-300 dark:border-gray-600 dark:bg-gray-800 text-primary focus:ring-primary cursor-pointer"
                                >
                            </td>
                            <td class="p-3">{{ $subjects->firstItem() + $index }}</td>
                            <td class="text-left font-medium text-gray-800 dark:text-gray-100">{{ $item->name }}</td>
                            <td>{{ $item->kkm }}</td>
                            <td>{{ $item->weight_activity }}% / {{ $item->weight_lesson }}% / {{ $item->weight_exam }}%</td>
                            <td>
                                @if ($item->is_active)
                                    <x-ui.badge variant="success">
                                        <x-lucide-check-circle class="w-3.5 h-3.5" />
                                        Aktif
                                    </x-ui.badge>
                                @else
                                    <x-ui.badge variant="danger">
                                        <x-lucide-x-circle class="w-3.5 h-3.5" />
                                        Tidak Aktif
                                    </x-ui.badge>
                                @endif
                            </td>
                            <td class="px-3">
                                <div class="flex gap-1 items-center justify-center">
                                    @can('master-data.subject.edit')
                                    <x-ui.button onclick="window.location.href='{{ route('subjects.edit', $item->id) }}'" type="button" variant="primary" size="sm">
                                        <x-lucide-pencil class="w-4 h-4" />
                                    </x-ui.button>
                                    @endcan
                                    @can('master-data.subject.delete')
                                    <form action="{{ route('subjects.destroy', $item->id) }}" method="POST" class="delete-form">
                                        @csrf
                                        @method('DELETE')
                                        <x-ui.button type="submit" variant="danger" size="sm">
                                            <x-lucide-trash class="w-4 h-4" />
                                        </x-ui.button>
                                    </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-ui.datatable>
            </x-ui.card>
        </div>
    </div>
</x-layout.main>
