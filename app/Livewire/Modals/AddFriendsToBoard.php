<?php

namespace App\Livewire\Modals;

use App\Enums\BoardPermission;
use App\Models\Board;
use App\Models\BoardActivity;
use App\Models\User;
use App\Notifications\BoardSharedNotification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use LivewireUI\Modal\ModalComponent;

class AddFriendsToBoard extends ModalComponent
{
    public Board $board;

    public $friend_id;

    public $permission = BoardPermission::VIEW->value;

    public $collaborationPermissions = [];

    public string $inviteEmail = '';

    public string $invitePermission = BoardPermission::VIEW->value;

    public ?string $latestInviteUrl = null;

    public static function modalMaxWidth(): string
    {
        return 'xl';
    }

    public function mount(Board $board): void
    {
        $this->authorize('canShareThisBoard', $board);

        $this->board = $board;

        foreach ($this->board->users as $user) {
            $this->collaborationPermissions[$user->id] = $user->pivot->permission;
        }
    }

    public function shareWithFriend(): void
    {
        $this->authorize('canShareThisBoard', $this->board);

        $this->validate([
            'friend_id' => 'required|exists:users,id',
            'permission' => [
                'required',
                Rule::enum(BoardPermission::class),
            ],
        ]);

        $this->board->users()->syncWithoutDetaching([
            $this->friend_id => ['permission' => $this->permission],
        ]);

        $this->collaborationPermissions[$this->friend_id] = $this->permission;
        $this->board->unsetRelation('users');

        $friend = User::find($this->friend_id);
        $actor = auth()->user();

        if ($friend && $friend->id !== $actor->id) {
            $friend->notify(new BoardSharedNotification($this->board, $actor, $this->permission));
        }

        BoardActivity::record(
            $this->board,
            null,
            $actor,
            'member_added',
            "{$actor->name} shared the board with {$friend?->name} ({$this->permission})",
        );

        session()->flash('message', __('Friend added successfully to the board!'));

        $this->reset(['friend_id', 'permission']);
    }

    public function deleteUserFromBoard($friend_id): void
    {
        $this->authorize('canRemoveUserFromBoard', $this->board);

        $removed = User::find($friend_id);
        $this->board->users()->detach($friend_id);
        unset($this->collaborationPermissions[$friend_id]);
        $this->board->unsetRelation('users');

        BoardActivity::record(
            $this->board,
            null,
            auth()->user(),
            'member_removed',
            auth()->user()->name . " removed {$removed?->name} from the board",
        );

        session()->flash('message', __('This User remove successfully from the board!'));
    }

    public function updatePermission($friend_id, $permission): void
    {
        $this->authorize('canUpdatePermission', $this->board);

        validator(
            ['permission' => $permission],
            ['permission' => ['required', Rule::enum(BoardPermission::class)]],
        )->validate();

        $this->board->users()->updateExistingPivot($friend_id, ['permission' => $permission]);
        $this->board->unsetRelation('users');

        $member = User::find($friend_id);
        BoardActivity::record(
            $this->board,
            null,
            auth()->user(),
            'member_permission_updated',
            auth()->user()->name . " changed {$member?->name}'s permission to {$permission}",
        );

        session()->flash('message', __('Permission updated successfully!'));
    }

    public function createInvite(): void
    {
        $this->authorize('canShareThisBoard', $this->board);

        $this->inviteEmail = trim($this->inviteEmail);

        $this->validate([
            'inviteEmail' => ['nullable', 'email', 'max:255'],
            'invitePermission' => ['required', Rule::enum(BoardPermission::class)],
        ]);

        $actor = auth()->user();
        $invitation = $this->board->invitations()->create([
            'invited_by' => $actor->id,
            'email' => $this->inviteEmail !== '' ? $this->inviteEmail : null,
            'token' => Str::random(40),
            'permission' => $this->invitePermission,
            'expires_at' => now()->addDays(7),
        ]);

        $this->latestInviteUrl = $invitation->inviteUrl();

        if ($invitation->email !== null) {
            $targetUser = User::whereRaw('LOWER(email) = ?', [mb_strtolower($invitation->email)])->first();
            if ($targetUser && $targetUser->id !== $actor->id) {
                $targetUser->notify(new BoardSharedNotification(
                    $this->board,
                    $actor,
                    $invitation->permission,
                    $invitation->inviteUrl(),
                ));
            }
        }

        $this->reset(['inviteEmail']);
        session()->flash('message', __('Invite link generated!'));
        $this->dispatch('toast', message: __('Board invite link created.'));
    }

    public function revokeInvite(int $invitationId): void
    {
        $this->authorize('canShareThisBoard', $this->board);

        $this->board->invitations()->whereKey($invitationId)->delete();
        $this->latestInviteUrl = null;
        $this->dispatch('toast', message: __('Invite revoked.'), type: 'info');
    }

    public function render()
    {
        $collaborations = $this->board->users()->get();
        $excludedIds = $collaborations->pluck('id')->push($this->board->owner_id)->unique()->all();

        $availableUsers = User::query()
            ->where('is_active', true)
            ->whereNotIn('id', $excludedIds)
            ->orderBy('name')
            ->get();

        $invitations = $this->board->invitations()
            ->where(fn ($q) => $q->whereNull('accepted_at')->orWhereNull('email'))
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->get();

        return view('livewire.modals.add-friends-to-board', [
            'friends' => $availableUsers,
            'permissions' => BoardPermission::values(),
            'collaborations' => $collaborations,
            'invitations' => $invitations,
        ]);
    }
}
