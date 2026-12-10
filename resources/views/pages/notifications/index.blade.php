<x-layout.main title="Notifikasi">
    <x-ui.page-header title="Notifikasi"
                      :subtitle="$unreadCount > 0 ? $unreadCount.' belum dibaca' : 'Semua notifikasi sudah dibaca'">
        @if ($unreadCount > 0)
            <x-slot:actions>
                <form action="{{ route('notifications.read-all') }}" method="POST">
                    @csrf
                    <x-ui.button type="submit" variant="outline">
                        <x-lucide-check-check class="h-4 w-4" /> Tandai semua dibaca
                    </x-ui.button>
                </form>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    {{-- Filter --}}
    <div class="mb-4 inline-flex gap-1 rounded-lg border border-line bg-surface p-0.5 text-xs">
        <a href="{{ route('notifications.index') }}"
           class="rounded-md px-3 py-1.5 font-medium transition-colors {{ $onlyUnread ? 'text-fg-soft hover:bg-surface-muted' : 'bg-primary text-white' }}">Semua</a>
        <a href="{{ route('notifications.index', ['filter' => 'unread']) }}"
           class="rounded-md px-3 py-1.5 font-medium transition-colors {{ $onlyUnread ? 'bg-primary text-white' : 'text-fg-soft hover:bg-surface-muted' }}">Belum dibaca</a>
    </div>

    <x-ui.card flush>
        @forelse ($notifications as $notification)
            @php
                $tone = match ($notification->type) {
                    'tugas_baru' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400',
                    'hasil_ujian' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
                    default => 'bg-primary/10 text-primary dark:text-primary-light',
                };
            @endphp

            <a href="{{ route('notifications.open', $notification->id) }}"
               class="flex items-center gap-4 border-b border-line px-5 py-4 transition-colors last:border-b-0 hover:bg-surface-muted/60 {{ $notification->isRead() ? '' : 'bg-primary/5' }}">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full {{ $tone }}">
                    <x-dynamic-component :component="'lucide-'.$notification->icon()" class="h-5 w-5" />
                </span>

                <div class="min-w-0 flex-1">
                    <p class="text-sm {{ $notification->isRead() ? 'font-medium text-fg-soft' : 'font-semibold text-fg' }}">{{ $notification->title }}</p>
                    <p class="mt-0.5 line-clamp-2 text-sm text-fg-soft">{{ $notification->message }}</p>
                    <p class="mt-1 text-xs text-fg-muted">{{ $notification->created_at->locale('id')->diffForHumans() }}</p>
                </div>

                @unless ($notification->isRead())
                    <span class="h-2 w-2 shrink-0 rounded-full bg-primary" title="Belum dibaca"></span>
                @endunless
            </a>
        @empty
            <div class="px-5 py-14 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-surface-muted text-fg-muted">
                    <x-lucide-bell-off class="h-6 w-6" />
                </span>
                <p class="mt-4 text-sm font-medium text-fg">{{ $onlyUnread ? 'Tidak ada notifikasi yang belum dibaca.' : 'Belum ada notifikasi.' }}</p>
                <p class="mt-1 text-xs text-fg-muted">Pemberitahuan materi, tugas, dan hasil ujian akan muncul di sini.</p>
            </div>
        @endforelse
    </x-ui.card>

    @if ($notifications->hasPages())
        <div class="mt-4">{{ $notifications->links() }}</div>
    @endif
</x-layout.main>