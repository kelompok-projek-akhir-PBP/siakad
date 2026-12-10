<x-layout.main title="Kelas">
    <header class="mb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-semibold text-gray-800 dark:text-gray-200">Kelas</h1>
        </div>
        <div>
            @can('academic.classroom.create')
            <x-ui.button href="{{ route('classrooms.create') }}" variant="primary">
                <x-lucide-plus class="w-4 h-4" />
                Tambah Kelas
            </x-ui.button>
            @endcan
        </div>
    </header>
    <hr class="border-gray-200 dark:border-gray-800 my-5">

    <x-ui.card title="Data Kelas">
        <form method="GET" action="{{ route('classrooms.index') }}" class="mb-4 flex flex-wrap items-end gap-2">
            @if (request('search'))
                <input type="hidden" name="search" value="{{ request('search') }}">
            @endif
            @if (request('per_page'))
                <input type="hidden" name="per_page" value="{{ request('per_page') }}">
            @endif
            <div class="w-full sm:w-48">
                <x-ui.select name="academic_year_id" id="filter_academic_year_id" label="Tahun Ajaran" placeholder="Semua Tahun Ajaran">
                    <x-ui.option value="" :selected="$selectedAcademicYearId === ''">Semua Tahun Ajaran</x-ui.option>
                    @foreach ($academicYears as $year)
                        <x-ui.option value="{{ $year->id }}" :selected="$selectedAcademicYearId == $year->id">
                            {{ $year->name }} {{ $year->is_active ? '(Aktif)' : '' }}
                        </x-ui.option>
                    @endforeach
                </x-ui.select>
            </div>
            <div class="w-full sm:w-52">
                <x-ui.select name="major_id" id="filter_major_id" label="Jurusan" placeholder="Semua Jurusan">
                    <x-ui.option value="" :selected="empty($selectedMajorId)">Semua Jurusan</x-ui.option>
                    @foreach ($majors as $major)
                        <x-ui.option value="{{ $major->id }}" :selected="$selectedMajorId == $major->id">
                            {{ $major->name }} ({{ $major->abbrevation }})
                        </x-ui.option>
                    @endforeach
                </x-ui.select>
            </div>
            <div class="flex items-center gap-2">
                <x-ui.button type="submit" variant="primary">Filter</x-ui.button>
                @if (request()->has('academic_year_id') || request('major_id'))
                    <x-ui.button href="{{ route('classrooms.index') }}" variant="outline">Reset</x-ui.button>
                @endif
            </div>
        </form>

                <x-ui.datatable
                    :headers="['No', 'Nama Kelas', 'Tahun Ajaran', 'Jurusan', 'Wali Kelas', 'Jumlah Siswa', 'Aksi']"
                    :search-url="route('classrooms.index')"
                    :query-params="['academic_year_id' => $selectedAcademicYearId ?? '', 'major_id' => $selectedMajorId]"
                    :bulk-delete-url="auth()->user()?->can('academic.classroom.delete') ? route('classrooms.destroy', 'bulk') : null"
                    search-placeholder="Cari tingkat, rombel, atau jurusan..."
                    :paginator="$classrooms"
                    empty-message="Belum ada data kelas."
                >
                    @forelse ($classrooms as $index => $item)
                        <tr class="text-center">
                            <td class="px-4 py-3">
                                <input
                                    type="checkbox"
                                    value="{{ $item->id }}"
                                    data-row-checkbox
                                    class="rounded border-gray-300 dark:border-gray-600 dark:bg-gray-800 text-primary focus:ring-primary cursor-pointer"
                                >
                            </td>
                            <td class="p-3">{{ $classrooms->firstItem() + $index }}</td>
                            <td class="font-semibold text-gray-800 dark:text-gray-100">
                                {{ $item->grade_level }} {{ $item->major?->abbrevation ?? '' }} {{ $item->class_number }}
                            </td>
                            <td>{{ $item->academic_year?->name ?? '-' }}</td>
                            <td>{{ $item->major?->name ?? '-' }}</td>
                            <td>{{ $item->teacher?->name ?? '-' }}</td>
                            <td>
                                <x-ui.badge variant="primary">{{ $item->class_enrollments_count }} Siswa</x-ui.badge>
                            </td>
                            <td class="px-3">
                                <div class="flex gap-1 items-center justify-center">
                                    @can('academic.classroom.edit')
                                    <x-ui.button onclick="window.location.href='{{ route('classrooms.edit', $item->id) }}'" type="button" variant="primary" size="sm">
                                        <x-lucide-pencil class="w-4 h-4" />
                                    </x-ui.button>
                                    @endcan
                                    @can('academic.classroom.delete')
                                    <form action="{{ route('classrooms.destroy', $item->id) }}" method="POST" class="delete-form">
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
                    @empty
                        <tr>
                            <td colspan="8" class="p-6 text-center text-gray-500 dark:text-gray-400">
                                Belum ada data kelas.
                            </td>
                        </tr>
                    @endforelse
                </x-ui.datatable>
    </x-ui.card>
</x-layout.main>
