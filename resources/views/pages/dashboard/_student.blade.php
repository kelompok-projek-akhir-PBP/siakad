@php
    $reasons = [
        'profile' => 'Akunmu belum terhubung dengan data siswa. Hubungi admin sekolah.',
        'semester' => 'Belum ada semester aktif. Hubungi admin sekolah.',
        'class' => 'Kamu belum ditempatkan di kelas pada tahun ajaran ini. Hubungi admin sekolah.',
    ];
@endphp

@if (! $data['ready'])
    <x-ui.alert type="info" title="Dashboard belum bisa ditampilkan">
        {{ $reasons[$data['reason']] ?? '' }}
    </x-ui.alert>
@else
    @php
        $examLabels = [
            'can_start' => ['Sedang dibuka', 'warning'],
            'in_progress' => ['Sedang dikerjakan', 'primary'],
            'upcoming' => ['Belum dibuka', 'neutral'],
        ];
        $activeExams = collect($data['exams'])->whereIn('state', ['can_start', 'in_progress'])->count();
    @endphp

    <div class="space-y-4">
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            @can('lms.belajar')
                <x-ui.tile :href="route('lms.learning.index')" icon="book-open" label="Ruang belajar" :badge="$data['pendingCount']" />
            @endcan
            @can('cbt.ikut')
                <x-ui.tile :href="route('cbt.exams.index')" icon="clipboard-check" label="Ujian saya" :badge="$activeExams" />
            @endcan
            @can('academic.report-card.self')
                <x-ui.tile :href="route('reports.index')" icon="file-text" label="Rapor" />
            @endcan
            @can('notifications.view')
                <x-ui.tile :href="route('notifications.index')" icon="bell" label="Notifikasi" :badge="$data['unread']" />
            @endcan
        </div>

        @if ($data['missed'] > 0)
            <x-ui.alert type="warning">
                Ada {{ $data['missed'] }} tugas yang lewat tenggat dan belum kamu kumpulkan.
            </x-ui.alert>
        @endif

        <div class="grid grid-cols-12 gap-4">
            <div class="col-span-12 space-y-4 lg:col-span-7">
                @include('pages.dashboard.schedule', ['isStudent' => true])

                <x-ui.card title="Tugas yang menunggu" subtitle="Diurutkan dari tenggat terdekat" flush>
                    @forelse ($data['pending'] as $item)
                        <a href="{{ route('lms.tasks.show', $item['task']) }}" class="flex items-center gap-3 border-b border-line px-5 py-3.5 last:border-b-0 hover:bg-surface-muted/60">
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-fg">{{ $item['task']->title }}</p>
                                <p class="mt-0.5 text-xs text-fg-muted">{{ $item['subject'] }}, tenggat {{ $item['task']->due_at->locale('id')->isoFormat('D MMM, HH.mm') }}</p>
                            </div>
                            @if ($item['task']->due_at->lessThan(now()->addDay()))
                                <x-ui.badge variant="danger" size="sm" dot>Segera</x-ui.badge>
                            @endif
                        </a>
                    @empty
                        <x-ui.empty icon="check" title="Tidak ada tugas yang menunggu" text="Tugas baru dari guru akan muncul di sini." />
                    @endforelse
                </x-ui.card>

                <x-ui.card title="Nilai terbaru" subtitle="Hasil tugas dan ujian yang sudah dirilis" flush>
                    @forelse ($data['scores'] as $score)
                        <a href="{{ $score['url'] }}" class="flex items-center gap-3 border-b border-line px-5 py-3.5 last:border-b-0 hover:bg-surface-muted/60">
                            <x-ui.badge :variant="$score['type'] === 'Ujian' ? 'secondary' : 'light'" size="sm">{{ $score['type'] }}</x-ui.badge>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-fg">{{ $score['title'] }}</p>
                                <p class="mt-0.5 text-xs text-fg-muted">{{ $score['subject'] }}, {{ $score['at']?->locale('id')->isoFormat('D MMM') }}</p>
                            </div>
                            <span class="text-lg font-semibold text-fg">{{ $score['score'] }}</span>
                        </a>
                    @empty
                        <x-ui.empty icon="list-checks" title="Belum ada nilai" text="Nilai muncul setelah kamu mengumpulkan tugas atau hasil ujian diumumkan." />
                    @endforelse
                </x-ui.card>
            </div>

            <div class="col-span-12 space-y-4 lg:col-span-5">
                <x-ui.card title="Ujian CBT" flush>
                    @forelse ($data['exams'] as $row)
                        @php [$label, $variant] = $examLabels[$row['state']]; @endphp
                        <a href="{{ route('cbt.exams.show', $row['exam']) }}" class="flex items-center gap-3 border-b border-line px-5 py-3.5 last:border-b-0 hover:bg-surface-muted/60">
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-fg">{{ $row['exam']->title }}</p>
                                <p class="mt-0.5 text-xs text-fg-muted">{{ $row['exam']->subject->name }}, {{ $row['exam']->open_at->locale('id')->isoFormat('D MMM, HH.mm') }}</p>
                            </div>
                            <x-ui.badge :variant="$variant" size="sm" dot>{{ $label }}</x-ui.badge>
                        </a>
                    @empty
                        <x-ui.empty icon="clipboard-list" title="Belum ada ujian mendatang" text="Jadwal ujian muncul di sini setelah diterbitkan admin." />
                    @endforelse
                </x-ui.card>

                @can('finance.spp.self')
                    @include('pages.dashboard.student')
                @endcan

                <x-ui.card title="Notifikasi terbaru" flush>
                    @forelse ($data['notifications'] as $notif)
                        <a href="{{ route('notifications.open', $notif->id) }}" class="flex items-center gap-3 border-b border-line px-5 py-3.5 hover:bg-surface-muted/60 {{ $notif->isRead() ? '' : 'bg-primary/5' }}">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary dark:text-primary-light">
                                <x-dynamic-component :component="'lucide-'.$notif->icon()" class="h-4 w-4" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm {{ $notif->isRead() ? 'text-fg-soft' : 'font-semibold text-fg' }}">{{ $notif->title }}</p>
                                <p class="mt-0.5 text-xs text-fg-muted">{{ $notif->created_at->locale('id')->diffForHumans() }}</p>
                            </div>
                        </a>
                    @empty
                        <x-ui.empty icon="bell" title="Belum ada notifikasi" />
                    @endforelse
                    <div class="px-5 py-3 text-right">
                        <a href="{{ route('notifications.index') }}" class="text-xs font-medium text-primary hover:underline dark:text-primary-light">Lihat semua notifikasi</a>
                    </div>
                </x-ui.card>
            </div>
        </div>
    </div>
@endif
