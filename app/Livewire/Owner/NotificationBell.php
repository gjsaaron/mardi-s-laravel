<?php

namespace App\Livewire\Owner;

use App\Models\AppNotification;
use Livewire\Component;

class NotificationBell extends Component
{
    public function markRead(int $id): void
    {
        AppNotification::where('id', $id)->update(['is_read' => true]);
    }

    public function markAllRead(): void
    {
        AppNotification::where('is_read', false)->update(['is_read' => true]);
    }

    public function render()
    {
        $notifications = AppNotification::query()
            ->latest('created_at')
            ->limit(15)
            ->get();

        $unreadCount = AppNotification::where('is_read', false)->count();

        return view('livewire.owner.notification-bell', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
        ]);
    }
}
