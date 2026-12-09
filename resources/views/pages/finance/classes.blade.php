<x-layout.main title="Tagihan SPP">
    <header class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <h1 class="font-semibold text-fg">Tagihan & Penetapan SPP</h1>
        <x-ui.button :href="route('spp.batches')" variant="outline" size="sm">Riwayat Penerbitan</x-ui.button>
    </header>
    <hr class="my-5 border-line">
    @include('pages.finance.feedback')
    <x-ui.card title="Daftar Kelas">
        <p class="mb-4 text-sm text-fg-muted">Buka kelas untuk menetapkan tarif siswa dan menyiapkan tagihan bulanan.</p>
        @include('pages.finance.filter')
        <x-ui.datatable :headers="['Kelas', 'Wali Kelas', 'Jumlah Siswa', 'Aksi']" :paginator="$classrooms" :query-params="['academic_year_id' => $year?->id, 'major_id' => request('major_id'), 'period' => $period]" search-placeholder="Cari tingkat atau jurusan...">
            @forelse ($classrooms as $item)
                <tr class="text-center">
                    <td class="px-4 py-3 font-semibold">{{ \App\Support\ClassroomName::of($item) }}</td>
                    <td class="px-4 py-3">{{ $item->teacher?->name ?? '—' }}</td>
                    <td class="px-4 py-3">{{ $item->class_enrollments_count }}</td>
                    <td class="px-4 py-3"><x-ui.button :href="route('spp.index', ['academic_year_id' => $year?->id, 'classroom_id' => $item->id, 'period' => $period])" size="sm" variant="outline">Buka Kelas</x-ui.button></td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-8 text-center text-fg-muted">Belum ada kelas pada tahun ajaran ini.</td></tr>
            @endforelse
        </x-ui.datatable>
    </x-ui.card>
</x-layout.main>
