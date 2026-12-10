@php
    $bellUser = auth()->user();
    $unreadCount = 0;
    $items = collect();

    if ($bellUser) {
        $unreadCount = \App\Models\AppNotification::where('user_id', $bellUser->id)->whereNull('read_at')->count();
        $items = \App\Models\AppNotification::where('user_id', $bellUser->id)->orderByDesc('id')->limit(5)->get();
    }
@endphp

<div class="relative" id="notification-wrapper">
    <button type="button" id="notification-button" aria-expanded="false" aria-haspopup="true" title="Notifikasi" class="relative p-2 rounded-lg text-fg-muted hover:text-fg hover:bg-surface-muted transition-colors cursor-pointer focus:outline-none">
        <x-lucide-bell class="w-5 h-5" />

        @if ($unreadCount > 0)
            <span id="notification-dot" class="absolute top-1.5 right-1.5 flex h-2 w-2">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-primary opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2 w-2 bg-primary ring-2 ring-surface"></span>
            </span>
        @endif
    </button>

    <div id="notification-menu"
         class="hidden fixed inset-x-3 top-16 mt-2 sm:inset-auto sm:absolute sm:right-0 sm:top-full w-auto sm:w-96 bg-surface rounded-xl shadow-xl border border-line overflow-hidden z-50">
        <div class="px-4 py-3 border-b border-line flex items-center justify-between bg-surface-muted/60">
            <div class="flex items-center gap-2">
                <h3 class="text-sm font-semibold text-fg">Notifikasi</h3>
                <span id="notification-count-badge" class="px-2 py-0.5 text-[11px] font-semibold rounded-md bg-primary/10 text-primary dark:text-primary-light ring-1 ring-inset ring-primary/20">
                    {{ $unreadCount }} baru
                </span>
            </div>

            @if ($unreadCount > 0)
                <form action="{{ route('notifications.read-all') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="text-[11px] font-medium text-primary dark:text-primary-light hover:underline cursor-pointer">
                        Tandai semua dibaca
                    </button>
                </form>
            @endif
        </div>

        <div class="max-h-80 overflow-y-auto divide-y divide-line">
            @forelse ($items as $notif)
                <a href="{{ route('notifications.open', $notif->id) }}"
                   class="p-3.5 hover:bg-surface-muted transition-colors flex items-center gap-3 group {{ $notif->isRead() ? '' : 'bg-primary/5' }}">
                    <div class="w-9 h-9 rounded-lg bg-primary/10 text-primary dark:text-primary-light shrink-0 flex items-center justify-center">
                        <x-dynamic-component :component="'lucide-'.$notif->icon()" class="w-4 h-4" />
                    </div>

                    <div class="flex-1 min-w-0">
                        <div class="flex items-start justify-between gap-1">
                            <p class="text-xs font-semibold text-fg group-hover:text-primary transition-colors leading-snug">
                                {{ $notif->title }}
                            </p>
                            @unless ($notif->isRead())
                                <span class="w-2 h-2 rounded-full bg-primary shrink-0 mt-1"></span>
                            @endunless
                        </div>
                        <p class="text-[11px] text-fg-muted line-clamp-2 mt-0.5 leading-relaxed">{{ $notif->message }}</p>
                        <span class="text-[10px] text-fg-muted mt-1 block">
                            {{ $notif->created_at->locale('id')->diffForHumans() }}
                        </span>
                    </div>
                </a>
            @empty
                <div class="p-8 text-center text-xs text-fg-muted">Belum ada notifikasi</div>
            @endforelse
        </div>

        <div class="px-4 py-2.5 border-t border-line text-center bg-surface-muted/40">
            <a href="{{ route('notifications.index') }}" class="text-xs font-semibold text-primary dark:text-primary-light hover:underline">
                Lihat semua notifikasi
            </a>
        </div>
    </div>
</div>