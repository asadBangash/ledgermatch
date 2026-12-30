<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index()
    {
        $admin = auth('superadmin')->user();
        $items = AppNotification::query()
            ->where('recipient_type', 'super_admin')
            ->where('recipient_id', $admin->id)
            ->latest()
            ->paginate(30);

        return view('superadmin.notifications.index', [
            'activeView' => 'adminDashboard',
            'pageTitle' => 'Notifications',
            'items' => $items,
        ]);
    }

    public function markRead(AppNotification $notification)
    {
        abort_unless(
            $notification->recipient_type === 'super_admin' && $notification->recipient_id === auth('superadmin')->id(),
            403
        );
        $notification->update(['is_read' => true]);

        if ($notification->link_url) {
            return redirect($notification->link_url);
        }

        return back();
    }

    public function markAllRead()
    {
        AppNotification::query()
            ->where('recipient_type', 'super_admin')
            ->where('recipient_id', auth('superadmin')->id())
            ->update(['is_read' => true]);

        return back()->with('status', 'All notifications marked read.');
    }
}