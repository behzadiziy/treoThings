<?php

namespace App\Livewire;

use App\Models\User;
use App\Notifications\FriendRequestAcceptedNotification;
use Livewire\Attributes\Layout;
use Livewire\Component;

class FriendIndex extends Component
{
    public $listeners = [
        'update-friend-index' => '$refresh',
    ];

    public function acceptFriendRequest($pendingRequestFrom): void
    {
        $user = auth()->user();

        $user->pendingFriendsFrom()->updateExistingPivot($pendingRequestFrom, [
            'is_accepted' => true,
            'accepted_at' => now(),
        ]);

        $requester = User::find($pendingRequestFrom);
        $requester?->notify(new FriendRequestAcceptedNotification($user));

        $this->dispatch('update-friend-index');
        $this->dispatch('toast', message: __('Friend request accepted!'));
    }

    #[Layout('layouts.app')]
    public function render()
    {
        return view('livewire.friend-index', [
            'pendingFriendsTo' => auth()->user()->pendingFriendsTo,
            'pendingFriendsFrom' => auth()->user()->pendingFriendsFrom,
            'friends' => auth()->user()->friends,
        ]);
    }
}
