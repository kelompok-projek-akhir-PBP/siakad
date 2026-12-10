<x-layout.main title="Dashboard">
    <header class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-lg font-semibold text-fg">Selamat datang, {{ $user->name }}</h1><p class="mt-1 text-sm text-fg-muted">Ringkasan akademik sekolah dan kegiatan semester aktif.</p></div>
        <x-ui.badge variant="light">{{ $semester ? $semester->academic_year->name.' · '.ucfirst($semester->type) : 'Belum ada semester aktif' }}</x-ui.badge>
    </header>
    <div class="space-y-5">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($counts as $label => $count)
                <x-ui.card><p class="text-sm text-fg-muted">{{ $label }}</p><p class="mt-2 text-3xl font-semibold text-fg">{{ number_format($count, 0, ',', '.') }}</p><p class="mt-1 text-xs text-fg-muted">{{ in_array($label, ['Kelas', 'Penugasan Mengajar']) ? 'Semester aktif' : 'Seluruh sekolah' }}</p></x-ui.card>
            @endforeach
        </div>
        @if ($finance)
            <x-ui.card title="Ringkasan Keuangan SPP">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    @foreach ($finance as $label => $amount)
                        <div class="rounded-xl border border-line bg-surface-muted/50 p-4"><p class="text-sm text-fg-muted">{{ $label }}</p><p class="mt-2 text-xl font-semibold text-fg">Rp{{ number_format($amount, 0, ',', '.') }}</p></div>
                    @endforeach
                </div>
                <p class="mt-4 text-xs text-fg-muted">Belum lunas dan tunggakan mencakup seluruh periode. Pembayaran bulan ini dihitung berdasarkan tanggal pembayaran, sebelum biaya gateway.</p>
                <div class="mt-4"><x-ui.button :href="route('spp.report')" variant="outline" size="sm">Laporan SPP</x-ui.button></div>
            </x-ui.card>
        @endif
        <div class="grid grid-cols-1 items-start gap-5 xl:grid-cols-3">
            <div class="xl:col-span-2">
                <x-ui.card title="Kelas Tahun Ajaran Aktif">
                    <x-ui.table :headers="['Kelas', 'Wali Kelas', 'Siswa']" empty-title="Belum ada kelas pada tahun ajaran aktif.">
                        @foreach ($classrooms as $classroom)
                            <tr class="text-center"><td class="font-medium">{{ \App\Support\ClassroomName::of($classroom) }}</td><td>{{ $classroom->teacher?->name ?? 'Belum ditetapkan' }}</td><td>{{ $classroom->class_enrollments_count }}</td></tr>
                        @endforeach
                    </x-ui.table>
                    <p class="mt-3 text-xs text-fg-muted">Menampilkan maksimal 8 kelas.</p>
                </x-ui.card>
            </div>
            <x-ui.card title="Penerbitan Rapor">
                <p class="text-4xl font-semibold text-primary">{{ $publishedReports }}</p><p class="mt-2 text-sm text-fg-muted">rapor sudah terbit pada semester aktif.</p>
                @if ($user->hasRole('admin'))
                    <div class="mt-5 flex flex-wrap gap-2"><x-ui.button :href="route('reports.index')" variant="outline" size="sm">Kelola Rapor</x-ui.button><x-ui.button :href="route('grades.index')" variant="outline" size="sm">Penilaian</x-ui.button></div>
                @endif
                @unless ($semester)
                    <x-ui.alert type="warning" class="mt-5">Tetapkan semester aktif agar jadwal, penugasan, dan rapor tampil pada dashboard.</x-ui.alert>
                @endunless
            </x-ui.card>
        </div>
    </div>
</x-layout.main>
