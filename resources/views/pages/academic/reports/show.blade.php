<x-layout.main title="Rapor Siswa">
    <style>@media print { body * { visibility: hidden; } #report-print, #report-print * { visibility: visible; } #report-print { position: absolute; left: 0; top: 0; width: 100%; color: black; background: white; } .report-actions { display: none !important; } }</style>
    <header class="mb-3 flex flex-wrap items-center justify-between gap-3 report-actions"><h1 class="font-semibold text-gray-800 dark:text-gray-200">Rapor Siswa</h1><div class="flex gap-2"><x-ui.button :href="route('reports.index', ['semester_id' => $report->semester_id, 'classroom_id' => $report->enrollment->classroom_id])" variant="outline"><x-lucide-arrow-left class="w-4 h-4" />Kembali</x-ui.button>@if ($report->status === 'published')<x-ui.button onclick="window.print()"><x-lucide-printer class="w-4 h-4" />Cetak Rapor</x-ui.button>@endif</div></header>
    <hr class="border-gray-200 dark:border-gray-800 my-5 report-actions">
    @include('pages.academic.grades.feedback')
    @if ($report->status !== 'published')<x-ui.alert type="warning" class="mb-4">Draf revisi. Nilai berikut berasal dari penerbitan sebelumnya.</x-ui.alert>@endif
    <div id="report-print" class="space-y-5">
        @if (($report->attendance_snapshot['missing'] ?? 0) > 0)<x-ui.alert type="warning">{{ $report->attendance_snapshot['missing'] }} pertemuan belum memiliki catatan absensi siswa ini.</x-ui.alert>@endif
        <x-ui.card title="Laporan Hasil Belajar">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm mb-5">
                @foreach (['name' => 'Nama', 'nis' => 'NIS', 'classroom' => 'Kelas', 'academic_year' => 'Tahun Ajaran', 'semester' => 'Semester', 'homeroom_teacher' => 'Wali Kelas'] as $field => $label)<p><span class="text-gray-500">{{ $label }}:</span> {{ $report->identity_snapshot[$field] ?? '—' }}</p>@endforeach
                <p>Revisi: {{ $report->revision }} · Terbit: {{ $report->published_at?->format('d/m/Y') }}</p>
            </div>
            <x-ui.table :headers="['Mata Pelajaran', 'Aktivitas', 'Tugas', 'Ujian', 'Nilai Akhir', 'KKM', 'Ketuntasan', 'Deskripsi']">
                @foreach ($report->items as $item)
                    <tr class="text-center"><td class="px-4 py-3">{{ $item->subject_name }}</td>@foreach (['activity', 'lesson', 'exam'] as $component)<td class="px-4 py-3">{{ $item->calculation['components'][$component] ?? '—' }}</td>@endforeach<td class="px-4 py-3 font-semibold">{{ $item->final_score }}</td><td class="px-4 py-3">{{ $item->kkm }}</td><td class="px-4 py-3">{{ $item->final_score >= $item->kkm ? 'Tuntas' : 'Belum tuntas' }}</td><td class="px-4 py-3">{{ $item->description ?? '—' }}</td></tr>
                @endforeach
            </x-ui.table>
            <div class="mt-5 text-sm space-y-2"><p class="font-medium">Kehadiran (pertemuan pelajaran)</p><p>Hadir: {{ $report->attendance_snapshot['hadir'] ?? 0 }} · Sakit: {{ $report->attendance_snapshot['sakit'] ?? 0 }} · Izin: {{ $report->attendance_snapshot['izin'] ?? 0 }} · Alpa: {{ $report->attendance_snapshot['alpa'] ?? 0 }}</p><p>Catatan wali kelas: {{ $report->homeroom_note ?? '—' }}</p>@if ($decision)<p class="font-semibold">Keputusan akhir tahun: {{ ucfirst(str_replace('_', ' ', $decision->final_decision)) }}</p>@endif</div>
        </x-ui.card>
    </div>
    @if ($report->status === 'published' && (! auth()->user()->student || app(\App\Services\Academic\AcademicAccess::class)->isAdmin(auth()->user())))
        <div class="mt-5 report-actions"><x-ui.card title="Revisi Rapor"><form action="{{ route('reports.reopen', $report) }}" method="POST" class="flex flex-wrap items-end gap-3">@csrf<div class="w-full sm:w-80"><x-ui.input name="reason" label="Alasan revisi rapor" required /></div><x-ui.button type="submit" variant="outline">Buka Kembali Rapor</x-ui.button></form></x-ui.card></div>
    @endif
    @if (! auth()->user()->student || app(\App\Services\Academic\AcademicAccess::class)->isAdmin(auth()->user()))
        <details class="mt-5 report-actions rounded-xl border border-gray-200 dark:border-gray-800 p-5"><summary class="cursor-pointer font-medium">Riwayat Penerbitan dan Revisi</summary><div class="space-y-4 mt-4">
            @foreach ($history as $entry)
                <div class="text-sm border-b border-gray-200 dark:border-gray-800 pb-3"><p>{{ $entry->created_at->format('d/m/Y H:i') }} · {{ $entry->action === 'report.published' ? 'Rapor diterbitkan' : 'Rapor dibuka kembali' }} · {{ $entry->reason }}</p>
                    @if ($entry->before && isset($entry->before['items']))<p class="mt-2">Nilai sebelum revisi (versi {{ $entry->before['revision'] }}):</p>@foreach ($entry->before['items'] as $oldItem)<p>{{ $oldItem['subject_name'] }}: {{ $oldItem['final_score'] }} · KKM {{ $oldItem['kkm'] }}</p>@endforeach @endif
                </div>
            @endforeach
        </div></details>
    @endif
</x-layout.main>
