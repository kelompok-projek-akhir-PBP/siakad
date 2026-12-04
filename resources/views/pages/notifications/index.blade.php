<x-layout.main title="Notifikasi">
    <header class="mb-3">
        <h1 class="text-xl font-semibold text-gray-900 dark:text-white">Notifikasi</h1>
        <p class="text-sm text-gray-500 mt-1">{{ $unreadCount }} belum dibaca.</p>
        <hr class="text-gray-200 dark:text-gray-800 my-5">
    </header>

    <x-ui.card>
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div class="flex gap-2">
                <x-ui.button size="sm" :variant="$onlyUnread ? 'outline' : 'primary'" :href="route('notifications.index')">Semua</x-ui.button>
                <x-ui.button size="sm" :variant="$onlyUnread ? 'primary' : 'outline'" :href="route('notifications.index', ['filter' => 'unread'])">Belum dibaca</x-ui.button>
            </div>

            @if ($unreadCount > 0)
                <form action="{{ route('notifications.read-all') }}" method="POST">
                    @csrf
                    <x-ui.button type="submit" size="sm" variant="outline-secondary">Tandai semua dibaca</x-ui.button>
                </form>
            @endif
        </div>

        @forelse ($notifications as $notification)
            <a href="{{ route('notifications.open', $notification->id) }}"
               class="flex items-start gap-3 py-3 border-b border-gray-100 last:border-0 hover:bg-gray-50">
                <div class="w-9 h-9 rounded-xl bg-primary/10 text-primary shrink-0 flex items-center justify-center">
                    <x-dynamic-component :component="'lucide-'.$notification->icon()" class="w-4 h-4" />
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm {{ $notification->isRead() ? 'text-gray-700' : 'font-semibold text-gray-900' }}">
                        {{ $notification->title }}
                    </p>
                    <p class="text-xs text-gray-500 mt-0.5">{{ $notification->message }}</p>
                    <p class="text-[11px] text-gray-400 mt-1">{{ $notification->created_at->locale('id')->diffForHumans() }}</p>
                </div>
                @unless ($notification->isRead())
                    <span class="w-2 h-2 rounded-full bg-primary shrink-0 mt-2"></span>
                @endunless
            </a>
        @empty
            <p class="text-sm text-gray-500">Belum ada notifikasi.</p>
        @endforelse

        <div class="my-3">
            {{ $notifications->links() }}
        </div>
    </x-ui.card>
</x-layout.main>