<?php

namespace App\Livewire;

use App\Models\AiSetting;
use App\Models\BoardActivity;
use App\Models\Column;
use App\Services\AI\WorkspaceAiService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Livewire\Component;

class InboxDrawer extends Component
{
    public bool $open = false;

    public string $newTitle = '';

    public string $newNotes = '';

    public array $selectedColumns = [];

    public array $aiSuggestions = [];

    public function openDrawer(): void
    {
        $this->open = true;
    }

    public function addItem(): void
    {
        $this->validate([
            'newTitle' => ['required', 'string', 'max:255'],
            'newNotes' => ['nullable', 'string', 'max:2000'],
        ]);

        auth()->user()->inboxItems()->create([
            'title' => trim($this->newTitle),
            'notes' => trim($this->newNotes) !== '' ? trim($this->newNotes) : null,
        ]);

        $this->reset(['newTitle', 'newNotes']);
        $this->dispatch('toast', message: __('Saved to personal inbox.'));
    }

    public function toggleDone(int $id): void
    {
        $item = auth()->user()->inboxItems()->findOrFail($id);
        $item->update(['is_done' => ! $item->is_done]);
    }

    public function deleteItem(int $id): void
    {
        auth()->user()->inboxItems()->whereKey($id)->delete();
        $this->dispatch('toast', message: __('Removed from inbox.'), type: 'info');
    }

    public function moveToBoard(int $itemId, ?int $columnId = null): void
    {
        $targetColId = $columnId ?? (int) ($this->selectedColumns[$itemId] ?? 0);
        if ($targetColId <= 0) {
            $this->addError("selectedColumns.{$itemId}", __('Choose a list first.'));

            return;
        }

        $item = auth()->user()->inboxItems()->findOrFail($itemId);
        $column = Column::with('board')->whereNull('archived_at')->findOrFail($targetColId);
        $this->authorize('createCard', $column);

        $card = $column->cards()->make([
            'title' => $item->title,
            'notes' => $item->notes,
            'priority' => $this->aiSuggestions[$itemId]['priority'] ?? null,
            'is_done' => (bool) $item->is_done,
        ]);
        $card->user()->associate(auth()->user());
        $card->save();

        $item->delete();
        unset($this->selectedColumns[$itemId], $this->aiSuggestions[$itemId]);

        BoardActivity::record(
            $column->board,
            $card,
            auth()->user(),
            'card_created',
            auth()->user()->name . " moved \"{$card->title}\" from Inbox to {$column->title}",
        );

        $this->dispatch('board-updated');
        $this->dispatch('toast', message: __('Sent to :board → :column', ['board' => $column->board->title, 'column' => $column->title]));
    }

    public function aiTriageInbox(WorkspaceAiService $ai): void
    {
        $user = auth()->user();
        abort_unless($user && $user->hasPermission('ai.use'), 403);

        $items = $user->inboxItems()->get();
        $editableColumns = $this->editableColumnsForUser($user);

        if ($items->isEmpty() || $editableColumns->isEmpty()) {
            $this->dispatch('toast', message: __('Add inbox tasks and ensure you have an editable board list first.'), type: 'info');

            return;
        }

        try {
            $suggestions = $ai->triageInbox($items, $editableColumns, $user);
            $this->aiSuggestions = $suggestions;

            foreach ($suggestions as $itemId => $sug) {
                if (empty($this->selectedColumns[$itemId])) {
                    $this->selectedColumns[$itemId] = (string) $sug['column_id'];
                }
            }

            $this->dispatch('toast', message: __('AI suggested board lists for :count inbox items.', ['count' => count($suggestions)]));
        } catch (\RuntimeException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        } catch (\Throwable $e) {
            Log::error('Inbox AI triage failed', ['error' => $e->getMessage()]);
            $this->dispatch('toast', message: __('AI triage failed. Please check AI settings.'), type: 'error');
        }
    }

    public function applyAllAiSuggestions(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->hasPermission('ai.use'), 403);

        if (empty($this->aiSuggestions)) {
            return;
        }

        $moved = 0;
        foreach ($this->aiSuggestions as $itemId => $sug) {
            $item = $user->inboxItems()->find((int) $itemId);
            $column = Column::with('board')->notArchive()->find((int) ($sug['column_id'] ?? 0));
            if (! $item || ! $column || ! $user->can('createCard', $column)) {
                continue;
            }

            $card = $column->cards()->make([
                'title' => $item->title,
                'notes' => $item->notes,
                'priority' => $sug['priority'] ?? null,
                'is_done' => (bool) $item->is_done,
            ]);
            $card->user()->associate($user);
            $card->save();
            $item->delete();

            BoardActivity::record(
                $column->board,
                $card,
                $user,
                'card_created',
                $user->name . " moved \"{$card->title}\" from Inbox to {$column->title}",
            );

            $moved++;
        }

        $this->aiSuggestions = [];
        $this->selectedColumns = [];

        if ($moved > 0) {
            $this->dispatch('board-updated');
            $this->dispatch('toast', message: __('Moved :count inbox items to boards.', ['count' => $moved]));
        }
    }

    public function render()
    {
        $user = auth()->user();
        $items = $user->inboxItems()->get();
        $editableColumns = $this->editableColumnsForUser($user);

        return view('livewire.inbox-drawer', [
            'items' => $items,
            'editableColumns' => $editableColumns,
            'canUseAi' => $user && $user->hasPermission('ai.use') && AiSetting::current()->is_enabled,
        ]);
    }

    private function editableColumnsForUser($user): Collection
    {
        $editableBoardIds = $user->accessibleBoards()
            ->filter(fn ($board) => $user->can('createColumn', $board))
            ->pluck('id')
            ->all();

        if (empty($editableBoardIds)) {
            return collect();
        }

        return Column::query()
            ->whereIn('board_id', $editableBoardIds)
            ->notArchive()
            ->with('board')
            ->orderBy('board_id')
            ->orderBy('order')
            ->get();
    }
}
