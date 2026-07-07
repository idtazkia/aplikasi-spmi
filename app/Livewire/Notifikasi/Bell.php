<?php

namespace App\Livewire\Notifikasi;

use App\Models\AppNotification;
use Livewire\Attributes\On;
use Livewire\Component;

class Bell extends Component
{
    public bool $open = false;

    public function toggle(): void
    {
        $this->open = !$this->open;
    }

    public function markAsRead(int $id): void
    {
        $notif = AppNotification::where('user_id', auth()->id())->find($id);
        $notif?->markAsRead();
    }

    public function markAllAsRead(): void
    {
        AppNotification::where('user_id', auth()->id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    #[On('notification-received')]
    public function refresh(): void
    {
        // Refresh component via Livewire event
    }

    public function render(): \Illuminate\View\View
    {
        $unreadCount = AppNotification::where('user_id', auth()->id())->whereNull('read_at')->count();
        $recent = AppNotification::where('user_id', auth()->id())
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        return view('livewire.notifikasi.bell', compact('unreadCount', 'recent'));
    }
}
