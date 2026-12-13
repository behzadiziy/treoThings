<?php

namespace App\Policies;

use App\Enums\BoardPermission;
use App\Enums\BoardVisibility;
use App\Enums\WorkspaceRole;
use App\Models\Board;
use App\Models\User;

class BoardPolicy
{
    public function show(User $user, Board $board): bool
    {
        if ($board->owner_id === $user->id) {
            return true;
        }

        if ($board->users()->where('user_id', $user->id)->exists()) {
            return true;
        }

        if (in_array($board->visibility, [BoardVisibility::WORKSPACE->value, BoardVisibility::PUBLIC->value], true)
            && $board->workspace_id !== null) {
            return $board->workspace?->userRole($user) !== null;
        }

        return false;
    }

    public function createColumn(User $user, Board $board): bool
    {
        return $this->canEditBoard($user, $board);
    }

    public function canSort(User $user, Board $board): bool
    {
        return $this->canEditBoard($user, $board);
    }

    public function canMove(User $user, Board $board): bool
    {
        return $this->canEditBoard($user, $board);
    }

    public function canShareThisBoard(User $user, Board $board): bool
    {
        return $this->canAdminBoard($user, $board);
    }

    public function canRemoveUserFromBoard(User $user, Board $board): bool
    {
        return $this->canAdminBoard($user, $board);
    }

    public function canUpdatePermission(User $user, Board $board): bool
    {
        return $this->canAdminBoard($user, $board);
    }

    public function update(User $user, Board $board): bool
    {
        return $this->canAdminBoard($user, $board);
    }

    public function delete(User $user, Board $board): bool
    {
        return $this->canAdminBoard($user, $board);
    }

    public function manageLabels(User $user, Board $board): bool
    {
        return $this->canEditBoard($user, $board);
    }

    private function canEditBoard(User $user, Board $board): bool
    {
        if ($board->owner_id === $user->id) {
            return true;
        }

        if ($board->users()
            ->where('user_id', $user->id)
            ->where('permission', BoardPermission::EDIT->value)
            ->exists()) {
            return true;
        }

        if (in_array($board->visibility, [BoardVisibility::WORKSPACE->value, BoardVisibility::PUBLIC->value], true)
            && $board->workspace_id !== null) {
            $role = $board->workspace?->userRole($user);

            return in_array($role, [WorkspaceRole::ADMIN->value, WorkspaceRole::MEMBER->value], true);
        }

        return false;
    }

    private function canAdminBoard(User $user, Board $board): bool
    {
        if ($board->owner_id === $user->id) {
            return true;
        }

        if (in_array($board->visibility, [BoardVisibility::WORKSPACE->value, BoardVisibility::PUBLIC->value], true)
            && $board->workspace_id !== null) {
            return $board->workspace?->userRole($user) === WorkspaceRole::ADMIN->value;
        }

        return false;
    }
}
