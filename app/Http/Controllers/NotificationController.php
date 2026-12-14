<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $onlyUnread = $request->input('filter') === 'unread';

        $notifications = AppNotification::where('user_id', $userId)
            ->when($onlyUnread, fn ($q) => $q->whereNull('read_at'))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();
        $unreadCount = AppNotification::where('user_id', $userId)->whereNull('read_at')->count();
        return view('pages.notifications.index', compact('notifications', 'unreadCount', 'onlyUnread'));
    }

    public function open(Request $request, int $id)
    {
        $notification = AppNotification::where('user_id', $request->user()->id)->findOrFail($id);

        if (! $notification->isRead()) {
            $notification->update(['read_at' => now()]);
        }
        return redirect($notification->url() ?? route('notifications.index'));
    }

    public function markAllRead(Request $request)
    {
        AppNotification::where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now(), 'updated_at' => now()]);
        toastr()->success('Semua notifikasi ditandai sudah dibaca');
        return back();
    }
}