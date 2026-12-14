@php $isAdminView = ($role ?? null) === 'admin'; @endphp

@unless ($semester || $isAdminView)
    <x-ui.alert type="info" class="mb-4">Belum ada semester aktif.</x-ui.alert>
@endunless

<div class="space-y-4 {{ $isAdminView ? 'mt-4' : '' }}">
    @unless ($isAdminView)
        <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
            @php
                $statIcons = ['Siswa Aktif' => 'users', 'Guru Aktif' => 'user-check', 'Kelas' => 'school', 'Penugasan Mengajar' => 'book-open'];
            @endphp
            @foreach ($counts as $label => $count)
                <x-ui.stat :label="$label" :value="number_format($count, 0, ',', '.')" :icon="$statIcons[$label] ?? 'chart-column'" :hint="in_array($label, ['Kelas', 'Penugasan Mengajar']) ? 'Semester aktif' : 'Seluruh sekolah'" />
            @endforeach
        </div>
    @endunless

    @if ($finance)
        <x-ui.card title="Ringkasan keuangan SPP" subtitle="Belum lunas dan tunggakan mencakup semua periode. Pembayaran bulan ini dihitung dari tanggal bayar.">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                @foreach ($finance as $label => $amount)
                    <div class="rounded-xl border border-line bg-surface-muted/50 p-4">
                        <p class="text-sm text-fg-muted">{{ $label }}</p>
                        <p class="mt-1.5 text-xl font-semibold text-fg">Rp{{ number_format($amount, 0, ',', '.') }}</p>
                    </div>
                @endforeach
            </div>
            <div class="mt-4">
                <x-ui.button :href="route('spp.report')" variant="outline" size="sm">Buka laporan SPP</x-ui.button>
            </div>
        </x-ui.card>
    @endif

    <div class="grid grid-cols-1 items-start gap-4 xl:grid-cols-3">
        <div class="xl:col-span-2">
            <x-ui.card title="Kelas tahun ajaran aktif" subtitle="Menampilkan maksimal 8 kelas">
                <x-ui.table :headers="[['label' => 'Kelas'], ['label' => 'Wali kelas'], ['label' => 'Siswa', 'align' => 'center']]" empty-title="Belum ada kelas pada tahun ajaran aktif.">
                    @foreach ($classrooms as $classroom)
                        <tr>
                            <td class="font-medium text-fg">{{ \App\Support\ClassroomName::of($classroom) }}</td>
                            <td>{{ $classroom->teacher?->name ?? 'Belum ditetapkan' }}</td>
                            <td class="text-center">{{ $classroom->class_enrollments_count }}</td>
                        </tr>
                    @endforeach
                </x-ui.table>
            </x-ui.card>
        </div>

        <x-ui.card title="Penerbitan rapor">
            <p class="text-4xl font-semibold text-primary dark:text-primary-light">{{ $publishedReports }}</p>
            <p class="mt-2 text-sm text-fg-muted">rapor sudah terbit pada semester aktif.</p>
            @if ($isAdminView)
                <div class="mt-5 flex flex-wrap gap-2">
                    <x-ui.button :href="route('reports.index')" variant="outline" size="sm">Kelola rapor</x-ui.button>
                    <x-ui.button :href="route('grades.index')" variant="outline" size="sm">Penilaian</x-ui.button>
                </div>
            @endif
        </x-ui.card>
    </div>
</div>
