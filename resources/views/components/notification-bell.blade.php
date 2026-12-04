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
    <button type="button"
            id="notification-button"
            aria-expanded="false"
            aria-haspopup="true"
            title="Notifikasi"
            class="relative p-2 rounded-xl text-gray-500 dark:text-gray-400 hover:text-primary dark:hover:text-primary hover:bg-slate-100 dark:hover:bg-gray-800 transition-colors cursor-pointer focus:outline-none">
        <x-lucide-bell class="w-5 h-5" />

        @if ($unreadCount > 0)
            <span id="notification-dot" class="absolute top-1.5 right-1.5 flex h-2 w-2">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-primary opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2 w-2 bg-primary"></span>
            </span>
        @endif
    </button>

    <div id="notification-menu"
         class="hidden fixed inset-x-3 top-16 mt-2 sm:inset-auto sm:absolute sm:right-0 sm:top-full max-w-sm sm:max-w-none mx-auto sm:mx-0 w-auto sm:w-96 bg-white dark:bg-gray-900 rounded-2xl shadow-xl border border-gray-200/90 dark:border-gray-800 overflow-hidden z-50">
        <div class="px-4 py-3.5 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between bg-slate-50/60 dark:bg-gray-800/40">
            <div class="flex items-center gap-2">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Notifikasi</h3>
                <span id="notification-count-badge" class="px-2 py-0.5 text-[11px] font-semibold rounded-full bg-primary/10 text-primary border border-primary/20">
                    {{ $unreadCount }} Baru
                </span>
            </div>

            @if ($unreadCount > 0)
                <form action="{{ route('notifications.read-all') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="text-[11px] font-medium text-primary hover:underline cursor-pointer">
                        Tandai dibaca
                    </button>
                </form>
            @endif
        </div>

        <div class="max-h-80 overflow-y-auto divide-y divide-gray-100 dark:divide-gray-800">
            @forelse ($items as $notif)
                <a href="{{ route('notifications.open', $notif->id) }}"
                   class="p-3.5 hover:bg-slate-50 dark:hover:bg-gray-800/60 transition-colors flex gap-3 group {{ $notif->isRead() ? '' : 'bg-primary/5' }}">
                    <div class="w-9 h-9 rounded-xl bg-primary/10 text-primary shrink-0 flex items-center justify-center">
                        <x-dynamic-component :component="'lucide-'.$notif->icon()" class="w-4 h-4" />
                    </div>

                    <div class="flex-1 min-w-0">
                        <div class="flex items-start justify-between gap-1">
                            <p class="text-xs font-semibold text-gray-800 dark:text-gray-200 group-hover:text-primary transition-colors leading-snug">
                                {{ $notif->title }}
                            </p>
                            @unless ($notif->isRead())
                                <span class="w-2 h-2 rounded-full bg-primary shrink-0 mt-1"></span>
                            @endunless
                        </div>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 line-clamp-2 mt-0.5 leading-relaxed">{{ $notif->message }}</p>
                        <span class="text-[10px] text-gray-400 dark:text-gray-500 mt-1 block">
                            {{ $notif->created_at->locale('id')->diffForHumans() }}
                        </span>
                    </div>
                </a>
            @empty
                <div class="p-6 text-center text-xs text-gray-400">Tidak ada notifikasi saat ini</div>
            @endforelse
        </div>

        <div class="px-4 py-2.5 border-t border-gray-100 dark:border-gray-800 text-center bg-slate-50/40 dark:bg-gray-800/20">
            <a href="{{ route('notifications.index') }}" class="text-xs font-semibold text-primary hover:underline">
                Lihat Semua Notifikasi
            </a>
        </div>
    </div>
</div>