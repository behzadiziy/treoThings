<?php

namespace App\Notifications;

use App\Models\Board;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class BoardSharedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Board $board,
        public User $actor,
        public string $permission,
        public ?string $url = null,
        public bool $joinedViaInvite = false,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        if ($this->joinedViaInvite) {
            return [
                'type' => 'board_member_joined',
                'title' => 'New board member',
                'message' => "{$this->actor->name} joined \"{$this->board->title}\" via invite link.",
                'url' => $this->url ?? route('boards.show', $this->board),
                'actor_name' => $this->actor->name,
            ];
        }

        return [
            'type' => 'board_shared',
            'title' => 'Board shared with you',
            'message' => "{$this->actor->name} invited you to \"{$this->board->title}\" ({$this->permission}).",
            'url' => $this->url ?? route('boards.show', $this->board),
            'actor_name' => $this->actor->name,
        ];
    }
}
