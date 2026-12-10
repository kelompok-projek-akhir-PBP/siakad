<x-layout.main title="Siswa">
    <x-ui.page-header title="Siswa" subtitle="Data induk siswa. Penempatan kelas dikelola di menu Kelas.">
        <x-slot:actions>
            <x-ui.button variant="outline" :href="route('students.import')">
                <x-lucide-upload class="h-4 w-4" /> Import
            </x-ui.button>
            <x-ui.button :href="route('students.create')">
                <x-lucide-plus class="h-4 w-4" /> Tambah siswa
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card>
        <x-ui.datatable
            :headers="['No', ['label' => 'Siswa', 'align' => 'left'], 'L/P', 'Jurusan', ['label' => 'Telepon', 'align' => 'left'], 'Status', 'Aksi']"
            :search-url="route('students.index')"
            :bulk-delete-url="route('students.destroy', 'bulk')"
            search-placeholder="Cari nama, NIS, atau telepon..."
            :paginator="$students"
        >
            <x-slot:filters>
                <div class="w-full sm:w-56">
                    <x-ui.select name="major_id" onchange="this.form.submit()">
                        <x-ui.option value="">Semua jurusan</x-ui.option>
                        @foreach ($majors as $major)
                            <x-ui.option value="{{ $major->id }}" :selected="request('major_id') == $major->id">
                                {{ $major->name }} ({{ $major->abbrevation }})
                            </x-ui.option>
                        @endforeach
                    </x-ui.select>
                </div>
            </x-slot:filters>

            @foreach ($students as $index => $item)
                <tr class="text-center">
                    <td class="px-4 py-3">
                        <input type="checkbox" value="{{ $item->id }}" data-row-checkbox class="cursor-pointer rounded border-line-strong accent-primary">
                    </td>
                    <td>{{ $students->firstItem() + $index }}</td>
                    <td class="text-left">
                        <x-ui.person :name="$item->name" :subtitle="$item->nis" :avatar="$item->user?->avatar_url" />
                    </td>
                    <td>{{ $item->gender }}</td>
                    <td><x-ui.badge variant="light" size="sm">{{ $item->major?->abbrevation ?? '-' }}</x-ui.badge></td>
                    <td class="text-left text-fg-soft">{{ $item->phone }}</td>
                    <td><x-ui.person-status :status="$item->status" /></td>
                    <td>
                        <div class="flex items-center justify-center gap-0.5">
                            <x-ui.icon-button icon="pencil" title="Edit" :href="route('students.edit', $item->id)" />
                            <form action="{{ route('students.destroy', $item->id) }}" method="POST" class="delete-form"
                                  data-text="Siswa yang sudah punya data akademik tidak bisa dihapus permanen.">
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