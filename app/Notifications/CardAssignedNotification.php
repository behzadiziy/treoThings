<?php

namespace App\Notifications;

use App\Models\Board;
use App\Models\Card;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class CardAssignedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Board $board,
        public Card $card,
        public User $actor,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'card_assigned',
            'title' => 'Assigned to a card',
            'message' => "{$this->actor->name} assigned you to \"{$this->card->title}\" on {$this->board->title}.",
            'url' => route('boards.show', $this->board),
            'actor_name' => $this->actor->name,
        ];
    }
}
