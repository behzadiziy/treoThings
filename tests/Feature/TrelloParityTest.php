<?php

namespace Tests\Feature;

use App\Enums\BoardPermission;
use App\Enums\BoardVisibility;
use App\Enums\CardPriority;
use App\Enums\CustomFieldType;
use App\Enums\LabelColor;
use App\Enums\WorkspaceRole;
use App\Livewire\BoardIndex;
use App\Livewire\BoardShow;
use App\Livewire\CommandPalette;
use App\Livewire\InboxDrawer;
use App\Livewire\Modals\BoardSettings;
use App\Livewire\Modals\CreateBoard;
use App\Livewire\Modals\EditCard;
use App\Livewire\WorkspaceIndex;
use App\Models\Board;
use App\Models\Card;
use App\Models\Column;
use App\Models\InboxItem;
use App\Models\Label;
use App\Models\User;
use App\Models\Workspace;
use App\Notifications\CardWatchedActivityNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class TrelloParityTest extends TestCase
{
    use RefreshDatabase;

    public function test_card_covers_private_attachments_and_authorization(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $stranger = User::factory()->create();

        $board = Board::factory()->create(['owner_id' => $owner->id]);
        $board->users()->attach($viewer->id, ['permission' => BoardPermission::VIEW->value]);

        $column = Column::factory()->create(['board_id' => $board->id, 'owner_id' => $owner->id]);
        $card = Card::factory()->create([
            'column_id' => $column->id,
            'owner_id' => $owner->id,
            'title' => 'Hero Banner Task',
        ]);

        $file = UploadedFile::fake()->image('mockup.png', 200, 120);

        Livewire::actingAs($owner)
            ->test(EditCard::class, ['card' => $card])
            ->set('uploadFile', $file)
            ->call('uploadAttachment')
            ->assertHasNoErrors()
            ->set('linkUrl', 'https://trello.com/example-spec')
            ->set('linkName', 'Design Spec')
            ->call('addLinkAttachment')
            ->assertHasNoErrors();

        $card->refresh();
        $imageAttachment = $card->attachments()->where('type', 'file')->firstOrFail();
        $linkAttachment = $card->attachments()->where('type', 'link')->firstOrFail();

        Storage::disk('local')->assertExists($imageAttachment->path);
        $this->assertSame('Design Spec', $linkAttachment->name);

        // Promote image attachment to cover and switch cover size to full, then switch to color cover
        Livewire::actingAs($owner)
            ->test(EditCard::class, ['card' => $card])
            ->call('makeAttachmentCover', $imageAttachment->id)
            ->call('setCover', 'image', (string) $imageAttachment->id, 'full');

        $card->refresh();
        $this->assertSame('image', $card->cover_type);
        $this->assertSame((string) $imageAttachment->id, $card->cover_value);
        $this->assertSame('full', $card->cover_size);

        Livewire::actingAs($owner)
            ->test(EditCard::class, ['card' => $card])
            ->call('setCover', 'color', LabelColor::INDIGO->value, 'header');

        $card->refresh();
        $this->assertSame('color', $card->cover_type);
        $this->assertSame('indigo', $card->cover_value);
        $this->assertSame('header', $card->cover_size);

        // Private attachment serving: owner & viewer allowed, stranger blocked
        $this->actingAs($owner)->get(route('attachments.show', $imageAttachment))->assertOk();
        $this->actingAs($viewer)->get(route('attachments.show', $imageAttachment))->assertOk();
        $this->actingAs($stranger)->get(route('attachments.show', $imageAttachment))->assertForbidden();

        // Viewer cannot upload or delete attachments
        Livewire::actingAs($viewer)
            ->test(EditCard::class, ['card' => $card])
            ->call('deleteAttachment', $imageAttachment->id)
            ->assertForbidden();

        // Owner deletes file attachment cleanly from storage
        Livewire::actingAs($owner)
            ->test(EditCard::class, ['card' => $card])
            ->call('deleteAttachment', $imageAttachment->id);

        Storage::disk('local')->assertMissing($imageAttachment->path);
        $this->assertDatabaseMissing('card_attachments', ['id' => $imageAttachment->id]);
    }

    public function test_multiple_named_checklists_and_convert_item_to_card(): void
    {
        $owner = User::factory()->create();
        $board = Board::factory()->create(['owner_id' => $owner->id]);
        $column = Column::factory()->create(['board_id' => $board->id, 'owner_id' => $owner->id]);
        $card = Card::factory()->create([
            'column_id' => $column->id,
            'owner_id' => $owner->id,
            'title' => 'Release v2.0',
        ]);

        Livewire::actingAs($owner)
            ->test(EditCard::class, ['card' => $card])
            ->set('newChecklistTitle', 'Backend Prep')
            ->call('addChecklist')
            ->set('newChecklistTitle', 'QA Verification')
            ->call('addChecklist');

        $card->refresh();
        $this->assertCount(2, $card->checklists);
        $backendChecklist = $card->checklists->firstWhere('title', 'Backend Prep');
        $qaChecklist = $card->checklists->firstWhere('title', 'QA Verification');

        Livewire::actingAs($owner)
            ->test(EditCard::class, ['card' => $card])
            ->set("newChecklistItemTitles.{$backendChecklist->id}", 'Run DB migration')
            ->call('addSubtask', $backendChecklist->id)
            ->set("newChecklistItemTitles.{$qaChecklist->id}", 'Verify mobile layout')
            ->call('addSubtask', $qaChecklist->id);

        $backendItem = $backendChecklist->items()->firstOrFail();
        $qaItem = $qaChecklist->items()->firstOrFail();

        Livewire::actingAs($owner)
            ->test(EditCard::class, ['card' => $card])
            ->call('toggleSubtask', $backendItem->id)
            ->call('convertSubtaskToCard', $qaItem->id);

        $this->assertTrue($backendItem->fresh()->is_completed);
        $this->assertDatabaseMissing('subtasks', ['id' => $qaItem->id]);
        $this->assertDatabaseHas('cards', [
            'column_id' => $column->id,
            'title' => 'Verify mobile layout',
        ]);
    }

    public function test_card_copy_move_across_boards_watch_notifications_templates_and_reactions(): void
    {
        Notification::fake();

        $owner = User::factory()->create();
        $editor = User::factory()->create();
        $viewer = User::factory()->create();
        $stranger = User::factory()->create();

        $sourceBoard = Board::factory()->create(['owner_id' => $owner->id, 'title' => 'Source Board']);
        $sourceBoard->users()->attach($editor->id, ['permission' => BoardPermission::EDIT->value]);
        $sourceBoard->users()->attach($viewer->id, ['permission' => BoardPermission::VIEW->value]);

        $targetBoard = Board::factory()->create(['owner_id' => $owner->id, 'title' => 'Target Board']);
        $sourceCol = Column::factory()->create(['board_id' => $sourceBoard->id, 'owner_id' => $owner->id, 'title' => 'Doing']);
        $targetCol = Column::factory()->create(['board_id' => $targetBoard->id, 'owner_id' => $owner->id, 'title' => 'Incoming']);

        $label = Label::create(['board_id' => $sourceBoard->id, 'name' => 'Priority', 'color' => LabelColor::RED->value]);
        $card = Card::factory()->create(['column_id' => $sourceCol->id, 'owner_id' => $owner->id, 'title' => 'Portable Task']);
        $card->labels()->attach($label->id);
        $cl = $card->checklists()->create(['title' => 'Steps']);
        $card->subtasks()->create(['checklist_id' => $cl->id, 'title' => 'Step 1']);

        // Owner watches card, editor adds comment & toggles reaction -> watcher gets notified
        Livewire::actingAs($owner)
            ->test(EditCard::class, ['card' => $card])
            ->call('toggleWatch');

        $this->assertDatabaseHas('card_watchers', ['card_id' => $card->id, 'user_id' => $owner->id]);

        Livewire::actingAs($editor)
            ->test(EditCard::class, ['card' => $card])
            ->set('newCommentBody', 'Heads up team!')
            ->call('addComment');

        Notification::assertSentTo($owner, CardWatchedActivityNotification::class);

        $comment = $card->comments()->firstOrFail();

        Livewire::actingAs($viewer)
            ->test(EditCard::class, ['card' => $card])
            ->call('toggleReaction', $comment->id, '👍');

        $this->assertDatabaseHas('comment_reactions', [
            'card_comment_id' => $comment->id,
            'user_id' => $viewer->id,
            'emoji' => '👍',
        ]);

        Livewire::actingAs($stranger)
            ->test(EditCard::class, ['card' => $card])
            ->assertForbidden();

        // Mark as template and spawn new card from template
        Livewire::actingAs($owner)
            ->test(EditCard::class, ['card' => $card])
            ->call('toggleTemplate');

        $this->assertTrue($card->fresh()->is_template);

        Livewire::actingAs($owner)
            ->test(BoardShow::class, ['board' => $sourceBoard])
            ->call('createCardFromTemplate', $sourceCol->id, $card->id);

        $this->assertSame(2, $sourceCol->cards()->where('title', 'LIKE', '%Portable Task%')->count());

        // Copy card & Move card to target board
        Livewire::actingAs($owner)
            ->test(EditCard::class, ['card' => $card])
            ->set('targetBoardId', (string) $targetBoard->id)
            ->set('targetColumnId', (string) $targetCol->id)
            ->set('copyKeepChecklists', true)
            ->set('copyKeepLabels', true)
            ->call('copyCardToTarget');

        $copied = $targetCol->cards()->firstOrFail();
        $this->assertStringContainsString('Portable Task', $copied->title);
        $this->assertCount(1, $copied->subtasks);
        $this->assertTrue($targetBoard->labels()->where('name', 'Priority')->exists());

        // Viewer cannot move card
        Livewire::actingAs($viewer)
            ->test(EditCard::class, ['card' => $card])
            ->set('targetBoardId', (string) $targetBoard->id)
            ->set('targetColumnId', (string) $targetCol->id)
            ->call('moveCardToTarget')
            ->assertForbidden();

        // Owner moves card to target board
        Livewire::actingAs($owner)
            ->test(EditCard::class, ['card' => $card])
            ->set('targetBoardId', (string) $targetBoard->id)
            ->set('targetColumnId', (string) $targetCol->id)
            ->call('moveCardToTarget');

        $this->assertSame($targetCol->id, $card->fresh()->column_id);
    }

    public function test_list_power_actions_collapse_wip_limit_sort_copy_move_all_and_archive_all(): void
    {
        $owner = User::factory()->create();
        $board = Board::factory()->create(['owner_id' => $owner->id]);
        $colA = Column::factory()->create(['board_id' => $board->id, 'owner_id' => $owner->id, 'title' => 'Queue']);
        $colB = Column::factory()->create(['board_id' => $board->id, 'owner_id' => $owner->id, 'title' => 'Archive Bin']);

        $c1 = Card::factory()->create(['column_id' => $colA->id, 'owner_id' => $owner->id, 'title' => 'Zebra Task', 'priority' => CardPriority::LOW->value]);
        $c2 = Card::factory()->create(['column_id' => $colA->id, 'owner_id' => $owner->id, 'title' => 'Alpha Task', 'priority' => CardPriority::URGENT->value]);

        Livewire::actingAs($owner)
            ->test(BoardShow::class, ['board' => $board])
            ->call('updateColumnMeta', $colA->id, 'emerald', 1)
            ->assertSee('WIP limit exceeded')
            ->call('toggleWatchColumn', $colA->id)
            ->call('sortColumnCards', $colA->id, 'title')
            ->call('toggleCollapseColumn', $colA->id);

        $colA->refresh();
        $this->assertSame('emerald', $colA->color);
        $this->assertSame(1, $colA->wip_limit);
        $this->assertTrue($colA->is_collapsed);
        $this->assertDatabaseHas('column_watchers', ['column_id' => $colA->id, 'user_id' => $owner->id]);
        $this->assertLessThan($c1->fresh()->order, $c2->fresh()->order);

        // Copy column duplicates cards
        Livewire::actingAs($owner)
            ->test(BoardShow::class, ['board' => $board])
            ->call('copyColumn', $colA->id);

        $copiedCol = $board->columns()->where('title', 'Queue (Copy)')->firstOrFail();
        $this->assertCount(2, $copiedCol->cards);

        // Move all cards from Queue -> Archive Bin, then archive all in Archive Bin
        Livewire::actingAs($owner)
            ->test(BoardShow::class, ['board' => $board])
            ->call('moveAllColumnCards', $colA->id, $colB->id);

        $this->assertCount(0, $colA->cards()->notArchive()->get());
        $this->assertCount(2, $colB->cards()->notArchive()->get());

        Livewire::actingAs($owner)
            ->test(BoardShow::class, ['board' => $board])
            ->call('archiveAllColumnCards', $colB->id);

        $this->assertCount(0, $colB->cards()->notArchive()->get());
    }

    public function test_inbox_drawer_and_command_palette_global_search_with_auth_scoping(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();

        $aliceBoard = Board::factory()->create(['owner_id' => $alice->id, 'title' => 'Alice Roadmap']);
        $aliceCol = Column::factory()->create(['board_id' => $aliceBoard->id, 'owner_id' => $alice->id, 'title' => 'Inbox List']);
        $aliceCard = Card::factory()->create(['column_id' => $aliceCol->id, 'owner_id' => $alice->id, 'title' => 'Apollo Launch Task']);
        $aliceCard->comments()->create(['user_id' => $alice->id, 'body' => 'Apollo deployment checklist']);

        $bobBoard = Board::factory()->create(['owner_id' => $bob->id, 'title' => 'Bob Secret Project']);
        $bobCol = Column::factory()->create(['board_id' => $bobBoard->id, 'owner_id' => $bob->id, 'title' => 'Bob Private']);
        $bobCard = Card::factory()->create(['column_id' => $bobCol->id, 'owner_id' => $bob->id, 'title' => 'Apollo Secret Card']);
        $bobCard->comments()->create(['user_id' => $bob->id, 'body' => 'Apollo secret comment']);

        // Inbox capture & move to accessible list
        Livewire::actingAs($alice)
            ->test(InboxDrawer::class)
            ->call('openDrawer')
            ->set('newTitle', 'Buy SSL Cert')
            ->set('newNotes', 'Annual renewal')
            ->call('addItem')
            ->assertSee('Buy SSL Cert');

        $item = InboxItem::where('user_id', $alice->id)->firstOrFail();

        // Alice cannot send inbox item to Bob's board
        Livewire::actingAs($alice)
            ->test(InboxDrawer::class)
            ->call('moveToBoard', $item->id, $bobCol->id)
            ->assertForbidden();

        // Alice sends inbox item to her own list
        Livewire::actingAs($alice)
            ->test(InboxDrawer::class)
            ->call('moveToBoard', $item->id, $aliceCol->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('inbox_items', ['id' => $item->id]);
        $this->assertDatabaseHas('cards', ['column_id' => $aliceCol->id, 'title' => 'Buy SSL Cert']);

        // Command palette search respects board authorization
        Livewire::actingAs($alice)
            ->test(CommandPalette::class)
            ->call('openPalette')
            ->set('query', 'Apollo')
            ->assertSee('Apollo Launch Task')
            ->assertSee('Apollo deployment checklist')
            ->assertDontSee('Apollo Secret Card')
            ->assertDontSee('Apollo secret comment');
    }

    public function test_board_views_table_calendar_and_analytics_share_active_filters(): void
    {
        $owner = User::factory()->create();
        $board = Board::factory()->create(['owner_id' => $owner->id]);
        $todo = Column::factory()->create(['board_id' => $board->id, 'owner_id' => $owner->id, 'title' => 'To Do']);
        $done = Column::factory()->create(['board_id' => $board->id, 'owner_id' => $owner->id, 'title' => 'Done']);

        $matchingDate = now()->startOfMonth()->addDays(9)->toDateString();

        Card::factory()->create([
            'column_id' => $todo->id,
            'owner_id' => $owner->id,
            'title' => 'Urgent Security Audit',
            'priority' => CardPriority::URGENT->value,
            'due_date' => $matchingDate,
        ]);

        Card::factory()->create([
            'column_id' => $done->id,
            'owner_id' => $owner->id,
            'title' => 'Completed Routine Chore',
            'is_done' => true,
            'due_date' => $matchingDate,
        ]);

        // Table view + filter
        Livewire::actingAs($owner)
            ->test(BoardShow::class, ['board' => $board])
            ->call('setViewMode', 'table')
            ->assertSee('Urgent Security Audit')
            ->assertSee('Completed Routine Chore')
            ->set('search', 'Security')
            ->assertSee('Urgent Security Audit')
            ->assertDontSee('Completed Routine Chore');

        // Calendar view + quick create card on date
        $scheduleDate = now()->startOfMonth()->addDays(14)->toDateString();

        Livewire::actingAs($owner)
            ->test(BoardShow::class, ['board' => $board])
            ->call('setViewMode', 'calendar')
            ->call('quickCreateCardOnDate', $scheduleDate, $todo->id, 'Scheduled Demo')
            ->assertSee('Scheduled Demo');

        $this->assertDatabaseHas('cards', [
            'column_id' => $todo->id,
            'title' => 'Scheduled Demo',
        ]);

        // Analytics view renders totals cleanly
        Livewire::actingAs($owner)
            ->test(BoardShow::class, ['board' => $board])
            ->call('setViewMode', 'analytics')
            ->assertSee('Completion Rate')
            ->assertSee('Cards by List');
    }

    public function test_workspaces_visibility_public_link_templates_export_and_trello_json_import(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create(['email' => 'team-member@example.com']);
        $observer = User::factory()->create(['email' => 'observer@example.com']);
        $outsider = User::factory()->create();

        // Create Workspace & add member + observer
        Livewire::actingAs($owner)
            ->test(WorkspaceIndex::class)
            ->set('name', 'Engineering Core')
            ->call('createWorkspace')
            ->set('memberEmail', $member->email)
            ->set('memberRole', WorkspaceRole::MEMBER->value)
            ->call('addMember')
            ->set('memberEmail', $observer->email)
            ->set('memberRole', WorkspaceRole::OBSERVER->value)
            ->call('addMember');

        $workspace = Workspace::where('name', 'Engineering Core')->firstOrFail();

        // Create board from starter template inside workspace
        Livewire::actingAs($owner)
            ->test(CreateBoard::class)
            ->set('mode', 'template')
            ->set('selectedTemplate', 'starter:kanban-sprint')
            ->set('createBoardForm.title', 'Q4 Sprint')
            ->set('workspaceId', $workspace->id)
            ->call('createBoard');

        $board = Board::where('title', 'Q4 Sprint')->firstOrFail();
        $this->assertSame($workspace->id, $board->workspace_id);
        $this->assertSame(BoardVisibility::WORKSPACE->value, $board->visibility);
        $this->assertTrue($board->columns()->where('title', 'Backlog')->exists());

        // Workspace permissions: member can view & create cards, observer view-only, outsider denied
        $this->actingAs($member)->get(route('boards.show', $board))->assertOk();
        $this->actingAs($observer)->get(route('boards.show', $board))->assertOk();
        $this->actingAs($outsider)->get(route('boards.show', $board))->assertForbidden();

        // Observer cannot create a card in workspace board
        $firstCol = $board->columns()->firstOrFail();
        Livewire::actingAs($observer)
            ->test(BoardShow::class, ['board' => $board])
            ->set("newCardTitles.{$firstCol->id}", 'Blocked Observer Card')
            ->call('createCard', $firstCol->id)
            ->assertForbidden();

        // Owner marks board as template & enables public link
        Livewire::actingAs($owner)
            ->test(BoardSettings::class, ['board' => $board])
            ->set('visibility', BoardVisibility::PUBLIC->value)
            ->set('is_template', true)
            ->call('saveBoard')
            ->assertHasNoErrors();

        $board->refresh();
        $this->assertNotNull($board->public_token);
        $this->assertTrue($board->is_template);

        // Guest accesses public read-only board link; invalid token 404s
        $this->get(route('boards.public.show', $board->public_token))
            ->assertOk()
            ->assertSee('Q4 Sprint')
            ->assertSee('Public Read-Only');

        $this->get(route('boards.public.show', 'invalid-token-999'))->assertNotFound();

        // Exports: authorized member/owner allowed, outsider forbidden
        $jsonResp = $this->actingAs($owner)->get(route('boards.export.json', $board));
        $jsonResp->assertOk();
        $exported = json_decode($jsonResp->streamedContent(), true);
        $this->assertSame('treothings-v1', $exported['format']);
        $this->assertSame('Q4 Sprint', $exported['board']['title']);

        $csvResp = $this->actingAs($owner)->get(route('boards.export.csv', $board));
        $csvResp->assertOk();
        $this->assertStringContainsString('Card Title', $csvResp->streamedContent());

        $this->actingAs($outsider)->get(route('boards.export.json', $board))->assertForbidden();

        // Dashboard shows Workspace board cleanly
        Livewire::actingAs($member)
            ->test(BoardIndex::class)
            ->assertSee('Engineering Core')
            ->assertSee('Q4 Sprint');

        // Import Trello JSON export via CreateBoard
        $trelloPayload = [
            'name' => 'Imported From Trello',
            'desc' => 'Legacy Trello workflow',
            'labels' => [
                ['id' => 'lbl-1', 'name' => 'Launch', 'color' => 'green'],
            ],
            'lists' => [
                ['id' => 'list-1', 'name' => 'Ideas', 'pos' => 1, 'closed' => false],
            ],
            'checklists' => [
                [
                    'id' => 'cl-1',
                    'name' => 'Checklist A',
                    'checkItems' => [
                        ['name' => 'Imported Item', 'state' => 'complete'],
                    ],
                ],
            ],
            'cards' => [
                [
                    'id' => 'card-1',
                    'idList' => 'list-1',
                    'name' => 'Imported Trello Card',
                    'desc' => 'Some notes',
                    'pos' => 1,
                    'closed' => false,
                    'dueComplete' => false,
                    'idLabels' => ['lbl-1'],
                    'idChecklists' => ['cl-1'],
                ],
            ],
        ];

        $tmpFile = UploadedFile::fake()->createWithContent('trello.json', json_encode($trelloPayload));

        Livewire::actingAs($owner)
            ->test(CreateBoard::class)
            ->set('mode', 'import')
            ->set('importFile', $tmpFile)
            ->call('createBoard')
            ->assertHasNoErrors();

        $importedBoard = Board::where('title', 'Imported From Trello')->firstOrFail();
        $this->assertTrue($importedBoard->columns()->where('title', 'Ideas')->exists());
        $this->assertTrue($importedBoard->labels()->where('name', 'Launch')->exists());
        $importedCard = $importedBoard->cards()->where('cards.title', 'Imported Trello Card')->firstOrFail();
        $this->assertTrue($importedCard->subtasks()->where('title', 'Imported Item')->where('is_completed', true)->exists());
    }

    public function test_custom_fields_and_automation_rules_with_card_buttons(): void
    {
        $owner = User::factory()->create();
        $board = Board::factory()->create(['owner_id' => $owner->id]);
        $doing = Column::factory()->create(['board_id' => $board->id, 'owner_id' => $owner->id, 'title' => 'Doing']);
        $done = Column::factory()->create(['board_id' => $board->id, 'owner_id' => $owner->id, 'title' => 'Done']);
        $label = Label::create(['board_id' => $board->id, 'name' => 'Shipped', 'color' => LabelColor::EMERALD->value]);

        // Create Custom Fields
        Livewire::actingAs($owner)
            ->test(BoardSettings::class, ['board' => $board])
            ->set('newFieldName', 'Story Points')
            ->set('newFieldType', CustomFieldType::NUMBER->value)
            ->set('newFieldShowOnCard', true)
            ->call('createCustomField')
            ->set('newFieldName', 'Environment')
            ->set('newFieldType', CustomFieldType::DROPDOWN->value)
            ->set('newFieldOptions', 'Staging, Production')
            ->set('newFieldShowOnCard', true)
            ->call('createCustomField')
            ->set('newFieldName', 'Reviewed')
            ->set('newFieldType', CustomFieldType::CHECKBOX->value)
            ->set('newFieldShowOnCard', true)
            ->call('createCustomField');

        $pointsField = $board->customFields()->where('name', 'Story Points')->firstOrFail();
        $envField = $board->customFields()->where('name', 'Environment')->firstOrFail();
        $reviewedField = $board->customFields()->where('name', 'Reviewed')->firstOrFail();

        // Create Automation Rules + 1-click Card Button
        Livewire::actingAs($owner)
            ->test(BoardSettings::class, ['board' => $board])
            ->set('newRuleName', 'Done Column Marks Done')
            ->set('newRuleIsCardButton', false)
            ->set('newRuleTriggerType', 'card_moved_to_column')
            ->set('newRuleTriggerColumnId', (string) $done->id)
            ->set('newRuleActionType', 'mark_done')
            ->call('createAutomation')
            ->set('newRuleName', 'Escalation Button')
            ->set('newRuleIsCardButton', true)
            ->set('newRuleActionType', 'set_priority')
            ->set('newRuleActionPriority', CardPriority::URGENT->value)
            ->call('createAutomation');

        $buttonRule = $board->automations()->where('is_card_button', true)->firstOrFail();
        $moveRule = $board->automations()->where('is_card_button', false)->firstOrFail();

        $card = Card::factory()->create([
            'column_id' => $doing->id,
            'owner_id' => $owner->id,
            'title' => 'Automated Task',
            'is_done' => false,
        ]);

        // Save custom field values & run 1-click Card Button
        Livewire::actingAs($owner)
            ->test(EditCard::class, ['card' => $card])
            ->call('saveCustomField', $pointsField->id, '8')
            ->call('saveCustomField', $envField->id, 'Production')
            ->call('saveCustomField', $reviewedField->id, '1')
            ->call('runCardButton', $buttonRule->id);

        $card->refresh();
        $this->assertSame(CardPriority::URGENT->value, $card->priority);
        $this->assertSame(1, $buttonRule->fresh()->runs_count);

        // BoardShow displays card-visible custom fields
        Livewire::actingAs($owner)
            ->test(BoardShow::class, ['board' => $board])
            ->assertSee('Story Points:')
            ->assertSee('Production')
            ->assertSee('Reviewed');

        // Moving card to Done automatically marks card as done via automation rule
        Livewire::actingAs($owner)
            ->test(BoardShow::class, ['board' => $board])
            ->call('moveCardQuick', $card->id, $done->id);

        $card->refresh();
        $this->assertSame($done->id, $card->column_id);
        $this->assertTrue($card->is_done);
        $this->assertSame(1, $moveRule->fresh()->runs_count);
    }
}
