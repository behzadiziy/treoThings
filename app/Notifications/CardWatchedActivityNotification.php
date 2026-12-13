<?php

namespace App\Notifications;

use App\Models\Board;
use App\Models\Card;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class CardWatchedActivityNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Board $board,
        public Card $card,
        public ?User $actor,
        public string $summary,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'card_watched_activity',
            'title' => 'Watched card updated',
            'message' => $this->summary,
            'url' => route('boards.show', $this->board),
            'actor_name' => $this->actor?->name ?? 'System',
        ];
    }
}
