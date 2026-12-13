<?php

namespace Tests\Feature;

use App\Enums\BoardPermission;
use App\Events\BoardUpdated;
use App\Livewire\BoardShow;
use App\Livewire\FriendIndex;
use App\Livewire\Modals\AddFriendsToBoard;
use App\Livewire\Modals\AddNewFriend;
use App\Livewire\Modals\BoardActivityLog;
use App\Livewire\Modals\EditCard;
use App\Livewire\NotificationsDropdown;
use App\Models\Board;
use App\Models\BoardInvitation;
use App\Models\Card;
use App\Models\CardComment;
use App\Models\Column;
use App\Models\User;
use App\Notifications\BoardSharedNotification;
use App\Notifications\CardAssignedNotification;
use App\Notifications\CardCommentedNotification;
use App\Notifications\FriendRequestAcceptedNotification;
use App\Notifications\FriendRequestReceivedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Tests\TestCase;

class Phase4CollaborationTest extends TestCase
{
    use RefreshDatabase;

    public function test_card_assignees_attach_detach_notify_and_filter_on_board_show(): void
    {
        $owner = User::factory()->create(['name' => 'Owner User']);
        $editor = User::factory()->create(['name' => 'Sara Dev']);
        $board = Board::factory()->create(['owner_id' => $owner->id]);
        $board->users()->attach($editor->id, ['permission' => BoardPermission::EDIT->value]);

        $column = Column::factory()->create(['board_id' => $board->id, 'owner_id' => $owner->id]);
        $assignedCard = Card::factory()->create([
            'column_id' => $column->id,
            'owner_id' => $owner->id,
            'title' => 'Assigned Card',
        ]);
        $unassignedCard = Card::factory()->create([
            'column_id' => $column->id,
            'owner_id' => $owner->id,
            'title' => 'Unassigned Card',
        ]);

        Livewire::actingAs($owner)
            ->test(EditCard::class, ['card' => $assignedCard])
            ->call('toggleAssignee', $editor->id)
            ->assertDispatched('card-updated');

        $this->assertDatabaseHas('card_user', [
            'card_id' => $assignedCard->id,
            'user_id' => $editor->id,
        ]);

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $editor->id,
            'notifiable_type' => User::class,
            'type' => CardAssignedNotification::class,
        ]);

        Livewire::actingAs($editor)
            ->test(BoardShow::class, ['board' => $board])
            ->set('filterAssigneeId', 'me')
            ->assertSee('Assigned Card')
            ->assertDontSee('Unassigned Card')
            ->set('filterAssigneeId', 'unassigned')
            ->assertSee('Unassigned Card')
            ->assertDontSee('Assigned Card')
            ->set('filterAssigneeId', (string) $editor->id)
            ->assertSee('Assigned Card')
            ->assertDontSee('Unassigned Card');

        Livewire::actingAs($owner)
            ->test(EditCard::class, ['card' => $assignedCard])
            ->call('toggleAssignee', $editor->id);

        $this->assertDatabaseMissing('card_user', [
            'card_id' => $assignedCard->id,
            'user_id' => $editor->id,
        ]);
    }

    public function test_card_comments_markdown_mentions_notify_and_delete_permissions(): void
    {
        $owner = User::factory()->create(['name' => 'Ali Owner']);
        $collaborator = User::factory()->create(['name' => 'Mina']);
        $otherMember = User::factory()->create(['name' => 'Reza']);
        $board = Board::factory()->create(['owner_id' => $owner->id]);
        $board->users()->attach($collaborator->id, ['permission' => BoardPermission::EDIT->value]);
        $board->users()->attach($otherMember->id, ['permission' => BoardPermission::VIEW->value]);

        $column = Column::factory()->create(['board_id' => $board->id, 'owner_id' => $owner->id]);
        $card = Card::factory()->create([
            'column_id' => $column->id,
            'owner_id' => $owner->id,
            'title' => 'API Spec',
        ]);

        Livewire::actingAs($owner)
            ->test(EditCard::class, ['card' => $card])
            ->set('newCommentBody', "Please check @Mina **ASAP**\n<script>alert('xss')</script>")
            ->call('addComment')
            ->assertDispatched('card-updated');

        $comment = CardComment::where('card_id', $card->id)->firstOrFail();
        $rendered = $comment->renderedBody();
        $this->assertStringContainsString('<strong>ASAP</strong>', $rendered);
        $this->assertStringNotContainsString('<script>', $rendered);

        $notification = $collaborator->notifications()->where('type', CardCommentedNotification::class)->first();
        $this->assertNotNull($notification);
        $this->assertSame('card_mentioned', $notification->data['type']);

        // Other member cannot delete owner's comment
        Livewire::actingAs($otherMember)
            ->test(EditCard::class, ['card' => $card])
            ->call('deleteComment', $comment->id)
            ->assertForbidden();

        // Owner can delete comment
        Livewire::actingAs($owner)
            ->test(EditCard::class, ['card' => $card])
            ->call('deleteComment', $comment->id)
            ->assertDispatched('card-updated');

        $this->assertDatabaseMissing('card_comments', ['id' => $comment->id]);
    }

    public function test_board_activity_log_records_actions_and_renders_modal(): void
    {
        $owner = User::factory()->create(['name' => 'Behzad']);
        $outsider = User::factory()->create();
        $board = Board::factory()->create(['owner_id' => $owner->id]);

        Livewire::actingAs($owner)
            ->test(BoardShow::class, ['board' => $board])
            ->set('createColumnForm.title', 'In Progress')
            ->call('createColumn');

        $column = $board->columns()->firstOrFail();

        Livewire::actingAs($owner)
            ->test(BoardShow::class, ['board' => $board])
            ->set("newCardTitles.{$column->id}", 'Implement Timeline')
            ->call('createCard', $column->id);

        $card = $column->cards()->firstOrFail();

        Livewire::actingAs($owner)
            ->test(BoardShow::class, ['board' => $board])
            ->call('toggleCardDone', $card->id);

        $this->assertDatabaseHas('board_activities', [
            'board_id' => $board->id,
            'action' => 'column_created',
        ]);
        $this->assertDatabaseHas('board_activities', [
            'board_id' => $board->id,
            'card_id' => $card->id,
            'action' => 'card_created',
        ]);
        $this->assertDatabaseHas('board_activities', [
            'board_id' => $board->id,
            'card_id' => $card->id,
            'action' => 'card_completed',
        ]);

        Livewire::actingAs($owner)
            ->test(BoardActivityLog::class, ['board' => $board])
            ->assertSee('Behzad added column')
            ->assertSee('Implement Timeline');

        Livewire::actingAs($outsider)
            ->test(BoardActivityLog::class, ['board' => $board])
            ->assertForbidden();
    }

    public function test_direct_board_invitation_link_and_email_invite_flows(): void
    {
        $owner = User::factory()->create(['name' => 'Board Owner']);
        $stranger = User::factory()->create(['email' => 'stranger@example.com']);
        $targetedUser = User::factory()->create(['email' => 'target@example.com']);
        $board = Board::factory()->create(['owner_id' => $owner->id, 'title' => 'Team Board']);

        // Open shareable invite link
        Livewire::actingAs($owner)
            ->test(AddFriendsToBoard::class, ['board' => $board])
            ->set('invitePermission', BoardPermission::EDIT->value)
            ->call('createInvite')
            ->assertHasNoErrors();

        $openInvite = BoardInvitation::where('board_id', $board->id)->whereNull('email')->firstOrFail();

        $this->actingAs($stranger)
            ->get(route('boards.invitations.show', $openInvite->token))
            ->assertOk()
            ->assertSee('Team Board')
            ->assertSee('Edit');

        $this->actingAs($stranger)
            ->post(route('boards.invitations.accept', $openInvite->token))
            ->assertRedirect(route('boards.show', $board));

        $this->assertDatabaseHas('board_user', [
            'board_id' => $board->id,
            'user_id' => $stranger->id,
            'permission' => BoardPermission::EDIT->value,
        ]);

        // Email-targeted invite notifies target user and blocks wrong user
        Livewire::actingAs($owner)
            ->test(AddFriendsToBoard::class, ['board' => $board])
            ->set('inviteEmail', 'target@example.com')
            ->set('invitePermission', BoardPermission::VIEW->value)
            ->call('createInvite')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $targetedUser->id,
            'type' => BoardSharedNotification::class,
        ]);

        $emailInvite = BoardInvitation::where('board_id', $board->id)
            ->where('email', 'target@example.com')
            ->firstOrFail();

        $this->actingAs($stranger)
            ->post(route('boards.invitations.accept', $emailInvite->token))
            ->assertForbidden();

        $this->actingAs($targetedUser)
            ->post(route('boards.invitations.accept', $emailInvite->token))
            ->assertRedirect(route('boards.show', $board));

        $this->assertNotNull($emailInvite->fresh()->accepted_at);
        $this->assertDatabaseHas('board_user', [
            'board_id' => $board->id,
            'user_id' => $targetedUser->id,
            'permission' => BoardPermission::VIEW->value,
        ]);

        // Owner can revoke open invite
        Livewire::actingAs($owner)
            ->test(AddFriendsToBoard::class, ['board' => $board])
            ->call('revokeInvite', $openInvite->id);

        $this->assertDatabaseMissing('board_invitations', ['id' => $openInvite->id]);
    }

    public function test_notifications_dropdown_and_friend_request_notifications(): void
    {
        $sender = User::factory()->create(['name' => 'Sender User']);
        $receiver = User::factory()->create(['name' => 'Receiver User']);

        Livewire::actingAs($sender)
            ->test(AddNewFriend::class)
            ->set('addNewFriendForm.email', $receiver->email)
            ->call('sendRequest')
            ->assertDispatched('closeModal');

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $receiver->id,
            'type' => FriendRequestReceivedNotification::class,
        ]);

        Livewire::actingAs($receiver)
            ->test(FriendIndex::class)
            ->call('acceptFriendRequest', $sender->id)
            ->assertDispatched('update-friend-index');

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $sender->id,
            'type' => FriendRequestAcceptedNotification::class,
        ]);

        $receiverNotification = $receiver->notifications()->firstOrFail();

        Livewire::actingAs($receiver)
            ->test(NotificationsDropdown::class)
            ->assertViewHas('unreadCount', 1)
            ->call('openNotification', $receiverNotification->id)
            ->assertRedirect(route('friends.index'));

        $this->assertNotNull($receiverNotification->fresh()->read_at);

        Livewire::actingAs($sender)
            ->test(NotificationsDropdown::class)
            ->assertViewHas('unreadCount', 1)
            ->call('markAllAsRead')
            ->assertViewHas('unreadCount', 0);
    }

    public function test_live_sync_broadcasts_board_updated_and_skips_render_when_unchanged(): void
    {
        $owner = User::factory()->create();
        $editor = User::factory()->create();
        $board = Board::factory()->create(['owner_id' => $owner->id]);
        $board->users()->attach($editor->id, ['permission' => BoardPermission::EDIT->value]);
        $column = Column::factory()->create(['board_id' => $board->id, 'owner_id' => $owner->id]);

        Event::fake([BoardUpdated::class]);

        Livewire::actingAs($owner)
            ->test(BoardShow::class, ['board' => $board])
            ->set("newCardTitles.{$column->id}", 'Broadcasted Card')
            ->call('createCard', $column->id);

        Event::assertDispatched(BoardUpdated::class, function (BoardUpdated $event) use ($board, $owner) {
            return $event->boardId === $board->id
                && $event->action === 'card_created'
                && $event->actorId === $owner->id;
        });

        $ownerComponent = Livewire::actingAs($owner)
            ->test(BoardShow::class, ['board' => $board])
            ->call('checkForRemoteUpdates')
            ->assertDontSee('Remote Collaborator Card');

        // Another user mutates the board
        Livewire::actingAs($editor)
            ->test(BoardShow::class, ['board' => $board])
            ->set("newCardTitles.{$column->id}", 'Remote Collaborator Card')
            ->call('createCard', $column->id);

        // Next poll picks up the remote change automatically
        $ownerComponent
            ->call('checkForRemoteUpdates')
            ->assertSee('Remote Collaborator Card');
    }
}
