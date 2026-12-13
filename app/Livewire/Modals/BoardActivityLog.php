<?php

namespace App\Livewire\Modals;

use App\Models\Board;
use LivewireUI\Modal\ModalComponent;

class BoardActivityLog extends ModalComponent
{
    public Board $board;

    public static function modalMaxWidth(): string
    {
        return '2xl';
    }

    public function mount(Board $board): void
    {
        $this->authorize('show', $board);
        $this->board = $board;
    }

    public function render()
    {
        return view('livewire.modals.board-activity-log', [
            'activities' => $this->board->activities()->with(['user', 'card'])->limit(40)->get(),
        ]);
    }
}
