<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = $request->user()->notifications()->paginate(20);

        return view('notifications.index', ['notifications' => $notifications, 'unread' => $request->user()->unreadNotifications()->count()]);
    }

    /** Đánh dấu đã đọc rồi mở nội dung liên quan. Chỉ đọc được thông báo của chính mình. */
    public function read(Request $request, string $notification): RedirectResponse
    {
        $n = $request->user()->notifications()->findOrFail($notification);
        $n->markAsRead();

        $url = $n->data['url'] ?? null;
        // Chỉ chuyển tới đường dẫn nội bộ do hệ thống tạo.
        $safe = is_string($url) && str_starts_with($url, '/') && ! str_starts_with($url, '//');

        return redirect($safe ? $url : route('notifications.index'));
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', 'Đã đánh dấu đã đọc tất cả.');
    }
}
