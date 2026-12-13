<?php

namespace App\Policies;

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;

class WorkspacePolicy
{
    public function view(User $user, Workspace $workspace): bool
    {
        return $workspace->userRole($user) !== null;
    }

    public function manage(User $user, Workspace $workspace): bool
    {
        return $workspace->userRole($user) === WorkspaceRole::ADMIN->value;
    }

    public function delete(User $user, Workspace $workspace): bool
    {
        return $workspace->owner_id === $user->id;
    }
}
