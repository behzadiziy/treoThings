<?php

namespace App\Notifications;

use App\Models\Board;
use App\Models\Card;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class CardCommentedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Board $board,
        public Card $card,
        public User $actor,
        public bool $isMention = false,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $verb = $this->isMention ? 'mentioned you on' : 'commented on';

        return [
            'type' => $this->isMention ? 'card_mentioned' : 'card_commented',
            'title' => $this->isMention ? 'Mentioned on a card' : 'New comment on card',
            'message' => "{$this->actor->name} {$verb} \"{$this->card->title}\" on {$this->board->title}.",
            'url' => route('boards.show', $this->board),
            'actor_name' => $this->actor->name,
        ];
    }
}
