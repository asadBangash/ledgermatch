@php
  $recipientType = $recipientType ?? 'user';
  $recipientId = $recipientId ?? auth()->id();
  $unread = app(\App\Services\NotificationService::class)->unreadCount($recipientType, (int) $recipientId);
  $listRoute = $recipientType === 'super_admin' ? 'superadmin.notifications.index' : 'business.notifications.index';
@endphp
<a href="{{ route($listRoute) }}" class="btn ghost sm" title="Notifications" style="position:relative">
  🔔
  @if ($unread > 0)
    <span class="pill dangerpill" style="position:absolute;top:-6px;right:-4px;min-width:18px;padding:2px 5px;font-size:11px">{{ $unread }}</span>
  @endif
</a>