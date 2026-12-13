<?php

namespace App\Livewire\Modals;

use App\Models\Board;
use App\Models\BoardActivity;
use LivewireUI\Modal\ModalComponent;

class CardArchive extends ModalComponent
{
    public Board $board;

    public function mount(): void
    {
        $this->authorize('show', $this->board);
    }

    public function unarchiveCard($id): void
    {
        $card = $this->board->cards()->findOrFail($id);
        $this->authorize('archiveCard', $card);

        $card->archived_at = null;
        $card->save();

        BoardActivity::record(
            $this->board,
            $card,
            auth()->user(),
            'card_unarchived',
            auth()->user()->name . " restored card \"{$card->title}\"",
        );

        $this->dispatch('column-' . $card->column->id . '-updated');
        $this->dispatch('board-updated');
        $this->dispatch('toast', message: __('Card restored to column.'));
    }

    public function deleteCardPermanently(int $id): void
    {
        $card = $this->board->cards()->findOrFail($id);
        $this->authorize('archiveCard', $card);

        $title = $card->title;
        $card->delete();

        BoardActivity::record(
            $this->board,
            null,
            auth()->user(),
            'card_deleted',
            auth()->user()->name . " permanently deleted card \"{$title}\"",
        );

        $this->dispatch('board-updated');
        $this->dispatch('toast', message: __('Card permanently deleted.'), type: 'info');
    }

    public function render()
    {
        return view('livewire.modals.card-archive', [
            'cards' => $this->board->cards()->archived()->with('column')->latest('cards.archived_at')->get(),
            'canEdit' => auth()->user()->can('createColumn', $this->board),
        ]);
    }
}
