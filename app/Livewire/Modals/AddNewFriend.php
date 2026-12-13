<?php

namespace App\Livewire\Modals;

use App\Livewire\Forms\AddNewFriend as FormsAddNewFriend;
use App\Models\User;
use App\Notifications\FriendRequestReceivedNotification;
use LivewireUI\Modal\ModalComponent;

class AddNewFriend extends ModalComponent
{
    public FormsAddNewFriend $addNewFriendForm;

    public function sendRequest(): void
    {
        $this->addNewFriendForm->validate();

        $user = auth()->user();
        $friend = User::where('email', $this->addNewFriendForm->email)->first();

        if (! $friend) {
            session()->flash('error', __('No user found with this email.'));
            return;
        }

        if ($user->id === $friend->id) {
            session()->flash('warning', __('You can not add yourself as a friend.'));
            return;
        }

        if ($user->isFriendsWith($friend)) {
            session()->flash('warning', __('You are already friends with :name!', ['name' => $friend->name]));
            return;
        }

        if ($user->hasPendingFriendRequestFor($friend)) {
            session()->flash('warning', __('Waiting for :name to accept your request.', ['name' => $friend->name]));
            return;
        } elseif ($friend->hasPendingFriendRequestFor($user)) {
            session()->flash('warning', __('Waiting for you to accept the request from :name.', ['name' => $friend->name]));
            return;
        }

        $user->pendingFriendsTo()->attach($friend);
        $friend->notify(new FriendRequestReceivedNotification($user));

        $this->dispatch('update-friend-index');
        $this->dispatch('toast', message: __('Friend request sent!'));
        $this->dispatch('closeModal');
    }

    public function render()
    {
        return view('livewire.modals.add-new-friend');
    }
}
