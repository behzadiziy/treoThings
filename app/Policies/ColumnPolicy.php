<?php

namespace App\Policies;

use App\Models\Column;
use App\Models\User;

class ColumnPolicy
{
    public function archiveColumn(User $user, Column $column): bool
    {
        return $user->can('createColumn', $column->board);
    }

    public function updateColumn(User $user, Column $column): bool
    {
        return $user->can('createColumn', $column->board);
    }

    public function createCard(User $user, Column $column): bool
    {
        return $user->can('createColumn', $column->board);
    }
}
