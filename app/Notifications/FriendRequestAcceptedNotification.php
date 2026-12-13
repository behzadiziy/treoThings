<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class FriendRequestAcceptedNotification extends Notification
{
    use Queueable;

    public function __construct(public User $actor) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'friend_request_accepted',
            'title' => 'Friend request accepted',
            'message' => "{$this->actor->name} accepted your friend request.",
            'url' => route('friends.index'),
            'actor_name' => $this->actor->name,
        ];
    }
}
