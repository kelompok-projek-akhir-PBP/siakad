<x-layout.main title="Semester">
    <header class="mb-3">
        <h1 class="font-semibold text-gray-800 dark:text-gray-200">Semester</h1>
        <hr class="border-gray-200 dark:border-gray-800 my-5">
    </header>
    <div class="grid grid-cols-12 gap-4">
        <div class="col-span-12 md:col-span-4">
            @can('master-data.semester.create')
            <x-ui.card title="Buat Semester Baru">
                <form action="{{ route('semesters.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <x-ui.select name="academic_year_id" id="academic_year_id" label="Tahun Ajaran" placeholder="Pilih Tahun Ajaran" required>
                            @foreach ($academicYears as $year)
                                <x-ui.option value="{{ $year->id }}" :selected="old('academic_year_id') == $year->id">
                                    {{ $year->name }}
                                </x-ui.option>
                            @endforeach
                        </x-ui.select>
                    </div>
                    <div class="mb-3">
                        <x-ui.select name="type" id="type" label="Tipe Semester" placeholder="Pilih Tipe" required>
                            <x-ui.option value="ganjil" :selected="old('type') === 'ganjil'">Ganjil</x-ui.option>
                            <x-ui.option value="genap" :selected="old('type') === 'genap'">Genap</x-ui.option>
                        </x-ui.select>
                    </div>
                    <div class="grid grid-cols-12 gap-4 mb-3">
                        <div class="col-span-12 md:col-span-6">
                            <x-ui.input
                                name="start_date"
                                id="start_date"
                                type="date"
                                label="Tanggal Mulai"
                                value="{{ old('start_date') }}"
                                required
                            />
                        </div>
                        <div class="col-span-12 md:col-span-6">
                            <x-ui.input
                                name="end_date"
                                id="end_date"
                                type="date"
                                label="Tanggal Selesai"
                                value="{{ old('end_date') }}"
                                required
                            />
                        </div>
                    </div>
                    <div class="mb-3 text-end">
                        <input id="is_active" name="is_active_checkbox" type="checkbox" class="rounded border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-primary focus:ring-primary">
                        <label for="is_active" class="select-none cursor-pointer text-sm text-gray-700 dark:text-gray-300">Semester Aktif</label>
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
            <x-ui.card title="Data Semester">
                <x-ui.datatable
                    :headers="['No', 'Tahun Ajaran', 'Tipe', 'Tanggal Mulai', 'Tanggal Selesai', 'Aktif', 'Aksi']"
                    :search-url="route('semesters.index')"
                    :bulk-delete-url="auth()->user()?->can('master-data.semester.delete') ? route('semesters.destroy', 'bulk') : null"
                    search-placeholder="Cari Semester (ganjil/genap)..."
                    :paginator="$semesters"
                    empty-message="Belum ada data semester."
                >
                    @foreach ($semesters as $index => $item)
                        <tr class="text-center">
                            <td class="px-4 py-3">
                                <input
                                    type="checkbox"
                                    value="{{ $item->id }}"
                                    data-row-checkbox
                                    class="rounded border-gray-300 dark:border-gray-600 dark:bg-gray-800 text-primary focus:ring-primary cursor-pointer"
                                >
                            </td>
                            <td class="p-3">{{ $semesters->firstItem() + $index }}</td>
                            <td>{{ $item->academic_year?->name ?? '-' }}</td>
                            <td class="capitalize">{{ $item->type }}</td>
                            <td>{{ \Carbon\Carbon::parse($item->start_date)->locale('id')->translatedFormat('d F Y') }}</td>
                            <td>{{ \Carbon\Carbon::parse($item->end_date)->locale('id')->translatedFormat('d F Y') }}</td>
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
                                    @can('master-data.semester.edit')
                                    <x-ui.button onclick="window.location.href='{{ route('semesters.edit', $item->id) }}'" type="button" variant="primary" size="sm">
                                        <x-lucide-pencil class="w-4 h-4" />
                                    </x-ui.button>
                                    @endcan
                                    @can('master-data.semester.delete')
                                    <form action="{{ route('semesters.destroy', $item->id) }}" method="POST" class="delete-form">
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
