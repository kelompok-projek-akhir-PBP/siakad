<x-layout.main title="Kelola Ujian">
    <x-ui.page-header title="Kelola Ujian" subtitle="Buat ujian, susun soal, pilih kelas peserta, dan kelola token.">
        <x-slot:actions>
            <x-ui.button :href="route('cbt.admin.exams.create')">
                <x-lucide-plus class="h-4 w-4" /> Buat ujian
            </x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.filter-bar :action="route('cbt.admin.exams.index')">
        <div class="w-full sm:w-64">
            <x-ui.input name="search" label="Cari" icon="search" placeholder="Judul ujian..." value="{{ request('search') }}" />
        </div>
        <div class="w-full sm:w-44">
            <x-ui.select name="category" label="Kategori" onchange="this.form.submit()">
                <x-ui.option value="">Semua kategori</x-ui.option>
                @foreach (['UTS' => 'UTS', 'UAS' => 'UAS', 'LAINNYA' => 'Lainnya'] as $value => $label)
                    <x-ui.option :value="$value" :selected="request('category') === $value">{{ $label }}</x-ui.option>
                @endforeach
            </x-ui.select>
        </div>
        <div class="w-full sm:w-44">
            <x-ui.select name="status" label="Status" onchange="this.form.submit()">
                <x-ui.option value="">Semua status</x-ui.option>
                <x-ui.option value="draf" :selected="request('status') === 'draf'">Draf</x-ui.option>
                <x-ui.option value="diterbitkan" :selected="request('status') === 'diterbitkan'">Diterbitkan</x-ui.option>
            </x-ui.select>
        </div>
    </x-ui.filter-bar>

    <x-ui.table
        :headers="['No', ['label' => 'Ujian', 'align' => 'left'], ['label' => 'Jadwal', 'align' => 'left'], 'Soal', 'Kelas', 'Status', 'Aksi']"
        empty-title="Belum ada ujian"
        empty-description="Buat ujian pertama lewat tombol di kanan atas."
    >
        @foreach ($exams as $i => $exam)
            @php [$phaseLabel, $phaseVariant] = $exam->phase(); @endphp
            <tr>
                <td class="text-center">{{ $exams->firstItem() + $i }}</td>
                <td>
                    <a href="{{ route('cbt.admin.exams.show', $exam) }}" class="font-medium text-fg hover:text-primary dark:hover:text-primary-light">{{ $exam->title }}</a>
                    <div class="mt-1 flex items-center gap-2 text-xs text-fg-muted">
                        <span>{{ $exam->subject->name }}</span>
                        <x-ui.badge variant="light" size="sm">{{ $exam->category }}</x-ui.badge>
                    </div>
                </td>
                <td class="whitespace-nowrap text-xs text-fg-soft">{{ $exam->scheduleLabel() }}</td>
                <td class="text-center">{{ $exam->questions_count }}</td>
                <td class="text-center">{{ $exam->classrooms_count }}</td>
                <td class="text-center">
                    <x-ui.badge :variant="$phaseVariant" size="sm" dot>{{ $phaseLabel }}</x-ui.badge>
                </td>
                <td>
                    <div class="flex items-center justify-center gap-0.5">
                        <x-ui.icon-button icon="eye" title="Detail" :href="route('cbt.admin.exams.show', $exam)" />
                        <x-ui.icon-button icon="pencil" title="Edit" :href="route('cbt.admin.exams.edit', $exam)" />
                    </div>
                </td>
            </tr>
        @endforeach
    </x-ui.table>

    @if ($exams->total() > 0)
        <div class="mt-4 flex flex-col gap-2 text-xs text-fg-muted sm:flex-row sm:items-center sm:justify-between">
            <p>Menampilkan {{ $exams->firstItem() }}-{{ $exams->lastItem() }} dari {{ $exams->total() }} ujian</p>
            {{ $exams->links() }}
        </div>
    @endif
</x-layout.main>