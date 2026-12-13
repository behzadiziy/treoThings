<?php

namespace Tests\Feature;

use App\Enums\BoardPermission;
use App\Enums\BoardStatus;
use App\Enums\BoardTheme;
use App\Enums\CardPriority;
use App\Enums\LabelColor;
use App\Livewire\BoardShow;
use App\Livewire\Card as CardComponent;
use App\Livewire\Column as ColumnComponent;
use App\Livewire\Modals\AddFriendsToBoard;
use App\Livewire\Modals\BoardSettings;
use App\Livewire\Modals\CardArchive;
use App\Livewire\Modals\ColumnArchive;
use App\Livewire\Modals\EditCard;
use App\Models\Board;
use App\Models\Card;
use App\Models\Column;
use App\Models\Label;
use App\Models\Subtask;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class KanbanBoardTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_a_card_immediately_renders_it_in_the_column(): void
    {
        $owner = User::factory()->create();
        $board = Board::factory()->create(['owner_id' => $owner->id]);
        $column = Column::factory()->create([
            'board_id' => $board->id,
            'owner_id' => $owner->id,
        ]);

        Livewire::actingAs($owner)
            ->test(ColumnComponent::class, ['column' => $column])
            ->set('createCardForm.title', 'New Task')
            ->call('createCard')
            ->assertDispatched('card-created')
            ->assertSee('New Task');

        $this->assertDatabaseHas('cards', [
            'title' => 'New Task',
            'column_id' => $column->id,
            'owner_id' => $owner->id,
        ]);
    }

    public function test_archiving_and_unarchiving_card_refreshes_column_list(): void
    {
        $owner = User::factory()->create();
        $board = Board::factory()->create(['owner_id' => $owner->id]);
        $column = Column::factory()->create([
            'board_id' => $board->id,
            'owner_id' => $owner->id,
        ]);
        $card = Card::factory()->create([
            'column_id' => $column->id,
            'owner_id' => $owner->id,
            'title' => 'Archive Me',
        ]);

        $columnComponent = Livewire::actingAs($owner)
            ->test(ColumnComponent::class, ['column' => $column])
            ->assertSee('Archive Me');

        Livewire::actingAs($owner)
            ->test(EditCard::class, ['card' => $card])
            ->call('archiveCard')
            ->assertDispatched("column-{$column->id}-archived")
            ->assertDispatched('closeModal');

        $columnComponent
            ->dispatch("column-{$column->id}-archived")
            ->assertDontSee('Archive Me');

        Livewire::actingAs($owner)
            ->test(CardArchive::class, ['board' => $board])
            ->call('unarchiveCard', $card->id)
            ->assertDispatched("column-{$column->id}-updated");

        $columnComponent
            ->dispatch("column-{$column->id}-updated")
            ->assertSee('Archive Me');
    }

    public function test_edit_collaborator_and_board_owner_permissions_on_columns_and_cards(): void
    {
        $owner = User::factory()->create();
        $editor = User::factory()->create();
        $viewer = User::factory()->create();
        $outsider = User::factory()->create();

        $board = Board::factory()->create(['owner_id' => $owner->id]);
        $board->users()->attach($editor->id, ['permission' => BoardPermission::EDIT->value]);
        $board->users()->attach($viewer->id, ['permission' => BoardPermission::VIEW->value]);

        $ownerColumn = Column::factory()->create([
            'board_id' => $board->id,
            'owner_id' => $owner->id,
            'title' => 'Owner Column',
        ]);
        $ownerCard = Card::factory()->create([
            'column_id' => $ownerColumn->id,
            'owner_id' => $owner->id,
            'title' => 'Owner Card',
            'is_done' => false,
        ]);

        // Edit collaborator can create cards, rename/archive/unarchive owner's column, and edit/toggle/archive/unarchive owner's card
        Livewire::actingAs($editor)
            ->test(ColumnComponent::class, ['column' => $ownerColumn])
            ->set('createCardForm.title', 'Editor Task')
            ->call('createCard')
            ->assertSee('Editor Task')
            ->set('updateColumnForm.title', 'Renamed By Editor')
            ->call('updateColumn')
            ->assertDispatched('update-column')
            ->call('archiveColumn')
            ->assertDispatched('archive-column');

        Livewire::actingAs($editor)
            ->test(ColumnArchive::class, ['board' => $board])
            ->call('unarchiveColumn', $ownerColumn->id)
            ->assertDispatched('board-updated');

        Livewire::actingAs($editor)
            ->test(CardComponent::class, ['card' => $ownerCard->fresh()])
            ->call('toggleTask', $ownerCard->id);

        $this->assertTrue($ownerCard->fresh()->is_done);

        Livewire::actingAs($editor)
            ->test(EditCard::class, ['card' => $ownerCard->fresh()])
            ->set('editCardForm.title', 'Updated By Editor')
            ->call('updateCard')
            ->call('archiveCard');

        $this->assertNotNull($ownerCard->fresh()->archived_at);

        Livewire::actingAs($editor)
            ->test(CardArchive::class, ['board' => $board])
            ->call('unarchiveCard', $ownerCard->id);

        $this->assertNull($ownerCard->fresh()->archived_at);

        // Board owner can manage column and card created by a collaborator
        $editorColumn = Column::factory()->create([
            'board_id' => $board->id,
            'owner_id' => $editor->id,
            'title' => 'Editor Column',
        ]);
        $editorCard = Card::factory()->create([
            'column_id' => $editorColumn->id,
            'owner_id' => $editor->id,
            'title' => 'Editor Card',
            'is_done' => false,
        ]);

        Livewire::actingAs($owner)
            ->test(CardComponent::class, ['card' => $editorCard])
            ->call('toggleTask', $editorCard->id);

        $this->assertTrue($editorCard->fresh()->is_done);

        Livewire::actingAs($owner)
            ->test(EditCard::class, ['card' => $editorCard->fresh()])
            ->set('editCardForm.title', 'Updated By Owner')
            ->call('updateCard')
            ->call('archiveCard');

        $this->assertSame('Updated By Owner', $editorCard->fresh()->title);
        $this->assertNotNull($editorCard->fresh()->archived_at);

        Livewire::actingAs($owner)
            ->test(ColumnComponent::class, ['column' => $editorColumn])
            ->call('archiveColumn');

        $this->assertNotNull($editorColumn->fresh()->archived_at);

        // View-only collaborator and outsider cannot mutate columns or cards
        foreach ([$viewer, $outsider] as $unauthorizedUser) {
            Livewire::actingAs($unauthorizedUser)
                ->test(ColumnComponent::class, ['column' => $ownerColumn->fresh()])
                ->set('createCardForm.title', 'Blocked Card')
                ->call('createCard')
                ->assertForbidden();

            Livewire::actingAs($unauthorizedUser)
                ->test(ColumnComponent::class, ['column' => $ownerColumn->fresh()])
                ->set('updateColumnForm.title', 'Blocked Rename')
                ->call('updateColumn')
                ->assertForbidden();

            Livewire::actingAs($unauthorizedUser)
                ->test(ColumnComponent::class, ['column' => $ownerColumn->fresh()])
                ->call('archiveColumn')
                ->assertForbidden();

            Livewire::actingAs($unauthorizedUser)
                ->test(CardComponent::class, ['card' => $ownerCard->fresh()])
                ->call('toggleTask', $ownerCard->id)
                ->assertForbidden();
        }

        // View-only collaborator can inspect card/archives read-only, but cannot mutate or unarchive
        Livewire::actingAs($viewer)
            ->test(EditCard::class, ['card' => $ownerCard->fresh()])
            ->set('editCardForm.title', 'Blocked Edit')
            ->call('updateCard')
            ->assertForbidden();

        Livewire::actingAs($viewer)
            ->test(EditCard::class, ['card' => $ownerCard->fresh()])
            ->call('archiveCard')
            ->assertForbidden();

        Livewire::actingAs($viewer)
            ->test(CardArchive::class, ['board' => $board])
            ->call('unarchiveCard', $editorCard->id)
            ->assertForbidden();

        Livewire::actingAs($viewer)
            ->test(ColumnArchive::class, ['board' => $board])
            ->call('unarchiveColumn', $editorColumn->id)
            ->assertForbidden();

        // Outsider cannot even open card or archive modals for the board
        Livewire::actingAs($outsider)
            ->test(EditCard::class, ['card' => $ownerCard->fresh()])
            ->assertForbidden();

        Livewire::actingAs($outsider)
            ->test(CardArchive::class, ['board' => $board])
            ->assertForbidden();

        Livewire::actingAs($outsider)
            ->test(ColumnArchive::class, ['board' => $board])
            ->assertForbidden();
    }

    public function test_board_status_enum_and_card_is_done_cast(): void
    {
        $this->assertSame(1, BoardStatus::ARCHIVED->value);

        $owner = User::factory()->create();
        $board = Board::factory()->create(['owner_id' => $owner->id]);
        $column = Column::factory()->create([
            'board_id' => $board->id,
            'owner_id' => $owner->id,
        ]);

        $card = Card::create([
            'title' => 'Mass Assigned Done Card',
            'owner_id' => $owner->id,
            'column_id' => $column->id,
            'is_done' => true,
        ]);

        $fresh = $card->fresh();
        $this->assertIsBool($fresh->is_done);
        $this->assertTrue($fresh->is_done);
    }

    public function test_add_friends_to_board_modal_shares_updates_and_removes_without_duplicates(): void
    {
        $owner = User::factory()->create();
        $friend = User::factory()->create();
        $board = Board::factory()->create(['owner_id' => $owner->id]);

        $owner->friendsTo()->attach($friend->id, [
            'is_accepted' => true,
            'accepted_at' => now(),
        ]);

        Livewire::actingAs($friend)
            ->test(AddFriendsToBoard::class, ['board' => $board])
            ->assertForbidden();

        Livewire::actingAs($owner)
            ->test(AddFriendsToBoard::class, ['board' => $board])
            ->assertViewHas('friends', fn ($friends) => $friends->contains($friend))
            ->set('friend_id', $friend->id)
            ->set('permission', BoardPermission::EDIT->value)
            ->call('shareWithFriend')
            ->assertViewHas('friends', fn ($friends) => ! $friends->contains($friend))
            ->assertViewHas('collaborations', fn ($collabs) => $collabs->contains($friend))
            ->call('updatePermission', $friend->id, BoardPermission::VIEW->value)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('board_user', [
            'board_id' => $board->id,
            'user_id' => $friend->id,
            'permission' => BoardPermission::VIEW->value,
        ]);
        $this->assertSame(1, $board->users()->where('user_id', $friend->id)->count());

        Livewire::actingAs($owner)
            ->test(AddFriendsToBoard::class, ['board' => $board])
            ->call('deleteUserFromBoard', $friend->id)
            ->assertViewHas('friends', fn ($friends) => $friends->contains($friend));

        $this->assertDatabaseMissing('board_user', [
            'board_id' => $board->id,
            'user_id' => $friend->id,
        ]);
    }

    public function test_board_show_flattened_card_creation_toggle_and_inline_column_rename(): void
    {
        $owner = User::factory()->create();
        $board = Board::factory()->create(['owner_id' => $owner->id]);
        $column = Column::factory()->create([
            'board_id' => $board->id,
            'owner_id' => $owner->id,
            'title' => 'Backlog',
        ]);

        Livewire::actingAs($owner)
            ->test(BoardShow::class, ['board' => $board])
            ->set("newCardTitles.{$column->id}", 'Flattened Task')
            ->call('createCard', $column->id)
            ->assertDispatched('card-created')
            ->assertSee('Flattened Task')
            ->set("columnTitles.{$column->id}", 'Ready')
            ->call('updateColumn', $column->id)
            ->assertDispatched('update-column')
            ->assertSee('Ready');

        $card = Card::where('title', 'Flattened Task')->firstOrFail();

        Livewire::actingAs($owner)
            ->test(BoardShow::class, ['board' => $board])
            ->call('toggleCardDone', $card->id);

        $this->assertTrue($card->fresh()->is_done);
        $this->assertSame('Ready', $column->fresh()->title);
    }

    public function test_board_show_batched_sorted_and_moved_updates_order_and_columns(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $board = Board::factory()->create(['owner_id' => $owner->id]);
        $board->users()->attach($viewer->id, ['permission' => BoardPermission::VIEW->value]);

        $colA = Column::factory()->create(['board_id' => $board->id, 'owner_id' => $owner->id, 'title' => 'Col A']);
        $colB = Column::factory()->create(['board_id' => $board->id, 'owner_id' => $owner->id, 'title' => 'Col B']);

        $card1 = Card::factory()->create(['column_id' => $colA->id, 'owner_id' => $owner->id, 'title' => 'Card 1']);
        $card2 = Card::factory()->create(['column_id' => $colA->id, 'owner_id' => $owner->id, 'title' => 'Card 2']);
        $card3 = Card::factory()->create(['column_id' => $colB->id, 'owner_id' => $owner->id, 'title' => 'Card 3']);

        Livewire::actingAs($owner)
            ->test(BoardShow::class, ['board' => $board])
            ->call('sorted', [
                ['order' => 1, 'value' => (string) $colB->id],
                ['order' => 2, 'value' => (string) $colA->id],
            ])
            ->call('moved', [
                [
                    'order' => 1,
                    'value' => (string) $colB->id,
                    'items' => [
                        ['order' => 1, 'value' => (string) $card1->id],
                        ['order' => 2, 'value' => (string) $card3->id],
                    ],
                ],
                [
                    'order' => 2,
                    'value' => (string) $colA->id,
                    'items' => [
                        ['order' => 1, 'value' => (string) $card2->id],
                    ],
                ],
            ]);

        $this->assertSame(1, $colB->fresh()->order);
        $this->assertSame(2, $colA->fresh()->order);

        $this->assertSame($colB->id, $card1->fresh()->column_id);
        $this->assertSame(1, $card1->fresh()->order);
        $this->assertSame($colB->id, $card3->fresh()->column_id);
        $this->assertSame(2, $card3->fresh()->order);
        $this->assertSame($colA->id, $card2->fresh()->column_id);
        $this->assertSame(1, $card2->fresh()->order);

        Livewire::actingAs($viewer)
            ->test(BoardShow::class, ['board' => $board])
            ->call('sorted', [['order' => 1, 'value' => (string) $colA->id]])
            ->assertForbidden();

        Livewire::actingAs($viewer)
            ->test(BoardShow::class, ['board' => $board])
            ->call('moved', [['order' => 1, 'value' => (string) $colA->id, 'items' => []]])
            ->assertForbidden();
    }

    public function test_sortable_order_is_scoped_per_board_and_per_column(): void
    {
        $owner = User::factory()->create();
        $board1 = Board::factory()->create(['owner_id' => $owner->id]);
        $board2 = Board::factory()->create(['owner_id' => $owner->id]);

        $col1 = Column::create(['title' => 'B1 C1', 'board_id' => $board1->id, 'owner_id' => $owner->id]);
        $col2 = Column::create(['title' => 'B2 C1', 'board_id' => $board2->id, 'owner_id' => $owner->id]);

        $this->assertSame(1, $col1->order);
        $this->assertSame(1, $col2->order);

        $card1 = Card::create(['title' => 'C1 Card', 'column_id' => $col1->id, 'owner_id' => $owner->id]);
        $card2 = Card::create(['title' => 'C2 Card', 'column_id' => $col2->id, 'owner_id' => $owner->id]);

        $this->assertSame(1, $card1->order);
        $this->assertSame(1, $card2->order);
    }

    public function test_board_show_search_and_filters(): void
    {
        $owner = User::factory()->create();
        $board = Board::factory()->create(['owner_id' => $owner->id]);
        $column = Column::factory()->create(['board_id' => $board->id, 'owner_id' => $owner->id]);

        $urgentLabel = Label::create(['board_id' => $board->id, 'name' => 'Backend', 'color' => LabelColor::INDIGO->value]);

        $cardMatch = Card::factory()->create([
            'column_id' => $column->id,
            'owner_id' => $owner->id,
            'title' => 'Fix Postgres Query',
            'is_done' => false,
            'priority' => CardPriority::HIGH->value,
            'due_date' => now()->subDays(2)->toDateString(),
        ]);
        $cardMatch->labels()->attach($urgentLabel->id);

        Card::factory()->create([
            'column_id' => $column->id,
            'owner_id' => $owner->id,
            'title' => 'Polish Footer',
            'is_done' => true,
            'priority' => CardPriority::LOW->value,
            'due_date' => null,
        ]);

        Livewire::actingAs($owner)
            ->test(BoardShow::class, ['board' => $board])
            ->set('search', 'Postgres')
            ->assertSee('Fix Postgres Query')
            ->assertDontSee('Polish Footer')
            ->set('search', '')
            ->set('filterStatus', 'done')
            ->assertSee('Polish Footer')
            ->assertDontSee('Fix Postgres Query')
            ->set('filterStatus', 'open')
            ->set('filterPriority', CardPriority::HIGH->value)
            ->set('filterLabelId', (string) $urgentLabel->id)
            ->set('filterDue', 'overdue')
            ->assertSee('Fix Postgres Query')
            ->assertDontSee('Polish Footer')
            ->call('clearFilters')
            ->assertSee('Fix Postgres Query')
            ->assertSee('Polish Footer');
    }

    public function test_edit_card_labels_subtasks_due_date_priority_and_safe_markdown(): void
    {
        $owner = User::factory()->create();
        $board = Board::factory()->create(['owner_id' => $owner->id]);
        $column = Column::factory()->create(['board_id' => $board->id, 'owner_id' => $owner->id]);
        $card = Card::factory()->create([
            'column_id' => $column->id,
            'owner_id' => $owner->id,
            'title' => 'Initial Card',
        ]);

        $dueDate = now()->addDays(3)->format('Y-m-d');

        Livewire::actingAs($owner)
            ->test(EditCard::class, ['card' => $card])
            ->set('newLabelName', 'Security')
            ->set('newLabelColor', LabelColor::RED->value)
            ->call('createLabel')
            ->set('newSubtaskTitle', 'Write migration')
            ->call('addSubtask')
            ->set('editCardForm.title', 'Hardened Card')
            ->set('editCardForm.priority', CardPriority::URGENT->value)
            ->set('editCardForm.due_date', $dueDate)
            ->set('editCardForm.notes', "**Bold Note**\n<script>alert('xss')</script>")
            ->set('editCardForm.is_done', true)
            ->call('updateCard')
            ->assertDispatched('card-updated')
            ->assertDispatched('closeModal');

        $fresh = $card->fresh();
        $this->assertSame('Hardened Card', $fresh->title);
        $this->assertSame(CardPriority::URGENT->value, $fresh->priority);
        $this->assertSame($dueDate, $fresh->due_date->format('Y-m-d'));
        $this->assertTrue($fresh->is_done);
        $this->assertCount(1, $fresh->labels);
        $this->assertSame('Security', $fresh->labels->first()->name);

        $subtask = $fresh->subtasks->first();
        $this->assertSame('Write migration', $subtask->title);
        $this->assertFalse($subtask->is_completed);

        Livewire::actingAs($owner)
            ->test(EditCard::class, ['card' => $fresh])
            ->call('toggleSubtask', $subtask->id)
            ->call('toggleLabel', $fresh->labels->first()->id);

        $this->assertTrue($subtask->fresh()->is_completed);
        $this->assertCount(0, $fresh->fresh()->labels);

        Livewire::actingAs($owner)
            ->test(EditCard::class, ['card' => $fresh])
            ->call('deleteSubtask', $subtask->id);

        $this->assertCount(0, $fresh->fresh()->subtasks);

        $rendered = $fresh->renderedNotes();
        $this->assertStringContainsString('<strong>Bold Note</strong>', $rendered);
        $this->assertStringNotContainsString('<script>', $rendered);
    }

    public function test_board_settings_rename_theme_star_and_cascading_delete(): void
    {
        $owner = User::factory()->create();
        $collaborator = User::factory()->create();
        $board = Board::factory()->create(['owner_id' => $owner->id]);
        $board->users()->attach($collaborator->id, ['permission' => BoardPermission::EDIT->value]);

        $column = Column::factory()->create(['board_id' => $board->id, 'owner_id' => $owner->id]);
        $card = Card::factory()->create(['column_id' => $column->id, 'owner_id' => $owner->id]);
        $subtask = Subtask::create(['card_id' => $card->id, 'title' => 'Subtask 1']);

        Livewire::actingAs($collaborator)
            ->test(BoardSettings::class, ['board' => $board])
            ->assertForbidden();

        Livewire::actingAs($collaborator)
            ->test(BoardShow::class, ['board' => $board])
            ->call('toggleStar')
            ->assertForbidden();

        Livewire::actingAs($owner)
            ->test(BoardShow::class, ['board' => $board])
            ->call('toggleStar');

        $this->assertTrue($board->fresh()->is_starred);

        Livewire::actingAs($owner)
            ->test(BoardSettings::class, ['board' => $board])
            ->set('title', 'Renamed Board')
            ->set('description', 'Sprint tracker')
            ->set('theme', BoardTheme::EMERALD->value)
            ->call('saveBoard')
            ->assertDispatched('board-updated')
            ->assertDispatched('closeModal');

        $this->assertSame('Renamed Board', $board->fresh()->title);
        $this->assertSame('Sprint tracker', $board->fresh()->description);
        $this->assertSame(BoardTheme::EMERALD->value, $board->fresh()->theme);

        Livewire::actingAs($owner)
            ->test(BoardSettings::class, ['board' => $board])
            ->set('newLabelName', 'Temp')
            ->set('newLabelColor', LabelColor::SKY->value)
            ->call('createLabel')
            ->call('deleteBoard')
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseMissing('boards', ['id' => $board->id]);
        $this->assertDatabaseMissing('columns', ['id' => $column->id]);
        $this->assertDatabaseMissing('cards', ['id' => $card->id]);
        $this->assertDatabaseMissing('subtasks', ['id' => $subtask->id]);
        $this->assertDatabaseMissing('labels', ['board_id' => $board->id]);
    }

    public function test_archive_modals_order_by_archived_at_desc_and_permanent_delete(): void
    {
        $owner = User::factory()->create();
        $board = Board::factory()->create(['owner_id' => $owner->id]);
        $column = Column::factory()->create(['board_id' => $board->id, 'owner_id' => $owner->id]);
        $archivedCol = Column::factory()->create([
            'board_id' => $board->id,
            'owner_id' => $owner->id,
            'title' => 'Old Lane',
            'archived_at' => now()->subMinutes(10),
        ]);

        $olderCard = Card::factory()->create([
            'column_id' => $column->id,
            'owner_id' => $owner->id,
            'title' => 'Archived Older',
            'archived_at' => now()->subHour(),
        ]);
        $newerCard = Card::factory()->create([
            'column_id' => $column->id,
            'owner_id' => $owner->id,
            'title' => 'Archived Newer',
            'archived_at' => now()->subMinute(),
        ]);

        Livewire::actingAs($owner)
            ->test(CardArchive::class, ['board' => $board])
            ->assertViewHas('cards', fn ($cards) => $cards->pluck('id')->values()->all() === [$newerCard->id, $olderCard->id])
            ->call('deleteCardPermanently', $olderCard->id)
            ->assertDispatched('board-updated');

        $this->assertDatabaseMissing('cards', ['id' => $olderCard->id]);

        Livewire::actingAs($owner)
            ->test(ColumnArchive::class, ['board' => $board])
            ->call('deleteColumnPermanently', $archivedCol->id)
            ->assertDispatched('board-updated');

        $this->assertDatabaseMissing('columns', ['id' => $archivedCol->id]);
    }

    public function test_friends_page_and_view_only_board_ui_gating(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $board = Board::factory()->create(['owner_id' => $owner->id]);
        $board->users()->attach($viewer->id, ['permission' => BoardPermission::VIEW->value]);

        $this->actingAs($viewer)
            ->get(route('friends.index'))
            ->assertOk()
            ->assertSee('Friends & Collaborators');

        $this->actingAs($viewer)
            ->get(route('boards.show', $board))
            ->assertOk()
            ->assertSee('View only')
            ->assertDontSee('Add a column')
            ->assertDontSee('Add a card');
    }
}
