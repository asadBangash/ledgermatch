<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $items = AppNotification::query()
            ->where('recipient_type', 'user')
            ->where('recipient_id', $user->id)
            ->latest()
            ->paginate(30);

        return view('business.notifications.index', [
            'activeView' => 'dashboard',
            'pageTitle' => 'Notifications',
            'items' => $items,
        ]);
    }

    public function markRead(AppNotification $notification)
    {
        $this->authorizeNotification($notification);
        $notification->update(['is_read' => true]);

        if ($notification->link_url) {
            return redirect($notification->link_url);
        }

        return back();
    }

    public function markAllRead()
    {
        AppNotification::query()
            ->where('recipient_type', 'user')
            ->where('recipient_id', auth()->id())
            ->update(['is_read' => true]);

        return back()->with('status', 'All notifications marked read.');
    }

    private function authorizeNotification(AppNotification $notification): void
    {
        abort_unless(
            $notification->recipient_type === 'user' && $notification->recipient_id === auth()->id(),
            403
        );
    }
}