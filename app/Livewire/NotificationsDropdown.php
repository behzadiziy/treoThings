<?php

namespace App\Livewire;

use Livewire\Component;

class NotificationsDropdown extends Component
{
    public function openNotification(string $id)
    {
        $notification = auth()->user()->notifications()->whereKey($id)->first();

        if (! $notification) {
            return null;
        }

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        return $this->redirect($notification->data['url'] ?? route('dashboard'), navigate: true);
    }

    public function markAllAsRead(): void
    {
        auth()->user()->unreadNotifications->markAsRead();
        $this->dispatch('toast', message: __('All notifications marked as read.'), type: 'info');
    }

    public function render()
    {
        $user = auth()->user();

        return view('livewire.notifications-dropdown', [
            'notifications' => $user->notifications()->latest()->limit(15)->get(),
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }
}
