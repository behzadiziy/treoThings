<?php

namespace App\Livewire\Modals;

use App\Models\Board;
use App\Models\BoardActivity;
use LivewireUI\Modal\ModalComponent;

class ColumnArchive extends ModalComponent
{
    public Board $board;

    public function mount(): void
    {
        $this->authorize('show', $this->board);
    }

    public function unarchiveColumn($id): void
    {
        $column = $this->board->columns()->findOrFail($id);
        $this->authorize('archiveColumn', $column);

        $column->archived_at = null;
        $column->save();

        BoardActivity::record(
            $this->board,
            null,
            auth()->user(),
            'column_unarchived',
            auth()->user()->name . " restored column \"{$column->title}\"",
        );

        $this->dispatch('board-updated');
        $this->dispatch('toast', message: __('Column restored to board.'));
    }

    public function deleteColumnPermanently(int $id): void
    {
        $column = $this->board->columns()->findOrFail($id);
        $this->authorize('archiveColumn', $column);

        $title = $column->title;
        $column->delete();

        BoardActivity::record(
            $this->board,
            null,
            auth()->user(),
            'column_deleted',
            auth()->user()->name . " permanently deleted column \"{$title}\"",
        );

        $this->dispatch('board-updated');
        $this->dispatch('toast', message: __('Column permanently deleted.'), type: 'info');
    }

    public function render()
    {
        return view('livewire.modals.column-archive', [
            'columns' => $this->board->columns()->archived()->latest('archived_at')->get(),
            'canEdit' => auth()->user()->can('createColumn', $this->board),
        ]);
    }
}
