<?php

namespace App\Policies;

use App\Models\Card;
use App\Models\User;

class CardPolicy
{
    public function archiveCard(User $user, Card $card): bool
    {
        return $user->can('createColumn', $card->column->board);
    }

    public function updateCard(User $user, Card $card): bool
    {
        return $user->can('createColumn', $card->column->board);
    }
}
