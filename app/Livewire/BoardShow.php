<?php

namespace App\Livewire;

use App\Enums\CardPriority;
use App\Enums\LabelColor;
use App\Livewire\Forms\CreateColumn;
use App\Models\AiSetting;
use App\Models\Board;
use App\Models\BoardActivity;
use App\Models\Card;
use App\Models\Column;
use App\Services\AI\WorkspaceAiService;
use App\Services\AutomationEngine;
use App\Services\CardActionService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

class BoardShow extends Component
{
    public Board $board;

    public CreateColumn $createColumnForm;

    public array $newCardTitles = [];

    public array $columnTitles = [];

    public string $viewMode = 'board';

    public string $calendarMonth = '';

    public string $search = '';

    public string $filterStatus = 'all';

    public string $filterPriority = '';

    public string $filterLabelId = '';

    public string $filterDue = '';

    public string $filterAssigneeId = '';

    public string $lastKnownBoardUpdate = '';

    public ?array $aiBoardReport = null;

    protected $listeners = [
        'archive-column' => '$refresh',
        'board-updated' => '$refresh',
        'update-column' => '$refresh',
        'card-updated' => '$refresh',
        'labels-updated' => '$refresh',
    ];

    public function mount(): void
    {
        $this->authorize('show', $this->board);
        $this->calendarMonth = now()->format('Y-m');
        $this->lastKnownBoardUpdate = $this->currentBoardSignature();
    }

    #[On('echo-private:board.{board.id},.board.updated')]
    public function handleBroadcastUpdate(): void {}

    public function checkForRemoteUpdates(): void
    {
        if ($this->currentBoardSignature() === $this->lastKnownBoardUpdate) {
            $this->skipRender();
        }
    }

    public function setViewMode(string $mode): void
    {
        if (in_array($mode, ['board', 'table', 'calendar', 'analytics'], true)) {
            $this->viewMode = $mode;
        }
    }

    public function generateBoardAiReport(WorkspaceAiService $ai): void
    {
        $this->authorize('show', $this->board);
        $user = auth()->user();
        abort_unless($user && $user->hasPermission('ai.use'), 403);

        try {
            $this->aiBoardReport = $ai->analyzeBoard($this->board, $user);
        } catch (\RuntimeException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        } catch (\Throwable $e) {
            Log::error('Board AI analytics failed', ['error' => $e->getMessage()]);
            $this->dispatch('toast', message: __('AI board analysis failed. Please check AI settings.'), type: 'error');
        }
    }

    public function prevMonth(): void
    {
        $this->calendarMonth = Carbon::createFromFormat('Y-m', $this->calendarMonth ?: now()->format('Y-m'))
            ->subMonth()
            ->format('Y-m');
    }

    public function nextMonth(): void
    {
        $this->calendarMonth = Carbon::createFromFormat('Y-m', $this->calendarMonth ?: now()->format('Y-m'))
            ->addMonth()
            ->format('Y-m');
    }

    public function currentMonth(): void
    {
        $this->calendarMonth = now()->format('Y-m');
    }

    public function hasActiveFilters(): bool
    {
        return trim($this->search) !== ''
            || $this->filterStatus !== 'all'
            || $this->filterPriority !== ''
            || $this->filterLabelId !== ''
            || $this->filterDue !== ''
            || $this->filterAssigneeId !== '';
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'filterStatus', 'filterPriority', 'filterLabelId', 'filterDue', 'filterAssigneeId']);
    }

    public function toggleStar(): void
    {
        $this->authorize('update', $this->board);

        $this->board->is_starred = ! $this->board->is_starred;
        $this->board->save();

        $this->dispatch(
            'toast',
            message: $this->board->is_starred ? 'Board added to starred.' : 'Board removed from starred.',
            type: 'info',
        );
    }

    public function sorted(array $items): void
    {
        $this->authorize('canSort', $this->board);

        $validColumnIds = $this->board->columns()
            ->notArchive()
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $orderedIds = collect($items)
            ->pluck('value')
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => in_array($id, $validColumnIds, true))
            ->unique()
            ->values();

        if ($orderedIds->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($orderedIds) {
            $cases = [];
            $bindings = [];

            foreach ($orderedIds as $index => $columnId) {
                $cases[] = 'WHEN ? THEN CAST(? AS INTEGER)';
                $bindings[] = $columnId;
                $bindings[] = $index + 1;
            }

            $placeholders = implode(', ', array_fill(0, $orderedIds->count(), '?'));

            $sql = 'UPDATE columns SET "order" = CASE id '
                . implode(' ', $cases)
                . ' END, updated_at = ? WHERE board_id = ? AND id IN (' . $placeholders . ')';

            DB::update($sql, array_merge(
                $bindings,
                [now()->toDateTimeString(), $this->board->id],
                $orderedIds->all(),
            ));
        });

        BoardActivity::record(
            $this->board,
            null,
            auth()->user(),
            'columns_reordered',
            auth()->user()->name . ' reordered columns',
        );
    }

    public function moved(array $items, AutomationEngine $automations, CardActionService $actions): void
    {
        $this->authorize('canMove', $this->board);

        $validColumnIds = $this->board->columns()
            ->notArchive()
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $existingCards = $this->board->cards()
            ->whereNull('cards.archived_at')
            ->get(['cards.id', 'cards.column_id', 'cards.order'])
            ->keyBy('id');

        $changes = [];
        $movedAcrossColumns = [];

        foreach ($items as $columnItem) {
            $targetColumnId = (int) ($columnItem['value'] ?? 0);
            if (! in_array($targetColumnId, $validColumnIds, true)) {
                continue;
            }

            $position = 1;
            foreach ($columnItem['items'] ?? [] as $cardItem) {
                $cardId = (int) ($cardItem['value'] ?? 0);
                if (! $existingCards->has($cardId)) {
                    continue;
                }

                $current = $existingCards->get($cardId);
                $columnChanged = (int) $current->column_id !== $targetColumnId;
                if ($columnChanged || (int) $current->order !== $position) {
                    $changes[$cardId] = [
                        'column_id' => $targetColumnId,
                        'order' => $position,
                    ];
                }

                if ($columnChanged) {
                    $movedAcrossColumns[] = $cardId;
                }

                $position++;
            }
        }

        if (empty($changes)) {
            return;
        }

        DB::transaction(function () use ($changes) {
            $columnCases = [];
            $columnBindings = [];
            $orderCases = [];
            $orderBindings = [];

            foreach ($changes as $cardId => $attrs) {
                $columnCases[] = 'WHEN ? THEN CAST(? AS BIGINT)';
                $columnBindings[] = $cardId;
                $columnBindings[] = $attrs['column_id'];

                $orderCases[] = 'WHEN ? THEN CAST(? AS INTEGER)';
                $orderBindings[] = $cardId;
                $orderBindings[] = $attrs['order'];
            }

            $cardIds = array_keys($changes);
            $placeholders = implode(', ', array_fill(0, count($cardIds), '?'));

            $sql = 'UPDATE cards SET column_id = CASE id '
                . implode(' ', $columnCases)
                . ' END, "order" = CASE id '
                . implode(' ', $orderCases)
                . ' END, updated_at = ? WHERE id IN (' . $placeholders . ')';

            DB::update($sql, array_merge(
                $columnBindings,
                $orderBindings,
                [now()->toDateTimeString()],
                $cardIds,
            ));
        });

        $actor = auth()->user();

        BoardActivity::record(
            $this->board,
            null,
            $actor,
            'cards_reordered',
            $actor->name . ' moved cards across lanes',
        );

        if (! empty($movedAcrossColumns)) {
            $movedCards = Card::whereIn('id', $movedAcrossColumns)->with('column')->get();
            foreach ($movedCards as $movedCard) {
                $actions->notifyWatchers(
                    $movedCard,
                    $actor,
                    "{$actor->name} moved \"{$movedCard->title}\" to {$movedCard->column?->title}.",
                );
                $automations->handle('card_moved_to_column', $this->board, $movedCard, $actor);
            }
        }
    }

    public function createColumn(): void
    {
        $this->authorize('createColumn', $this->board);

        $this->createColumnForm->validate();

        $column = $this->board->columns()->make($this->createColumnForm->only('title'));
        $column->user()->associate(auth()->user());
        $column->save();

        $this->columnTitles[$column->id] = $column->title;
        $this->createColumnForm->reset();

        BoardActivity::record(
            $this->board,
            null,
            auth()->user(),
            'column_created',
            auth()->user()->name . " added column \"{$column->title}\"",
        );

        $this->dispatch('column-create');
        $this->dispatch('toast', message: __('Column created.'));
    }

    public function updateColumn(int $columnId): void
    {
        $column = $this->board->columns()->findOrFail($columnId);
        $this->authorize('updateColumn', $column);

        $this->validate([
            "columnTitles.{$columnId}" => ['required', 'string', 'max:255'],
        ]);

        $column->update([
            'title' => trim($this->columnTitles[$columnId]),
        ]);

        BoardActivity::record(
            $this->board,
            null,
            auth()->user(),
            'column_renamed',
            auth()->user()->name . " renamed column to \"{$column->title}\"",
        );

        $this->dispatch('update-column', columnId: $columnId);
        $this->dispatch('toast', message: __('Column renamed.'));
    }

    public function toggleCollapseColumn(int $columnId): void
    {
        $column = $this->board->columns()->findOrFail($columnId);
        $this->authorize('updateColumn', $column);

        $column->update(['is_collapsed' => ! $column->is_collapsed]);
    }

    public function updateColumnMeta(int $columnId, ?string $color = null, $wipLimit = null): void
    {
        $column = $this->board->columns()->findOrFail($columnId);
        $this->authorize('updateColumn', $column);

        $validColor = ($color && LabelColor::tryFrom($color)) ? $color : null;
        $limit = is_numeric($wipLimit) && (int) $wipLimit > 0 ? (int) $wipLimit : null;

        $column->update([
            'color' => $validColor,
            'wip_limit' => $limit,
        ]);

        $this->dispatch('toast', message: __('List settings updated.'));
    }

    public function sortColumnCards(int $columnId, string $by): void
    {
        $column = $this->board->columns()->findOrFail($columnId);
        $this->authorize('canSort', $this->board);

        $cards = $column->cards()->notArchive()->get();
        if ($cards->isEmpty()) {
            return;
        }

        $priorityWeight = ['urgent' => 1, 'high' => 2, 'medium' => 3, 'low' => 4];

        $sorted = match ($by) {
            'due_date' => $cards->sortBy(fn ($c) => $c->due_date?->timestamp ?? PHP_INT_MAX)->values(),
            'priority' => $cards->sortBy(fn ($c) => $priorityWeight[$c->priority ?? ''] ?? 99)->values(),
            'newest' => $cards->sortByDesc('id')->values(),
            default => $cards->sortBy('title', SORT_NATURAL | SORT_FLAG_CASE)->values(),
        };

        DB::transaction(function () use ($sorted) {
            foreach ($sorted as $index => $card) {
                $card->update(['order' => $index + 1]);
            }
        });

        BoardActivity::record(
            $this->board,
            null,
            auth()->user(),
            'column_sorted',
            auth()->user()->name . " sorted cards in {$column->title} by {$by}",
        );

        $this->dispatch('toast', message: __('Sorted :name.', ['name' => $column->title]));
    }

    public function copyColumn(int $columnId, CardActionService $actions): void
    {
        $column = $this->board->columns()->with(['cards' => fn ($q) => $q->ordered()->notArchive()])->findOrFail($columnId);
        $this->authorize('createColumn', $this->board);

        $actor = auth()->user();

        $newCol = DB::transaction(function () use ($column, $actor, $actions) {
            $copiedColumn = $this->board->columns()->create([
                'title' => $column->title . ' (Copy)',
                'owner_id' => $actor->id,
                'color' => $column->color,
                'wip_limit' => $column->wip_limit,
            ]);

            foreach ($column->cards as $card) {
                $actions->copyCard($card, $copiedColumn, $actor, [
                    'checklists' => true,
                    'labels' => true,
                    'assignees' => false,
                ]);
            }

            return $copiedColumn;
        });

        $this->columnTitles[$newCol->id] = $newCol->title;

        BoardActivity::record(
            $this->board,
            null,
            $actor,
            'column_copied',
            "{$actor->name} duplicated list \"{$column->title}\"",
        );

        $this->dispatch('toast', message: __('List copied.'));
    }

    public function moveAllColumnCards(int $fromColumnId, int $toColumnId, AutomationEngine $automations): void
    {
        if ($fromColumnId === $toColumnId) {
            return;
        }

        $fromColumn = $this->board->columns()->notArchive()->findOrFail($fromColumnId);
        $toColumn = $this->board->columns()->notArchive()->findOrFail($toColumnId);
        $this->authorize('canMove', $this->board);

        $cards = $fromColumn->cards()->ordered()->notArchive()->get();
        if ($cards->isEmpty()) {
            return;
        }

        $nextOrder = ((int) $toColumn->cards()->max('order')) + 1;

        DB::transaction(function () use ($cards, $toColumn, $nextOrder) {
            foreach ($cards as $card) {
                $card->update([
                    'column_id' => $toColumn->id,
                    'order' => $nextOrder++,
                ]);
            }
        });

        $actor = auth()->user();
        BoardActivity::record(
            $this->board,
            null,
            $actor,
            'column_cards_moved',
            "{$actor->name} moved all cards from {$fromColumn->title} to {$toColumn->title}",
        );

        foreach ($cards as $card) {
            $automations->handle('card_moved_to_column', $this->board, $card->fresh(), $actor);
        }

        $this->dispatch('toast', message: __('Moved cards to :name.', ['name' => $toColumn->title]));
    }

    public function archiveAllColumnCards(int $columnId): void
    {
        $column = $this->board->columns()->notArchive()->findOrFail($columnId);
        $this->authorize('archiveColumn', $column);

        $count = $column->cards()->notArchive()->update(['archived_at' => now()]);

        BoardActivity::record(
            $this->board,
            null,
            auth()->user(),
            'column_cards_archived',
            auth()->user()->name . " archived {$count} cards in {$column->title}",
        );

        $this->dispatch('toast', message: __('Archived :count cards.', ['count' => $count]), type: 'info');
    }

    public function toggleWatchColumn(int $columnId): void
    {
        $this->authorize('show', $this->board);

        $column = $this->board->columns()->findOrFail($columnId);
        $result = $column->watchers()->toggle(auth()->id());
        $watching = ! empty($result['attached']);

        $this->dispatch('toast', message: $watching ? __('Watching :name.', ['name' => $column->title]) : __('Stopped watching :name.', ['name' => $column->title]), type: 'info');
    }

    public function archiveColumn(int $columnId): void
    {
        $column = $this->board->columns()->findOrFail($columnId);
        $this->authorize('archiveColumn', $column);

        $column->update(['archived_at' => now()]);

        BoardActivity::record(
            $this->board,
            null,
            auth()->user(),
            'column_archived',
            auth()->user()->name . " archived column \"{$column->title}\"",
        );

        $this->dispatch('archive-column');
        $this->dispatch('toast', message: __('Column archived.'), type: 'info');
    }

    public function createCard(int $columnId, AutomationEngine $automations): void
    {
        $column = $this->board->columns()->findOrFail($columnId);
        $this->authorize('createCard', $column);

        $this->validate([
            "newCardTitles.{$columnId}" => ['required', 'string', 'max:255'],
        ], [
            "newCardTitles.{$columnId}.required" => 'Please enter a card title.',
        ]);

        $card = $column->cards()->make([
            'title' => trim($this->newCardTitles[$columnId]),
        ]);
        $card->user()->associate(auth()->user());
        $card->save();

        $this->newCardTitles[$columnId] = '';

        BoardActivity::record(
            $this->board,
            $card,
            auth()->user(),
            'card_created',
            auth()->user()->name . " created card \"{$card->title}\" in {$column->title}",
        );

        $automations->handle('card_created_in_column', $this->board, $card, auth()->user());

        $this->dispatch('card-created', columnId: $columnId);
        $this->dispatch('toast', message: __('Card created.'));
    }

    public function createCardFromTemplate(int $columnId, int $templateCardId, CardActionService $actions): void
    {
        $column = $this->board->columns()->notArchive()->findOrFail($columnId);
        $this->authorize('createCard', $column);

        $template = $this->board->cards()->where('is_template', true)->findOrFail($templateCardId);
        $actions->copyCard($template, $column, auth()->user(), [
            'checklists' => true,
            'labels' => true,
            'assignees' => false,
        ]);

        $this->dispatch('card-created', columnId: $columnId);
        $this->dispatch('toast', message: __('Created card from template.'));
    }

    public function quickCreateCardOnDate(string $date, int $columnId, string $title, AutomationEngine $automations): void
    {
        $column = $this->board->columns()->notArchive()->findOrFail($columnId);
        $this->authorize('createCard', $column);

        $trimmed = trim($title);
        if ($trimmed === '') {
            return;
        }

        $parsedDate = Carbon::parse($date)->toDateString();

        $card = $column->cards()->make([
            'title' => $trimmed,
            'due_date' => $parsedDate,
        ]);
        $card->user()->associate(auth()->user());
        $card->save();

        BoardActivity::record(
            $this->board,
            $card,
            auth()->user(),
            'card_created',
            auth()->user()->name . " scheduled \"{$card->title}\" for {$parsedDate}",
        );

        $automations->handle('card_created_in_column', $this->board, $card, auth()->user());
        $this->dispatch('toast', message: __('Card scheduled.'));
    }

    public function toggleCardDone(int $cardId, AutomationEngine $automations, CardActionService $actions): void
    {
        $card = $this->board->cards()->findOrFail($cardId);
        $this->authorize('updateCard', $card);

        $card->is_done = ! $card->is_done;
        $card->save();

        $actor = auth()->user();

        BoardActivity::record(
            $this->board,
            $card,
            $actor,
            $card->is_done ? 'card_completed' : 'card_reopened',
            $actor->name . ($card->is_done ? ' completed' : ' reopened') . " \"{$card->title}\"",
        );

        $actions->notifyWatchers(
            $card,
            $actor,
            "{$actor->name} " . ($card->is_done ? 'completed' : 'reopened') . " watched card \"{$card->title}\".",
        );

        if ($card->is_done) {
            $automations->handle('card_marked_done', $this->board, $card, $actor);
        }
    }

    public function toggleSelfAssign(int $cardId): void
    {
        $card = $this->board->cards()->findOrFail($cardId);
        $this->authorize('updateCard', $card);

        $card->assignees()->toggle(auth()->id());
        $this->dispatch('toast', message: __('Assignment updated.'), type: 'info');
    }

    public function toggleWatchCard(int $cardId): void
    {
        $this->authorize('show', $this->board);

        $card = $this->board->cards()->findOrFail($cardId);
        $result = $card->watchers()->toggle(auth()->id());
        $this->dispatch('toast', message: ! empty($result['attached']) ? __('Watching card.') : __('Unwatched card.'), type: 'info');
    }

    public function quickArchiveCard(int $cardId): void
    {
        $card = $this->board->cards()->findOrFail($cardId);
        $this->authorize('archiveCard', $card);

        $card->update(['archived_at' => now()]);

        BoardActivity::record(
            $this->board,
            $card,
            auth()->user(),
            'card_archived',
            auth()->user()->name . " archived card \"{$card->title}\"",
        );

        $this->dispatch('toast', message: __('Card archived.'), type: 'info');
    }

    public function moveCardQuick(int $cardId, int $targetColumnId, CardActionService $actions): void
    {
        $card = $this->board->cards()->findOrFail($cardId);
        $this->authorize('updateCard', $card);

        $targetColumn = $this->board->columns()->notArchive()->findOrFail($targetColumnId);
        if ((int) $card->column_id === $targetColumn->id) {
            return;
        }

        $actions->moveCardToColumn($card, $targetColumn, auth()->user());
        $this->dispatch('toast', message: __('Moved to :name.', ['name' => $targetColumn->title]));
    }

    #[Layout('layouts.app')]
    public function render()
    {
        $this->board->load(['labels', 'users', 'user', 'workspace.owner', 'workspace.users', 'customFields']);

        $columns = $this->board->columns()
            ->ordered()
            ->notArchive()
            ->with([
                'watchers',
                'cards' => fn ($q) => $q->ordered()
                    ->notArchive()
                    ->with([
                        'labels',
                        'subtasks',
                        'checklists.items',
                        'assignees',
                        'attachments',
                        'watchers',
                        'customFieldValues.field',
                    ])
                    ->withCount(['comments', 'attachments']),
            ])
            ->get();

        $hasActiveFilters = $this->hasActiveFilters();
        $columnMetrics = [];
        $filteredCardsByColumn = [];
        $allVisibleCards = collect();
        $allBoardCards = collect();
        $templateCards = collect();

        foreach ($columns as $column) {
            if (! array_key_exists($column->id, $this->columnTitles)) {
                $this->columnTitles[$column->id] = $column->title;
            }

            $cards = $column->cards;
            $allBoardCards = $allBoardCards->concat($cards);
            $templateCards = $templateCards->concat($cards->where('is_template', true));

            $columnMetrics[$column->id] = [
                'total' => $cards->count(),
                'done' => $cards->where('is_done', true)->count(),
            ];

            $visible = $hasActiveFilters ? $this->filterCards($cards) : $cards;
            $filteredCardsByColumn[$column->id] = $visible;
            $allVisibleCards = $allVisibleCards->concat($visible);
        }

        $this->lastKnownBoardUpdate = $this->currentBoardSignature();

        $user = auth()->user();
        $monthCarbon = Carbon::createFromFormat('Y-m', $this->calendarMonth ?: now()->format('Y-m'))->startOfMonth();

        return view('livewire.board-show', [
            'columns' => $columns,
            'columnMetrics' => $columnMetrics,
            'filteredCardsByColumn' => $filteredCardsByColumn,
            'allVisibleCards' => $allVisibleCards,
            'templateCards' => $templateCards->values(),
            'canEdit' => $user->can('createColumn', $this->board),
            'isOwner' => $user->can('update', $this->board),
            'canUseAi' => $user->hasPermission('ai.use') && AiSetting::current()->is_enabled,
            'canUseVoiceArchitect' => $user->hasPermission('ai.voice_architect') && $user->can('createColumn', $this->board),
            'hasActiveFilters' => $hasActiveFilters,
            'boardLabels' => $this->board->labels,
            'boardMembers' => $this->board->members(),
            'priorities' => CardPriority::cases(),
            'labelColors' => LabelColor::cases(),
            'switcherBoards' => $user->accessibleBoards(),
            'calendarDays' => $this->viewMode === 'calendar' ? $this->buildCalendarDays($monthCarbon, $allVisibleCards) : [],
            'calendarMonthLabel' => $monthCarbon->translatedFormat('F Y'),
            'analytics' => $this->viewMode === 'analytics' ? $this->buildAnalytics($columns, $allBoardCards) : [],
        ]);
    }

    private function currentBoardSignature(): string
    {
        $updatedAt = (string) DB::table('boards')->where('id', $this->board->id)->value('updated_at');
        $latestActivityId = (string) DB::table('board_activities')->where('board_id', $this->board->id)->max('id');

        return $updatedAt . '|' . $latestActivityId;
    }

    private function buildCalendarDays(Carbon $monthStart, Collection $cards): array
    {
        $gridStart = $monthStart->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $monthStart->copy()->endOfMonth()->endOfWeek(Carbon::MONDAY);
        $cardsByDate = $cards->filter(fn ($c) => $c->due_date !== null)
            ->groupBy(fn ($c) => $c->due_date->format('Y-m-d'));

        $days = [];
        for ($cursor = $gridStart->copy(); $cursor->lte($gridEnd); $cursor->addDay()) {
            $dateStr = $cursor->format('Y-m-d');
            $days[] = [
                'date' => $dateStr,
                'day' => $cursor->day,
                'inMonth' => $cursor->month === $monthStart->month,
                'isToday' => $cursor->isToday(),
                'cards' => $cardsByDate->get($dateStr, collect()),
            ];
        }

        return $days;
    }

    private function buildAnalytics(Collection $columns, Collection $cards): array
    {
        $total = $cards->count();
        $done = $cards->where('is_done', true)->count();
        $overdue = $cards->filter(fn ($c) => $c->isOverdue())->count();

        $byColumn = $columns->map(fn ($col) => [
            'title' => $col->title,
            'total' => $col->cards->count(),
            'done' => $col->cards->where('is_done', true)->count(),
        ])->all();

        $byLabel = $this->board->labels->map(fn ($label) => [
            'name' => $label->name,
            'color' => $label->colorEnum()->swatchClasses(),
            'count' => $cards->filter(fn ($c) => $c->labels->contains('id', $label->id))->count(),
        ])->all();

        $byMember = $this->board->members()->map(fn ($member) => [
            'name' => $member->name,
            'count' => $cards->filter(fn ($c) => $c->assignees->contains('id', $member->id))->count(),
        ])->all();

        return [
            'total' => $total,
            'done' => $done,
            'open' => $total - $done,
            'overdue' => $overdue,
            'completion_rate' => $total > 0 ? (int) round(($done / $total) * 100) : 0,
            'byColumn' => $byColumn,
            'byLabel' => $byLabel,
            'byMember' => $byMember,
        ];
    }

    private function filterCards(Collection $cards): Collection
    {
        $needle = mb_strtolower(trim($this->search));
        $currentUserId = auth()->id();

        return $cards->filter(function ($card) use ($needle, $currentUserId) {
            if ($needle !== '') {
                $haystack = mb_strtolower($card->title . ' ' . ($card->notes ?? ''));
                if (! Str::contains($haystack, $needle)) {
                    return false;
                }
            }

            if ($this->filterStatus === 'open' && $card->is_done) {
                return false;
            }

            if ($this->filterStatus === 'done' && ! $card->is_done) {
                return false;
            }

            if ($this->filterPriority !== '' && $card->priority !== $this->filterPriority) {
                return false;
            }

            if ($this->filterLabelId !== '' && ! $card->labels->contains('id', (int) $this->filterLabelId)) {
                return false;
            }

            if ($this->filterAssigneeId === 'me' && ! $card->assignees->contains('id', $currentUserId)) {
                return false;
            }

            if ($this->filterAssigneeId === 'unassigned' && $card->assignees->isNotEmpty()) {
                return false;
            }

            if (is_numeric($this->filterAssigneeId) && ! $card->assignees->contains('id', (int) $this->filterAssigneeId)) {
                return false;
            }

            return match ($this->filterDue) {
                'overdue' => $card->isOverdue(),
                'today' => $card->isDueToday(),
                'upcoming' => $card->due_date !== null && ! $card->is_done && $card->due_date->isFuture(),
                'none' => $card->due_date === null,
                default => true,
            };
        })->values();
    }
}
