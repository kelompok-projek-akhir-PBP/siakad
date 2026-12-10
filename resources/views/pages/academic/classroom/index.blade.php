@use('App\Support\ClassroomName')

<x-layout.main title="Kelas">
    <x-ui.page-header title="Kelas" subtitle="Rombongan belajar per tahun ajaran beserta wali kelas dan siswanya.">
        <x-slot:actions>
            <x-ui.button :href="route('classrooms.create')">
                <x-lucide-plus class="h-4 w-4" /> Tambah kelas
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card>
        <x-ui.datatable
            :headers="['No', ['label' => 'Kelas', 'align' => 'left'], ['label' => 'Tahun Ajaran', 'align' => 'left'], ['label' => 'Wali Kelas', 'align' => 'left'], 'Siswa', 'Aksi']"
            :search-url="route('classrooms.index')"
            :bulk-delete-url="route('classrooms.destroy', 'bulk')"
            search-placeholder="Cari tingkat, rombel, atau jurusan..."
            :paginator="$classrooms"
        >
            <x-slot:filters>
                <div class="w-full sm:w-48">
                    <x-ui.select name="academic_year_id" onchange="this.form.submit()">
                        <x-ui.option value="" :selected="$selectedAcademicYearId === ''">Semua tahun ajaran</x-ui.option>
                        @foreach ($academicYears as $year)
                            <x-ui.option value="{{ $year->id }}" :selected="$selectedAcademicYearId == $year->id">
                                {{ $year->name }}{{ $year->is_active ? ' (aktif)' : '' }}
                            </x-ui.option>
                        @endforeach
                    </x-ui.select>
                </div>
                <div class="w-full sm:w-52">
                    <x-ui.select name="major_id" onchange="this.form.submit()">
                        <x-ui.option value="" :selected="empty($selectedMajorId)">Semua jurusan</x-ui.option>
                        @foreach ($majors as $major)
                            <x-ui.option value="{{ $major->id }}" :selected="$selectedMajorId == $major->id">
                                {{ $major->name }} ({{ $major->abbrevation }})
                            </x-ui.option>
                        @endforeach
                    </x-ui.select>
                </div>
            </x-slot:filters>

            @foreach ($classrooms as $index => $item)
                <tr class="text-center">
                    <td class="px-4 py-3">
                        <input type="checkbox" value="{{ $item->id }}" data-row-checkbox class="cursor-pointer rounded border-line-strong accent-primary">
                    </td>
                    <td>{{ $classrooms->firstItem() + $index }}</td>
                    <td class="text-left">
                        <p class="font-semibold text-fg">{{ ClassroomName::of($item) }}</p>
                        <p class="mt-0.5 text-xs text-fg-muted">{{ $item->major?->name ?? '-' }}</p>
                    </td>
                    <td class="text-left text-fg-soft">{{ $item->academic_year?->name ?? '-' }}</td>
                    <td class="text-left text-fg-soft">{{ $item->teacher?->name ?? '-' }}</td>
                    <td><x-ui.badge variant="light" size="sm">{{ $item->class_enrollments_count }} siswa</x-ui.badge></td>
                    <td>
                        <div class="flex items-center justify-center gap-0.5">
                            <x-ui.icon-button icon="pencil" title="Edit" :href="route('classrooms.edit', $item->id)" />
                            <form action="{{ route('classrooms.destroy', $item->id) }}" method="POST" class="delete-form">
                                @csrf
                                @method('DELETE')
                                <x-ui.icon-button icon="trash-2" title="Hapus" tone="danger" type="submit" />
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-ui.datatable>
    </x-ui.card>
</x-layout.main>